<?php
/**
 * Карточка записи в ленте.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

$cats = get_the_category();
?>
<a class="post-card" href="<?php the_permalink(); ?>">
	<div class="post-card__media">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'amb-card', array( 'loading' => 'lazy', 'alt' => get_the_title() ) ); ?>
		<?php else : ?>
			<div style="width:100%;height:100%;display:grid;place-items:center;color:var(--brand)">
				<?php echo amb_icon( 'doc', 40 ); ?>
			</div>
		<?php endif; ?>
	</div>
	<div class="post-card__body">
		<div class="post-card__meta">
			<?php if ( $cats ) : ?>
				<span class="badge badge--brand"><?php echo esc_html( $cats[0]->name ); ?></span>
			<?php endif; ?>
			<span><?php echo esc_html( amb_date() ); ?></span>
			<span>·</span>
			<span><?php echo esc_html( amb_reading_time() ); ?></span>
		</div>
		<h3><?php the_title(); ?></h3>
		<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 18 ) ); ?></p>
		<span class="post-card__more">Читать →</span>
	</div>
</a>
