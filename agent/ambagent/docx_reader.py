"""Чтение .docx и превращение его в список блоков.

Поддерживаются: заголовки, абзацы, списки, цитаты, таблицы, изображения,
полужирный/курсив внутри абзаца. Стили распознаются по имени стиля Word
(Heading 1/2/3, List Bullet, Quote и русские варианты) и по нумерации.
"""

from __future__ import annotations

import re
from dataclasses import dataclass, field
from html import escape
from pathlib import Path

from docx import Document
from docx.table import Table
from docx.text.paragraph import Paragraph

from .blocks import Block

# Word «Heading 1» становится H2 на сайте: H1 — заголовок записи.
HEADING_STYLES = {
    "title": 1,
    "heading 1": 2,
    "heading 2": 3,
    "heading 3": 4,
    "heading 4": 5,
    "заголовок 1": 2,
    "заголовок 2": 3,
    "заголовок 3": 4,
    "заголовок 4": 5,
}
QUOTE_STYLES = {"quote", "intense quote", "цитата", "выделенная цитата"}


@dataclass
class DocxContent:
    """Результат разбора документа."""

    blocks: list[Block] = field(default_factory=list)
    images: list[Path] = field(default_factory=list)
    title: str = ""
    core_properties: dict = field(default_factory=dict)

    @property
    def headings(self) -> list[tuple[int, str]]:
        return [(b.level, b.text) for b in self.blocks if b.kind == "heading"]


def _inline_html(paragraph: Paragraph) -> str:
    """Текст абзаца с сохранением bold/italic и без потери пробелов."""
    parts: list[str] = []
    for run in paragraph.runs:
        text = run.text
        if not text:
            continue
        chunk = escape(text, quote=False)
        if run.bold:
            chunk = f"<strong>{chunk}</strong>"
        if run.italic:
            chunk = f"<em>{chunk}</em>"
        parts.append(chunk)
    result = "".join(parts).strip()
    # «склеиваем» рядом стоящие одинаковые теги
    result = re.sub(r"</strong>(\s*)<strong>", r"\1", result)
    result = re.sub(r"</em>(\s*)<em>", r"\1", result)
    return result


def _is_list(paragraph: Paragraph) -> tuple[bool, bool]:
    """Определить список: (это список, нумерованный)."""
    style = (paragraph.style.name or "").lower()
    if "list" in style or "список" in style:
        ordered = "number" in style or "нумер" in style
        return True, ordered
    ppr = paragraph._p.pPr
    if ppr is not None and ppr.numPr is not None:
        num_id = ppr.numPr.numId.val if ppr.numPr.numId is not None else 0
        return True, num_id not in (0, 1)
    return False, False


def _extract_images(document: Document, workdir: Path) -> dict[str, list[Path]]:
    """Достать изображения из пакета .docx в порядке появления."""
    workdir.mkdir(parents=True, exist_ok=True)
    saved: dict[str, list[Path]] = {}
    index = 0
    for rel in document.part.rels.values():
        if "image" not in rel.reltype:
            continue
        try:
            blob = rel.target_part.blob
        except Exception:  # noqa: BLE001 — битая связь в файле
            continue
        ext = Path(rel.target_ref).suffix or ".png"
        path = workdir / f"image-{index:02d}{ext}"
        path.write_bytes(blob)
        saved.setdefault(Path(rel.target_ref).name, []).append(path)
        index += 1
    return saved


def _paragraph_images(paragraph: Paragraph, saved: dict[str, list[Path]]) -> list[Path]:
    """Изображения, встроенные в конкретный абзац."""
    found: list[Path] = []
    for blip in paragraph._p.findall(
        ".//{http://schemas.openxmlformats.org/drawingml/2006/main}blip"
    ):
        embed = blip.get(
            "{http://schemas.openxmlformats.org/officeDocument/2006/relationships}embed"
        )
        if not embed:
            continue
        try:
            part = paragraph.part.related_parts[embed]
        except Exception:  # noqa: BLE001
            continue
        name = Path(getattr(part, "partname", "")).name
        for path in saved.get(name, []):
            if path not in found:
                found.append(path)
    return found


def _iter_body(document: Document):
    """Параграфы и таблицы в порядке документа."""
    body = document.element.body
    for child in body.iterchildren():
        tag = child.tag.split("}")[-1]
        if tag == "p":
            yield Paragraph(child, document)
        elif tag == "tbl":
            yield Table(child, document)


def read_docx(path: str | Path, images_dir: str | Path | None = None) -> DocxContent:
    """Прочитать .docx и вернуть блоки + изображения."""
    path = Path(path)
    document = Document(str(path))

    workdir = Path(images_dir) if images_dir else path.parent / f".{path.stem}-images"
    saved = _extract_images(document, workdir)

    content = DocxContent()
    content.title = (document.core_properties.title or "").strip()
    content.core_properties = {
        "title": document.core_properties.title or "",
        "author": document.core_properties.author or "",
        "subject": document.core_properties.subject or "",
        "keywords": document.core_properties.keywords or "",
        "comments": document.core_properties.comments or "",
    }

    first_heading_seen = False

    for item in _iter_body(document):
        if isinstance(item, Table):
            rows = []
            for row in item.rows:
                rows.append([cell.text.strip() for cell in row.cells])
            if rows:
                content.blocks.append(Block(kind="table", rows=rows))
            continue

        paragraph = item
        text = _inline_html(paragraph)
        images = _paragraph_images(paragraph, saved)
        for image_path in images:
            content.images.append(image_path)
            content.blocks.append(
                Block(kind="image", src=str(image_path), alt=paragraph.text.strip()[:120])
            )

        if not text.strip():
            continue

        style = (paragraph.style.name or "").lower().strip()

        if style in HEADING_STYLES:
            level = HEADING_STYLES[style]
            if level == 1:
                if not first_heading_seen and not content.title:
                    content.title = paragraph.text.strip()
                    first_heading_seen = True
                    continue
                level = 2
            content.blocks.append(Block(kind="heading", text=text, level=level))
            first_heading_seen = True
            continue

        if style in QUOTE_STYLES:
            content.blocks.append(Block(kind="quote", text=text))
            continue

        is_list, ordered = _is_list(paragraph)
        if is_list:
            content.blocks.append(Block(kind="list", items=[text], ordered=ordered))
            continue

        content.blocks.append(Block(kind="paragraph", text=text))

    if not content.title:
        plain = next(
            (b.text for b in content.blocks if b.kind == "heading"), ""
        ) or next((b.text for b in content.blocks if b.kind == "paragraph"), "")
        content.title = re.sub(r"<[^>]+>", "", plain)[:140] or path.stem

    content.blocks = _merge_lists(content.blocks)
    return content


def _merge_lists(blocks: list[Block]) -> list[Block]:
    """Склеить подряд идущие одинаковые списки."""
    merged: list[Block] = []
    for block in blocks:
        if (
            block.kind == "list"
            and merged
            and merged[-1].kind == "list"
            and merged[-1].ordered == block.ordered
        ):
            merged[-1].items.extend(block.items)
        else:
            merged.append(block)
    return merged
