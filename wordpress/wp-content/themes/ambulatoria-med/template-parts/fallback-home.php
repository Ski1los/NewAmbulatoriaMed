<?php
/**
 * Главная страница по умолчанию.
 *
 * Показывается, если в WordPress не назначена статическая главная.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;
?>

<section class="hero">
	<div class="amb-container hero__inner">
		<div class="hero__text">
			<span class="amb-eyebrow"><?php echo esc_html( amb_opt( 'hero_eyebrow', 'Омск · круглосуточно · анонимно' ) ); ?></span>
			<h1><?php echo esc_html( amb_opt( 'hero_title', 'Наркологическая помощь на дому и в клинике' ) ); ?></h1>
			<p class="amb-lead"><?php echo esc_html( amb_opt( 'hero_text', 'Врач-нарколог приедет в течение 30 минут, поставит капельницу и останется до улучшения состояния. Работаем с 1998 года.' ) ); ?></p>

			<ul class="amb-list-check">
				<li>Выезд по Омску от 1 200 ₽</li>
				<li>Анонимно, без постановки на учёт</li>
				<li>Лицензия и врачи с опытом от 10 лет</li>
			</ul>

			<div class="hero__actions">
				<?php amb_call_button( 'Вызвать врача', 'btn btn--accent btn--lg' ); ?>
				<a class="btn btn--ghost btn--lg" href="<?php echo esc_url( home_url( '/ceny/' ) ); ?>">Смотреть цены</a>
			</div>

			<p class="amb-tiny">Имеются противопоказания. Необходима консультация специалиста.</p>
		</div>
		<div class="hero__media">
			<img src="<?php echo esc_url( AMB_URI . '/assets/img/hero-home.jpg' ); ?>" width="640" height="480" alt="Врач клиники «Амбулатория здоровья»" fetchpriority="high">
		</div>
	</div>
</section>

<section class="amb-section">
	<div class="amb-container">
		<div class="amb-section-head">
			<h2>Чем мы помогаем</h2>
			<p class="amb-lead">Основные направления помощи — от снятия интоксикации до длительной поддержки.</p>
		</div>
		<div class="amb-grid amb-grid--3">
			<?php
			$fallback_services = array(
				array( 'vyvod-iz-zapoya', 'Вывод из запоя', 'Капельница на дому и в стационаре, наблюдение врача.' ),
				array( 'kodirovanie-ot-alkogolya', 'Кодирование', 'Медикаментозные и психотерапевтические методики.' ),
				array( 'lechenie-alkogolizma', 'Лечение алкоголизма', 'Комплексная программа с психотерапией и поддержкой.' ),
			);

			foreach ( $fallback_services as $service ) :
				?>
				<article class="svc-card">
					<h3><a href="<?php echo esc_url( home_url( '/' . $service[0] . '/' ) ); ?>"><?php echo esc_html( $service[1] ); ?></a></h3>
					<p><?php echo esc_html( $service[2] ); ?></p>
					<a class="btn btn--link" href="<?php echo esc_url( home_url( '/' . $service[0] . '/' ) ); ?>">Подробнее →</a>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
