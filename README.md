# Амбулатория здоровья — новый сайт на WordPress

Репозиторий сайта: тема в дизайне референса, 13 страниц, блог, ИИ-агент для правок,
автовыкладка на хостинг Jino.

**Стенд:** <https://stand.iaglobus.ru> — тема активна, 13 страниц, всё проверено вживую.

**Передача смены:** [`HANDOFF.md`](HANDOFF.md) — что сделано, где что лежит, факты по
хостингу, грабли и список оставшихся задач. С этого файла начинают новый чат.

**Выкладка:** коммит с меткой `[deploy]` в сообщении → workflow сам заливает тему,
mu-plugins и `wp-content/.htaccess`.

> Стенд **под паролем**: гость видит только форму входа `/wp-login.php`. ИИ-агент и
> внешние проверки ходят с паролем приложения в заголовке `Authorization: Basic`.
> От индексации закрыто всё: `X-Robots-Tag` (включая статику), мета-тег, `robots.txt`
> с `Disallow: /`, sitemap отключён. Подробности — в [`HANDOFF.md`](HANDOFF.md), разделы 5–6.

---

## Быстрый старт (локально)

Нужны Node.js ≥ 20 и Python ≥ 3.10. PHP/MySQL не требуются: WordPress
запускается через `@wp-playground/cli` (PHP WASM + SQLite).

```bash
npm install

npm run dev            # http://localhost:9400
npm run dev:reset      # чистая установка (удаляет базу стенда)
```

Адрес сайта на стенде подстраивается под запрос: mu-plugin `amb-dynamic-host.php`
подменяет сохранённый `home`/`siteurl` на текущий Host (в разметке, ассетах и
редиректах). Поэтому превью открывается по любому домену — в том числе локально
и после перезапуска песочницы, когда адрес меняется.

Скрипт `scripts/dev.mjs` сам скачивает ядро WordPress в `.wp-runtime/`,
раскладывает симлинки на тему и mu-plugins и прогоняет `playground/blueprint.json`:
константы → активация темы → администратор и пароль приложения для агента →
импорт контента → настройки сайта.

Агент проверяется по локальному адресу (`http://127.0.0.1:9400`) — запускайте
его в отдельном окне (порт 9400), либо укажите в конфиге `site.headers`.

```bash
npm run setup:agent
cp agent/config.example.yml agent/config.yml     # вписать url / логин / пароль приложения
PYTHONPATH=agent .venv/bin/python -m ambagent ping
```

## Что внутри

```
wordpress/wp-content/themes/ambulatoria-med/   тема: 14 страниц, 40 карточек, SEO, безопасность
wordpress/wp-content/mu-plugins/               приватный режим, безопасность, API для агента
agent/                                         ИИ-агент: .docx → новости, JSON → страницы, мониторинг
deploy/                                        Jino: wp-config, basic-auth, бэкапы, редиректы, rsync
scripts/                                       dev-сервер, экспорт контента, проверка контента
docs/                                          архитектура, работа с контентом, агент
playground/blueprint.json                      автоустановка стенда
dist/                                          собранный пакет для хостинга (npm run export)
```

Подробнее: [`docs/architecture.md`](docs/architecture.md),
[`docs/content-guide.md`](docs/content-guide.md), [`docs/agent.md`](docs/agent.md),
[`deploy/README.md`](deploy/README.md).

## Страницы

Все публичные страницы — в дизайне референса (шаблон `templates/ref.php`,
лента и статьи — `home.php` / `single.php` на том же каркасе).

| URL | Что это |
|---|---|
| `/` | главная = вывод из запоя (копия референса 1:1) |
| `/kodirovanie-ot-alkogolya/` | кодирование: методы, сроки, цены, противопоказания |
| `/lechenie-alkogolizma/` | программа лечения алкоголизма |
| `/narkologicheskaya-pomosch/` | наркологическая помощь круглосуточно |
| `/lechenie-narkomanii/` | лечение наркомании: детоксикация, УБОД, реабилитация |
| `/lechenie-psihicheskih-rasstroystv/` | психиатрия и психотерапия |
| `/vrachi/` | врачи клиники (сетка специалистов) |
| `/ceny/` | полный прайс: 5 групп услуг |
| `/otzyvy/` | отзывы пациентов |
| `/o-klinike/` | о клинике, лицензии, как мы работаем |
| `/kontakty/` | контакты, адрес, режим работы |
| `/politika-konfidencialnosti/` | политика обработки данных (152-ФЗ) |
| `/news/` | лента новостей и статей (карточки, пагинация) |
| `/<слаг статьи>/` | статья: обложка, текст в стилях референса, «Читайте также» |

Навигация: меню мега-меню и подвал референса; ссылки «Цены», «Отзывы», «Контакты»,
«Новости», «Все услуги», «Юридическая информация» ведут на реальные страницы,
текущий пункт подсвечивается (`assets/js/ref-nav.js`).

## Дизайн

Дизайн сайта — точная копия референса `ambulatoriamed.ru/new/vyvod-iz-zapoya`
(файл, присланный заказчиком). Она стала **главной страницей и шаблоном** для
остальных страниц услуг.

* шаблон: `templates/ref.php` (Template Name «Референс — страница услуги»);
* шапка и подвал референса: `parts/ref/header.html`, `parts/ref/footer.html`;
* полный CSS референса без `@font-face`: `assets/css/ref.css` (1,2 МБ);
* изображения референса: `assets/ref/` (48 файлов + 4 hero-баннера страниц);
* разметка страниц: `content/ref/<slug>.html`, список страниц — `content/ref/index.json`;
* главная = `/vyvod-iz-zapoya/` (`front: true` в `content/ref/index.json`).

Страницы в этом дизайне: главная (вывод из запоя), `/kodirovanie-ot-alkogolya/`,
`/lechenie-alkogolizma/`, `/narkologicheskaya-pomosch/`,
`/lechenie-psihicheskih-rasstroystv/`. Остальные страницы (`/vrachi/`, `/ceny/`,
`/otzyvy/`, `/news/` и т. д.) пока в прежнем дизайне темы.

### Как собрать/обновить страницы референса

```bash
.venv/bin/pip install beautifulsoup4            # один раз
.venv/bin/python scripts/build-ref-pages.py     # content/ref/*.html + index.json
npm run dev:reset                               # пересоздать базу и залить страницы
```

Тексты страниц (h1, калькулятор, прайс, FAQ, статья, МКБ, точечные правки общих
блоков) лежат в `scripts/ref-pages.json` — правится без вёрстки.

## Приватность и безопасность

* `AMB_PRIVATE_SITE=true` — гости перенаправляются на вход, `noindex`, REST закрыт;
* basic-auth на уровне сервера (`.htaccess`/nginx) — см. `deploy/`;
* заголовки безопасности, отключён XML-RPC, лимит попыток входа, скрыт `?author=`;
* редактирование файлов из админки запрещено (`DISALLOW_FILE_EDIT`);
* Application Password для агента + роль «Редактор» вместо пароля администратора.

## Сборка пакета для Jino

```bash
npm run export      # → dist/content.xml, амbulatoria-med.zip, mu-plugins.zip, INSTALL.txt
```

Экспорт подставляет реальные телефоны/адреса из `content/seed-data.json`
и абсолютные URL по `SITE_URL` (по умолчанию `https://stand.iaglobus.ru`).

## Проверки

```bash
npm run check:content    # HTML-структура страниц, JSON, ссылки на файлы, токены
npm run test:agent       # 32 юнит-теста агента (unittest)
npm run lint:php         # php -l по всем файлам (нужен php в системе)
npm test                 # первые две проверки подряд
```

CI: `.github/workflows/ci.yml` — те же проверки + сборка `content.xml` и разбор XML.

## Известные ограничения

* локальный стенд — PHP WASM + SQLite: медленнее реального хостинга
  (TTFB 200–600 мс на страницу), это не показатель продакшена;
* импорт из старого Drupal-сайта (`ambulatoriamed.ru`) делается вручную:
  экспорт XML + `deploy/migrate-media.sh` + `deploy/redirects.conf`;
* формы заявок пока без CRM: кнопки ведут на `tel:` и `data-amb-goal` для аналитики;
* скриншот темы сгенерирован, при желании заменяется реальным.

## Лицензия

Код — для клиники «Амбулатория здоровья». Сторонние ресурсы: WordPress (GPL-2.0),
шрифты — системные, изображения — сгенерированные заглушки, подлежат замене
на реальные фото клиники.

## Выкладка на хостинг (стенд stand.iaglobus.ru)

```bash
SITE_URL=https://stand.iaglobus.ru npm run export   # dist/ambulatoria-med.zip, mu-plugins.zip, wp-config-sample.php
```

1. Поддомен `stand` + база MySQL в панели Jino.
2. Установить WordPress, положить `wp-config.php` из `dist/wp-config-sample.php`.
3. Загрузить `dist/ambulatoria-med.zip` в `wp-content/themes/`, `dist/mu-plugins.zip` в `wp-content/mu-plugins/`.
4. Активировать тему — страницы, меню и главная создаются автоматически
   (или Инструменты → «Амбулатория: контент»).
5. Настройки → Постоянные ссылки → «Название записи».

Правка на живом сайте: **Страницы → страница → блок «Разметка страницы (из референса)»**
(правка в базе перекрывает файл темы, есть сброс к файлу).
ИИ-агент правит то же поле через REST: `ambagent html <slug> --file page.html`.

Автовыкладка: коммит с меткой **`[deploy]`** в сообщении → workflow `deploy`
выкладывает тему, mu-plugins и `wp-content/.htaccess` по FTP/FTPS/SFTP
(секреты `FTP_HOST`, `FTP_USER`, `FTP_PASSWORD`, `FTP_PATH`, опционально
`FTP_PROTOCOL` / `FTP_PORT`). Подробно — [`deploy/README.md`](deploy/README.md).

Пошаговая инструкция для панели хостинга (поддомен, база, тема, запрет индексации,
проверки) — [`deploy/ХОСТИНГ-ШАГ-ЗА-ШАГОМ.md`](deploy/ХОСТИНГ-ШАГ-ЗА-ШАГОМ.md).
Рассчитана на работу с компьютера: загрузка файлов через WinSCP (или FileZilla), правка
`wp-config.php` и `.htaccess` в VS Code / Notepad++, проверки индексации
через PowerShell и DevTools (F12). Готовые файлы для загрузки — в `dist/`
(`wp-content.zip`, `wp-config.php`, `htaccess-noindex.txt`, та же инструкция).

Скачать всё одним архивом:

```bash
SITE_URL=https://stand.iaglobus.ru npm run export
npm run package      # → release/ambulatoria-stand-package.zip (5,8 МБ)
```

Внутри: `wp-content.zip`, `wp-config.php`, `htaccess-noindex.txt`,
`ПРОЧТИ-МЕНЯ.txt` (три правила, на которых чаще всего спотыкаются)
и инструкция по переносу.

Отдать файлы на скачивание в браузере (страница со ссылками, каждый файл
отдаётся с `Content-Disposition: attachment`):

```bash
npm run download     # http://localhost:9600/
```
