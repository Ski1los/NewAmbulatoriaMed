<?php
/**
 * Главная страница по умолчанию.
 *
 * Показывается, если в WordPress не назначена статическая главная.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

$services = array(
	array( 'vyvod-iz-zapoya', 'Вывод из запоя', 'Капельница на дому и в стационаре, наблюдение врача.', 'от 1 200 ₽' ),
	array( 'kodirovanie-ot-alkogolya', 'Кодирование', 'Медикаментозные и психотерапевтические методики.', 'от 4 500 ₽' ),
	array( 'lechenie-alkogolizma', 'Лечение алкоголизма', 'Комплексная программа с психотерапией и поддержкой.', 'от 12 000 ₽' ),
);
?>

<section class="hero">
	<div class="amb-container">
		<div class="hero__grid">
			<div class="hero__content">
				<span class="amb-eyebrow"><?php echo esc_html( amb_opt( 'hero_eyebrow', 'Омск · круглосуточно · анонимно' ) ); ?></span>
				<h1><?php echo esc_html( amb_opt( 'hero_title', 'Наркологическая помощь на дому и в клинике' ) ); ?></h1>
				<p class="amb-lead"><?php echo esc_html( amb_opt( 'hero_text', 'Врач-нарколог приедет в течение 30 минут, поставит капельницу и останется до улучшения состояния. Работаем с 1998 года.' ) ); ?></p>

				<ul class="hero__benefits">
					<li>Выезд по Омску от 1 200 ₽</li>
					<li>Анонимно, без постановки на учёт</li>
					<li>Врачи с опытом от 10 лет и лицензией</li>
				</ul>

				<div class="hero__actions">
					<?php amb_call_button( 'Вызвать врача', 'btn btn--accent btn--lg' ); ?>
					<a class="btn btn--ghost btn--lg" href="<?php echo esc_url( home_url( '/ceny/' ) ); ?>">Смотреть цены</a>
				</div>

				<div class="hero__note">
					<span><span class="dot"></span>Отвечаем круглосуточно</span>
					<span>Имеются противопоказания. Необходима консультация специалиста.</span>
				</div>
			</div>

			<div class="hero__media">
				<img src="<?php echo esc_url( AMB_URI . '/assets/img/hero-home.jpg' ); ?>" width="1000" height="750" alt="Клиника «Амбулатория здоровья» в Омске" fetchpriority="high">
				<div class="hero__float">
					<b>с 1998 года</b>
					<span>помогаем пациентам и их близким</span>
				</div>
			</div>
		</div>
	</div>
</section>

<section class="amb-section">
	<div class="amb-container">
		<div class="amb-section-head">
			<span class="amb-eyebrow">Направления</span>
			<h2>Чем мы помогаем</h2>
			<p class="amb-lead">Помощь начинается с одного звонка: врач оценит состояние и предложит план.</p>
		</div>
		<div class="amb-grid amb-grid--3">
			<?php foreach ( $services as $service ) : ?>
				<article class="svc-card">
					<h3><a href="<?php echo esc_url( home_url( '/' . $service[0] . '/' ) ); ?>"><?php echo esc_html( $service[1] ); ?></a></h3>
					<p><?php echo esc_html( $service[2] ); ?></p>
					<p class="svc-card__price"><?php echo esc_html( $service[3] ); ?></p>
					<a class="btn btn--link" href="<?php echo esc_url( home_url( '/' . $service[0] . '/' ) ); ?>">Подробнее →</a>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
