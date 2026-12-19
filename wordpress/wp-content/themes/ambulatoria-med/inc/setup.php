<?php
/**
 * Базовая настройка темы.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * Регистрация возможностей темы.
 *
 * @return void
 */
function amb_setup() {
	load_theme_textdomain( 'ambulatoria', AMB_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'custom-logo', array(
		'height'      => 64,
		'width'       => 240,
		'flex-height' => true,
		'flex-width'  => true,
	) );

	add_editor_style( 'assets/css/editor.css' );

	add_image_size( 'amb-card', 720, 460, true );
	add_image_size( 'amb-hero', 1200, 1200, false );
	add_image_size( 'amb-wide', 1600, 900, true );

	register_nav_menus( array(
		'primary'   => 'Главное меню',
		'footer-srv'=> 'Футер: услуги',
		'footer-info'=> 'Футер: информация',
		'legal'     => 'Юридические ссылки',
	) );
}
add_action( 'after_setup_theme', 'amb_setup' );

/**
 * Ширина контента.
 *
 * @return void
 */
function amb_content_width() {
	$GLOBALS['content_width'] = 820;
}
add_action( 'after_setup_theme', 'amb_content_width', 0 );

/**
 * Дополнительные классы body.
 *
 * @param array $classes Классы.
 * @return array
 */
function amb_body_classes( $classes ) {
	if ( is_singular() && has_post_thumbnail() ) {
		$classes[] = 'has-hero-image';
	}
	if ( is_page_template( 'templates/landing.php' ) ) {
		$classes[] = 'is-landing';
	}
	return $classes;
}
add_filter( 'body_class', 'amb_body_classes' );

/**
 * Убираем лишнее из <head> — скорость и приватность.
 *
 * @return void
 */
function amb_clean_head() {
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
	remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head', 10 );
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'feed_links_extra', 3 );
}
add_action( 'init', 'amb_clean_head' );

/**
 * Меню по умолчанию, если в админке ещё не настроено.
 *
 * @return void
 */
function amb_fallback_menu() {
	$items = array(
		'Вывод из запоя'             => '/vyvod-iz-zapoya/',
		'Кодирование от алкоголя'    => '/kodirovanie-ot-alkogolya/',
		'Лечение алкоголизма'        => '/lechenie-alkogolizma/',
		'Наркология'                 => '/narkologicheskaya-pomosch/',
		'Психиатрия'                 => '/lechenie-psihicheskih-rasstroystv/',
		'Цены'                       => '/ceny/',
		'Новости'                    => '/news/',
		'Контакты'                   => '/kontakty/',
	);

	echo '<ul id="primary-menu" class="menu">';
	foreach ( $items as $label => $path ) {
		printf(
			'<li class="menu-item"><a href="%s">%s</a></li>',
			esc_url( home_url( $path ) ),
			esc_html( $label )
		);
	}
	echo '</ul>';
}

/**
 * Размеры изображений в JSON-LD/OG по умолчанию.
 *
 * @return string
 */
function amb_default_image() {
	$id = (int) get_theme_mod( 'custom_logo' );
	if ( $id ) {
		$src = wp_get_attachment_image_url( $id, 'full' );
		if ( $src ) {
			return $src;
		}
	}
	return AMB_URI . '/assets/img/og-default.jpg';
}
