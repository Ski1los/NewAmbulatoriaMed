<?php
/**
 * Каркас страниц в дизайне референса для ленты и отдельных статей.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * Начало документа: <head>, шапка референса, открытый контейнер .page.
 *
 * @return void
 */
function amb_ref_document_start() {
	?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'amb-ref' ); ?>>
<?php wp_body_open(); ?>
	<?php echo amb_ref_part( 'header' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<?php
}

/**
 * Конец документа: закрывает .page, выводит подвал референса.
 *
 * @return void
 */
function amb_ref_document_end() {
	?>
	</div><!-- .page -->
	<?php echo amb_ref_part( 'footer' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<?php wp_footer(); ?>
</body>
</html>
	<?php
}

/**
 * Карточка материала в стиле референса (как блок «Интересные статьи блога»).
 *
 * @param int|null $post_id ID записи.
 * @return void
 */
function amb_ref_post_card( $post_id = null ) {
	$post_id = $post_id ? (int) $post_id : get_the_ID();
	$image   = get_the_post_thumbnail_url( $post_id, 'large' );

	// Пока у материала нет своей картинки — берём тематическую из набора референса.
	if ( ! $image ) {
		$fallback = array(
			'e8061dddd1f56be6.jpg',
			'5adf4ca8f1a35606.jpg',
			'2857d28742431545.jpg',
			'0d8ea93baee790bd.webp',
			'939d624387fcf78e.jpg',
			'97c840561651ce3d.jpg',
		);
		$image = AMB_URI . '/assets/ref/' . $fallback[ $post_id % count( $fallback ) ];
	}
	$excerpt = get_the_excerpt( $post_id );
	$date    = get_the_date( 'd.m.Y', $post_id );
	?>
	<a class="doctors__card" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>" style="height:auto;display:flex;flex-direction:column;">
		<div class="doctors__photo" style="height:200px;overflow:hidden;">
			<img src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( get_the_title( $post_id ) ); ?>"
				loading="lazy" decoding="async" style="width:100%;height:100%;object-fit:cover;">
		</div>
		<div class="doctors__info" style="flex:1;display:flex;flex-direction:column;">
			<p class="doctors__spec" style="margin:0 0 6px;color:#8b98a9;font-size:13px;"><?php echo esc_html( $date ); ?></p>
			<p class="doctors__name" style="padding-bottom:12px;"><?php echo esc_html( get_the_title( $post_id ) ); ?></p>
			<?php if ( $excerpt ) : ?>
				<p class="doctors__spec" style="margin:0;"><?php echo esc_html( wp_trim_words( $excerpt, 22 ) ); ?></p>
			<?php endif; ?>
		</div>
	</a>
	<?php
}

/**
 * Обёртка для контента статьи: заголовки h2/h3 получают <span>, иначе рамка
 * из CSS референса (.text-block h2::after) перечёркивает текст.
 *
 * @param string $html HTML контента.
 * @return string
 */
function amb_ref_format_article( $html ) {
	$html = preg_replace( '#<h2([^>]*)>(.*?)</h2>#s', '<h2$1><span>$2</span></h2>', (string) $html );
	$html = preg_replace( '#<h3([^>]*)>(.*?)</h3>#s', '<h3$1><span>$2</span></h3>', (string) $html );

	return (string) $html;
}
