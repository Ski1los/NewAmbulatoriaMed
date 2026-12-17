<?php
/**
 * Резервный шаблон.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<section class="amb-section">
	<div class="amb-container">
		<?php if ( have_posts() ) : ?>
			<div class="amb-grid amb-grid--3">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/card', 'post' );
				endwhile;
				?>
			</div>
			<?php the_posts_pagination( array( 'mid_size' => 2, 'class' => 'pagination' ) ); ?>
		<?php else : ?>
			<h1>Материалов пока нет</h1>
			<p class="amb-lead">Загляните позже или позвоните нам: <a href="<?php echo esc_url( amb_phone_href() ); ?>"><?php echo esc_html( amb_phone() ); ?></a></p>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
