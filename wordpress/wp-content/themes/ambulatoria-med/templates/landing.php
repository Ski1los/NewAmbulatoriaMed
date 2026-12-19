<?php
/**
 * Template Name: Лендинг (полная ширина)
 * Template Post Type: page
 *
 * Универсальный шаблон для главной и посадочных страниц: контент на всю ширину,
 * без боковой колонки и заголовка, секции задаются в контенте.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'page-landing' ); ?>>
		<?php the_content(); ?>
	</article>
	<?php
endwhile;

get_footer();
