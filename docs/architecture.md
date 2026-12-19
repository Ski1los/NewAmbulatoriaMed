# Архитектура проекта

Кратко: **WordPress + классическая тема + Python-агент**. Всё, что можно, лежит в Git;
база и загрузки — на хостинге.

```
NewAmbulatoriaMed/
├── wordpress/wp-content/
│   ├── themes/ambulatoria-med/     ← тема: шаблоны, стили, контент, инструменты
│   └── mu-plugins/                 ← обязательные плагины (приватный режим, безопасность, API агента)
├── agent/                          ← Python-агент: новости из .docx, страницы, мониторинг
├── deploy/                         ← конфиги Jino: wp-config, basic-auth, бэкапы, редиректы
│── scripts/                        ← dev-сервер, экспорт контента, проверка контента
├── playground/blueprint.json       ← автоустановка локального стенда
└── dist/                           ← собранный пакет для загрузки на хостинг (не в Git)
```

## Тема

| Файл | Назначение |
|---|---|
| `style.css` | дизайн-система: токены, компоненты, адаптив |
| `theme.json` | палитра и типографика редактора блоков |
| `functions.php` | подключение модулей, константы |
| `inc/helpers.php` | телефон, адрес, иконки, хлебные крошки |
| `inc/content-types.php` | `amb_doctor`, `amb_review`, `amb_program`, `amb_price_item` + REST-мета |
| `inc/shortcodes.php` | `[amb_programs]`, `[amb_prices]`, `[amb_faq]`, `[amb_doctors]`, `[amb_reviews]`, `[amb_news]`, `[amb_contacts]`, `[amb_cta]` |
| `inc/seo.php` | title, description, canonical, Open Graph, JSON-LD (MedicalClinic, FAQPage, BreadcrumbList) |
| `inc/seed.php` | импорт структуры сайта из `content/` |
| `templates/service.php` | лендинг услуги (hero, цены, врачи, отзывы, FAQ, МКБ) |
| `templates/landing.php` | полноширинная страница |
| `content/pages/*.html` | разметка страниц (правится в Git или в админке) |
| `content/seed-data.json` | структура: страницы, врачи, отзывы, программы, прайс |

### Как устроен контент

Каждая страница — обычная запись WordPress с HTML-разметкой на классах темы.
Токены (`{{PHONE}}`, `{{ADDRESS}}` и т. д.) подставляются при импорте и экспорте,
поэтому телефоны меняются в одном месте — `amb_settings` (админка → «Амбулатория»).

### Почему классическая тема, а не блочная

* одинаковый результат у человека и у ИИ: и тот, и другой пишут HTML/шорткоды;
* не нужен `theme.json`-дизайн на каждый компонент;
* страницы можно генерировать из JSON (`ambagent page`) без визуального редактора;
* паттерны блоков всё равно доступны — папка `patterns/`.

## mu-plugins

| Файл | Что делает |
|---|---|
| `amb-private-mode.php` | закрывает сайт: `noindex`, 302 на `/wp-login.php`, отключение REST для гостей, robots.txt |
| `amb-security.php` | заголовки, отключение XML-RPC, скрытие версии, лимит попыток входа, запрет `?author=` |
| `amb-agent-api.php` | `GET /wp-json/amb/v1/health` (для агента), `GET /wp-json/amb/v1/ping` |
| `amb-dynamic-host.php` | локальный стенд: siteurl по `Host` (для Playground) |

## Агент

```
agent/ambagent/
├── cli.py          ← команды: news, page, health, ping, validate
├── docx_reader.py  ← .docx → блоки (заголовки, абзацы, списки, таблицы, картинки)
├── blocks.py       ← блоки → разметка Gutenberg
├── sections.py     ← JSON-описание страницы → секции темы
├── news.py         ← публикация: черновик/публикация/обновление, картинки, мета
├── health.py       ← мониторинг: доступность, TTFB, SEO, ссылки, ассеты, SSL
├── wp.py           ← REST-клиент (Application Password)
├── llm.py          ← опциональное улучшение текста (по умолчанию выключено)
├── report.py       ← сохранение отчётов, Telegram/e-mail
└── config.py       ← YAML + переменные окружения
```

## Потоки

**Новость из .docx**

```
.docx → docx_reader → Block[] → blocks.render → WP REST /wp/v2/posts
                              ↘ картинки → /wp/v2/media → featured_media
```

**Новая страница**

```
page.json → sections.validate → sections.build_page → WP REST /wp/v2/pages
                                                        ↘ amb_template → шаблон темы
```

**Мониторинг**

```
health.run → проверки → HealthReport → консоль / JSON / Telegram / e-mail
```

## Что где менять

| Задача | Где |
|---|---|
| Телефон, адрес, часы | админка → «Амбулатория» (`amb_settings`) |
| Текст страницы | админка → Страницы, или `content/pages/*.html` + повторный seed |
| Новая услуга | админка → Страницы → шаблон «Услуга», либо `ambagent page` |
| Врач, отзыв, цена | админка → соответствующий раздел |
| Дизайн | `style.css` (токены в `:root`) |
| SEO-шаблоны | `inc/seo.php` |
| Проверки мониторинга | `agent/config.yml` → `health` |
