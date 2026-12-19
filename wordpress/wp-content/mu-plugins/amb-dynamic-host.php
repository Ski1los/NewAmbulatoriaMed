<?php
/**
 * Plugin Name: AMB · Динамический адрес сайта (только для стендов)
 * Description: Позволяет открывать один и тот же стенд по разным адресам (localhost, превью-домен, IP) без «канонических» редиректов. На продакшене не активен.
 * Version: 1.0.0
 * Author: Амбулатория здоровья
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * Хост, для которого разрешён динамический адрес.
 *
 * @return bool
 */
function amb_is_dev_host() {
	if ( defined( 'AMB_DYNAMIC_HOST' ) ) {
		return (bool) AMB_DYNAMIC_HOST;
	}

	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';

	foreach ( array( 'localhost', '127.0.0.1', '.e2b.app', '.local', ':9400', ':8080' ) as $needle ) {
		if ( false !== strpos( $host, $needle ) ) {
			return true;
		}
	}

	return false;
}


/**
 * Хост открывается через HTTPS-прокси (превью-домены), хотя до PHP
 * запрос доходит по http.
 *
 * @return bool
 */
function amb_is_proxy_host() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';
	return (bool) preg_match( '/\.(e2b\.app|e2b\.dev|vercel\.app|ngrok\.io)(:\d+)?$/', $host );
}


/**
 * Запрос пришёл на локальный адрес?
 *
 * @return bool
 */
function amb_is_loopback_host() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';
	return (bool) preg_match( '/^(127\.0\.0\.1|localhost|\[::1\])(:\d+)?$/', $host );
}

/**
 * Текущая схема запроса (с учётом прокси).
 *
 * @return string
 */
function amb_request_scheme() {
	// Локальный стенд без TLS: всегда http, иначе редиректы уводят на https://127.0.0.1
	if ( amb_is_loopback_host() ) {
		return 'http';
	}

	if ( ! empty( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ) {
		$proto = strtolower( (string) $_SERVER['HTTP_X_FORWARDED_PROTO'] );
		return 'https' === $proto ? 'https' : 'http';
	}
	if ( ! empty( $_SERVER['HTTPS'] ) && 'off' !== $_SERVER['HTTPS'] ) {
		return 'https';
	}

	// Внешний домен превью открывается по HTTPS, даже если до PHP запрос дошёл
	// по http: иначе браузер заблокирует стили как mixed content.
	// На обычном хостинге без сертификата схему не подменяем — иначе сайт
	// начнёт редиректить на https и отдаст ERR_SSL_UNRECOGNIZED_NAME_ALERT.
	return amb_is_proxy_host() ? 'https' : 'http';
}

/**
 * Подменяем home/siteurl на текущий хост стенда.
 *
 * @param string $value  Значение опции.
 * @param string $option Имя опции.
 * @return string
 */
function amb_dynamic_site_url( $value, $option ) {
	if ( is_admin() && ! wp_doing_ajax() && ! amb_is_dev_host() ) {
		return $value;
	}
	if ( ! amb_is_dev_host() || empty( $_SERVER['HTTP_HOST'] ) ) {
		return $value;
	}
	if ( empty( $_SERVER['HTTP_HOST'] ) ) {
		return $value;
	}

	return amb_request_scheme() . '://' . sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) );
}
add_filter( 'option_home', 'amb_dynamic_site_url', 20, 2 );
add_filter( 'option_siteurl', 'amb_dynamic_site_url', 20, 2 );

/**
 * Не уводить на «канонический» хост, если стенд открыт по другому адресу.
 *
 * WordPress хранит абсолютный home (WP_HOME), поэтому запрос по превью-домену
 * иначе получает 301 на сохранённый адрес — и это ломает превью.
 *
 * @param string|false $redirect  Куда редиректить.
 * @param string       $requested Запрошенный адрес.
 * @return string|false
 */
function amb_skip_host_canonical( $redirect, $requested ) {
	$home_host    = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	$request_host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';

	if ( $home_host && $request_host && strtolower( $home_host ) !== $request_host ) {
		return false;
	}

	return $redirect;
}
add_filter( 'redirect_canonical', 'amb_skip_host_canonical', 10, 2 );

/**
 * Адрес сайта, сохранённый в WordPress (константа WP_HOME на стенде Playground).
 *
 * @return array{0: string[], 1: string}
 */
function amb_host_rewrite_rules() {
	$scheme = amb_request_scheme();
	$host   = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';

	if ( ! $host ) {
		return array( array(), '' );
	}

	$target = $scheme . '://' . $host;

	$origins = array_unique(
		array_filter(
			array(
				untrailingslashit( home_url( '/' ) ),
				untrailingslashit( site_url( '/' ) ),
				'http://localhost:9400',
				'http://127.0.0.1:9400',
				'http://localhost:9401',
				'http://127.0.0.1:9401',
				'https://localhost:9400',
				'https://127.0.0.1:9400',
			)
		)
	);

	return array( $origins, $target );
}

/**
 * Сделать адреса в разметке относительными (от корня сайта).
 *
 * Так превью не зависит от того, какой домен и порт реально видит браузер:
 * стили, картинки и ссылки всегда грузятся с того же адреса, что и страница.
 *
 * @param string $html Разметка или адрес.
 * @return string
 */
function amb_rewrite_hosts( $html ) {
	// На реальном домене адреса не трогаем: там WordPress работает штатно.
	if ( ! amb_is_dev_host() ) {
		return $html;
	}

	list( $origins, $target ) = amb_host_rewrite_rules();

	foreach ( $origins as $origin ) {
		if ( ! $origin ) {
			continue;
		}
		// сначала «схлопываем» самый частый вариант с корнем,
		// чтобы получить /path, а не //path
		$html = str_replace( $origin . '/', '/', $html );
		$html = str_replace( $origin, '', $html );

		// тот же адрес в URL-кодировке (oEmbed, share-ссылки)
		$encoded = str_replace( array( ':', '/' ), array( '%3A', '%2F' ), $origin );
		$html    = str_replace( $encoded . '%2F', '/', $html );
		$html    = str_replace( $encoded, '', $html );
	}

	if ( '' !== $target ) {
		// адрес сайта без пути (canonical, og:url, JSON-LD) → корень
		$html = str_replace( 'content=""', 'content="/"', $html );
	}

	return $html;
}

/**
 * Буферизуем вывод, чтобы подменить адрес во всей странице (ссылки, ассеты, og:url).
 *
 * @return void
 */
function amb_start_host_buffer() {
	// В Playground PHP_SAPI тоже 'cli', поэтому ориентируемся на наличие Host.
	if ( empty( $_SERVER['HTTP_HOST'] ) ) {
		return;
	}

	// Стенды только: на боевом домене не буферизуем вывод вообще.
	if ( ! amb_is_dev_host() ) {
		return;
	}

	// REST и фиды отдают абсолютные адреса по спецификации — их не трогаем.
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return;
	}

	ob_start(
		function ( $buffer ) {
			return amb_rewrite_hosts( $buffer );
		}
	);
}
add_action( 'init', 'amb_start_host_buffer', 0 );

/**
 * Редиректы WordPress тоже должны вести на актуальный адрес.
 *
 * @param string $location Адрес.
 * @return string
 */
function amb_rewrite_host_redirect( $location ) {
	return amb_rewrite_hosts( (string) $location );
}
add_filter( 'wp_redirect', 'amb_rewrite_host_redirect', 999 );
add_filter( 'wp_safe_redirect_fallback', 'amb_rewrite_host_redirect', 999 );

// Внешний домен превью работает по HTTPS, даже если прокси передал запрос по http.
// Только прокси-хосты: на хостинге без сертификата HTTPS не выдумываем.
if (
	amb_is_dev_host()
	&& amb_is_proxy_host()
	&& ! amb_is_loopback_host()
	&& empty( $_SERVER['HTTP_X_FORWARDED_PROTO'] )
	&& empty( $_SERVER['HTTPS'] )
) {
	$_SERVER['HTTPS'] = 'on';
}

/**
 * На стенде запрещаем кэшировать HTML: правки должны быть видны сразу.
 *
 * @return void
 */
function amb_dev_no_cache_headers() {
	if ( function_exists( 'wp_get_environment_type' ) && 'production' === wp_get_environment_type() ) {
		return;
	}

	header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
	header( 'Pragma: no-cache' );
}
add_action( 'send_headers', 'amb_dev_no_cache_headers', 99 );

/**
 * На стенде встраиваем стили темы прямо в страницу.
 *
 * Если браузер открывает превью не по «каноничному» адресу, отдельный
 * запрос за style.css может не дойти — страница останется без оформления.
 * На продакшене ничего не меняется: там обычный <link> и кэш.
 *
 * @return void
 */
function amb_inline_theme_css() {
	if ( function_exists( 'wp_get_environment_type' ) && 'production' === wp_get_environment_type() ) {
		return;
	}

	if ( function_exists( 'amb_is_ref_page' ) && amb_is_ref_page() ) {
		return;
	}

	$file = get_theme_file_path( 'style.css' );

	if ( ! file_exists( $file ) ) {
		return;
	}

	// дескриптор темы — amb-main (в разметке он превращается в amb-main-css)
	if ( wp_style_is( 'amb-main', 'enqueued' ) ) {
		wp_dequeue_style( 'amb-main' );
		wp_deregister_style( 'amb-main' );
	}

	wp_register_style( 'amb-main-inline', false, array(), AMB_VERSION );
	wp_enqueue_style( 'amb-main-inline' );
	wp_add_inline_style( 'amb-main-inline', (string) file_get_contents( $file ) );
}
add_action( 'wp_enqueue_scripts', 'amb_inline_theme_css', 100 );

/**
 * Диагностический лог запросов на стенде (первые 200 КБ).
 *
 * Помогает понять, какие адреса реально запрашивает браузер в превью.
 *
 * @return void
 */
function amb_dev_request_log() {
	if ( function_exists( 'wp_get_environment_type' ) && 'production' === wp_get_environment_type() ) {
		return;
	}
	if ( empty( $_SERVER['REQUEST_URI'] ) || empty( $_SERVER['HTTP_HOST'] ) ) {
		return;
	}

	$file = WP_CONTENT_DIR . '/amb-requests.log';
	if ( file_exists( $file ) && filesize( $file ) > 200 * 1024 ) {
		return;
	}

	$line = sprintf(
		"%s\t%s\t%s\t%s\t%s\n",
		gmdate( 'H:i:s' ),
		$_SERVER['REQUEST_METHOD'] ?? '',
		$_SERVER['REQUEST_URI'] ?? '',
		$_SERVER['HTTP_HOST'] ?? '',
		substr( (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ), 0, 60 )
	);

	@file_put_contents( $file, $line, FILE_APPEND );
}
add_action( 'init', 'amb_dev_request_log', 1 );
