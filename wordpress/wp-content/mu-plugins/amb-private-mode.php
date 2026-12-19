<?php
/**
 * Plugin Name: AMB · Приватный режим (стенд)
 * Description: Закрывает сайт от посторонних, пока он не готов к публикации: доступ только авторизованным пользователям, полный noindex, отключены фиды и sitemap. Включается константой AMB_PRIVATE_SITE в wp-config.php; AMB_NOINDEX_ONLY — сайт открыт, но закрыт от поисковиков.
 * Version: 1.1.0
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
	// Принудительно закрытый сайт: режим «только noindex» не действует.
	if ( defined( 'AMB_FORCE_PRIVATE' ) && AMB_FORCE_PRIVATE ) {
		return false;
	}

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
	// Сайт под паролем включается файлом mu-plugins/amb-mode-private.php
	// (или константой AMB_FORCE_PRIVATE) — это главнее wp-config.php,
	// чтобы режимом можно было управлять выкладкой, не трогая конфиг сервера.
	if ( defined( 'AMB_FORCE_PRIVATE' ) && AMB_FORCE_PRIVATE ) {
		return true;
	}

	// Явная настройка в wp-config.php — главнее умолчаний.
	if ( defined( 'AMB_PRIVATE_SITE' ) ) {
		return (bool) AMB_PRIVATE_SITE;
	}

	if ( amb_noindex_only() ) {
		return false;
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
 * Заголовок Authorization из запроса (учитываем варианты от Apache/CGI).
 *
 * @return string
 */
function amb_private_auth_header() {
	foreach ( array( 'HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION' ) as $key ) {
		if ( ! empty( $_SERVER[ $key ] ) ) {
			return (string) $_SERVER[ $key ];
		}
	}

	if ( function_exists( 'getallheaders' ) ) {
		foreach ( getallheaders() as $name => $value ) {
			if ( 'authorization' === strtolower( (string) $name ) ) {
				return (string) $value;
			}
		}
	}

	return '';
}

/**
 * Вход по паролю приложения (Application Password) прямо в заголовке запроса.
 *
 * Нужен, чтобы ИИ-агент и внешние проверки могли читать страницы закрытого
 * стенда тем же паролем, которым пользуются для REST. Пароль отзывается
 * в профиле пользователя, поэтому доступ можно выключить в один клик.
 *
 * @return bool
 */
function amb_private_app_password_login() {
	if ( is_user_logged_in() ) {
		return true;
	}

	$header = amb_private_auth_header();
	if ( 0 !== stripos( $header, 'basic ' ) ) {
		return false;
	}

	// Ограничитель перебора: 10 неудачных попыток с адреса за 15 минут.
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$key   = 'amb_private_fail_' . md5( $ip );
	$fails = (int) get_transient( $key );

	if ( $fails >= 10 ) {
		return false;
	}

	$decoded = base64_decode( substr( $header, 6 ) );
	if ( ! is_string( $decoded ) || false === strpos( $decoded, ':' ) ) {
		return false;
	}

	list( $login, $password ) = explode( ':', $decoded, 2 );
	$login                    = sanitize_user( $login, true );

	if ( '' === $login || '' === $password || ! function_exists( 'wp_authenticate_application_password' ) ) {
		return false;
	}

	$user = wp_authenticate_application_password( null, $login, $password );
	if ( $user instanceof WP_User ) {
		wp_set_current_user( $user->ID );
		delete_transient( $key );
		return true;
	}

	set_transient( $key, $fails + 1, 15 * MINUTE_IN_SECONDS );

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
	if ( ! amb_private_mode() ) {
		return;
	}

	// Авторизованный пользователь или запрос с паролем приложения — пускаем.
	if ( amb_private_app_password_login() ) {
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

	// REST без авторизации: отвечаем 401, а не редиректом — клиентам так понятнее,
	// и данные закрытого стенда наружу не уходят. С паролем приложения запрос
	// уже пропущен выше (amb_private_app_password_login).
	if ( 0 === strpos( $path, '/wp-json/' ) ) {
		status_header( 401 );
		header( 'Content-Type: application/json; charset=utf-8' );
		echo wp_json_encode(
			array(
				'code'    => 'amb_stand_closed',
				'message' => 'Стенд закрыт: нужна авторизация.',
				'data'    => array( 'status' => 401 ),
			)
		);
		exit;
	}

	$login_url = wp_login_url( home_url( $request ) );
	wp_safe_redirect( $login_url, 302 );
	exit;
}
add_action( 'template_redirect', 'amb_private_gate', 1 );

/**
 * REST API закрытого стенда: без авторизации — 401.
 *
 * template_redirect на REST-запросы не срабатывает, поэтому закрываем отдельно.
 * Пароль приложения (Authorization: Basic) и вход в админку по-прежнему работают —
 * на них держатся правки контента ИИ-агентом.
 *
 * @param WP_Error|true|null $result Результат предыдущих проверок.
 * @return WP_Error|true|null
 */
function amb_private_rest_guard( $result ) {
	if ( ! amb_private_mode() ) {
		return $result;
	}

	if ( amb_private_app_password_login() ) {
		return $result;
	}

	return new WP_Error(
		'amb_stand_closed',
		'Стенд закрыт: нужна авторизация.',
		array( 'status' => 401 )
	);
}
add_filter( 'rest_authentication_errors', 'amb_private_rest_guard', 99 );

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
