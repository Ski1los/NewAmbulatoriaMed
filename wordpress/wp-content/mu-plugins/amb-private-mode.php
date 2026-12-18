<?php
/**
 * Plugin Name: AMB · Приватный режим (стенд)
 * Description: Закрывает сайт от посторонних, пока он не готов к публикации: доступ только авторизованным пользователям, полный noindex, отключены фиды и sitemap. Включается константой AMB_PRIVATE_SITE в wp-config.php; AMB_NOINDEX_ONLY — сайт открыт, но закрыт от поисковиков.
 * Version: 1.0.0
 * Author: Амбулатория здоровья
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * Режим «сайт открыт, но не индексируется» (AMB_NOINDEX_ONLY).
 *
 * @return bool
 */
function amb_noindex_only() {
	if ( defined( 'AMB_NOINDEX_ONLY' ) && AMB_NOINDEX_ONLY ) {
		return true;
	}

	return defined( 'AMB_PRIVATE_SITE' ) && ! AMB_PRIVATE_SITE && defined( 'AMB_NOINDEX_ONLY' ) && AMB_NOINDEX_ONLY;
}

/**
 * Включён ли приватный режим (доступ только после входа).
 *
 * @return bool
 */
function amb_private_mode() {
	if ( amb_noindex_only() ) {
		return false;
	}

	if ( defined( 'AMB_PRIVATE_SITE' ) ) {
		return (bool) AMB_PRIVATE_SITE;
	}
	// По умолчанию: включён на стендах (*.iaglobus.ru, *.e2b.app, localhost).
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';
	foreach ( array( 'iaglobus.ru', 'localhost', '127.0.0.1', '.e2b.app', '.local' ) as $needle ) {
		if ( false !== strpos( $host, $needle ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Пути, доступные без авторизации.
 *
 * @return array
 */
function amb_private_allowed_paths() {
	$paths = array(
		'/wp-login.php',
		'/wp-admin/',
		'/wp-cron.php',
		'/wp-json/',
		'/robots.txt',
		'/favicon.ico',
	);

	/**
	 * Разрешить дополнительные публичные пути на стенде.
	 *
	 * @param array $paths Пути.
	 */
	return (array) apply_filters( 'amb_private_allowed_paths', $paths );
}

/**
 * Закрываем фронтенд от неавторизованных.
 *
 * @return void
 */
function amb_private_gate() {
	if ( ! amb_private_mode() || is_user_logged_in() ) {
		return;
	}

	if ( ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}

	if ( 'cli' === PHP_SAPI ) {
		return;
	}

	$request = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
	$path    = '/' . ltrim( (string) wp_parse_url( $request, PHP_URL_PATH ), '/' );

	foreach ( amb_private_allowed_paths() as $allowed ) {
		if ( 0 === strpos( $path, $allowed ) ) {
			return;
		}
	}

	// REST API с Application Password обрабатывается ядром (wp-json уже разрешён).
	$login_url = wp_login_url( home_url( $request ) );
	wp_safe_redirect( $login_url, 302 );
	exit;
}
add_action( 'template_redirect', 'amb_private_gate', 1 );

/**
 * Заголовки noindex для стенда.
 *
 * @return void
 */
function amb_private_headers() {
	if ( ! amb_private_mode() && ! amb_noindex_only() ) {
		return;
	}
	header( 'X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex', true );
	header( 'X-Robots-Tag: noindex', true ); // на случай, если сервер перезапишет первый.
}
add_action( 'send_headers', 'amb_private_headers' );

/**
 * Мета-тег robots в <head>: noindex для стенда и режима «только noindex».
 *
 * @param array $robots Директивы ядра.
 * @return array
 */
function amb_noindex_meta( $robots ) {
	if ( ! amb_private_mode() && ! amb_noindex_only() ) {
		return $robots;
	}

	return array(
		'noindex'      => true,
		'nofollow'     => true,
		'noarchive'    => true,
		'nosnippet'    => true,
		'noimageindex' => true,
	);
}
add_filter( 'wp_robots', 'amb_noindex_meta', 999 );

/**
 * Принудительно включаем «Попросить поисковые системы не индексировать сайт».
 *
 * @return void
 */
function amb_noindex_option() {
	if ( ! amb_private_mode() && ! amb_noindex_only() ) {
		return;
	}

	if ( '0' !== (string) get_option( 'blog_public' ) ) {
		update_option( 'blog_public', '0' );
	}
}
add_action( 'init', 'amb_noindex_option', 20 );

/**
 * robots.txt: полный запрет обхода на стенде.
 *
 * @param string $output Содержимое.
 * @param bool   $public Публичность.
 * @return string
 */
function amb_private_robots( $output, $public ) {
	if ( amb_private_mode() || amb_noindex_only() ) {
		return "User-agent: *\nDisallow: /\n";
	}
	return $output;
}
add_filter( 'robots_txt', 'amb_private_robots', 10, 2 );

/**
 * Отключаем sitemap ядра на стенде.
 *
 * @return void
 */
function amb_private_disable_sitemaps() {
	if ( amb_private_mode() || amb_noindex_only() ) {
		add_filter( 'wp_sitemaps_enabled', '__return_false' );
	}
}
add_action( 'init', 'amb_private_disable_sitemaps' );

/**
 * Убираем ссылки на фиды из <head> на стенде.
 *
 * @return void
 */
function amb_private_disable_feeds() {
	if ( ! amb_private_mode() && ! amb_noindex_only() ) {
		return;
	}
	remove_action( 'wp_head', 'feed_links', 2 );
	remove_action( 'wp_head', 'feed_links_extra', 3 );
}

/**
 * Стилизуем страницу входа под стенд.
 *
 * @return void
 */
function amb_login_notice() {
	if ( amb_private_mode() ) {
		echo '<div style="margin:0 0 16px;padding:12px 14px;border-radius:8px;background:#eff9f7;border:1px solid #d9eeea;color:#064a45;font-size:13px;line-height:1.5">'
			. 'Тестовый стенд. Доступ только для сотрудников клиники. Материалы не согласованы к публикации.'
			. '</div>';
	}
}
add_action( 'login_form', 'amb_login_notice' );
add_action( 'init', 'amb_private_disable_feeds' );
