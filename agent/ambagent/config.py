"""Конфигурация агента: YAML + переменные окружения."""

from __future__ import annotations

import os
from dataclasses import dataclass, field
from pathlib import Path
from typing import Any

import yaml


@dataclass
class SiteConfig:
    """Параметры подключения к WordPress."""

    url: str = "http://localhost:9400"
    user: str = ""
    app_password: str = ""
    timeout: int = 30
    verify_ssl: bool = True
    headers: dict[str, str] = field(default_factory=dict)

    @property
    def api(self) -> str:
        return self.url.rstrip("/") + "/wp-json/wp/v2"

    @property
    def configured(self) -> bool:
        return bool(self.user and self.app_password)


@dataclass
class NewsConfig:
    """Настройки публикации новостей."""

    category: str = "Новости"
    status: str = "draft"
    author_id: int | None = None
    tags: list[str] = field(default_factory=list)
    upload_images: bool = True
    attach_first_image: bool = True


@dataclass
class AIConfig:
    """Необязательный LLM. По умолчанию выключен — 0 токенов."""

    enabled: bool = False
    base_url: str = "https://api.openai.com/v1"
    api_key: str = ""
    model: str = "gpt-4o-mini"
    max_tokens: int = 350
    temperature: float = 0.2


@dataclass
class HealthConfig:
    """Настройки мониторинга."""

    urls: list[str] = field(default_factory=lambda: ["/"])
    ttfb_budget_ms: int = 1500
    page_budget_kb: int = 900
    crawl_limit: int = 40
    check_links: bool = True
    check_assets: bool = True
    expect_noindex: bool = True
    telegram_token: str = ""
    telegram_chat: str = ""
    smtp_host: str = ""
    smtp_port: int = 465
    smtp_user: str = ""
    smtp_password: str = ""
    email_to: str = ""
    reports_dir: str = "agent/reports"


@dataclass
class Config:
    """Корневой конфиг."""

    site: SiteConfig = field(default_factory=SiteConfig)
    news: NewsConfig = field(default_factory=NewsConfig)
    ai: AIConfig = field(default_factory=AIConfig)
    health: HealthConfig = field(default_factory=HealthConfig)


def _apply_env(cfg: Config) -> Config:
    """Переменные окружения важнее файла (удобно для CI)."""
    cfg.site.url = os.getenv("AMB_SITE_URL", cfg.site.url)
    cfg.site.user = os.getenv("AMB_SITE_USER", cfg.site.user)
    cfg.site.app_password = os.getenv("AMB_SITE_APP_PASSWORD", cfg.site.app_password)
    cfg.ai.api_key = os.getenv("AMB_AI_KEY", cfg.ai.api_key)
    if os.getenv("AMB_AI_ENABLED", "").lower() in {"1", "true", "yes"}:
        cfg.ai.enabled = True
    cfg.health.telegram_token = os.getenv("AMB_TELEGRAM_TOKEN", cfg.health.telegram_token)
    cfg.health.telegram_chat = os.getenv("AMB_TELEGRAM_CHAT", cfg.health.telegram_chat)
    cfg.health.reports_dir = os.getenv("AMB_REPORTS_DIR", cfg.health.reports_dir)
    return cfg


def load_config(path: str | Path | None = None) -> Config:
    """Прочитать YAML-конфиг (если есть) и наложить переменные окружения."""
    data: dict[str, Any] = {}
    if path:
        file = Path(path)
        if file.exists():
            data = yaml.safe_load(file.read_text(encoding="utf-8")) or {}

    cfg = Config(
        site=SiteConfig(**{**SiteConfig().__dict__, **(data.get("site") or {})}),
        news=NewsConfig(**{**NewsConfig().__dict__, **(data.get("news") or {})}),
        ai=AIConfig(**{**AIConfig().__dict__, **(data.get("ai") or {})}),
        health=HealthConfig(**{**HealthConfig().__dict__, **(data.get("health") or {})}),
    )
    return _apply_env(cfg)
