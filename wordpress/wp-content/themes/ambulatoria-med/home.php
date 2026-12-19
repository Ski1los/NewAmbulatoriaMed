<?php
/**
 * Лента новостей и статей в дизайне референса.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

amb_ref_document_start();

$posts_page_id = (int) get_option( 'page_for_posts' );
$title         = $posts_page_id ? get_the_title( $posts_page_id ) : 'Новости и статьи';
$lead          = $posts_page_id
	? get_post_field( 'post_excerpt', $posts_page_id )
	: 'Разбираем вопросы лечения зависимостей простым языком: как действуют препараты, чего ждать на приёме и как поддержать близкого.';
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
								<span itemprop="name"><?php echo esc_html( $title ); ?></span>
								<link itemprop="item" href="<?php echo esc_url( get_permalink( $posts_page_id ) ); ?>" />
								<meta itemprop="position" content="2" />
							</li>
						</ul>
					</nav>

					<h1 class="intro__title intro__title_service"><?php echo esc_html( $title ); ?></h1>
					<p style="max-width:780px;font-size:19px;line-height:1.5;color:#58667e;margin:0 0 10px;"><?php echo esc_html( $lead ); ?></p>

					<div class="intro__bottom-btns">
						<button class="button button_green button_large popup-btn" data-path="popup-intro"
							data-title="Получить консультацию" data-popuptype="consultation">
							Бесплатная консультация </button>
						<button class="button button_red button_large popup-btn" data-path="popup-intro"
							data-title="Вызвать врача/специалиста" data-popuptype="call_doctor">
							Вызвать врача </button>
					</div>
				</div>
			</section>

			<section class="section-offset doctors" id="sec-blog">
				<div class="content doctors__content">
					<h2 class="section-title doctors__title content-table-title">
						<span>Свежие материалы</span>
					</h2>

					<?php if ( have_posts() ) : ?>
						<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:22px;align-items:stretch;">
							<?php
							while ( have_posts() ) :
								the_post();
								amb_ref_post_card();
							endwhile;
							?>
						</div>

						<div style="display:flex;justify-content:center;gap:12px;margin-top:36px;flex-wrap:wrap;">
							<?php
							$links = paginate_links(
								array(
									'type'      => 'array',
									'prev_text' => '← Назад',
									'next_text' => 'Вперёд →',
								)
							);

							if ( $links ) :
								foreach ( $links as $link ) :
									$is_current = false !== strpos( $link, 'current' );
									$url        = '';
									if ( preg_match( '/href=[\'"]([^\'"]+)[\'"]/', $link, $m ) ) {
										$url = $m[1];
									}
									$label = trim( wp_strip_all_tags( $link ) );
									?>
									<a class="button <?php echo $is_current ? 'button_green' : 'button_red'; ?> button_medium"
										href="<?php echo esc_url( $url ? $url : '#' ); ?>"
										style="min-width:64px;text-align:center;<?php echo $is_current ? 'opacity:1;' : 'background:#fff;color:#0a6a63;border:1px solid #d9eeea;'; ?>">
										<?php echo esc_html( $label ); ?>
									</a>
									<?php
								endforeach;
							endif;
							?>
						</div>
					<?php else : ?>
						<p style="text-align:center;color:#58667e">Материалы скоро появятся.</p>
					<?php endif; ?>
				</div>
			</section>

			<section class="consult section-offset">
				<div class="content">
					<div class="consult__wrapper">
						<div class="consult__text">
							<p class="consult__title">Консультация в нашем медцентре <strong>бесплатная</strong></p>
							<div class="consult__links">
								<a class="button button_green button_large" href="tel:+79043273003">+7 (904) 327-30-03</a>
							</div>
							<p>Или оставьте заявку, и мы перезвоним вам в кратчайшие сроки</p>
							<button class="button button_red button_large popup-btn" data-path="popup-intro"
								data-title="Получить консультацию" data-popuptype="consultation">Оставить заявку</button>
						</div>
					</div>
				</div>
			</section>

		</article>
	</main>
<?php
amb_ref_document_end();
