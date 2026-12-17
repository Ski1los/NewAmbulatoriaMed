<?php
/**
 * Результаты поиска.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

get_header();
amb_breadcrumbs();
?>

<section class="amb-section">
	<div class="amb-container">
		<header class="amb-section-head">
			<span class="amb-eyebrow">Поиск</span>
			<h1>Результаты по запросу «<?php echo esc_html( get_search_query() ); ?>»</h1>
			<p class="amb-lead">Найдено материалов: <?php echo (int) $wp_query->found_posts; ?></p>
		</header>

		<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" style="display:flex;gap:10px;margin-bottom:32px;max-width:560px">
			<label class="screen-reader-text" for="s">Поиск</label>
			<input id="s" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="Например: вывод из запоя"
				style="flex:1;padding:14px 18px;border:1.5px solid var(--line-2);border-radius:100px;font:inherit">
			<button class="btn" type="submit">Найти</button>
		</form>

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
			<div class="amb-note">
				<?php echo amb_icon( 'info', 20 ); ?>
				<p style="margin:0">Ничего не нашлось. Попробуйте другой запрос или позвоните нам.</p>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
