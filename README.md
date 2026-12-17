# Амбулатория здоровья — новый сайт на WordPress

Готовый к переносу на хостинг репозиторий: тема, контент, приватный режим,
ИИ-агент для новостей и мониторинга, инструкции по деплою на поддомен
`iaglobus.ru` и конфиги Jino.

**Стенд:** `https://9400-iiufkh8rwdv2l5o6cs1lm.e2b.app` (локальный WordPress в песочнице)
**Админка:** `/wp-login.php` → **`ambadmin` / `Ambulatoria-2026`**

> Стенд закрыт от поиска и от гостей. На реальном хостинге доступ закрывается
> ещё и basic-auth — см. `deploy/README.md`.

---

## Быстрый старт (локально)

Нужны Node.js ≥ 20 и Python ≥ 3.10. PHP/MySQL не требуются: WordPress
запускается через `@wp-playground/cli` (PHP WASM + SQLite).

```bash
npm install

# обычный локальный запуск
npm run dev

# если стенд открывается по внешнему адресу (превью, туннель),
# укажите его — иначе ссылки внутри страниц будут вести на localhost:
SITE_URL=https://9400-iiufkh8rwdv2l5o6cs1lm.e2b.app npm run dev

npm run dev:reset      # чистая установка (удаляет базу стенда)
```

Скрипт `scripts/dev.mjs` сам скачивает ядро WordPress в `.wp-runtime/`,
раскладывает симлинки на тему и mu-plugins и прогоняет `playground/blueprint.json`:
константы → активация темы → администратор и пароль приложения для агента →
импорт контента → настройки сайта.

Агент проверяется по локальному адресу (`http://127.0.0.1:9400`) — запускайте
его в отдельном окне без `SITE_URL`, либо укажите в конфиге `site.headers`.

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

Сделаны и наполнены (14):

| URL | Что это |
|---|---|
| `/` | главная: первый экран, услуги, программы, врачи, отзывы, лицензии |
| `/vyvod-iz-zapoya/` | услуга-лендинг: калькулятор, цены, МКБ, FAQ, литература |
| `/kodirovanie-ot-alkogolya/` | кодирование: методики, сроки, противопоказания |
| `/lechenie-alkogolizma/` | программа лечения |
| `/narkologicheskaya-pomosch/` | общее направление |
| `/lechenie-psihicheskih-rasstroystv/` | психиатрия |
| `/lechenie-narkomanii/` | лечение наркомании |
| `/ceny/` | прайс-лист (20 позиций, 4 группы) |
| `/vrachi/` | 5 врачей |
| `/otzyvy/` | отзывы + рейтинги |
| `/news/` | лента статей (4 материала) |
| `/o-klinike/` | о клинике, лицензии, документы |
| `/kontakty/` | контакты, карта, реквизиты |
| `/politika-konfidencialnosti/` | политика обработки данных |

Следующая очередь (по согласованию): `vrachи`-карточки, отзывы с фильтрами,
расширенная политика, архив новостей, страницы под остальные услуги из sitemap
старого сайта (`вывод из запоя на дому`, `кодирование по методу Довженко`,
`торпедо`, `лечение пивного алкоголизма` и т. д.).

## Дизайн

* палитра: глубокий хвойный `#0a6a63`, мятный фон, тёплый акцент;
* крупная типографика, максимум воздуха, никаких «медицинских» стоковых коллажей;
* первый экран услуги: цена, 6 преимуществ, звонок;
* калькулятор стоимости, липкое оглавление, блоки МКБ-10 и литературы — как на
  референсе `ambulatoriamed.ru/new/vyvod-iz-zapoya_ambulatoria_zdorovya.html`;
* адаптив от 360 px, тап-зоны ≥ 44 px, контраст AA.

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
