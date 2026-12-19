"""Клиент WordPress REST API (Application Passwords)."""

from __future__ import annotations

import mimetypes
import time
from pathlib import Path
from typing import Any

import requests

from .config import SiteConfig


class WPError(RuntimeError):
    """Ошибка REST API WordPress."""

    def __init__(self, message: str, status: int | None = None, body: Any = None):
        super().__init__(message)
        self.status = status
        self.body = body


class WPClient:
    """Минимальный клиент: то, что нужно агенту, и ничего лишнего."""

    def __init__(self, config: SiteConfig):
        self.config = config
        self.session = requests.Session()
        if self.config.headers:
            # например Host при проверке стенда через локальный порт
            self.session.headers.update(self.config.headers)
        self.session.auth = (config.user, config.app_password)
        self.session.headers.update(
            {
                "User-Agent": "ambagent/1.0 (+https://ambulatoriamed.ru)",
                "Accept": "application/json",
            }
        )
        self.session.verify = config.verify_ssl

    # ------------------------------------------------------------------ core
    def request(
        self,
        method: str,
        path: str,
        *,
        retries: int = 2,
        **kwargs: Any,
    ) -> requests.Response:
        url = path if path.startswith("http") else f"{self.config.api}{path}"
        last_error: Exception | None = None
        for attempt in range(retries + 1):
            try:
                response = self.session.request(
                    method, url, timeout=self.config.timeout, **kwargs
                )
            except requests.RequestException as error:
                last_error = error
                time.sleep(1 + attempt)
                continue

            if response.status_code >= 500 and attempt < retries:
                time.sleep(1 + attempt)
                continue

            if response.status_code >= 400:
                try:
                    body = response.json()
                except ValueError:
                    body = response.text[:500]
                message = (
                    body.get("message") if isinstance(body, dict) else str(body)
                ) or response.reason
                raise WPError(f"{method} {path}: {message}", response.status_code, body)

            return response

        raise WPError(f"Сеть недоступна: {last_error}")

    def json(self, method: str, path: str, **kwargs: Any) -> Any:
        return self.request(method, path, **kwargs).json()

    # ---------------------------------------------------------------- checks
    def check_auth(self) -> dict:
        """Проверка логина: возвращает данные пользователя."""
        return self.json("GET", "/users/me?context=edit")

    def health(self) -> dict:
        """Расширенный статус из mu-plugin amb-agent-api."""
        url = self.config.url.rstrip("/") + "/wp-json/amb/v1/health"
        return self.json("GET", url)

    # ----------------------------------------------------------------- posts
    def find_by_slug(self, slug: str, post_type: str = "posts") -> dict | None:
        items = self.json("GET", f"/{post_type}?slug={slug}&status=any&per_page=1")
        return items[0] if items else None

    def create_post(self, payload: dict) -> dict:
        return self.json("POST", "/posts", json=payload)

    def update_post(self, post_id: int, payload: dict) -> dict:
        return self.json("POST", f"/posts/{post_id}", json=payload)

    def create_page(self, payload: dict) -> dict:
        return self.json("POST", "/pages", json=payload)

    def update_page(self, page_id: int, payload: dict) -> dict:
        return self.json("POST", f"/pages/{page_id}", json=payload)

    def find_page(self, slug: str) -> dict | None:
        items = self.json("GET", f"/pages?slug={slug}&status=any&per_page=1")
        return items[0] if items else None

    def page_edit(self, page_id: int) -> dict:
        """Страница с мета-полями (context=edit, нужны права на правку)."""
        return self.json("GET", f"/pages/{page_id}?context=edit")

    def set_page_meta(self, page_id: int, key: str, value: str) -> dict:
        return self.json("POST", f"/pages/{page_id}", json={"meta": {key: value}})

    # ------------------------------------------------------------------ terms
    def ensure_term(self, taxonomy: str, name: str) -> int:
        from .text import slugify

        slug = slugify(name)
        found = self.json("GET", f"/{taxonomy}?slug={slug}&per_page=1")
        if found:
            return int(found[0]["id"])
        created = self.json("POST", f"/{taxonomy}", json={"name": name, "slug": slug})
        return int(created["id"])

    # ----------------------------------------------------------------- media
    def upload_media(self, path: str | Path, alt: str = "") -> dict:
        path = Path(path)
        mime = mimetypes.guess_type(path.name)[0] or "application/octet-stream"
        with path.open("rb") as handle:
            response = self.request(
                "POST",
                "/media",
                data=handle.read(),
                headers={
                    "Content-Disposition": f'attachment; filename="{path.name}"',
                    "Content-Type": mime,
                },
            )
        media = response.json()
        if alt:
            try:
                self.session.post(
                    f"{self.config.api}/media/{media['id']}",
                    json={"alt_text": alt},
                    timeout=self.config.timeout,
                )
            except Exception:  # noqa: BLE001 — alt_text не критичен
                pass
        return media
