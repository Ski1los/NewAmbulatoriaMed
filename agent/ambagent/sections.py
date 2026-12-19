"""Сборка страниц из JSON-описания секций.

ИИ (или человек) описывает страницу коротким JSON — агент превращает его
в готовую вёрстку темы. Так модель не тратит токены на HTML и не может
«сломать» вёрстку незнакомыми классами.

Пример (tools/example-page.json):
{
  "slug": "gipnoz-ot-alkogolizma",
  "title": "Гипноз от алкоголизма",
  "template": "templates/service.php",
  "description": "…",
  "sections": [
    {"type": "hero", "h1": "…", "price": "от 7 500 ₽", "bullets": ["…"]},
    {"type": "prose", "html": "<h2>…</h2><p>…</p>"},
    {"type": "programs", "group": "Кодирование"},
    {"type": "faq", "items": [{"q": "…", "a": "…"}]}
  ]
}
"""

from __future__ import annotations

from html import escape
from typing import Any, Iterable

PHONE_TOKEN = "{{PHONE_HREF}}"
HOME_TOKEN = "{{HOME}}"
THEME_TOKEN = "{{THEME_URI}}"

TEMPLATES = {
    "service": "templates/service.php",
    "landing": "templates/landing.php",
    "default": "",
}


def _wrap(html: str, section_class: str = "amb-section", anchor: str = "") -> str:
    anchor_attr = f' id="{escape(anchor)}"' if anchor else ""
    return (
        "<!-- wp:html -->\n"
        f'<section class="{section_class}"{anchor_attr}>\n  <div class="amb-container">\n'
        f"{html}\n"
        "  </div>\n</section>\n"
        "<!-- /wp:html -->"
    )


def _head(data: dict, default_title: str = "") -> str:
    eyebrow = data.get("eyebrow", "")
    title = data.get("title", default_title)
    lead = data.get("lead", "")
    parts = ['<div class="amb-section-head">']
    if eyebrow:
        parts.append(f'<span class="amb-eyebrow">{escape(eyebrow)}</span>')
    if title:
        parts.append(f"<h2>{escape(title)}</h2>")
    if lead:
        parts.append(f'<p class="amb-lead">{escape(lead)}</p>')
    parts.append("</div>")
    return "\n".join(parts)


def _cta_button(label: str, cls: str = "btn btn--accent") -> str:
    return (
        f'<a class="{cls}" href="{PHONE_TOKEN}" data-amb-goal="call">{escape(label)}</a>'
    )


def section_hero(data: dict) -> str:
    bullets = "".join(f"<li>{escape(item)}</li>" for item in data.get("bullets", []))
    image = data.get("image", "")
    image_html = ""
    if image:
        image_src = image if image.startswith("http") else f"{THEME_TOKEN}/assets/img/{image}"
        image_html = (
            f'<div class="hero__media">'
            f'<img src="{escape(image_src)}" alt="{escape(data.get("image_alt", ""))}" '
            f'width="900" height="760" fetchpriority="high"></div>'
        )
    price = data.get("price", "")
    price_html = f'<div class="hero__price"><b>{escape(price)}</b> {escape(data.get("price_note", ""))}</div>' if price else ""

    html = f"""
<div class="hero__grid">
  <div class="hero__content">
    <span class="amb-eyebrow">{escape(data.get("eyebrow", ""))}</span>
    <h1>{escape(data.get("h1", ""))}</h1>
    {price_html}
    <ul class="hero__benefits">{bullets}</ul>
    <div class="hero__actions">
      {_cta_button(data.get("cta", "Вызвать врача"), "btn btn--accent btn--lg")}
      <a class="btn btn--ghost btn--lg" href="{HOME_TOKEN}ceny/">Цены</a>
    </div>
  </div>
  {image_html}
</div>"""
    return (
        "<!-- wp:html -->\n"
        f'<section class="hero">\n  <div class="amb-container">{html}\n  </div>\n</section>\n'
        "<!-- /wp:html -->"
    )


def section_prose(data: dict) -> str:
    html = data.get("html", "")
    return (
        "<!-- wp:html -->\n"
        '<section class="amb-section">\n  <div class="amb-container amb-container--narrow">\n'
        f'    <div class="prose">{html}</div>\n'
        "  </div>\n</section>\n"
        "<!-- /wp:html -->"
    )


def section_stats(data: dict) -> str:
    items = "".join(
        f'<div class="stat-strip__item"><b>{escape(i.get("value", ""))}</b>'
        f'<span>{escape(i.get("label", ""))}</span></div>'
        for i in data.get("items", [])
    )
    return _wrap(f'<div class="stat-strip">{items}</div>', "amb-section amb-section--tight")


def section_advantages(data: dict) -> str:
    icons = ["shield", "stethoscope", "clock", "drop", "users", "star"]
    cards = []
    for index, item in enumerate(data.get("items", [])):
        icon = icons[index % len(icons)]
        cards.append(
            f'<div class="adv"><span class="adv__icon">'
            f'<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
            f'stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            f'<circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg></span>'
            f'<div><h3>{escape(item.get("title", ""))}</h3>'
            f'<p>{escape(item.get("text", ""))}</p></div></div>'
        )
    html = _head(data, "Наши преимущества") + (
        f'\n<div class="amb-grid amb-grid--3">{"".join(cards)}</div>' if cards else ""
    )
    return _wrap(html, "amb-section amb-section--soft")


def section_services(data: dict) -> str:
    cards = []
    for item in data.get("items", []):
        cards.append(
            f'<a class="card svc-card" href="{HOME_TOKEN}{escape(item.get("slug", ""))}/">'
            f'<h3>{escape(item.get("title", ""))}</h3>'
            f'<p>{escape(item.get("text", ""))}</p>'
            f'<span class="svc-card__price">{escape(item.get("price", ""))} →</span></a>'
        )
    html = _head(data, "Услуги") + f'\n<div class="amb-grid amb-grid--3">{"".join(cards)}</div>'
    return _wrap(html)


def section_calc(data: dict) -> str:
    base = data.get("base", 2200)
    shortcode = (
        f'[amb_calc base="{escape(str(base))}" '
        f'title="{escape(data.get("title", "Результат за 1 минуту"))}" '
        f'intro="{escape(data.get("intro", "Рассчитайте стоимость за минуту."))}"]'
    )
    html = _head(data, "Калькулятор стоимости") + f"\n{shortcode}"
    return _wrap(html, "amb-section amb-section--mint")


def section_programs(data: dict) -> str:
    attrs = [f'limit="{int(data.get("limit", 3))}"']
    if data.get("group"):
        attrs.append(f'group="{escape(data["group"])}"')
    shortcode = f"[amb_programs {' '.join(attrs)}]"
    html = _head(data, "Программы и цены") + f"\n{shortcode}"
    return _wrap(html)


def section_price_table(data: dict) -> str:
    attrs = []
    if data.get("group"):
        attrs.append(f'group="{escape(data["group"])}"')
    if data.get("title"):
        attrs.append(f'title="{escape(data["title"])}"')
    shortcode = f"[amb_price_table {' '.join(attrs)}]"
    html = _head(data, "Цены на услуги") + f"\n{shortcode}"
    return _wrap(html, "amb-section amb-section--soft")


def section_faq(data: dict) -> str:
    items = []
    for item in data.get("items", []):
        items.append(
            '<details class="faq__item">'
            f'<summary>{escape(item.get("q", ""))}</summary>'
            f'<div class="faq__answer"><p>{escape(item.get("a", ""))}</p></div>'
            "</details>"
        )
    html = _head(data, "Частые вопросы") + f'\n<div class="faq">{"".join(items)}</div>'
    return _wrap(html)


def section_steps(data: dict) -> str:
    steps = "".join(
        f'<div class="step"><h3>{escape(item.get("title", ""))}</h3>'
        f'<p>{escape(item.get("text", ""))}</p></div>'
        for item in data.get("items", [])
    )
    html = _head(data, "Как это работает") + f'\n<div class="steps">{steps}</div>'
    return _wrap(html)


def section_facts(data: dict) -> str:
    facts = "".join(
        f'<div class="fact"><strong>{escape(item.get("title", ""))}</strong>'
        f'<p>{escape(item.get("text", ""))}</p>'
        f'<cite>{escape(item.get("source", ""))}</cite></div>'
        for item in data.get("items", [])
    )
    html = _head(data, "Факты, подтверждённые исследованиями") + (
        f'\n<div class="amb-grid amb-grid--3">{facts}</div>'
    )
    return _wrap(html, "amb-section amb-section--soft")


def section_doctors(data: dict) -> str:
    html = _head(data, "Врачи клиники") + (
        f'\n[amb_doctors limit="{int(data.get("limit", 3))}"]'
    )
    return _wrap(html, "amb-section amb-section--mint")


def section_reviews(data: dict) -> str:
    html = _head(data, "Отзывы пациентов") + (
        f'\n[amb_reviews limit="{int(data.get("limit", 3))}"]'
    )
    return _wrap(html)


def section_news(data: dict) -> str:
    html = _head(data, "Новости и статьи") + (
        f'\n[amb_news limit="{int(data.get("limit", 3))}"]'
    )
    return _wrap(html, "amb-section amb-section--soft")


def section_mkb(data: dict) -> str:
    html = (
        '<div class="mkb">'
        f'<div class="mkb__code">{escape(data.get("code", "F10.3"))}</div>'
        f'<div><h3>{escape(data.get("title", ""))}</h3>'
        f'<p>{escape(data.get("text", ""))}</p></div></div>'
    )
    return _wrap(html, "amb-section amb-section--soft", anchor=data.get("anchor", "sec-mkb"))


def section_literature(data: dict) -> str:
    items = "".join(f"<li>{escape(item)}</li>" for item in data.get("items", []))
    html = _head(data, "Список литературы") + f'\n<ol class="lit">{items}</ol>'
    return _wrap(html, "amb-section", anchor="sec-lit")


def section_certs(data: dict) -> str:
    docs = data.get("items") or [
        {"file": "license-1.svg", "caption": "Лицензия"},
        {"file": "license-2.svg", "caption": "Приложение к лицензии"},
        {"file": "diploma-1.svg", "caption": "Диплом врача"},
        {"file": "cert-1.svg", "caption": "Сертификат специалиста"},
    ]
    cards = "".join(
        f'<button class="cert" type="button" data-lightbox="{THEME_TOKEN}/assets/img/{escape(d.get("file", ""))}" '
        f'data-caption="{escape(d.get("caption", ""))}">'
        f'<img src="{THEME_TOKEN}/assets/img/{escape(d.get("file", ""))}" alt="{escape(d.get("caption", ""))}" '
        f'width="300" height="400" loading="lazy"><span>{escape(d.get("caption", ""))}</span></button>'
        for d in docs
    )
    html = _head(data, "Лицензии и сертификаты") + f'\n<div class="certs">{cards}</div>'
    return _wrap(html, "amb-section amb-section--soft")


def section_contacts(data: dict) -> str:
    html = _head(data, "Контакты") + (
        '\n<div class="contact-grid"><div>[amb_contacts]</div>'
        '<div class="map-card"><div><div class="map-card__pin"><span>+</span></div>'
        "<b>Омск, ул. Взлётная, 3</b><p>Приём по записи, выезд врача — круглосуточно</p>"
        '<a class="btn btn--ghost btn--sm" href="https://yandex.ru/maps/?text=Омск, улица Взлётная, 3" '
        'target="_blank" rel="noopener">Открыть в Яндекс Картах →</a></div></div></div>'
    )
    return _wrap(html, "amb-section amb-section--soft")


def section_cta(data: dict) -> str:
    title = escape(data.get("title", "Нужна помощь сейчас?"))
    text = escape(data.get("text", "Позвоните — врач ответит круглосуточно."))
    return _wrap(
        f'[amb_cta title="{title}" text="{text}"]',
        "amb-section",
    )


def section_note(data: dict) -> str:
    text = escape(data.get("text", ""))
    tone = " amb-note--warn" if data.get("tone") == "warn" else ""
    return _wrap(f'<div class="amb-note{tone}"><p style="margin:0">{text}</p></div>', "amb-section amb-section--tight")


RENDERERS = {
    "hero": section_hero,
    "prose": section_prose,
    "stats": section_stats,
    "advantages": section_advantages,
    "services": section_services,
    "calc": section_calc,
    "programs": section_programs,
    "price_table": section_price_table,
    "faq": section_faq,
    "steps": section_steps,
    "facts": section_facts,
    "doctors": section_doctors,
    "reviews": section_reviews,
    "news": section_news,
    "mkb": section_mkb,
    "literature": section_literature,
    "certs": section_certs,
    "contacts": section_contacts,
    "cta": section_cta,
    "note": section_note,
}


class SectionError(ValueError):
    """Неизвестная или некорректная секция."""


def validate(spec: dict) -> list[str]:
    """Проверить спецификацию до публикации."""
    problems: list[str] = []

    if not spec.get("title"):
        problems.append("Не задан title страницы")
    if not spec.get("slug"):
        problems.append("Не задан slug")
    sections = spec.get("sections") or []
    if not sections:
        problems.append("Нет секций")
    if "hero" not in [s.get("type") for s in sections]:
        problems.append("Нет секции hero (главный экран) — рекомендуется первой")

    for index, section in enumerate(sections):
        kind = section.get("type")
        if kind not in RENDERERS:
            problems.append(f"Секция #{index + 1}: неизвестный тип «{kind}»")
            continue
        if kind == "hero" and not section.get("h1"):
            problems.append("hero: не задан h1")
        if kind == "faq" and not section.get("items"):
            problems.append("faq: пустой список вопросов")
        if kind == "prose" and not section.get("html"):
            problems.append("prose: пустой html")

    return problems


def build_page(spec: dict) -> str:
    """Собрать контент страницы из секций."""
    problems = validate(spec)
    if problems:
        raise SectionError("; ".join(problems))

    html_parts: list[str] = []
    for section in spec["sections"]:
        renderer = RENDERERS[section["type"]]
        html_parts.append(renderer(section))

    return "\n\n".join(html_parts)


def template_path(spec: dict) -> str:
    """Путь шаблона WordPress для страницы."""
    template = spec.get("template", "service")
    if template in TEMPLATES:
        return TEMPLATES[template]
    return template if template.startswith("templates/") else ""
