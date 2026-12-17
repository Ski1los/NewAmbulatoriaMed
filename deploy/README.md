# Деплой на Jino: поддомен iaglobus.ru

## 0. Быстрый путь для текущей задачи (стенд stand.iaglobus.ru)

Сайт целиком лежит в теме `ambulatoria-med` — отдельный импорт контента не нужен,
страницы создаются сами при активации темы.

1. **Поддомен.** Jino → Домены → `iaglobus.ru` → Поддомены → `stand`.
   Корень сайта: `/home/<логин>/iaglobus.ru/stand/`. Включите SSL Let's Encrypt.
2. **База.** Jino → Базы данных MySQL → создать `iaglobus_wp` (utf8mb4),
   запомнить `DB_NAME / DB_USER / DB_PASSWORD / DB_HOST`.
3. **WordPress.** В панели Jino: «Установка WordPress» (русская сборка, PHP 8.1+)
   в каталог `stand`.
4. **Конфиг.** `dist/wp-config-sample.php` → `wp-config.php`, вписать доступы к базе.
   Для открытого стенда без индексации там уже стоит:
   ```php
   define( 'AMB_PRIVATE_SITE', false );
   define( 'AMB_NOINDEX_ONLY', true );   // сайт видят все, поисковики — нет
   ```
5. **Тема.** Загрузить `dist/ambulatoria-med.zip` в `wp-content/themes/` и распаковать.
6. **mu-plugins.** Загрузить `dist/mu-plugins.zip` в `wp-content/mu-plugins/` и распаковать.
7. **Активировать тему.** Внешний вид → Темы → «Амбулатория здоровья».
   При активации автоматически создаются страницы, меню и назначается главная.
   Если что-то не создалось: Инструменты → «Амбулатория: контент» → «Заполнить сайт».
8. **Постоянные ссылки.** Настройки → Постоянные ссылки → «Название записи» → Сохранить.
9. **Проверка.** `/` , `/kodirovanie-ot-alkogolya/`, `/lechenie-alkogolizma/`,
   `/narkologicheskaya-pomosch/`, `/lechenie-psihicheskih-rasstroystv/` — 200,
   `robots.txt` отдаёт `Disallow: /`.

Собрать пакет заново после правок:

```bash
SITE_URL=https://stand.iaglobus.ru npm run export   # → dist/ambulatoria-med.zip и др.
```

### Как править сайт на хостинге

| Кто | Как | Что можно |
|---|---|---|
| Контент-менеджер | `Страницы` → страница → блок «Разметка страницы (из референса)» | тексты, цены, FAQ; правка хранится в базе и перекрывает файл темы |
| Контент-менеджер | ссылка «Сбросить правку разметки» в списке страниц | вернуть версию из файла темы |
| Разработчик | FTP/панель → `wp-content/themes/ambulatoria-med/content/ref/*.html` | вёрстка и структура страниц |
| ИИ-агент | `ambagent html <slug> --file page.html` | заменить разметку страницы через REST |
| ИИ-агент | `ambagent html <slug> --save page.html` / `--reset` | выгрузить текущую правку / сбросить к файлу |

Пример для агента:

```bash
export AMB_SITE_URL=https://stand.iaglobus.ru
export AMB_SITE_USER=ambagent
export AMB_SITE_APP_PASSWORD="xxxx xxxx xxxx xxxx xxxx xxxx"
PYTHONPATH=agent .venv/bin/python -m ambagent html kodirovanie-ot-alkogolya --save /tmp/page.html
```

Пользователя `ambagent` (роль «Редактор») заведите в **Пользователи → Добавить нового**.

### Автоматическая выкладка из GitHub (FTP/FTPS/SFTP)

1. GitHub → репозиторий → Settings → Secrets and variables → Actions → New secret:
   `FTP_HOST`, `FTP_USER`, `FTP_PASSWORD`, `FTP_PATH` (например `/iaglobus.ru/stand/wp-content`),
   при необходимости `FTP_PROTOCOL` (`ftp` / `ftps` / `sftp`) и `FTP_PORT`.
2. Actions → **deploy** → Run workflow → `theme+mu`.
   Выкладываются только тема и mu-plugins; ядро, uploads и `wp-config.php` не трогаются.
3. После выкладки, если менялись тексты-файлы: Инструменты → «Амбулатория: контент» → «Заполнить сайт»
   (правки, сделанные в админке, при этом сохраняются — они в базе).

---

Пошаговая инструкция: от пустого поддомена до закрытого стенда с WordPress.
Все команды выполняются на сервере Jino по SSH (или в файловом менеджере).

## 1. Поддомен и каталог

1. Jino → **Домены → iaglobus.ru → Поддомены** → добавить `stand` (или `klinika`).
2. Тип: `A`-запись на IP вашего хостинга (Jino подставит автоматически).
3. Дождитесь выпуска SSL Let's Encrypt (5–30 минут) — в панели кнопка «SSL».
4. В файловом менеджере создайте каталог:

```
/home/<логин>/iaglobus.ru/stand/        ← docroot поддомена
/home/<логин>/iaglobus.ru/stand-backups/ ← бэкапы
```

В панели Jino для поддомена укажите **корень сайта** = этот каталог (не `public_html`).

## 2. База данных

Jino → **Базы данных MySQL** → создать базу:

| Параметр | Значение |
|---|---|
| База | `iaglobus_wp` |
| Пользователь | `iaglobus_wp` |
| Пароль | сгенерировать, сохранить в менеджере паролей |
| Кодировка | `utf8mb4` |

Запишите: `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_HOST` (обычно `localhost`).

## 3. Файлы WordPress

На сервере (SSH):

```bash
cd ~/iaglobus.ru/stand
curl -sSL https://ru.wordpress.org/latest-ru_RU.tar.gz | tar xz --strip-components=1
cp wp-config-sample.php wp-config.php
```

Либо загрузите архив `dist/ambulatoria-site-*.zip` из этого репозитория и распакуйте:
он содержит ядро, тему, mu-plugins и `wp-config.php`.

## 4. wp-config.php

`deploy/wp-config-sample.php` — готовый шаблон. Ключевое:

```php
define( 'DB_NAME', 'iaglobus_wp' );
define( 'DB_USER', 'iaglobus_wp' );
define( 'DB_PASSWORD', 'ПАРОЛЬ_ИЗ_ПАНЕЛИ' );
define( 'DB_HOST', 'localhost' );
define( 'DB_CHARSET', 'utf8mb4' );

define( 'WP_ENVIRONMENT_TYPE', 'staging' );   // на проде — 'production'
define( 'AMB_PRIVATE_SITE', true );           // закрытый режим: только по логину
define( 'DISALLOW_FILE_EDIT', true );
define( 'WP_AUTO_UPDATE_CORE', 'minor' );
```

Соли возьмите из <https://api.wordpress.org/secret-key/1.1/salt/>.

## 5. Права на файлы

```bash
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod 600 wp-config.php
mkdir -p wp-content/uploads && chmod 775 wp-content/uploads
```

## 6. Установка WordPress

Откройте `https://stand.iaglobus.ru/wp-admin/install.php`:

* Логин: **ambadmin** (не `admin`!)
* Пароль: минимум 20 символов, сохраните в менеджере паролей
* E-mail: рабочий адрес клиники

После входа: **Настройки → Общие** — название «Амбулатория здоровья», описание, часовой пояс `UTC+6` (Омск).

## 7. Тема и контент

1. Загрузите `wordpress/wp-content/themes/ambulatoria-med` в `wp-content/themes/`.
2. Загрузите `wordpress/wp-content/mu-plugins/*.php` в `wp-content/mu-plugins/`.
3. **Внешний вид → Темы → Активировать** «Амбулатория здоровья».
4. Контент: **Инструменты → Импорт** → загрузите `dist/content.xml` (создаётся `npm run export`);
   либо откройте страницу `wp-admin/admin.php?page=amb-seed` (только для `staging`).
5. **Настройки → Чтение**: главная = «Главная», страница записей = «Новости».

## 8. Закрытый доступ

В `wp-config.php` уже стоит `AMB_PRIVATE_SITE`, но дополнительно закройте сервер:

Apache (`.htaccess` в docroot) — см. `deploy/apache-private.conf`:

```apache
AuthType Basic
AuthName "Ambulatoria — служебный стенд"
AuthUserFile /home/<логин>/iaglobus.ru/stand/.htpasswd
Require valid-user
```

`htpasswd` на Jino:

```bash
htpasswd -c ~/iaglobus.ru/stand/.htpasswd ambulatoria
```

Nginx — `deploy/nginx-private.conf` (Jino отдаёт готовый сниппет в панели).

> Проверка: в приватном окне браузера сайт должен спрашивать логин/пароль,
> а `https://stand.iaglobus.ru/robots.txt` — отдавать `Disallow: /`.

## 9. Почта и уведомления

Плагин **WP Mail SMTP** (или mu-plugin с `phpmailer_init`), SMTP Jino:

* host: `smtp.jino.ru`, port `465`, SSL
* логин: полный адрес ящика, пароль — от ящика

## 10. Агент

```bash
cd ~/ambulatoria-agent          # или локально
python3 -m venv .venv && .venv/bin/pip install -r agent/requirements.txt
cp agent/config.example.yml agent/config.yml   # вписать url, логин, application password
PYTHONPATH=agent .venv/bin/python -m ambagent ping
```

Application Password: **Пользователи → Профиль → Пароли приложений** (создать отдельного
пользователя `ambagent` с ролью «Редактор» — так агент не сможет менять настройки сайта).

Cron на сервере (каждые 30 минут):

```cron
*/30 * * * * cd ~/ambulatoria && PYTHONPATH=agent .venv/bin/python -m ambagent health --notify >> ~/logs/agent.log 2>&1
```

## 11. Бэкапы

`deploy/backup.sh` — снимает дамп базы и архив `wp-content`:

```bash
crontab -e
15 3 * * * /bin/bash ~/iaglobus.ru/stand-backups/backup.sh
```

Храните копии вне хостинга (Яндекс.Диск, S3) — Jino не делает бэкапов автоматически.

## 12. Переезд с ambulatoriamed.ru

1. **Инструменты → Импорт → WordPress** на старом сайте: экспорт XML.
2. Импорт на новом: **Инструменты → Импорт → WordPress**.
3. Изображения подтянутся, если старый сайт доступен; иначе используйте
   `deploy/migrate-media.sh` (скачивает `wp-content/uploads` по списку URL).
4. Старые URL сохраните через редиректы (`deploy/redirects.conf`).
5. Не меняйте DNS, пока не проверите 20–30 страниц на стенде.

## 13. Чек-лист перед публикацией

- [ ] `AMB_PRIVATE_SITE` = `false`, basic-auth снят
- [ ] `WP_ENVIRONMENT_TYPE` = `production`
- [ ] `wp-admin/install.php` недоступен, `readme.html` удалён
- [ ] robots.txt разрешает индексацию, sitemap.xml открывается
- [ ] Яндекс.Метрика / Google Analytics установлены
- [ ] Формы и телефоны проверены на мобильном
- [ ] Бэкап снят и проверен восстановлением
