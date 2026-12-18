<?php
/**
 * Страница 404 в дизайне референса.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

amb_ref_document_start();

$amb_services = array(
	'/vyvod-iz-zapoya/'              => 'Вывод из запоя',
	'/kodirovanie-ot-alkogolya/'     => 'Кодирование',
	'/lechenie-alkogolizma/'         => 'Лечение алкоголизма',
	'/narkologicheskaya-pomosch/'    => 'Наркологическая помощь',
	'/lechenie-narkomanii/'          => 'Лечение наркомании',
	'/lechenie-psihicheskih-rasstroystv/' => 'Психиатрия',
);
?>
	<main class="main" id="amb-main">
		<article>
			<section class="intro intro_service">
				<div class="content" style="padding:70px 0 60px;text-align:center;max-width:900px;">
					<p class="intro__breadcrambs" style="justify-content:center;margin:0 0 18px;">
						<span style="color:#9e0618;font-weight:700;letter-spacing:.08em;">Ошибка 404</span>
					</p>

					<h1 class="intro__title intro__title_service" style="margin:0 0 18px;">
						Такой страницы нет,<br>но помощь <span>рядом</span>
					</h1>

					<p style="max-width:620px;margin:0 auto 28px;font-size:19px;line-height:1.55;color:#58667e;">
						Возможно, страница переехала или адрес набран с ошибкой.
						Позвоните нам — подскажем нужный раздел или сразу соединим с врачом.
						Консультация анонимная и бесплатная.
					</p>

					<div style="display:flex;gap:14px;justify-content:center;flex-wrap:wrap;margin-bottom:34px;">
						<a class="button button_red button_large" href="tel:+73812356703">+7 (3812) 35-67-03</a>
						<button class="button button_green button_large popup-btn" type="button"
							data-path="popup-intro" data-title="Получить консультацию">Заказать звонок</button>
					</div>

					<div style="border-top:1px solid #e3ebeb;padding-top:26px;">
						<p style="margin:0 0 14px;font-weight:700;color:#193e3b;">Популярные разделы</p>
						<ul style="display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin:0;padding:0;list-style:none;">
							<?php foreach ( $amb_services as $amb_url => $amb_label ) : ?>
								<li>
									<a href="<?php echo esc_url( home_url( $amb_url ) ); ?>"
										style="display:inline-block;padding:10px 16px;border-radius:999px;background:#e7f0f0;color:#125b5b;font-weight:600;text-decoration:none;">
										<?php echo esc_html( $amb_label ); ?>
									</a>
								</li>
							<?php endforeach; ?>
							<li>
								<a href="<?php echo esc_url( home_url( '/' ) ); ?>"
									style="display:inline-block;padding:10px 16px;border-radius:999px;background:#193e3b;color:#fff;font-weight:600;text-decoration:none;">
									На главную
								</a>
							</li>
						</ul>
					</div>
				</div>
			</section>
		</article>
	</main>
<?php
amb_ref_document_end();
