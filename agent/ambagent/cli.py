"""Командная строка агента.

Примеры:
  ambagent health --config agent/config.yml --save
  ambagent news inbox/*.docx --config agent/config.yml --publish
  ambagent page tools/example-page.json --config agent/config.yml
  ambagent html kodirovanie-ot-alkogolya --save /tmp/page.html --config agent/config.yml
  ambagent html kodirovanie-ot-alkogolya --file /tmp/page.html --config agent/config.yml
  ambagent ping --config agent/config.yml
"""

from __future__ import annotations

import argparse
import json
import sys
from pathlib import Path

from . import __version__
from .config import load_config
from .health import format_report, run_health
from .news import publish_docx
from .report import notify, save_report
from .sections import SectionError, build_page, template_path, validate
from .text import slugify
from .wp import WPClient, WPError

EXIT_OK = 0
EXIT_FAIL = 1
EXIT_CONFIG = 2


def _print(message: str = "") -> None:
    print(message, flush=True)


def cmd_health(args: argparse.Namespace) -> int:
    config = load_config(args.config)
    if args.url:
        config.site.url = args.url
        config.health.urls = args.pages.split(",") if args.pages else config.health.urls

    report = run_health(config)
    _print(format_report(report, verbose=args.verbose))

    saved = None
    if args.save:
        saved = save_report(report, config.health)
        _print(f"\nОтчёт сохранён: {saved}")

    if args.notify:
        result = notify(report, config.health)
        _print(f"Уведомления: {result}")

    if args.json:
        _print(json.dumps(report.as_dict(), ensure_ascii=False, indent=2))

    return EXIT_OK if report.ok else EXIT_FAIL


def cmd_news(args: argparse.Namespace) -> int:
    config = load_config(args.config)
    client = None

    if not args.dry_run:
        if not config.site.configured and not args.dry_run:
            _print("❌ Не заданы логин и Application Password (site.user / site.app_password)")
            return EXIT_CONFIG
        client = WPClient(config.site)
        try:
            client.check_auth()
        except WPError as error:
            _print(f"❌ Не удалось авторизоваться: {error}")
            return EXIT_CONFIG

    tags = args.tags.split(",") if args.tags else None
    results = []
    for file in args.files:
        result = publish_docx(
            file,
            config,
            client,
            publish=args.publish,
            update=args.update,
            dry_run=args.dry_run,
            use_ai=args.ai,
            category=args.category,
            tags=tags,
        )
        results.append(result)
        icon = {"created": "✅", "updated": "♻️", "planned": "🧪", "skipped": "⏭", "error": "❌"}[result.action]
        _print(f"{icon} {Path(file).name}: {result.action} · {result.title}")
        if result.link:
            _print(f"   {result.link}")
        for warning in result.warnings:
            _print(f"   · {warning}")

    if args.json:
        _print(json.dumps([r.as_dict() for r in results], ensure_ascii=False, indent=2))

    return EXIT_FAIL if any(r.action == "error" for r in results) else EXIT_OK


def cmd_page(args: argparse.Namespace) -> int:
    config = load_config(args.config)
    spec_path = Path(args.spec)
    if not spec_path.exists():
        _print(f"❌ Файл не найден: {spec_path}")
        return EXIT_CONFIG

    spec = json.loads(spec_path.read_text(encoding="utf-8"))
    problems = validate(spec)
    if problems:
        _print("❌ Спецификация невалидна:")
        for problem in problems:
            _print(f"   · {problem}")
        return EXIT_CONFIG

    content = build_page(spec)
    slug = spec.get("slug") or slugify(spec["title"])
    payload = {
        "title": spec["title"],
        "slug": slug,
        "content": content,
        "status": "publish" if args.publish else "draft",
        "meta": {"amb_meta_description": spec.get("description", "")},
    }
    template = template_path(spec)
    if template:
        payload["amb_template"] = template

    if args.dry_run:
        _print(f"🧪 dry-run: {spec['title']} → /{slug}/ ({len(content)} симв.)")
        if args.show:
            _print(content)
        return EXIT_OK

    if not config.site.configured:
        _print("❌ Не заданы site.user / site.app_password")
        return EXIT_CONFIG

    client = WPClient(config.site)
    try:
        existing = client.find_page(slug)
        if existing:
            page = client.update_page(int(existing["id"]), payload)
            action = "обновлена"
        else:
            page = client.create_page(payload)
            action = "создана"
    except WPError as error:
        _print(f"❌ {error}")
        return EXIT_FAIL

    _print(f"✅ Страница {action}: {page.get('link', slug)}")
    if template:
        _print(f"   шаблон: {template}")
    return EXIT_OK


def cmd_html(args: argparse.Namespace) -> int:
    """Правка разметки страницы референса (_amb_ref_html) через REST."""
    config = load_config(args.config)
    if not config.site.configured:
        _print("❌ Не заданы site.user / site.app_password")
        return EXIT_CONFIG

    client = WPClient(config.site)
    try:
        page = client.find_page(args.slug)
        if not page:
            _print(f"❌ Страница /{args.slug}/ не найдена")
            return EXIT_FAIL

        page_id = int(page["id"])
        key = "_amb_ref_html"

        if args.reset:
            client.set_page_meta(page_id, key, "")
            _print(f"♻️ {args.slug}: правка сброшена, показывается файл темы")
            return EXIT_OK

        if args.file:
            path = Path(args.file)
            if not path.exists():
                _print(f"❌ Файл не найден: {path}")
                return EXIT_CONFIG
            html = path.read_text(encoding="utf-8")
            client.set_page_meta(page_id, key, html)
            _print(f"✅ {args.slug}: разметка обновлена ({len(html)} симв.)")
            _print(f"   {page.get('link', args.slug)}")
            return EXIT_OK

        data = client.page_edit(page_id)
        html = (data.get("meta") or {}).get(key) or ""
        if not html:
            _print(f"➖ {args.slug}: правки в базе нет, страница показывает файл темы")
            return EXIT_OK
        if args.save:
            Path(args.save).write_text(html, encoding="utf-8")
            _print(f"💾 {args.slug}: {len(html)} симв. → {args.save}")
        else:
            _print(html)
        return EXIT_OK
    except WPError as error:
        _print(f"❌ {error}")
        return EXIT_FAIL


def cmd_ping(args: argparse.Namespace) -> int:
    config = load_config(args.config)
    _print(f"Сайт: {config.site.url}")
    if not config.site.configured:
        _print("➖ Логин/пароль не заданы — проверяю только доступность")
        try:
            import requests

            response = requests.get(config.site.url, timeout=15)
            _print(f"HTTP {response.status_code}")
            return EXIT_OK if response.status_code == 200 else EXIT_FAIL
        except Exception as error:  # noqa: BLE001
            _print(f"❌ {error}")
            return EXIT_FAIL

    client = WPClient(config.site)
    try:
        user = client.check_auth()
        health = {}
        try:
            health = client.health()
        except WPError:
            pass
        _print(f"✅ Авторизация: {user.get('name')} ({', '.join(user.get('roles', []))})")
        if health:
            _print(
                f"   WordPress {health.get('wp')} · PHP {health.get('php')} · тема {health.get('theme')}"
            )
            _print(f"   материалов: {health.get('posts')} · страниц: {health.get('pages')} · приватный режим: {health.get('private')}")
        return EXIT_OK
    except WPError as error:
        _print(f"❌ {error}")
        return EXIT_FAIL


def cmd_validate(args: argparse.Namespace) -> int:
    spec = json.loads(Path(args.spec).read_text(encoding="utf-8"))
    problems = validate(spec)
    if problems:
        _print("❌ Найдены проблемы:")
        for problem in problems:
            _print(f"   · {problem}")
        return EXIT_CONFIG
    _print("✅ Спецификация корректна")
    return EXIT_OK


def build_parser() -> argparse.ArgumentParser:
    parser = argparse.ArgumentParser(
        prog="ambagent",
        description="Агент сайта «Амбулатория здоровья»: новости из .docx, страницы, мониторинг.",
    )
    parser.add_argument("--version", action="version", version=f"ambagent {__version__}")
    sub = parser.add_subparsers(dest="command", required=True)

    health = sub.add_parser("health", help="Проверить сайт и вернуть отчёт")
    health.add_argument("--config", default="agent/config.yml")
    health.add_argument("--url", help="Переопределить адрес сайта")
    health.add_argument("--pages", help="Список страниц через запятую")
    health.add_argument("--save", action="store_true", help="Сохранить JSON-отчёт")
    health.add_argument("--notify", action="store_true", help="Отправить в Telegram/e-mail")
    health.add_argument("--json", action="store_true", help="Вывести JSON")
    health.add_argument("--verbose", action="store_true", help="Показать все проверки")
    health.set_defaults(func=cmd_health)

    news = sub.add_parser("news", help="Опубликовать .docx как новость")
    news.add_argument("files", nargs="+", help="Файлы .docx")
    news.add_argument("--config", default="agent/config.yml")
    news.add_argument("--publish", action="store_true", help="Сразу опубликовать (иначе черновик)")
    news.add_argument("--update", action="store_true", help="Обновить существующий материал")
    news.add_argument("--dry-run", action="store_true", help="Ничего не отправлять")
    news.add_argument("--ai", action="store_true", help="Улучшить title/description через LLM")
    news.add_argument("--category", help="Рубрика")
    news.add_argument("--tags", help="Теги через запятую")
    news.add_argument("--json", action="store_true")
    news.set_defaults(func=cmd_news)

    page = sub.add_parser("page", help="Создать страницу из JSON-описания секций")
    page.add_argument("spec", help="JSON-файл страницы")
    page.add_argument("--config", default="agent/config.yml")
    page.add_argument("--publish", action="store_true")
    page.add_argument("--dry-run", action="store_true")
    page.add_argument("--show", action="store_true", help="Показать HTML в dry-run")
    page.set_defaults(func=cmd_page)

    validate = sub.add_parser("validate", help="Проверить JSON-описание страницы")
    validate.add_argument("spec")
    validate.set_defaults(func=cmd_validate)

    html = sub.add_parser("html", help="Показать/заменить/сбросить разметку страницы референса")
    html.add_argument("slug", help="Ярлык страницы, например kodirovanie-ot-alkogolya")
    html.add_argument("--config", default="agent/config.yml")
    html.add_argument("--file", help="Файл с новой разметкой (заменяет содержимое страницы)")
    html.add_argument("--save", help="Куда сохранить текущую разметку")
    html.add_argument("--reset", action="store_true", help="Сбросить правку и вернуть файл темы")
    html.set_defaults(func=cmd_html)

    ping = sub.add_parser("ping", help="Проверить доступ и авторизацию")
    ping.add_argument("--config", default="agent/config.yml")
    ping.set_defaults(func=cmd_ping)

    return parser


def main(argv: list[str] | None = None) -> int:
    parser = build_parser()
    args = parser.parse_args(argv)
    try:
        return args.func(args)
    except SectionError as error:
        _print(f"❌ {error}")
        return EXIT_CONFIG
    except KeyboardInterrupt:
        return 130


if __name__ == "__main__":
    sys.exit(main())
