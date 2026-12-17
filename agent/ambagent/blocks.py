"""Преобразование структурированного текста в разметку блоков WordPress.

Агент не «пишет» HTML руками и не тратит токены на разметку: он выдаёт
список блоков, а этот модуль собирает валидный Gutenberg-контент.
"""

from __future__ import annotations

import json
from dataclasses import dataclass, field
from html import escape
from typing import Iterable


@dataclass
class Block:
    """Один блок документа."""

    kind: str                 # heading | paragraph | list | quote | table | image | code
    text: str = ""            # текст (может содержать <strong>/<em>)
    level: int = 2            # для heading
    items: list[str] = field(default_factory=list)
    ordered: bool = False
    rows: list[list[str]] = field(default_factory=list)
    header: bool = True
    src: str = ""             # для image
    alt: str = ""
    attachment_id: int | None = None
    html: bool = False        # text уже содержит безопасный HTML


def _clean(text: str, trusted_html: bool = False) -> str:
    """Экранировать текст, сохранив только безопасную инлайн-разметку."""
    if not trusted_html:
        return escape(text, quote=False)

    import re

    allowed = ("strong", "em", "br", "sub", "sup", "a")
    parts = re.split(r"(<[^>]+>)", text)
    out: list[str] = []
    for part in parts:
        if not (part.startswith("<") and part.endswith(">")):
            out.append(escape(part, quote=False))
            continue

        match = re.match(r"</?\s*([a-zA-Z0-9]+)", part)
        name = match.group(1).lower() if match else ""
        closing = part.startswith("</")

        if name not in allowed:
            continue  # неизвестный тег выкидываем, текст остаётся
        if name == "br":
            out.append("<br>")
            continue
        if name == "a" and not closing:
            href_match = re.search(r'href=["\']([^"\']+)["\']', part)
            href = href_match.group(1) if href_match else ""
            if re.match(r"^(https?://|mailto:|tel:|/)", href):
                out.append(f'<a href="{escape(href, quote=True)}">')
            else:
                out.append("<a>")
            continue

        out.append(f"</{name}>" if closing else f"<{name}>")
    return "".join(out)


def heading(text: str, level: int = 2) -> str:
    level = max(2, min(6, level))
    return (
        f'<!-- wp:heading {{"level":{level}}} -->\n'
        f'<h{level} class="wp-block-heading">{_clean(text, True)}</h{level}>\n'
        "<!-- /wp:heading -->"
    )


def paragraph(text: str) -> str:
    return (
        "<!-- wp:paragraph -->\n"
        f"<p>{_clean(text, True)}</p>\n"
        "<!-- /wp:paragraph -->"
    )


def list_block(items: Iterable[str], ordered: bool = False) -> str:
    items = [item for item in items if item and item.strip()]
    if not items:
        return ""
    tag = "ol" if ordered else "ul"
    attrs = ' {"ordered":true}' if ordered else ""
    body = "".join(
        f"<!-- wp:list-item -->\n<li>{_clean(item, True)}</li>\n<!-- /wp:list-item -->"
        for item in items
    )
    return (
        f"<!-- wp:list{attrs} -->\n"
        f'<{tag} class="wp-block-list">{body}</{tag}>\n'
        "<!-- /wp:list -->"
    )


def quote(text: str) -> str:
    return (
        "<!-- wp:quote -->\n"
        '<blockquote class="wp-block-quote">'
        f"<p>{_clean(text, True)}</p>"
        "</blockquote>\n"
        "<!-- /wp:quote -->"
    )


def table(rows: list[list[str]], header: bool = True) -> str:
    if not rows:
        return ""
    body_rows = rows[1:] if header else rows
    head_html = ""
    if header and rows:
        cells = "".join(f"<th>{_clean(cell, True)}</th>" for cell in rows[0])
        head_html = f"<thead><tr>{cells}</tr></thead>"
    rows_html = "".join(
        "<tr>" + "".join(f"<td>{_clean(cell, True)}</td>" for cell in row) + "</tr>"
        for row in body_rows
    )
    return (
        "<!-- wp:table -->\n"
        '<figure class="wp-block-table"><table>'
        f"{head_html}<tbody>{rows_html}</tbody>"
        "</table></figure>\n"
        "<!-- /wp:table -->"
    )


def image(src: str, alt: str = "", attachment_id: int | None = None) -> str:
    if not src:
        return ""
    attrs = {"sizeSlug": "large"}
    if attachment_id:
        attrs["id"] = attachment_id
    fig = (
        f'<figure class="wp-block-image size-large">'
        f'<img src="{escape(src, quote=True)}" alt="{escape(alt, quote=True)}"'
        + (f' class="wp-image-{attachment_id}"' if attachment_id else "")
        + "/></figure>"
    )
    return f"<!-- wp:image {json.dumps(attrs)} -->\n{fig}\n<!-- /wp:image -->"


def render(blocks: Iterable[Block]) -> str:
    """Собрать блоки в контент записи."""
    out: list[str] = []
    pending_list: list[str] = []
    pending_ordered = False

    def flush_list() -> None:
        nonlocal pending_list
        if pending_list:
            out.append(list_block(pending_list, pending_ordered))
            pending_list = []

    for block in blocks:
        if block.kind != "list":
            flush_list()
        if block.kind == "heading":
            out.append(heading(block.text, block.level))
        elif block.kind == "paragraph":
            if block.text.strip():
                out.append(paragraph(block.text))
        elif block.kind == "list":
            if pending_list and pending_ordered != block.ordered:
                flush_list()
            pending_ordered = block.ordered
            pending_list.extend(block.items)
        elif block.kind == "quote":
            out.append(quote(block.text))
        elif block.kind == "table":
            out.append(table(block.rows, block.header))
        elif block.kind == "image":
            out.append(image(block.src, block.alt, block.attachment_id))
        elif block.kind == "html" and block.text:
            out.append(f"<!-- wp:html -->\n{block.text}\n<!-- /wp:html -->")
    flush_list()

    return "\n\n".join(part for part in out if part)


def toc(blocks: Iterable[Block]) -> list[tuple[int, str]]:
    """Заголовки документа для проверок и содержания."""
    return [(block.level, block.text) for block in blocks if block.kind == "heading"]
