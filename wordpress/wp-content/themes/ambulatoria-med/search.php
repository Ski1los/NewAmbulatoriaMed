<?php
/**
 * Результаты поиска в дизайне референса.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

$amb_query = get_search_query();
$amb_found = (int) $GLOBALS['wp_query']->found_posts;

amb_ref_document_start();
amb_ref_posts_screen(
	sprintf( 'Поиск: «%s»', $amb_query ),
	sprintf( 'Найдено материалов: %d', $amb_found ),
	true
);
amb_ref_document_end();
