<?php
/**
 * Пример wp-config.php для стенда на Jino.
 *
 * Скопируйте в корень WordPress и заполните значения из панели Jino.
 *
 * @package ambulatoria
 */

// --- База данных -----------------------------------------------------------
define( 'DB_NAME', 'iaglobus_wp' );
define( 'DB_USER', 'iaglobus_wp' );
define( 'DB_PASSWORD', 'ЗАМЕНИТЕ_НА_ПАРОЛЬ_ИЗ_ПАНЕЛИ' );
define( 'DB_HOST', 'localhost' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

// --- Соли: https://api.wordpress.org/secret-key/1.1/salt/ -------------------
define( 'AUTH_KEY',         'вставьте-свою-строку' );
define( 'SECURE_AUTH_KEY',  'вставьте-свою-строку' );
define( 'LOGGED_IN_KEY',    'вставьте-свою-строку' );
define( 'NONCE_KEY',        'вставьте-свою-строку' );
define( 'AUTH_SALT',        'вставьте-свою-строку' );
define( 'SECURE_AUTH_SALT', 'вставьте-свою-строку' );
define( 'LOGGED_IN_SALT',   'вставьте-свою-строку' );
define( 'NONCE_SALT',       'вставьте-свою-строку' );

$table_prefix = 'wp_';

// --- Окружение -------------------------------------------------------------
// 'staging' на стенде (включает демо-контент и закрытый режим), 'production' на боевом.
define( 'WP_ENVIRONMENT_TYPE', 'staging' );

// Доступ к сайту.
//   AMB_PRIVATE_SITE = true   — сайт видят только авторизованные (закрытый стенд).
//   AMB_PRIVATE_SITE = false + AMB_NOINDEX_ONLY = true — сайт открыт всем,
//                                 но поисковики его не индексируют (стенд для заказчика).
//   AMB_PRIVATE_SITE = false + AMB_NOINDEX_ONLY = false — боевой сайт.
define( 'AMB_PRIVATE_SITE', false );
define( 'AMB_NOINDEX_ONLY', true );

// Запрет редактирования файлов из админки (защита от ошибок и взлома).
define( 'DISALLOW_FILE_EDIT', true );
define( 'DISALLOW_FILE_MODS', false ); // true — если хотите ставить плагины только по FTP

// Автообновления минорных версий ядра и плагинов.
define( 'WP_AUTO_UPDATE_CORE', 'minor' );
define( 'AUTOMATIC_UPDATER_DISABLED', false );

// Отладка: на стенде включена в лог, на проде выключена.
define( 'WP_DEBUG', 'production' !== WP_ENVIRONMENT_TYPE );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
@ini_set( 'display_errors', 0 );

// Лимиты и производительность.
define( 'WP_MEMORY_LIMIT', '256M' );
define( 'WP_POST_REVISIONS', 5 );
define( 'EMPTY_TRASH_DAYS', 14 );

// HTTPS за прокси/балансировщиком Jino.
if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === $_SERVER['HTTP_X_FORWARDED_PROTO'] ) {
	$_SERVER['HTTPS'] = 'on';
}

// Принудительный https в админке и на фронте (после выпуска SSL).
define( 'FORCE_SSL_ADMIN', true );

// --- Безопасность ----------------------------------------------------------
// Публичная страница восстановления базы (wp-admin/maint/repair.php) не нужна.
define( 'WP_ALLOW_REPAIR', false );

// Удаление картинок — только через корзину, чтобы не потерять файлы.
define( 'MEDIA_TRASH', true );

// Заголовки безопасности, лимит попыток входа, защита форм и REST —
// в mu-plugin amb-security.php и в .htaccess (выкладываются автоматически).

// --- Стандартный bootstrap -------------------------------------------------
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
