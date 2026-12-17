<?php
/**
 * Обычная страница.
 *
 * Поддерживает два режима:
 *   1) контент из секций (.amb-section / .hero) — выводится на всю ширину;
 *   2) обычный текст — типографика статьи + боковая колонка с контактами.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

get_header();
amb_breadcrumbs();

while ( have_posts() ) :
	the_post();

	$content   = get_the_content();
	$is_sectioned = false !== strpos( $content, 'amb-section' ) || false !== strpos( $content, 'class="hero"' );
	?>

	<article id="post-<?php the_ID(); ?>" <?php post_class( $is_sectioned ? 'page-sectioned' : 'page-default' ); ?>>

		<?php if ( $is_sectioned ) : ?>

			<?php if ( false === strpos( $content, '<h1' ) ) : ?>
				<div class="amb-section amb-section--tight">
					<div class="amb-container">
						<header class="amb-section-head">
							<h1><?php the_title(); ?></h1>
						</header>
					</div>
				</div>
			<?php endif; ?>

			<?php the_content(); ?>

		<?php else : ?>

			<div class="amb-section">
				<div class="amb-container">
					<div class="article-layout">
						<div>
							<header class="amb-section-head">
								<h1><?php the_title(); ?></h1>
							</header>
							<div class="prose">
								<?php the_content(); ?>
							</div>
						</div>
						<aside class="article-layout__aside">
							<div class="aside-card aside-card--cta">
								<h3>Нужна помощь?</h3>
								<p>Врач-нарколог ответит круглосуточно и подскажет, что делать.</p>
								<a class="aside-card__phone" href="<?php echo esc_url( amb_phone_href() ); ?>" data-amb-goal="call"><?php echo esc_html( amb_phone() ); ?></a>
								<a class="btn btn--white btn--sm btn--block" href="<?php echo esc_url( amb_phone_href() ); ?>" data-amb-goal="call">Вызвать врача</a>
							</div>
							<div class="aside-card">
								<h3>Контакты</h3>
								<?php echo do_shortcode( '[amb_contacts]' ); ?>
							</div>
						</aside>
					</div>
				</div>
			</div>

		<?php endif; ?>
	</article>

	<?php
endwhile;

get_footer();
