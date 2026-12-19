<?php
/**
 * Title: Первый экран услуги
 * Slug: ambulatoria/service-hero
 * Categories: ambulatoria
 * Description: Заголовок H1, цена, преимущества и кнопки звонка — как на лендингах услуг.
 * Keywords: hero, услуга, первый экран
 * Viewport Width: 1280
 */
?>

<!-- wp:html -->
<section class="hero">
  <div class="amb-container">
    <div class="hero__grid">
      <div class="hero__content">
        <span class="amb-eyebrow">Омск · круглосуточно · анонимно</span>
        <h1>Вывод из запоя <span class="accent">в Омске</span></h1>
        <div class="hero__price">
          <span>Выезд врача</span>
          <b>от 1 200 ₽</b>
          <span>за 30 минут</span>
        </div>
        <p class="amb-lead">Врач-нарколог приедет на дом, поставит капельницу и останется до улучшения состояния.</p>
        <ul class="hero__benefits">
          <li>Анонимно, без постановки на учёт</li>
          <li>Осмотр, ЭКГ и капельница на дому</li>
          <li>Лекарства на 5 дней и связь с врачом</li>
        </ul>
        <div class="hero__actions">
          <a class="btn btn--accent btn--lg" href="tel:+73812356703" data-amb-goal="call">Вызвать врача</a>
          <a class="btn btn--ghost btn--lg" href="#sec-prices">Смотреть цены</a>
        </div>
        <div class="hero__note">
          <span><span class="dot"></span>Отвечаем круглосуточно</span>
          <span>Имеются противопоказания. Необходима консультация специалиста.</span>
        </div>
      </div>
      <div class="hero__media">
        <img src="<?php echo esc_url( AMB_URI . '/assets/img/hero-zapoy.jpg' ); ?>" alt="Врач-нарколог на выезде" width="1000" height="750" fetchpriority="high">
        <div class="hero__float">
          <b>30 минут</b>
          <span>среднее время приезда врача по Омску</span>
        </div>
      </div>
    </div>
  </div>
</section>
<!-- /wp:html -->
