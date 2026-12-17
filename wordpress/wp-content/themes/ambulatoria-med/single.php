<?php
/**
 * Отдельная запись (новость, статья блога).
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

get_header();
amb_breadcrumbs();
?>

<article id="post-<?php the_ID(); ?>" <?php post_class( 'amb-section' ); ?>>
	<div class="amb-container">
		<div class="article-layout">
			<div>
				<header style="margin-bottom:28px">
					<div class="post-card__meta" style="margin-bottom:12px">
						<?php
						$cats = get_the_category();
						if ( $cats ) :
							?>
							<a class="badge badge--brand" href="<?php echo esc_url( get_category_link( $cats[0] ) ); ?>"><?php echo esc_html( $cats[0]->name ); ?></a>
						<?php endif; ?>
						<span><?php echo esc_html( amb_date() ); ?></span>
						<span>·</span>
						<span><?php echo esc_html( amb_reading_time() ); ?> чтения</span>
					</div>
					<h1><?php the_title(); ?></h1>
					<?php if ( has_excerpt() ) : ?>
						<p class="amb-lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>
				</header>

				<?php if ( has_post_thumbnail() ) : ?>
					<figure style="margin:0 0 28px">
						<?php the_post_thumbnail( 'amb-wide', array( 'style' => 'border-radius:18px;width:100%' ) ); ?>
					</figure>
				<?php endif; ?>

				<div class="prose">
					<?php the_content(); ?>
				</div>

				<div class="article-meta" style="margin-top:36px">
					<div class="author-chip">
						<span class="author-chip__avatar" aria-hidden="true">ЕБ</span>
						<span class="author-chip__text">
							<b><?php echo esc_html( get_the_author() ?: 'Батурин Евгений Владимирович' ); ?></b>
							<span>врач психиатр-нарколог, психотерапевт, к.м.н.</span>
						</span>
					</div>
					<div class="article-meta__meta">
						<span><?php echo amb_icon( 'calendar', 15 ); ?>Обновлено <?php echo esc_html( get_the_modified_date( 'd.m.Y' ) ); ?></span>
						<span><?php echo amb_icon( 'shield', 15 ); ?>Материал проверен врачом</span>
					</div>
				</div>

				<nav class="pagination" aria-label="Навигация по записям" style="justify-content:space-between">
					<?php
					$prev = get_previous_post();
					$next = get_next_post();
					?>
					<?php if ( $prev ) : ?>
						<a class="page-numbers" href="<?php echo esc_url( get_permalink( $prev ) ); ?>" style="width:auto">← <?php echo esc_html( wp_trim_words( $prev->post_title, 6 ) ); ?></a>
					<?php endif; ?>
					<?php if ( $next ) : ?>
						<a class="page-numbers" href="<?php echo esc_url( get_permalink( $next ) ); ?>" style="width:auto"><?php echo esc_html( wp_trim_words( $next->post_title, 6 ) ); ?> →</a>
					<?php endif; ?>
				</nav>
			</div>

			<aside class="article-layout__aside">
				<div class="toc" data-amb-toc>
					<div class="toc__head"><?php echo amb_icon( 'doc', 18 ); ?> Содержание</div>
					<ol></ol>
				</div>

				<div class="aside-card aside-card--cta">
					<h3>Нужна помощь сейчас?</h3>
					<p>Позвоните — врач ответит круглосуточно.</p>
					<a class="aside-card__phone" href="<?php echo esc_url( amb_phone_href() ); ?>" data-amb-goal="call"><?php echo esc_html( amb_phone() ); ?></a>
					<a class="btn btn--white btn--sm btn--block" href="<?php echo esc_url( amb_phone_href() ); ?>" data-amb-goal="call">Вызвать врача</a>
				</div>

				<div class="aside-card">
					<h3>Читайте также</h3>
					<?php
					$related = new WP_Query( array(
						'post__not_in'   => array( get_the_ID() ),
						'posts_per_page' => 3,
						'no_found_rows'  => true,
					) );
					if ( $related->have_posts() ) :
						echo '<ul style="list-style:none;margin:0;padding:0;display:grid;gap:10px">';
						while ( $related->have_posts() ) :
							$related->the_post();
							printf(
								'<li style="margin:0"><a href="%s" style="font-size:0.9rem;font-weight:600;text-decoration:none">%s</a></li>',
								esc_url( get_permalink() ),
								esc_html( get_the_title() )
							);
						endwhile;
						echo '</ul>';
						wp_reset_postdata();
					endif;
					?>
				</div>
			</aside>
		</div>
	</div>
</article>

<?php
get_footer();
