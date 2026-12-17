<?php
/**
 * Лента новостей (страница записей).
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

get_header();
amb_breadcrumbs();

$posts_page_id = (int) get_option( 'page_for_posts' );
$title         = $posts_page_id ? get_the_title( $posts_page_id ) : 'Новости и статьи';
$intro         = $posts_page_id ? get_post_field( 'post_excerpt', $posts_page_id ) : '';
?>

<section class="amb-section">
	<div class="amb-container">
		<header class="amb-section-head">
			<span class="amb-eyebrow">Блог клиники</span>
			<h1><?php echo esc_html( $title ); ?></h1>
			<p class="amb-lead"><?php echo esc_html( $intro ?: 'Разбираем вопросы лечения зависимостей простым языком: как действуют препараты, чего ждать на приёме и как поддержать близкого.' ); ?></p>
		</header>

		<?php if ( have_posts() ) : ?>
			<div class="amb-grid amb-grid--3">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/card', 'post' );
				endwhile;
				?>
			</div>

			<?php
			the_posts_pagination( array(
				'mid_size'  => 2,
				'prev_text' => '←',
				'next_text' => '→',
				'class'     => 'pagination',
			) );
			?>
		<?php else : ?>
			<div class="amb-note">
				<?php echo amb_icon( 'info', 20 ); ?>
				<p style="margin:0">Материалы скоро появятся. Позвоните нам — ответим на любой вопрос.</p>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
