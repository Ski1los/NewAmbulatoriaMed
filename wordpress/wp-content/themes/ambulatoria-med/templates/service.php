<?php
/**
 * Template Name: Сервисный лендинг
 * Template Post Type: page
 *
 * Страница услуги: hero, калькулятор, цены, FAQ, врачи, отзывы.
 * Контент собирается из секций-паттернов в редакторе блоков.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<?php amb_breadcrumbs(); ?>

<?php
while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'page-service' ); ?>>
		<?php the_content(); ?>
	</article>
	<?php
endwhile;
?>

<?php
get_footer();
