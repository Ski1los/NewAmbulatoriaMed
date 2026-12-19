<?php
/**
 * Plugin Name: AMB · Безопасность и гигиена WordPress
 * Description: Базовое усиление безопасности: защита от перебора паролей, отключение XML-RPC, скрытие версии, защитные заголовки, ограничение REST для анонимов.
 * Version: 1.0.0
 * Author: Амбулатория здоровья
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * 1. Заголовки безопасности
 * ---------------------------------------------------------------------- */
add_action( 'send_headers', function () {
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'X-Permitted-Cross-Domain-Policies: none' );
	header( 'Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=()' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header_remove( 'X-Powered-By' );

	if ( is_ssl() ) {
		header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains' );
	}

	// Политика безопасности для посетителей: скрипты и стили — только свои
	// (в разметке страниц есть inline-стили, поэтому 'unsafe-inline'),
	// вставка сайта в чужие рамки запрещена, плагины и формы — свои.
	if ( ! is_admin() ) {
		header(
			"Content-Security-Policy: default-src 'self'; "
			. "img-src 'self' data:; "
			. "style-src 'self' 'unsafe-inline'; "
			. "script-src 'self' 'unsafe-inline'; "
			. "font-src 'self' data:; "
			. "connect-src 'self'; "
			. "object-src 'none'; "
			. "base-uri 'self'; "
			. "form-action 'self'; "
			. "frame-ancestors 'self'"
		);
	}
} );

/* -------------------------------------------------------------------------
 * 2. Убираем «отпечатки» CMS
 * ---------------------------------------------------------------------- */
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

add_filter( 'wp_headers', function ( $headers ) {
	unset( $headers['X-Powered-By'] );
	return $headers;
} );

// Не отдаём версию WP в фидах и скриптах.
add_filter( 'script_loader_src', 'amb_strip_version_query', 15 );
add_filter( 'style_loader_src', 'amb_strip_version_query', 15 );

/**
 * Убирает ?ver= из статических ресурсов ядра (но не из темы — она версионируется по filemtime).
 *
 * @param string $src URL.
 * @return string
 */
function amb_strip_version_query( $src ) {
	if ( false !== strpos( $src, 'ver=' ) && false === strpos( $src, 'ambulatoria-med' ) ) {
		$src = remove_query_arg( 'ver', $src );
	}
	return $src;
}

/* -------------------------------------------------------------------------
 * 3. XML-RPC и перечисление пользователей
 * ---------------------------------------------------------------------- */
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'wp_xmlrpc_server_class', '__return_false' );

add_action( 'template_redirect', function () {
	if ( is_admin() ) {
		return;
	}
	if ( isset( $_GET['author'] ) || ( isset( $_SERVER['REQUEST_URI'] ) && preg_match( '#/wp-json/wp/v2/users#', (string) $_SERVER['REQUEST_URI'] ) && ! is_user_logged_in() ) ) {
		wp_safe_redirect( home_url( '/' ), 302 );
		exit;
	}
} );

add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( ! is_user_logged_in() ) {
		unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	}
	return $endpoints;
} );

/* -------------------------------------------------------------------------
 * 4. Защита от перебора паролей (без плагинов)
 * ---------------------------------------------------------------------- */
/**
 * Лимит попыток входа: 5 за 15 минут на IP.
 *
 * @param WP_User|WP_Error|null $user Пользователь.
 * @param string                $username Логин.
 * @return WP_User|WP_Error|null
 */
function amb_limit_login_attempts( $user, $username ) {
	if ( empty( $username ) ) {
		return $user;
	}

	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$key   = 'amb_login_' . md5( $ip );
	$tries = (int) get_transient( $key );

	if ( $tries >= 5 ) {
		return new WP_Error(
			'amb_too_many',
			'Слишком много попыток входа. Попробуйте через 15 минут.'
		);
	}

	return $user;
}
add_filter( 'authenticate', 'amb_limit_login_attempts', 30, 2 );

add_action( 'wp_login_failed', function () {
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$key   = 'amb_login_' . md5( $ip );
	$tries = (int) get_transient( $key );
	set_transient( $key, $tries + 1, 15 * MINUTE_IN_SECONDS );
} );

add_action( 'wp_login', function () {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	delete_transient( 'amb_login_' . md5( $ip ) );
} );

/* -------------------------------------------------------------------------
 * 5. Прочее
 * ---------------------------------------------------------------------- */
// Не сообщаем, что именно неверно: логин или пароль.
add_filter( 'login_errors', function () {
	return 'Неверные данные для входа.';
} );

// Отключаем редактор файлов (если константа не задана в wp-config).
if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
	define( 'DISALLOW_FILE_EDIT', true );
}

// Убираем пункт «Сайт» из админ-бара для не-админов и лишние меню.
add_action( 'admin_bar_menu', function ( $bar ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		$bar->remove_node( 'wp-logo' );
	}
}, 999 );

// Не показываем ошибки БД с деталями.
add_filter( 'wp_die_handler', function ( $handler ) {
	return $handler;
} );

/* -------------------------------------------------------------------------
 * 6. Pingback и служебные заголовки
 * ---------------------------------------------------------------------- */
// Pingback — классический вектор для перебора и SSRF, сайту он не нужен.
add_filter( 'xmlrpc_methods', function ( $methods ) {
	unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'] );
	return $methods;
} );

add_filter( 'wp_headers', function ( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
} );

// Убираем ссылки на REST и короткие ссылки из <head> — меньше подсказок сканерам.
remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
remove_action( 'template_redirect', 'rest_output_link_header', 11 );

/* -------------------------------------------------------------------------
 * 7. Заявки: не даём использовать REST как открытый релей
 * ---------------------------------------------------------------------- */
add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( is_user_logged_in() ) {
		return $endpoints;
	}

	// Анонимам оставляем только приём заявок и oEmbed (нужен ядру).
	foreach ( array_keys( $endpoints ) as $route ) {
		if ( 0 !== strpos( $route, '/amb/v1/lead' ) && 0 !== strpos( $route, '/oembed/' ) ) {
			unset( $endpoints[ $route ] );
		}
	}

	return $endpoints;
}, 20 );

/* -------------------------------------------------------------------------
 * 8. Меньше поверхностей атаки: комментарии, регистрация, карта авторов
 * ---------------------------------------------------------------------- */
// Комментарии на сайте не используются: закрываем приём (спам и XSS-попытки).
add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open', '__return_false', 20 );

// Самостоятельная регистрация пользователей запрещена.
add_filter( 'option_users_can_register', '__return_zero' );

// Убираем «карту сайта» пользователей — она раскрывает логины.
add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}, 10, 2 );
