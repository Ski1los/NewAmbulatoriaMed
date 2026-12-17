<?php
/**
 * Запуск импорта демо-контента из окружения без WP-CLI.
 *
 * Используется Playground/blueprint и локальным dev-сервером:
 *   require_once get_theme_file_path( 'tools/seed-run.php' );
 *
 * @package ambulatoria
 */

if ( ! defined( 'ABSPATH' ) ) {
	$wp_root = dirname( __DIR__, 5 ) . '/wp-load.php';
	if ( file_exists( $wp_root ) ) {
		require_once $wp_root;
	} else {
		fwrite( STDERR, "Не найден wp-load.php\n" );
		exit( 1 );
	}
}

if ( ! function_exists( 'amb_seed_all' ) ) {
	require_once get_theme_file_path( 'inc/seed.php' );
}

$report = amb_seed_all();

if ( PHP_SAPI === 'cli' ) {
	echo 'Импорт: ' . wp_json_encode( $report, JSON_UNESCAPED_UNICODE ) . "\n";
}
