"""Необязательный LLM-слой с жёстким лимитом токенов.

Правила экономии:
  * по умолчанию LLM выключен (enabled: false) — публикация новостей идёт без него;
  * один запрос на материал, output ≤ max_tokens (по умолчанию 350);
  * вход обрезается до 4000 символов (≈1000 токенов);
  * при ошибке/таймауте возвращаем None и работаем детерминированно.
"""

from __future__ import annotations

import json
import re

import requests

from .config import AIConfig
from .text import strip_tags, truncate

SYSTEM_PROMPT = (
    "Ты редактор сайта наркологической клиники. Задача: по тексту статьи вернуть "
    "строгий JSON без пояснений: {\"title\": \"...\", \"description\": \"...\", \"excerpt\": \"...\"}. "
    "title — до 70 символов, без кликбейта; description — 140–160 символов для meta description; "
    "excerpt — 160–200 символов. Не добавляй медицинских утверждений, которых нет в тексте. "
    "Пиши по-русски, нейтрально, без обещаний излечения."
)


class LLM:
    """Тонкая обёртка над OpenAI-совместимым API."""

    def __init__(self, config: AIConfig):
        self.config = config
        self.tokens_spent = 0
        self.requests_made = 0

    @property
    def enabled(self) -> bool:
        return bool(self.config.enabled and self.config.api_key)

    def _chat(self, messages: list[dict], max_tokens: int) -> str | None:
        if not self.enabled:
            return None
        try:
            response = requests.post(
                f"{self.config.base_url.rstrip('/')}/chat/completions",
                headers={
                    "Authorization": f"Bearer {self.config.api_key}",
                    "Content-Type": "application/json",
                },
                json={
                    "model": self.config.model,
                    "messages": messages,
                    "max_tokens": min(max_tokens, self.config.max_tokens),
                    "temperature": self.config.temperature,
                },
                timeout=45,
            )
            if response.status_code >= 400:
                return None
            data = response.json()
            self.requests_made += 1
            self.tokens_spent += int(data.get("usage", {}).get("total_tokens", 0))
            return data["choices"][0]["message"]["content"]
        except Exception:  # noqa: BLE001 — агент не должен падать из-за LLM
            return None

    def polish_article(self, text: str, fallback_title: str) -> dict:
        """Улучшить title/description/excerpt. Без LLM — детерминированный фолбэк."""
        plain = strip_tags(text)
        result = {
            "title": fallback_title,
            "description": truncate(plain, 158),
            "excerpt": truncate(plain, 190),
        }

        raw = self._chat(
            [
                {"role": "system", "content": SYSTEM_PROMPT},
                {"role": "user", "content": plain[:4000]},
            ],
            max_tokens=350,
        )
        if not raw:
            return result

        match = re.search(r"\{.*\}", raw, re.S)
        if not match:
            return result
        try:
            parsed = json.loads(match.group(0))
        except json.JSONDecodeError:
            return result

        for key in ("title", "description", "excerpt"):
            value = (parsed.get(key) or "").strip()
            if value:
                result[key] = value
        return result
