# ИИ-агент сайта

Агент делает три вещи и почти не тратит токены:

1. **Публикует новости из `.docx`** — без обращения к LLM (0 токенов).
2. **Собирает страницы из JSON-описания** — тоже без LLM (0 токенов).
3. **Мониторит сайт** — проверки на Python, LLM не нужен.

LLM (`ai.enabled: true`) — только для «причесать» заголовок и description,
если это нужно. По умолчанию выключен, лимит вывода — 350 токенов на материал.

## Установка

```bash
npm run setup:agent                       # .venv + зависимости
cp agent/config.example.yml agent/config.yml
```

В `agent/config.yml`:

```yaml
site:
  url: "https://stand.iaglobus.ru"
  user: "ambagent"
  app_password: "xxxx xxxx xxxx xxxx xxxx xxxx"
```

Пароль приложения: админка → **Пользователи → Профиль → Пароли приложений**.
Создайте отдельного пользователя с ролью **Редактор** — так агент не сможет
менять настройки, плагины и других пользователей.

Альтернатива — переменные окружения (удобно в cron):

```
AMB_SITE_URL, AMB_SITE_USER, AMB_SITE_APP_PASSWORD,
AMB_AI_ENABLED, AMB_AI_KEY, AMB_TELEGRAM_TOKEN, AMB_TELEGRAM_CHAT
```

## Команды

```bash
# проверить доступ и авторизацию
PYTHONPATH=agent .venv/bin/python -m ambagent ping

# новость: черновик (безопасно)
.venv/bin/python -m ambagent news inbox/статья.docx --dry-run
.venv/bin/python -m ambagent news inbox/статья.docx            # черновик
.venv/bin/python -m ambagent news inbox/статья.docx --publish  # сразу на сайт
.venv/bin/python -m ambagent news inbox/*.docx --update        # обновить по slug

# страница из JSON
.venv/bin/python -m ambagent page tools/page.json --dry-run --show
.venv/bin/python -m ambagent page tools/page.json --publish

# мониторинг
.venv/bin/python -m ambagent health --verbose
.venv/bin/python -m ambagent health --save --notify
```

## Как готовить .docx

* заголовок статьи — стиль **«Название»/«Title»** или «Заголовок 1»;
* разделы — «Заголовок 1»/«Заголовок 2» (на сайте станут H2/H3);
* списки — стандартные маркированные/нумерованные;
* таблицы — обычные таблицы Word;
* картинки — вставленные в текст (уйдут в медиатеку, первая станет обложкой);
* не нужно вручную расставлять HTML, ссылки и цены — только текст.

Агент сам:

* делает slug из заголовка (транслит), проверяет дубли;
* собирает description и анонс из первого абзаца;
* конвертирует в блоки Gutenberg;
* добавляет предупреждения: длинный title, короткий текст, отсутствие
  абзаца о противопоказаниях.

## Мониторинг: что проверяется

| Проверка | Что значит |
|---|---|
| Доступность | HTTP 200 на главной |
| TTFB | время ответа сервера, бюджет `ttfb_budget_ms` |
| Размер HTML | бюджет `page_budget_kb` |
| SEO-разметка | title, description, один H1, canonical, alt у картинок |
| noindex | на стенде обязателен, на проде — недопустим |
| robots.txt | `Disallow: /` на стенде |
| Ассеты | CSS/JS отвечают 200 |
| Внутренние ссылки | нет 404 (до `crawl_limit` ссылок) |
| REST API | `/wp-json/` доступен |
| SSL | сколько дней до истечения сертификата |

Отчёты складываются в `agent/reports/health-YYYYMMDD-HHMM.json` (последние 50).
Уведомление уходит в Telegram (`telegram_token`, `telegram_chat`) и/или на почту
(`smtp_*`, `email_to`) только если есть проблемы — либо всегда, если вызвать
из скрипта с `notify(..., always=True)`.

## Cron на сервере

```cron
*/30 * * * * cd ~/ambulatoria && PYTHONPATH=agent .venv/bin/python -m ambagent health --save --notify >> ~/logs/agent.log 2>&1

# раз в день: забрать новые .docx из папки и создать черновики
0 9 * * * cd ~/ambulatoria && PYTHONPATH=agent .venv/bin/python -m ambagent news inbox/*.docx >> ~/logs/agent.log 2>&1 && mv inbox/*.docx inbox/processed/
```

## Безопасность

* агент использует **Application Password**, а не пароль пользователя;
* роль «Редактор» не даёт доступа к настройкам и плагинам;
* отозвать доступ = удалить пароль приложения в профиле;
* в `.gitignore` уже исключены `agent/config.yml`, `.env`, отчёты.
