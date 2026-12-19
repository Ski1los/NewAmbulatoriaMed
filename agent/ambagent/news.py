"""Публикация новостей из .docx в WordPress."""

from __future__ import annotations

import shutil
import tempfile
from dataclasses import dataclass, field
from pathlib import Path

from . import blocks as blocks_mod
from .config import Config
from .docx_reader import read_docx
from .llm import LLM
from .text import reading_time, slugify, strip_tags, truncate
from .wp import WPClient


@dataclass
class NewsResult:
    """Итог обработки одного файла."""

    file: str
    title: str = ""
    slug: str = ""
    action: str = "skipped"          # created | updated | skipped | error | planned
    post_id: int | None = None
    link: str = ""
    status: str = ""
    images: int = 0
    warnings: list[str] = field(default_factory=list)
    description: str = ""

    def as_dict(self) -> dict:
        return {
            "file": self.file,
            "title": self.title,
            "slug": self.slug,
            "action": self.action,
            "post_id": self.post_id,
            "link": self.link,
            "status": self.status,
            "images": self.images,
            "warnings": self.warnings,
            "description": self.description,
        }


def _prepare_images(
    content,
    client: WPClient | None,
    slug: str,
    upload: bool,
    alt_prefix: str,
) -> dict[str, tuple[str, int | None]]:
    """Загрузить изображения и вернуть карту путь → (url, id)."""
    mapping: dict[str, tuple[str, int | None]] = {}
    if not upload or client is None:
        return mapping

    for index, image_path in enumerate(content.images):
        path = Path(image_path)
        if not path.exists():
            continue
        # понятное имя файла в медиатеке
        target = path.with_name(f"{slug}-{index + 1}{path.suffix}")
        try:
            shutil.copyfile(path, target)
            media = client.upload_media(target, alt=alt_prefix)
        except Exception:  # noqa: BLE001 — картинка не должна блокировать публикацию
            continue
        mapping[str(path)] = (media.get("source_url", ""), media.get("id"))
    return mapping


def publish_docx(
    path: str | Path,
    config: Config,
    client: WPClient | None,
    *,
    publish: bool = False,
    update: bool = False,
    dry_run: bool = False,
    use_ai: bool = False,
    category: str | None = None,
    tags: list[str] | None = None,
) -> NewsResult:
    """Обработать один .docx: загрузить картинки, собрать блоки, создать запись."""
    path = Path(path)
    result = NewsResult(file=str(path))

    if not path.exists():
        result.action = "error"
        result.warnings.append("Файл не найден")
        return result

    with tempfile.TemporaryDirectory(prefix="amb-docx-") as tmp:
        content = read_docx(path, images_dir=Path(tmp) / "images")
        title = (content.title or path.stem).strip()
        slug = slugify(title)
        status = "publish" if publish else config.news.status

        result.title = title
        result.slug = slug
        result.status = status

        # существующая запись?
        existing = None
        if client is not None and client.config.configured:
            existing = client.find_by_slug(slug)

        if existing and not update:
            result.action = "skipped"
            result.post_id = int(existing["id"])
            result.link = existing.get("link", "")
            result.warnings.append("Материал с таким слагом уже есть (используйте --update)")
            return result

        if not content.blocks:
            result.action = "error"
            result.warnings.append("В документе нет текста")
            return result

        # картинки
        uploaded: dict[str, tuple[str, int | None]] = {}
        if not dry_run:
            uploaded = _prepare_images(
                content,
                client,
                slug,
                config.news.upload_images,
                alt_prefix=title,
            )
            for block in content.blocks:
                if block.kind == "image" and block.src in uploaded:
                    block.src, block.attachment_id = uploaded[block.src]
            result.images = len(uploaded)

        content_html = blocks_mod.render(content.blocks)
        plain = strip_tags(content_html)

        # лид — первый содержательный абзац: из него делаем description и анонс
        lead = next(
            (
                strip_tags(block.text)
                for block in content.blocks
                if block.kind == "paragraph" and len(strip_tags(block.text)) >= 80
            ),
            "",
        )
        seo_source = lead or plain

        # SEO-описание и анонс
        ai = LLM(config.ai) if use_ai else None
        polished = ai.polish_article(seo_source, title) if ai else {
            "title": title,
            "description": truncate(seo_source, 158),
            "excerpt": truncate(seo_source, 190),
        }
        result.description = polished["description"]

        featured_id = None
        if config.news.attach_first_image:
            for block in content.blocks:
                if block.kind == "image" and block.attachment_id:
                    featured_id = int(block.attachment_id)
                    break

        payload: dict = {
            "title": polished["title"] or title,
            "slug": slug,
            "content": content_html,
            "excerpt": polished["excerpt"],
            "status": status,
            "meta": {"amb_meta_description": polished["description"]},
        }
        if featured_id:
            payload["featured_media"] = featured_id

        category_name = category or config.news.category
        tag_names = tags if tags is not None else config.news.tags

        if client is not None and client.config.configured and not dry_run:
            try:
                payload["categories"] = [client.ensure_term("categories", category_name)]
                if tag_names:
                    payload["tags"] = [
                        client.ensure_term("tags", tag) for tag in tag_names
                    ]
                if existing:
                    post = client.update_post(int(existing["id"]), payload)
                    result.action = "updated"
                else:
                    post = client.create_post(payload)
                    result.action = "created"
                result.post_id = int(post["id"])
                result.link = post.get("link", "")
            except Exception as error:  # noqa: BLE001
                result.action = "error"
                result.warnings.append(str(error))
        else:
            result.action = "planned"
            result.warnings.append("dry-run: изменения не отправлены")

        # гигиена документа
        headings = content.headings
        if len(headings) < 2:
            result.warnings.append("Мало подзаголовков (рекомендуется ≥2 H2 для структуры)")
        if len(plain) < 600:
            result.warnings.append("Короткий текст (<600 символов) — проверьте полноту")
        if any(level == 1 for level, _ in headings):
            result.warnings.append("В документе есть H1 — на сайте H1 задаёт заголовок записи")
        result.warnings.append(f"Время чтения: ~{reading_time(content_html)} мин")

    return result
