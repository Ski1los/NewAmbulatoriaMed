<?php
/**
 * Plugin Name: AMB · REST для ИИ-агента
 * Description: Безопасные эндпоинты для мониторинга и публикации материалов: /wp-json/amb/v1/health и /amb/v1/status. Доступ — по Application Password пользователя с правами редактирования.
 * Version: 1.0.0
 * Author: Амбулатория здоровья
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', function () {
	register_rest_route( 'amb/v1', '/health', array(
		'methods'             => 'GET',
		'permission_callback' => function () {
			// Диагностика раскрывает версии ядра/плагинов — только администратор.
			return current_user_can( 'manage_options' );
		},
		'callback'            => function () {
			global $wp_version, $wpdb;

			$theme = wp_get_theme();
			$data  = array(
				'status'      => 'ok',
				'time'        => current_time( 'c' ),
				'wp'          => $wp_version,
				'php'         => PHP_VERSION,
				'theme'       => $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ),
				'site_url'    => home_url( '/' ),
				'private'     => function_exists( 'amb_private_mode' ) ? amb_private_mode() : null,
				'posts'       => (int) wp_count_posts( 'post' )->publish,
				'pages'       => (int) wp_count_posts( 'page' )->publish,
				'db_ok'       => (bool) $wpdb->get_var( 'SELECT 1' ),
				'debug_log'   => defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ? ( file_exists( WP_CONTENT_DIR . '/debug.log' ) ? filesize( WP_CONTENT_DIR . '/debug.log' ) : 0 ) : null,
				'plugins'     => array_map( function ( $plugin ) { return $plugin['Name'] . ' ' . $plugin['Version']; }, get_plugins() ),
				'cron'        => (bool) wp_next_scheduled( 'wp_version_check' ),
			);

			return new WP_REST_Response( $data, 200 );
		},
	) );

	register_rest_route( 'amb/v1', '/ping', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			return new WP_REST_Response( array( 'pong' => true, 'time' => time() ), 200 );
		},
	) );
} );

/**
 * Разрешаем загрузку .docx через REST только администраторам.
 *
 * @param array $mimes Типы.
 * @return array
 */
add_filter( 'upload_mimes', function ( $mimes ) {
	if ( current_user_can( 'manage_options' ) ) {
		$mimes['docx'] = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
	}
	return $mimes;
} );
