"""Работа с текстом: транслитерация, слаги, обрезка, экранирование."""

from __future__ import annotations

import re
import unicodedata
from html import unescape

TRANSLIT = {
    "а": "a", "б": "b", "в": "v", "г": "g", "д": "d", "е": "e", "ё": "e",
    "ж": "zh", "з": "z", "и": "i", "й": "y", "к": "k", "л": "l", "м": "m",
    "н": "n", "о": "o", "п": "p", "р": "r", "с": "s", "т": "t", "у": "u",
    "ф": "f", "х": "h", "ц": "c", "ч": "ch", "ш": "sh", "щ": "sch", "ъ": "",
    "ы": "y", "ь": "", "э": "e", "ю": "yu", "я": "ya",
}


def translit(value: str) -> str:
    """Транслитерация кириллицы в латиницу."""
    out = []
    for char in value.lower():
        if char in TRANSLIT:
            out.append(TRANSLIT[char])
        else:
            out.append(char)
    return "".join(out)


def slugify(value: str, max_length: int = 80) -> str:
    """Слаг для URL: латиница, цифры, дефисы."""
    value = translit(value)
    value = unicodedata.normalize("NFKD", value)
    value = value.encode("ascii", "ignore").decode("ascii")
    value = re.sub(r"[^a-zA-Z0-9]+", "-", value).strip("-").lower()
    value = re.sub(r"-{2,}", "-", value)
    return value[:max_length].strip("-") or "material"


def strip_tags(value: str) -> str:
    """Убрать HTML-теги и лишние пробелы."""
    value = re.sub(r"<[^>]+>", " ", value or "")
    value = unescape(value)
    return re.sub(r"\s+", " ", value).strip()


def truncate(value: str, length: int = 160, suffix: str = "…") -> str:
    """Обрезать по границе слова."""
    value = strip_tags(value)
    if len(value) <= length:
        return value
    cut = value[:length].rsplit(" ", 1)[0].rstrip(",.;:—-")
    return cut + suffix


def reading_time(html: str, wpm: int = 180) -> int:
    """Примерное время чтения в минутах."""
    words = len(re.findall(r"\w+", strip_tags(html)))
    return max(1, round(words / wpm))
