<?php
/**
 * Plugin Name: AMB · Режим сайта по умолчанию (стенд)
 * Description: Ставит безопасные умолчания для стенда, чтобы не править wp-config.php руками: сайт открыт, но полностью закрыт от поисковиков (AMB_NOINDEX_ONLY), редактирование файлов из админки запрещено, тип окружения — staging. Любое значение можно переопределить константой в wp-config.php — она имеет приоритет.
 * Version: 1.1.0
 * Author: Амбулатория здоровья
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * Хост относится к стенду (поддомен stand / локальная разработка / превью)?
 *
 * @return bool
 */
function amb_site_mode_is_stand_host() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';

	if ( '' === $host ) {
		return false;
	}

	// stand.iaglobus.ru и любые *.iaglobus.ru (стенды агентства).
	if ( false !== strpos( $host, 'iaglobus.ru' ) ) {
		return true;
	}

	return (bool) preg_match( '/(^|\.)(localhost|127\.0\.0\.1)|\.(e2b\.app|local|test)(:\d+)?$/', $host );
}

/**
 * Хост открыт для свободного просмотра (локальная разработка и превью)?
 *
 * @return bool
 */
function amb_site_mode_is_public_review_host() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';

	return (bool) preg_match( '/(^|\.)(localhost|127\.0\.0\.1)|\[::1\]|\.(e2b\.app|local|test)(:\d+)?$/', $host );
}

/**
 * Значение константы по умолчанию: не перебивает то, что задано в wp-config.php.
 *
 * @param string $name  Имя константы.
 * @param mixed  $value Значение по умолчанию.
 * @return void
 */
function amb_site_mode_default( $name, $value ) {
	if ( ! defined( $name ) ) {
		define( $name, $value );
	}
}

// Редактирование файлов темы и плагинов из админки запрещено всегда —
// правки идут через git и выкладку, а не через браузер.
amb_site_mode_default( 'DISALLOW_FILE_EDIT', true );

if ( amb_site_mode_is_stand_host() ) {
	// Стенд: без кэша HTML, чтобы правки были видны сразу.
	amb_site_mode_default( 'WP_ENVIRONMENT_TYPE', 'staging' );

	if ( amb_site_mode_is_public_review_host() ) {
		// Локальная разработка и превью: сайт открыт для просмотра,
		// но закрыт от поисковых систем.
		amb_site_mode_default( 'AMB_PRIVATE_SITE', false );
		amb_site_mode_default( 'AMB_NOINDEX_ONLY', true );
	} else {
		// Боевой стенд (*.iaglobus.ru): сайт под паролем, только для своих.
		// Вход — /wp-login.php; ИИ ходит с паролем приложения (amb-private-mode.php).
		amb_site_mode_default( 'AMB_PRIVATE_SITE', true );
		amb_site_mode_default( 'AMB_NOINDEX_ONLY', false );
	}
}
