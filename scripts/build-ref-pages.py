#!/usr/bin/env python3
"""Собирает страницы услуг в дизайне референса (ambulatoriamed.ru/new/vyvod-iz-zapoya).

Источник разметки — content/ref/vyvod-iz-zapoya.html: он разбирается на секции,
а затем для каждой страницы секции либо берутся как есть (с точечными правками
текста), либо заменяются на тематические блоки, собранные из тех же классов.

Запуск:  python scripts/build-ref-pages.py
Результат: content/ref/<slug>.html + content/ref/index.json
"""

from __future__ import annotations

import json
import re
from pathlib import Path

from bs4 import BeautifulSoup, NavigableString

THEME = Path(__file__).resolve().parent.parent / "wordpress/wp-content/themes/ambulatoria-med"
REF = THEME / "content/ref"
SRC = REF / "vyvod-iz-zapoya.html"
IMG = "/wp-content/themes/ambulatoria-med/assets/ref"


# --------------------------------------------------------------------------- #
# Разбор источника на секции
# --------------------------------------------------------------------------- #
def split_source() -> tuple[str, list[str], str]:
    html = SRC.read_text(encoding="utf-8")
    starts = [m.start() for m in re.finditer(r'<section[^>]*class="', html)]
    prefix = html[: starts[0]]
    sections = []
    for i, start in enumerate(starts):
        end = starts[i + 1] if i + 1 < len(starts) else len(html)
        chunk = html[start:end]
        if i + 1 == len(starts):
            # хвост (</article></main></div> + скрипты) возвращаем отдельно
            cut = chunk.rfind("</section>") + len("</section>")
            return prefix, sections + [chunk[:cut]], chunk[cut:]
        sections.append(chunk)
    return prefix, sections, ""


PREFIX, SECTIONS, SUFFIX = split_source()
APPLIED: set[str] = set()

# индексы секций исходника
SEC = {
    "intro": 0,
    "calc": 1,
    "toc": 2,
    "license": 3,
    "license2": 4,
    "trust": 5,
    "consult": 6,
    "price": 7,
    "table": 8,
    "faq": 9,
    "advantages": 10,
    "visit": 11,
    "text": 12,
    "ending": 13,
    "facts": 14,
    "blog": 15,
    "searchmore": 16,
    "doctors": 17,
    "reviews": 18,
    "details": 19,
    "attention": 20,
    "redform": 21,
    "refs": 22,
}


def num(node):
    """Разряды в числах: 1200 -> 1 200."""
    return f"{node:,}".replace(",", " ")


# --------------------------------------------------------------------------- #
# Шаблоны блоков
# --------------------------------------------------------------------------- #
def t_intro(p: dict) -> str:
    bullets = "\n".join(
        f"""                  <li>
            <span class="intro__adv">{b}</span>
            
          </li>"""
        for b in p["bullets"]
    )
    return f"""<section class="intro intro_service">
  <picture>
    
    <img decoding="async" src="{p['hero']}" alt="{p['hero_alt']}" fetchpriority="high" style="object-position: 50% 100%;">
  </picture>
  <div class="content">
    <nav class="intro__breadcrambs" style="margin-top: 25px;" aria-label="Breadcrumb">
      <ul itemscope itemtype="https://schema.org/BreadcrumbList">

        <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
          <a href="/" itemprop="item">
            <span itemprop="name">Клиника Амбулатория здоровья в Омске</span>
          </a>
          <meta itemprop="position" content="1" />
        </li>

        <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
          <a href="{p['crumb_href']}" itemprop="item">
            <span itemprop="name">{p['crumb_parent']}</span>
          </a>
          <meta itemprop="position" content="2" />
        </li>

        <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
          <span itemprop="name">{p['title_short']}</span>
          <link itemprop="item" href="/{p['slug']}/" />
          <meta itemprop="position" content="3" />
        </li>

      </ul>
    </nav>

    
    <h1 class="intro__title intro__title_service">
      {p['h1']}
    </h1>
          <ul class="intro__pluses intro__pluses_service">
{bullets}
              </ul>
        <div class="intro__bottom-btns">
      <button class="button button_green button_large popup-btn" data-path="popup-intro"
        data-title="Получить консультацию" data-popuptype="consultation">
        Бесплатная консультация      </button>
      <button class="button button_red button_large popup-btn" data-path="popup-intro"
        data-title="{p.get('cta', 'Вызвать врача/специалиста')}" data-popuptype="call_doctor">
        {p.get('cta_label', 'Вызвать врача')}      </button>
    </div>
  </div>
</section>"""


def _price_card(card: dict) -> str:
    feats = "\n".join(f"          <li>{f}</li>" for f in card["features"])
    hit = " price__item_hit" if card.get("hit") else ""
    old = f"      <p>{card['old']}</p>\n" if card.get("old") else ""
    return f"""
<div class="price__item change-item{hit}">
  <div class="price__header">
    <p class="price__category">
      {card.get('cat', 'Пакет')}    </p>
    <p class="price__name change-title">
      {card['name']}    </p>
  </div>
  <ul class="price__list">
{feats}
      </ul>
  <div class="price__cost">
{old}      <p>{card['new']}</p>
      </div>
  <button class="button button_red button_medium price__button popup-btn" data-path="popup-change">
    {card.get('btn', 'Начать лечение')}
  </button>
</div>
"""


def t_price(p: dict) -> str:
    cards = "".join(_price_card(c) for c in p["price_cards"])
    return f"""<section class="price section-offset" id="sec-prices">
    	<div class="content">
    		<h2 class="section-title price__title content-table-title">
    			<span>
    			    {p['price_title']}    			</span>
    		</h2>
    		<div class="price__inner">
{cards}
    </div>
  </div>
</section>"""


def t_price_table(p: dict) -> str:
    rows = "\n".join(
        f"""                                  <tr class="price-table__row change-item">
              <td class="price-table__name change-title">
                                  {name}                              </td>
              <td class="price-table__cost">
                {cost}              </td>
              </tr>"""
        for name, cost in p["price_table"]
    )
    anchor = p.get("anchor", "sec-table")
    return f"""<section class="section-offset" id="{anchor}">
    <div class="content">
      <table class="price-table">
        <thead>
          <tr>
            <th colspan="2">{p['price_table_title']}</th>
          </tr>
        </thead>
        <tbody>
{rows}
                  </tbody>
      </table>
    <div class="tpw-price-cta" style="text-align:center;margin-top:26px;"> <button class="button button_red button_medium popup-btn" data-path="popup-change" style="padding:18px 44px;">Подобрать программу и записаться</button> </div> </div>
  </section>"""


def t_faq(p: dict) -> str:
    items = "\n".join(
        f"""                      <li>
              <div class="faq__question-wrapper">
                <div class="faq__question">
                  {q}                   <div class="faq__button"></div>
                </div>
                              </div>
              <div class="faq__answer">
                <div class="faq__answer-inner">
                  <p>{a}</p>
                </div>
              </div>
            </li>"""
        for q, a in p["faq"]
    )
    return f"""<section class="faq section-offset" id="sec-faq">
    <div class="content">
      <h2 class="section-title content-table-title">
        <span>Часто задаваемые вопросы пациентов</span>
      </h2>
      <div class="faq__inner">
        <ul class="faq__list">
{items}
                  </ul>
      </div>
    </div>
  </section>"""


def _h2(title: str) -> str:
    return f'<h2 style="text-align: center;"><span>{title}</span></h2>'


def _ol(items: list[str]) -> str:
    lis = "\n".join(f"<li>{i}</li>" for i in items)
    return f"<ol>\n{lis}\n</ol>"


def _ul(items: list[str]) -> str:
    lis = "\n".join(f"<li>{i}</li>" for i in items)
    return f"<ul>\n{lis}\n</ul>"


def _p(text: str) -> str:
    return f"<p>{text}</p>"


CONFIDENCE = None  # заполняется в extract_blocks()
AUDIT = None


def extract_blocks() -> None:
    """Достаём из исходника «универсальные» подблоки: конфиденциальность и тест."""
    global CONFIDENCE, AUDIT
    soup = BeautifulSoup(SECTIONS[SEC["text"]], "html.parser")
    conf = soup.select_one(".confidence")
    audit = soup.select_one(".audit-banner")
    CONFIDENCE = str(conf)
    AUDIT = str(audit)


def t_text(p: dict) -> str:
    parts = []
    for block in p["text_blocks"]:
        kind = block[0]
        if kind == "h2":
            parts.append(_h2(block[1]))
        elif kind == "p":
            parts.append(_p(block[1]))
        elif kind == "ol":
            parts.append(_ol(block[1]))
        elif kind == "ul":
            parts.append(_ul(block[1]))
        elif kind == "pic":
            _, src, alt = block
            parts.append(
                f'<picture class="right"> <img alt="{alt}" loading="lazy" src="{src}"/> </picture>'
            )
        elif kind == "steps":
            cards = []
            colors = ["#e74c3c", "#34495e", "#3dd9ab", "#2980b9", "#8e44ad", "#16a085"]
            for i, (title, text) in enumerate(block[1]):
                color = colors[i % len(colors)]
                cards.append(
                    f"""<div style="background: #fff; border: 1px solid #e1e8ed; border-radius: 12px; padding: 20px; margin-bottom: 15px; display: flex; align-items: center; gap: 20px;">
<div style="min-width: 50px; height: 50px; background: {color}; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: bold;">{i + 1:02d}</div>
<div>
<h4 style="margin: 0; color: #2c3e50; font-size: 1.1rem;">{title}</h4>
<p style="margin: 5px 0 0; color: #58667e; font-size: 0.95rem;">{text}</p></div></div>"""
                )
            parts.append(
                '<div class="doctor-path-modern" style="max-width: 800px; margin: 0 auto; font-family: sans-serif;">\n'
                + "\n".join(cards)
                + "\n</div>"
            )
        elif kind == "audit":
            parts.append(AUDIT)
        elif kind == "confidence":
            parts.append(CONFIDENCE)
    body = "\n      ".join(parts)
    return f"""<section class="text-section text-block">
  <div class="content">
    <div class="container">
      {body}
    </div>
  </div>
</section>"""



def _cards(kind: str) -> list[str]:
    """Клонирует карточки врачей/отзывов из секций референса."""
    source = SECTIONS[SEC["doctors" if kind == "doctors" else "reviews"]]
    soup = BeautifulSoup(source, "html.parser")
    selector = ".doctors__card" if kind == "doctors" else ".reviews__item"
    cards = []
    for card in soup.select(selector):
        classes = [c for c in card.get("class", []) if c not in ("swiper-slide", "change-item")]
        if classes:
            card["class"] = classes
        else:
            del card["class"]
        card["style"] = "height:auto;display:flex;flex-direction:column;"
        cards.append(str(card))
    return cards


GRID = (
    "display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));"
    "gap:22px;align-items:stretch;"
)


def t_doctors_grid(p: dict) -> str:
    cards = "\n".join(_cards("doctors"))
    return f"""<section class="section-offset doctors" id="sec-doctors">
  <div class="content doctors__content">
    <h2 class="section-title doctors__title content-table-title">
      <span>{p['grid_title']}</span>
    </h2>
    <p style="max-width:760px;margin:0 auto 26px;text-align:center;color:#58667e">{p.get('grid_lead', '')}</p>
    <div style="{GRID}">
{cards}
    </div>
  </div>
</section>"""


def t_reviews_grid(p: dict) -> str:
    cards = "\n".join(_cards("reviews"))
    return f"""<section class="reviews section-offset" id="sec-reviews">
  <div class="content">
    <h2 class="section-title content-table-title">
      <span>{p.get('grid_title', 'Отзывы пациентов и их родственников')}</span>
    </h2>
    <p style="max-width:760px;margin:0 auto 26px;text-align:center;color:#58667e">{p.get('grid_lead', '')}</p>
    <div style="{GRID}">
{cards}
    </div>
  </div>
</section>"""


def t_price_groups(p: dict) -> str:
    blocks = []
    for i, group in enumerate(p["price_groups"]):
        blocks.append(
            t_price_table(
                {
                    "price_table_title": group["title"],
                    "price_table": group["rows"],
                    "anchor": "sec-table" if i == 0 else f"sec-table-{i + 1}",
                }
            )
        )
    return "\n".join(blocks)


def t_contacts(p: dict) -> str:
    cards = []
    for item in p["contacts"]:
        cards.append(
            f"""<div style="background:#fff;border:1px solid #e1e8ed;border-radius:14px;padding:24px;">
      <p style="margin:0 0 8px;color:#8b98a9;font-size:13px;text-transform:uppercase;letter-spacing:.04em">{item['label']}</p>
      <div style="margin:0;font-size:19px;line-height:1.45;color:#1f2d3d">{item['value']}</div>
    </div>"""
        )
    return f"""<section class="section-offset" id="sec-contacts">
  <div class="content">
    <h2 class="section-title content-table-title"><span>{p['contacts_title']}</span></h2>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:20px;margin-top:8px">
{''.join(cards)}
    </div>
  </div>
</section>"""


def t_details(p: dict) -> str:
    soup = BeautifulSoup(SECTIONS[SEC["details"]], "html.parser")
    soup.select_one(".details__title span").string = p["details"]["title"]
    soup.select_one(".details__desc p").string = p["details"]["desc"]

    # код МКБ-10: меняем только текстовый узел, иконку оставляем
    code_div = soup.select_one(".details__code")
    for child in code_div.children:
        if isinstance(child, NavigableString) and child.strip():
            child.replace_with(p["details"]["code"] + " ")
            break

    cards = soup.select(".details__card")
    for card, value in zip(cards, p["details"]["cards"]):
        ps = card.find_all("p")
        if len(ps) >= 2:
            ps[1].string = value

    items = soup.select(".details__list > li")
    for li, (q, a) in zip(items, p["details"]["items"]):
        question = li.select_one(".details__question")
        for child in question.children:
            if isinstance(child, NavigableString) and child.strip():
                child.replace_with(q)
                break
        answer = li.select_one(".details__answer-inner")
        answer.clear()
        for para in a:
            answer.append(BeautifulSoup(f"<p>{para}</p>", "html.parser"))
    return str(soup)


# --------------------------------------------------------------------------- #
# Точечные правки «общих» секций
# --------------------------------------------------------------------------- #
def patch_section(html: str, overrides: dict[str, str]) -> str:
    """Заменяет точные текстовые узлы регуляркой — разметка и скрипты не трогаются."""
    if not overrides:
        return html
    for old, new in overrides.items():
        body = re.escape(old).replace("\\ ", r"\s+")
        pattern = re.compile(r">(\s*)" + body + r"(\s*)(?=<)")
        html, count = pattern.subn(lambda m: ">" + m.group(1) + new + m.group(2), html)
        if count:
            APPLIED.add(old)
    return html


def render(p: dict) -> str:
    blocks = []
    for key in p["layout"]:
        if key == "intro":
            blocks.append(t_intro(p))
        elif key == "price":
            blocks.append(t_price(p))
        elif key == "table":
            blocks.append(t_price_table(p))
        elif key == "faq":
            blocks.append(t_faq(p))
        elif key == "text":
            blocks.append(t_text(p))
        elif key == "details":
            blocks.append(t_details(p))
        elif key == "doctors_grid":
            blocks.append(t_doctors_grid(p))
        elif key == "reviews_grid":
            blocks.append(t_reviews_grid(p))
        elif key == "price_groups":
            blocks.append(t_price_groups(p))
        elif key == "contacts":
            blocks.append(t_contacts(p))
        else:
            idx = SEC[key]
            blocks.append(SECTIONS[idx])
    return PREFIX + "\n\n".join(blocks) + SUFFIX


def main() -> None:
    extract_blocks()
    pages = json.loads((Path(__file__).parent / "ref-pages.json").read_text(encoding="utf-8"))
    index = []
    for p in pages["pages"]:
        APPLIED.clear()
        if not p.get("keep"):
            html = patch_section(render(p), p.get("overrides", {}))
            (REF / f"{p['slug']}.html").write_text(html, encoding="utf-8")
            print(f"  {p['slug']:34s} {len(html.encode()) / 1024:8.1f} KB  секций: {len(p['layout'])}")
        else:
            print(f"  {p['slug']:34s} (главная, файл не менялся)")
        missed = [k for k in p.get("overrides", {}) if k not in APPLIED]
        if missed:
            print("    ! не найдены: " + "; ".join(missed))
        index.append(
            {
                "slug": p["slug"],
                "title": p["wp_title"],
                "file": f"{p['slug']}.html",
                "front": bool(p.get("front")),
                "menu_order": p.get("menu_order", 10),
            }
        )

    (REF / "index.json").write_text(
        json.dumps({"pages": index}, ensure_ascii=False, indent=2) + "\n", encoding="utf-8"
    )
    print(f"index.json: {len(index)} страниц")


if __name__ == "__main__":
    main()
