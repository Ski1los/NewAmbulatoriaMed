"""Мониторинг сайта: доступность, скорость, вёрстка, SEO и битые ссылки.

Проверки сознательно «дешёвые»: один проход по страницам, ограниченный
краулинг, кэширование ответов. Агент можно запускать каждые 15–30 минут
без риска для хостинга.
"""

from __future__ import annotations

import re
import socket
import ssl
import time
from dataclasses import dataclass, field
from datetime import datetime, timezone
from html.parser import HTMLParser
from concurrent.futures import ThreadPoolExecutor
from typing import Iterable
from urllib.parse import urljoin, urlparse

import requests

from .config import Config

USER_AGENT = "ambagent-health/1.0 (+monitoring; contact: info@ambulatoriamed.ru)"
VOID_TAGS = {"area", "base", "br", "col", "embed", "hr", "img", "input", "link",
             "meta", "param", "source", "track", "wbr"}


@dataclass
class Check:
    """Результат одной проверки."""

    name: str
    status: str          # ok | warn | fail | skip
    message: str
    details: dict = field(default_factory=dict)

    @property
    def icon(self) -> str:
        return {"ok": "✅", "warn": "⚠️", "fail": "❌", "skip": "➖"}.get(self.status, "•")


@dataclass
class HealthReport:
    """Итог мониторинга."""

    base_url: str
    started_at: str
    duration_ms: int
    checks: list[Check] = field(default_factory=list)

    @property
    def failures(self) -> list[Check]:
        return [c for c in self.checks if c.status == "fail"]

    @property
    def warnings(self) -> list[Check]:
        return [c for c in self.checks if c.status == "warn"]

    @property
    def ok(self) -> bool:
        return not self.failures

    def as_dict(self) -> dict:
        return {
            "base_url": self.base_url,
            "started_at": self.started_at,
            "duration_ms": self.duration_ms,
            "ok": self.ok,
            "failures": len(self.failures),
            "warnings": len(self.warnings),
            "checks": [
                {"name": c.name, "status": c.status, "message": c.message, "details": c.details}
                for c in self.checks
            ],
        }


class PageParser(HTMLParser):
    """Собирает нужные для проверок элементы страницы."""

    def __init__(self) -> None:
        super().__init__(convert_charrefs=True)
        self.title = ""
        self.meta: dict[str, str] = {}
        self.links: list[str] = []
        self.styles: list[str] = []
        self.scripts: list[str] = []
        self.images: list[dict[str, str]] = []
        self.h1: list[str] = []
        self.h2: list[str] = []
        self.canonical = ""
        self.robots = ""
        self.unclosed: list[str] = []
        self._stack: list[str] = []
        self._in_title = False
        self._in_h1 = False
        self._in_h2 = False
        self._buffer: list[str] = []

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag not in VOID_TAGS:
            self._stack.append(tag)
        if tag == "title":
            self._in_title = True
            self._buffer = []
        elif tag == "h1":
            self._in_h1 = True
            self._buffer = []
        elif tag == "h2":
            self._in_h2 = True
            self._buffer = []
        elif tag == "meta":
            name = (attrs.get("name") or attrs.get("property") or "").lower()
            if name:
                self.meta[name] = attrs.get("content", "")
        elif tag == "link":
            rel = (attrs.get("rel") or "").lower()
            href = attrs.get("href", "")
            if "stylesheet" in rel and href:
                self.styles.append(href)
            if "canonical" in rel and href:
                self.canonical = href
        elif tag == "script" and attrs.get("src"):
            self.scripts.append(attrs["src"])
        elif tag == "img":
            self.images.append(attrs)
        elif tag == "a" and attrs.get("href"):
            self.links.append(attrs["href"])

    def handle_endtag(self, tag):
        if tag == "title":
            self._in_title = False
            self.title = "".join(self._buffer).strip()
        elif tag == "h1":
            self._in_h1 = False
            self.h1.append("".join(self._buffer).strip())
        elif tag == "h2":
            self._in_h2 = False
            self.h2.append("".join(self._buffer).strip())
        if self._stack and tag in self._stack:
            while self._stack:
                if self._stack.pop() == tag:
                    break

    def handle_data(self, data):
        if self._in_title or self._in_h1 or self._in_h2:
            self._buffer.append(data)

    def close(self):
        super().close()
        self.unclosed = [tag for tag in self._stack if tag not in ("html", "body")]


def _session() -> requests.Session:
    session = requests.Session()
    session.headers.update({
        "User-Agent": USER_AGENT,
        "Accept": "text/html,application/xhtml+xml",
        "Accept-Language": "ru-RU,ru;q=0.9",
    })
    return session


def _parse(html: str) -> PageParser:
    parser = PageParser()
    parser.feed(html)
    parser.close()
    return parser


def _is_internal(url: str, host: str) -> bool:
    parsed = urlparse(url)
    return (not parsed.netloc) or (parsed.netloc == host)


def _norm(url: str, base: str) -> str:
    return urljoin(base, url).split("#")[0].rstrip("/") or base


def _ssl_days_left(url: str) -> int | None:
    parsed = urlparse(url)
    if parsed.scheme != "https" or not parsed.hostname:
        return None
    context = ssl.create_default_context()
    try:
        with socket.create_connection((parsed.hostname, parsed.port or 443), timeout=10) as sock:
            with context.wrap_socket(sock, server_hostname=parsed.hostname) as tls:
                cert = tls.getpeercert()
        expires = datetime.strptime(cert["notAfter"], "%b %d %H:%M:%S %Y %Z")
        return (expires - datetime.utcnow()).days
    except Exception:  # noqa: BLE001
        return None


def run_health(config: Config) -> HealthReport:
    """Выполнить все проверки."""
    started = time.time()
    base = config.site.url.rstrip("/") + "/"
    host = urlparse(base).netloc
    report = HealthReport(
        base_url=base,
        started_at=datetime.now(timezone.utc).isoformat(timespec="seconds"),
        duration_ms=0,
    )
    session = _session()
    session.verify = config.site.verify_ssl
    if config.site.headers:
        session.headers.update(config.site.headers)
    budget = config.health.ttfb_budget_ms

    # 1. Доступность главной
    try:
        started_req = time.perf_counter()
        response = session.get(base, timeout=config.site.timeout)
        if response.status_code >= 400:
            # первый запрос к только что поднятому стенду может не успеть — пробуем ещё раз
            time.sleep(2)
            response = session.get(base, timeout=config.site.timeout)
        elapsed = int((time.perf_counter() - started_req) * 1000)
        report.checks.append(Check(
            name="Доступность сайта",
            status="ok" if response.status_code == 200 else "fail",
            message=f"HTTP {response.status_code} · {elapsed} мс · {len(response.content) // 1024} КБ",
            details={"url": base, "code": response.status_code, "ms": elapsed},
        ))
        if elapsed > budget:
            report.checks.append(Check(
                name="Скорость ответа (TTFB)",
                status="warn",
                message=f"{elapsed} мс — больше бюджета {budget} мс",
            ))
        else:
            report.checks.append(Check(
                name="Скорость ответа (TTFB)",
                status="ok",
                message=f"{elapsed} мс (бюджет {budget} мс)",
            ))
    except requests.RequestException as error:
        report.checks.append(Check("Доступность сайта", "fail", f"Сайт не отвечает: {error}"))
        report.duration_ms = int((time.time() - started) * 1000)
        return report

    base_html = response.text

    # 2. Проверки страниц из конфига
    pages: dict[str, PageParser] = {}
    urls = config.health.urls or ["/"]
    for url in urls:
        full = _norm(url, base)
        try:
            if full == base:
                page_response, page_html = response, base_html
            else:
                page_response = session.get(full, timeout=config.site.timeout)
                page_html = page_response.text
        except requests.RequestException as error:
            report.checks.append(Check(f"Страница {url}", "fail", f"Недоступна: {error}"))
            continue

        if page_response.status_code != 200:
            report.checks.append(Check(
                f"Страница {url}", "fail", f"HTTP {page_response.status_code}"
            ))
            continue

        parsed = _parse(page_html)
        pages[full] = parsed

        issues: list[str] = []
        if len(parsed.title) < 20:
            issues.append(f"короткий title ({len(parsed.title)} симв.)")
        if len(parsed.title) > 75:
            issues.append(f"длинный title ({len(parsed.title)} симв.)")
        description = parsed.meta.get("description", "")
        if not description:
            issues.append("нет meta description")
        elif not 80 <= len(description) <= 300:
            issues.append(f"meta description {len(description)} симв.")
        if len(parsed.h1) != 1:
            issues.append(f"H1: {len(parsed.h1)} (нужен 1)")
        if not parsed.canonical:
            issues.append("нет canonical")
        images_without_alt = [i for i in parsed.images if not (i.get("alt") or "").strip()]
        if parsed.images and len(images_without_alt) / len(parsed.images) > 0.2:
            issues.append(f"без alt: {len(images_without_alt)} из {len(parsed.images)}")

        report.checks.append(Check(
            name=f"SEO-разметка {urlparse(full).path or '/'}",
            status="warn" if issues else "ok",
            message="; ".join(issues) if issues else "title, description, H1, canonical — в порядке",
            details={"issues": issues},
        ))

    # 3. Приватность стенда
    base_page = pages.get(base) or _parse(base_html)
    robots_meta = (base_page.meta.get("robots", "") + " " + base_page.meta.get("googlebot", "")).lower()
    noindex_meta = "noindex" in robots_meta
    noindex_header = "noindex" in (response.headers.get("X-Robots-Tag", "").lower())
    if config.health.expect_noindex:
        report.checks.append(Check(
            name="Приватность стенда",
            status="ok" if (noindex_meta or noindex_header) else "warn",
            message="noindex включён" if (noindex_meta or noindex_header) else "нет noindex — стенд может попасть в поиск",
        ))
    else:
        report.checks.append(Check(
            name="Индексация",
            status="fail" if (noindex_meta or noindex_header) else "ok",
            message="на продакшене стоит noindex!" if (noindex_meta or noindex_header) else "сайт открыт для индексации",
        ))

    # 4. robots.txt
    try:
        robots = session.get(urljoin(base, "/robots.txt"), timeout=config.site.timeout)
        if robots.status_code != 200:
            report.checks.append(Check("robots.txt", "warn", f"HTTP {robots.status_code}"))
        elif config.health.expect_noindex and "disallow: /" not in robots.text.lower():
            report.checks.append(Check("robots.txt", "warn", "нет полного запрета для стенда"))
        else:
            report.checks.append(Check("robots.txt", "ok", "отдаётся корректно"))
    except requests.RequestException as error:
        report.checks.append(Check("robots.txt", "warn", str(error)))

    # 5. Статика (CSS/JS)
    if config.health.check_assets:
        assets = [a for a in (base_page.styles + base_page.scripts) if a and not a.startswith("data:")][:20]

        def probe_asset(asset: str) -> str | None:
            asset_url = _norm(asset, base)
            try:
                head = session.head(asset_url, timeout=10, allow_redirects=True)
                if head.status_code >= 400:
                    return f"{asset_url} → {head.status_code}"
            except requests.RequestException:
                return f"{asset_url} → нет ответа"
            return None

        broken = []
        with ThreadPoolExecutor(max_workers=8) as pool:
            broken = [problem for problem in pool.map(probe_asset, assets) if problem]
        report.checks.append(Check(
            name="Статические ресурсы",
            status="fail" if broken else "ok",
            message="; ".join(broken[:5]) if broken else f"проверено {len(assets)} файлов",
            details={"broken": broken},
        ))

    # 6. Внутренние ссылки
    if config.health.check_links:
        seen: set[str] = set()
        queue: list[str] = []
        for page in pages.values():
            for link in page.links:
                if link.startswith(("mailto:", "tel:", "javascript:", "#")):
                    continue
                if not _is_internal(link, host):
                    continue
                url = _norm(link, base)
                if url.startswith(base) and url not in seen:
                    seen.add(url)
                    queue.append(url)
        def probe(url: str) -> str | None:
            """Проверить одну ссылку; вернуть строку ошибки или None."""
            try:
                result = session.head(url, timeout=10, allow_redirects=True)
                if result.status_code >= 400:
                    result = session.get(url, timeout=10)
                if result.status_code >= 400:
                    return f"{urlparse(url).path} → {result.status_code}"
            except requests.RequestException:
                return f"{urlparse(url).path} → нет ответа"
            return None

        targets = queue[: config.health.crawl_limit]
        broken_links: list[str] = []
        with ThreadPoolExecutor(max_workers=8) as pool:
            for problem in pool.map(probe, targets):
                if problem:
                    broken_links.append(problem)
        checked = len(targets)
        report.checks.append(Check(
            name="Битые ссылки",
            status="fail" if broken_links else "ok",
            message="; ".join(broken_links[:5]) if broken_links else f"проверено {checked} ссылок",
            details={"broken": broken_links},
        ))

    # 7. REST API
    try:
        rest = session.get(urljoin(base, "/wp-json/"), timeout=config.site.timeout)
        has_site_name = rest.status_code == 200 and "name" in rest.text[:2000]
        report.checks.append(Check(
            "WordPress REST API",
            "ok" if has_site_name else "warn",
            f"HTTP {rest.status_code}",
        ))
    except requests.RequestException as error:
        report.checks.append(Check("WordPress REST API", "warn", str(error)))

    # 8. SSL
    days = _ssl_days_left(base)
    if days is not None:
        report.checks.append(Check(
            "Сертификат SSL",
            "ok" if days > 21 else ("warn" if days > 7 else "fail"),
            f"осталось {days} дней",
        ))

    report.duration_ms = int((time.time() - started) * 1000)
    return report


def format_report(report: HealthReport, verbose: bool = False) -> str:
    """Человекочитаемый отчёт для консоли и Telegram."""
    lines = [
        f"Мониторинг {report.base_url}",
        f"Статус: {'OK' if report.ok else 'ЕСТЬ ПРОБЛЕМЫ'} · {report.duration_ms} мс · {report.started_at}",
        "",
    ]
    for check in report.checks:
        if not verbose and check.status in ("ok", "skip"):
            continue
        lines.append(f"{check.icon} {check.name}: {check.message}")
    if report.ok and not verbose and not report.warnings:
        lines.append("✅ Все проверки пройдены")
    elif report.ok and not verbose:
        lines.append("✅ Критичных ошибок нет, есть предупреждения")
    if report.warnings:
        lines.append(f"\nПредупреждений: {len(report.warnings)} · Ошибок: {len(report.failures)}")
    return "\n".join(lines)
