<?php
/**
 * Типы контента клиники: врачи, отзывы, программы, прайс-позиции.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * Регистрация типов записей.
 *
 * @return void
 */
function amb_register_post_types() {
	$common = array(
		'public'              => true,
		'show_in_rest'        => true,
		'has_archive'         => false,
		'exclude_from_search' => true,
		'menu_icon'           => 'dashicons-groups',
		'supports'            => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
	);

	register_post_type( 'amb_doctor', array_merge( $common, array(
		'labels'      => array(
			'name'          => 'Врачи',
			'singular_name' => 'Врач',
			'add_new_item'  => 'Добавить врача',
			'edit_item'     => 'Редактировать врача',
		),
		'rewrite'     => array( 'slug' => 'vrachi', 'with_front' => false ),
		'menu_icon'   => 'dashicons-businessperson',
		'supports'    => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
	) ) );

	register_post_type( 'amb_review', array_merge( $common, array(
		'labels'      => array(
			'name'          => 'Отзывы',
			'singular_name' => 'Отзыв',
			'add_new_item'  => 'Добавить отзыв',
		),
		'rewrite'     => array( 'slug' => 'otzyvy', 'with_front' => false ),
		'menu_icon'   => 'dashicons-star-filled',
		'supports'    => array( 'title', 'editor', 'page-attributes' ),
	) ) );

	register_post_type( 'amb_program', array_merge( $common, array(
		'labels'      => array(
			'name'          => 'Программы и тарифы',
			'singular_name' => 'Программа',
			'add_new_item'  => 'Добавить программу',
		),
		'rewrite'     => array( 'slug' => 'programmy', 'with_front' => false ),
		'menu_icon'   => 'dashicons-tag',
		'supports'    => array( 'title', 'editor', 'page-attributes' ),
	) ) );

	register_post_type( 'amb_price_item', array_merge( $common, array(
		'labels'      => array(
			'name'          => 'Прайс-лист',
			'singular_name' => 'Позиция прайса',
			'add_new_item'  => 'Добавить позицию',
		),
		'rewrite'     => array( 'slug' => 'uslugi', 'with_front' => false ),
		'menu_icon'   => 'dashicons-list-view',
		'supports'    => array( 'title', 'page-attributes' ),
	) ) );
}
add_action( 'init', 'amb_register_post_types' );

/**
 * Мета-поля (доступны через REST — важно для ИИ-агента).
 *
 * @return void
 */
function amb_register_meta() {
	$fields = array(
		'amb_doctor' => array(
			'role'       => 'string',
			'credentials'=> 'string',
			'experience' => 'string',
			'tags'       => 'string',
		),
		'amb_review' => array(
			'rating'     => 'string',
			'source'     => 'string',
			'source_url' => 'string',
			'review_date'=> 'string',
		),
		'amb_program' => array(
			'price'      => 'string',
			'unit'       => 'string',
			'features'   => 'string',
			'featured'   => 'boolean',
			'badge'      => 'string',
			'group'      => 'string',
		),
		'amb_price_item' => array(
			'group'      => 'string',
			'price'      => 'string',
			'unit'       => 'string',
			'duration'   => 'string',
			'note'       => 'string',
		),
		'post' => array(
			'amb_source' => 'string',
			'amb_reviewed_by' => 'string',
			'amb_meta_description' => 'string',
		),
		'page' => array(
			'amb_meta_description' => 'string',
		),
	);

	foreach ( $fields as $type => $keys ) {
		foreach ( $keys as $key => $schema ) {
			register_post_meta( $type, $key, array(
				'type'              => $schema,
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'boolean' === $schema ? 'rest_sanitize_boolean' : 'wp_kses_post',
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
			) );
		}
	}
}
add_action( 'init', 'amb_register_meta' );

/**
 * Колонки в админке для удобства контент-менеджера.
 *
 * @param array $columns Колонки.
 * @return array
 */
function amb_admin_columns( $columns ) {
	$screen = get_current_screen();
	if ( $screen && 'amb_doctor' === $screen->post_type ) {
		$columns['amb_role'] = 'Специальность';
	}
	if ( $screen && 'amb_review' === $screen->post_type ) {
		$columns['amb_rating'] = 'Оценка';
	}
	if ( $screen && 'amb_program' === $screen->post_type ) {
		$columns['amb_price'] = 'Цена';
	}
	return $columns;
}
add_filter( 'manage_posts_columns', 'amb_admin_columns' );

/**
 * Значения кастомных колонок.
 *
 * @param string $column  Колонка.
 * @param int    $post_id ID.
 * @return void
 */
function amb_admin_column_value( $column, $post_id ) {
	if ( 'amb_role' === $column ) {
		echo esc_html( (string) get_post_meta( $post_id, 'role', true ) );
	}
	if ( 'amb_rating' === $column ) {
		echo esc_html( (string) get_post_meta( $post_id, 'rating', true ) );
	}
	if ( 'amb_price' === $column ) {
		echo esc_html( amb_price_format( (float) get_post_meta( $post_id, 'price', true ) ) . ' ₽' );
	}
}
add_action( 'manage_posts_custom_column', 'amb_admin_column_value', 10, 2 );

/**
 * Разрешаем агенту задавать шаблон страницы через REST-поле amb_template.
 *
 * @param WP_Post         $post    Страница.
 * @param WP_REST_Request $request Запрос.
 * @param bool            $creating Создание.
 * @return void
 */
function amb_rest_set_page_template( $post, $request, $creating ) {
	$template = $request->get_param( 'amb_template' );
	if ( is_string( $template ) && '' !== $template ) {
		update_post_meta( $post->ID, '_wp_page_template', sanitize_text_field( $template ) );
	}
}
add_action( 'rest_after_insert_page', 'amb_rest_set_page_template', 10, 3 );
