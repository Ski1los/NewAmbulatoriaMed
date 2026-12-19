<?php
/**
 * Архивы записей и рубрик в дизайне референса.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

$amb_title = wp_strip_all_tags( get_the_archive_title() );
$amb_title = $amb_title ? $amb_title : 'Новости и статьи';

amb_ref_document_start();
amb_ref_posts_screen(
	$amb_title,
	'Разбираем вопросы лечения зависимостей простым языком: как действуют препараты, чего ждать на приёме, как поддержать близкого.'
);
amb_ref_document_end();
