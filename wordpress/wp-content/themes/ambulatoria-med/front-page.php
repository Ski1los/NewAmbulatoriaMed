<?php
/**
 * Главная страница сайта.
 *
 * Контент главной собирается в обычной странице WordPress (шаблон «Лендинг»),
 * поэтому маркетолог может менять секции без правок кода.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

$front_id = (int) get_option( 'page_on_front' );

// Если главной назначен шаблон референса — рендерим его напрямую.
if ( $front_id && 'templates/ref.php' === get_page_template_slug( $front_id ) ) {
	include get_theme_file_path( 'templates/ref.php' );
	return;
}

get_header();

if ( $front_id && get_post_status( $front_id ) === 'publish' ) {
	$query = new WP_Query( array(
		'page_id'        => $front_id,
		'posts_per_page' => 1,
	) );

	while ( $query->have_posts() ) :
		$query->the_post();
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'page-front' ); ?>>
			<?php
			the_content();
			?>
		</article>
		<?php
	endwhile;
	wp_reset_postdata();
} else {
	get_template_part( 'template-parts/fallback', 'home' );
}

get_footer();
