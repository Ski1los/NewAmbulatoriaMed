<?php
/**
 * Отдельная запись (статья блога, новость) в дизайне референса.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

amb_ref_document_start();

while ( have_posts() ) :
	the_post();

	$content = amb_ref_format_article( get_the_content() );
	$content = apply_filters( 'the_content', $content );
	$related = get_posts(
		array(
			'numberposts'      => 3,
			'post__not_in'     => array( get_the_ID() ),
			'suppress_filters' => false,
		)
	);
	?>
	<main class="main" id="amb-main">
		<article>

			<section class="intro intro_service">
				<div class="content">
					<nav class="intro__breadcrambs" style="margin-top: 25px;" aria-label="Breadcrumb">
						<ul itemscope itemtype="https://schema.org/BreadcrumbList">
							<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
								<a href="/" itemprop="item"><span itemprop="name">Клиника Амбулатория здоровья в Омске</span></a>
								<meta itemprop="position" content="1" />
							</li>
							<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
								<a href="<?php echo esc_url( get_permalink( (int) get_option( 'page_for_posts' ) ) ); ?>" itemprop="item"><span itemprop="name">Блог</span></a>
								<meta itemprop="position" content="2" />
							</li>
							<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
								<span itemprop="name"><?php the_title(); ?></span>
								<link itemprop="item" href="<?php the_permalink(); ?>" />
								<meta itemprop="position" content="3" />
							</li>
						</ul>
					</nav>

					<h1 class="intro__title intro__title_service" style="max-width:900px;"><?php the_title(); ?></h1>
					<p style="color:#8b98a9;font-size:15px;margin:0 0 6px;">
						<?php echo esc_html( get_the_date( 'd.m.Y' ) ); ?>
						<?php
						$cats = get_the_category();
						if ( $cats ) {
							echo ' · ' . esc_html( $cats[0]->name );
						}
						?>
					</p>
				</div>
			</section>

			<?php if ( has_post_thumbnail() ) : ?>
				<div class="content" style="margin-bottom:32px;">
					<div style="border-radius:16px;overflow:hidden;max-height:460px;">
						<?php the_post_thumbnail( 'large', array( 'style' => 'width:100%;height:auto;display:block;' ) ); ?>
					</div>
				</div>
			<?php endif; ?>

			<section class="text-section text-block">
				<div class="content">
					<div class="container">
						<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</div>
				</div>
			</section>

			<section class="section-offset" id="sec-article-cta">
				<div class="content">
					<div style="background:#f4fbf9;border:1px solid #d9eeea;border-radius:18px;padding:32px;display:flex;gap:24px;align-items:center;justify-content:space-between;flex-wrap:wrap;">
						<div style="flex:1;min-width:260px;">
							<p style="margin:0 0 8px;font-size:22px;font-weight:800;color:#0a3f3a;">Нужна помощь специалиста?</p>
							<p style="margin:0;color:#546b7a">Консультация врача-нарколога бесплатная и круглосуточная. Перезвоним в течение 5 минут.</p>
						</div>
						<button class="button button_red button_large popup-btn" data-path="popup-intro"
							data-title="Получить консультацию" data-popuptype="consultation">Получить консультацию</button>
					</div>
				</div>
			</section>

			<?php if ( $related ) : ?>
				<section class="section-offset doctors">
					<div class="content doctors__content">
						<h2 class="section-title doctors__title content-table-title"><span>Читайте также</span></h2>
						<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:22px;align-items:stretch;">
							<?php foreach ( $related as $related_post ) : ?>
								<?php amb_ref_post_card( $related_post->ID ); ?>
							<?php endforeach; ?>
						</div>
					</div>
				</section>
			<?php endif; ?>

		</article>
	</main>
	<?php
endwhile;

amb_ref_document_end();
