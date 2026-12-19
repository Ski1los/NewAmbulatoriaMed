<?php
/**
 * Интеграция с редактором блоков: категория паттернов, стили блоков.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * Категория паттернов «Амбулатория».
 *
 * @param array $categories Категории.
 * @return array
 */
function amb_pattern_category( $categories ) {
	return array_merge(
		array(
			array(
				'slug'  => 'ambulatoria',
				'title' => 'Амбулатория: секции сайта',
			),
		),
		$categories
	);
}
add_filter( 'block_categories_all', 'amb_pattern_category' );

/**
 * Стили блоков.
 *
 * @return void
 */
function amb_register_block_styles() {
	if ( ! function_exists( 'register_block_style' ) ) {
		return;
	}

	register_block_style( 'core/table', array(
		'name'  => 'amb-price',
		'label' => 'Прайс клиники',
	) );

	register_block_style( 'core/group', array(
		'name'  => 'amb-section',
		'label' => 'Секция с отступами',
	) );

	register_block_style( 'core/heading', array(
		'name'  => 'amb-eyebrow',
		'label' => 'Надзаголовок',
	) );
}
add_action( 'init', 'amb_register_block_styles' );

/**
 * Разрешаем нужные блоки и убираем лишние (по желанию).
 *
 * @param array                   $allowed Список.
 * @param WP_Block_Editor_Context $context Контекст.
 * @return array
 */
function amb_allowed_blocks( $allowed, $context ) {
	return $allowed;
}
add_filter( 'allowed_block_types_all', 'amb_allowed_blocks', 10, 2 );

/**
 * Стандартные настройки палитры для редактора (в дополнение к theme.json).
 *
 * @return void
 */
function amb_editor_assets() {
	wp_enqueue_style(
		'amb-editor',
		AMB_URI . '/assets/css/editor.css',
		array(),
		amb_asset_version( 'assets/css/editor.css' )
	);
}
add_action( 'enqueue_block_editor_assets', 'amb_editor_assets' );

/**
 * Паттерны ищутся в /patterns автоматически (WP 6.0+), но для классических
 * тем добавим явную регистрацию на случай старой версии.
 *
 * @return void
 */
function amb_register_patterns_manually() {
	if ( ! function_exists( 'register_block_pattern' ) || function_exists( 'wp_get_theme_directory_pattern_slugs' ) ) {
		return;
	}
}
add_action( 'init', 'amb_register_patterns_manually' );
