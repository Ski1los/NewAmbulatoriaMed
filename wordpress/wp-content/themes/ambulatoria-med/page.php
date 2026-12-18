<?php
/**
 * Обычная страница WordPress в дизайне референса.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

amb_ref_document_start();

while ( have_posts() ) :
	the_post();

	$amb_html = amb_ref_format_article( get_the_content() );
	$amb_html = apply_filters( 'the_content', $amb_html );
	?>
	<main class="main" id="amb-main">
		<article>

			<section class="intro intro_service">
				<div class="content" style="padding:56px 0 30px;max-width:1100px;">
					<nav class="intro__breadcrambs" aria-label="Breadcrumb">
						<ul itemscope itemtype="https://schema.org/BreadcrumbList">
							<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
								<a href="/" itemprop="item"><span itemprop="name">Клиника Амбулатория здоровья в Омске</span></a>
								<meta itemprop="position" content="1" />
							</li>
							<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
								<span itemprop="name"><?php the_title(); ?></span>
								<meta itemprop="position" content="2" />
							</li>
						</ul>
					</nav>

					<h1 class="intro__title intro__title_service"><?php the_title(); ?></h1>
				</div>
			</section>

			<section class="text-section text-block">
				<div class="content">
					<div class="container">
						<?php echo $amb_html; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</div>
				</div>
			</section>

			<section class="section-offset">
				<div class="content">
					<div style="background:#f4fbf9;border:1px solid #d9eeea;border-radius:18px;padding:32px;display:flex;gap:24px;align-items:center;justify-content:space-between;flex-wrap:wrap;">
						<div style="flex:1;min-width:260px;">
							<p style="margin:0 0 6px;font-size:21px;font-weight:800;color:#193e3b;">Нужна помощь или консультация?</p>
							<p style="margin:0;color:#58667e;">Врач-нарколог ответит круглосуточно, анонимно и бесплатно.</p>
						</div>
						<div style="display:flex;gap:12px;flex-wrap:wrap;">
							<a class="button button_red button_large" href="tel:+73812356703">+7 (3812) 35-67-03</a>
							<button class="button button_green button_large popup-btn" type="button"
								data-path="popup-intro" data-title="Получить консультацию">Заказать звонок</button>
						</div>
					</div>
				</div>
			</section>

		</article>
	</main>
	<?php
endwhile;

amb_ref_document_end();
