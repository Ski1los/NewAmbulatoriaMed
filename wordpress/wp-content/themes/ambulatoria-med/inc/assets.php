<?php
/**
 * Подключение стилей и скриптов.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * Версия файла для сброса кэша.
 *
 * @param string $rel Путь относительно темы.
 * @return string
 */
function amb_asset_version( $rel ) {
	$file = AMB_DIR . '/' . ltrim( $rel, '/' );
	return file_exists( $file ) ? (string) filemtime( $file ) : AMB_VERSION;
}

/**
 * Фронтенд-ассеты.
 *
 * @return void
 */
function amb_enqueue_assets() {
	wp_enqueue_style(
		'amb-main',
		AMB_URI . '/style.css',
		array(),
		amb_asset_version( 'style.css' )
	);

	wp_enqueue_script(
		'amb-site',
		AMB_URI . '/assets/js/site.js',
		array(),
		amb_asset_version( 'assets/js/site.js' ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	wp_localize_script(
		'amb-site',
		'AMB',
		array(
			'restUrl' => esc_url_raw( rest_url() ),
			'home'    => esc_url_raw( home_url( '/' ) ),
			'phone'   => amb_phone(),
			'phoneHref' => amb_phone_href(),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'amb_enqueue_assets' );

/**
 * Preload ключевых ресурсов и шрифтов.
 *
 * @return void
 */
function amb_resource_hints() {
	echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
}
// Внешние шрифты не используем: системный стек быстрее и приватнее.
// add_action( 'wp_head', 'amb_resource_hints', 1 );

/**
 * Классы для ссылок «Вызвать врача» — событие для аналитики.
 *
 * @param string $content Контент.
 * @return string
 */
function amb_phone_link_attrs( $content ) {
	return $content;
}
add_filter( 'the_content', 'amb_phone_link_attrs', 20 );
