"""Сохранение отчётов и уведомления (Telegram, e-mail)."""

from __future__ import annotations

import json
import smtplib
from datetime import datetime
from email.message import EmailMessage
from pathlib import Path

import requests

from .config import HealthConfig
from .health import HealthReport, format_report


def save_report(report: HealthReport, config: HealthConfig) -> Path:
    """Сложить JSON-отчёт в папку (история проверок)."""
    directory = Path(config.reports_dir)
    directory.mkdir(parents=True, exist_ok=True)
    stamp = datetime.now().strftime("%Y%m%d-%H%M")
    path = directory / f"health-{stamp}.json"
    path.write_text(
        json.dumps(report.as_dict(), ensure_ascii=False, indent=2),
        encoding="utf-8",
    )

    # последние 50 отчётов — остальное чистим, чтобы не рос репозиторий
    reports = sorted(directory.glob("health-*.json"))
    for old in reports[:-50]:
        old.unlink(missing_ok=True)

    return path


def send_telegram(token: str, chat_id: str, text: str) -> bool:
    """Отправить сообщение в Telegram. Возвращает успех."""
    if not token or not chat_id:
        return False
    try:
        response = requests.post(
            f"https://api.telegram.org/bot{token}/sendMessage",
            json={
                "chat_id": chat_id,
                "text": text[:4000],
                "parse_mode": "HTML",
                "disable_web_page_preview": True,
            },
            timeout=15,
        )
        return response.status_code == 200
    except requests.RequestException:
        return False


def send_email(config: HealthConfig, subject: str, body: str) -> bool:
    """Отправить письмо через SMTP (SSL)."""
    if not (config.smtp_host and config.email_to):
        return False
    message = EmailMessage()
    message["From"] = config.smtp_user or f"ambagent@{config.smtp_host}"
    message["To"] = config.email_to
    message["Subject"] = subject
    message.set_content(body)
    try:
        with smtplib.SMTP_SSL(config.smtp_host, config.smtp_port, timeout=20) as smtp:
            if config.smtp_user:
                smtp.login(config.smtp_user, config.smtp_password)
            smtp.send_message(message)
        return True
    except Exception:  # noqa: BLE001
        return False


def notify(report: HealthReport, config: HealthConfig, always: bool = False) -> dict:
    """Разослать уведомление, если есть проблемы (или always=True)."""
    if report.ok and not always:
        return {"telegram": False, "email": False, "reason": "всё в порядке"}

    text = format_report(report, verbose=False)
    result = {
        "telegram": send_telegram(config.telegram_token, config.telegram_chat, text),
        "email": send_email(
            config,
            subject=f"[Амбулатория] {'OK' if report.ok else 'Проблемы'} на сайте",
            body=text,
        ),
    }
    return result
