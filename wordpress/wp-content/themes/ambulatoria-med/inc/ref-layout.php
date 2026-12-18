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

/**
 * Постраничная навигация в стиле референса.
 *
 * @return void
 */
function amb_ref_pagination() {
	$links = paginate_links(
		array(
			'type'      => 'array',
			'prev_text' => '← Назад',
			'next_text' => 'Вперёд →',
		)
	);

	if ( ! $links ) {
		return;
	}

	echo '<div style="display:flex;justify-content:center;gap:12px;margin-top:36px;flex-wrap:wrap;">';

	foreach ( $links as $link ) {
		$is_current = false !== strpos( $link, 'current' );
		$url        = '';
		if ( preg_match( '/href=[\'"]([^\'"]+)[\'"]/', $link, $m ) ) {
			$url = $m[1];
		}
		$label = trim( wp_strip_all_tags( $link ) );
		printf(
			'<a class="button %1$s button_medium" href="%2$s" style="min-width:64px;text-align:center;%3$s">%4$s</a>',
			$is_current ? 'button_green' : 'button_red',
			esc_url( $url ? $url : '#' ),
			$is_current ? 'opacity:1;' : 'background:#fff;color:#0a6a63;border:1px solid #d9eeea;',
			esc_html( $label )
		);
	}

	echo '</div>';
}

/**
 * Экран со списком материалов: шапка раздела, сетка карточек, пагинация.
 * Использует текущий цикл WordPress.
 *
 * @param string $title       Заголовок.
 * @param string $lead        Подзаголовок.
 * @param bool   $show_search Показывать ли форму поиска.
 * @return void
 */
function amb_ref_posts_screen( $title, $lead = '', $show_search = false ) {
	?>
	<main class="main" id="amb-main">
		<article>

			<section class="intro intro_service">
				<div class="content" style="padding:56px 0 36px;max-width:1100px;">
					<nav class="intro__breadcrambs" aria-label="Breadcrumb">
						<ul itemscope itemtype="https://schema.org/BreadcrumbList">
							<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
								<a href="/" itemprop="item"><span itemprop="name">Клиника Амбулатория здоровья в Омске</span></a>
								<meta itemprop="position" content="1" />
							</li>
							<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
								<span itemprop="name"><?php echo esc_html( $title ); ?></span>
								<meta itemprop="position" content="2" />
							</li>
						</ul>
					</nav>

					<h1 class="intro__title intro__title_service"><?php echo esc_html( $title ); ?></h1>

					<?php if ( $lead ) : ?>
						<p style="max-width:780px;font-size:19px;line-height:1.5;color:#58667e;margin:0 0 10px;"><?php echo esc_html( $lead ); ?></p>
					<?php endif; ?>

					<?php if ( $show_search ) : ?>
						<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>"
							style="display:flex;gap:10px;margin:18px 0 0;max-width:560px;flex-wrap:wrap;">
							<label class="screen-reader-text" for="amb-s">Поиск по сайту</label>
							<input id="amb-s" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>"
								placeholder="Например: вывод из запоя"
								style="flex:1;min-width:200px;padding:14px 18px;border:1.5px solid #d9eeea;border-radius:100px;font:inherit;">
							<button class="button button_red button_medium" type="submit">Найти</button>
						</form>
					<?php endif; ?>
				</div>
			</section>

			<section class="section-offset doctors">
				<div class="content doctors__content">
					<?php if ( have_posts() ) : ?>
						<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:22px;align-items:stretch;">
							<?php
							while ( have_posts() ) :
								the_post();
								amb_ref_post_card();
							endwhile;
							?>
						</div>
						<?php amb_ref_pagination(); ?>
					<?php else : ?>
						<p style="text-align:center;color:#58667e;font-size:17px;">
							Ничего не нашлось. Попробуйте другой запрос или позвоните нам:
							<a href="tel:+73812356703" style="color:#166d6d;font-weight:700;">+7 (3812) 35-67-03</a>.
						</p>
					<?php endif; ?>
				</div>
			</section>

		</article>
	</main>
	<?php
}
