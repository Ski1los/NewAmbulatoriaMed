<?php
/**
 * Шапка сайта.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#0a6a63">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link" href="#main-content">Перейти к содержанию</a>

<header class="site-header">
	<div class="site-header__top">
		<div class="amb-container">
			<div class="site-header__meta">
				<span><?php echo amb_icon( 'pin', 14 ); ?><?php echo esc_html( amb_address() ); ?></span>
				<span><?php echo amb_icon( 'clock', 14 ); ?><?php echo esc_html( amb_hours() ); ?></span>
				<span><?php echo amb_icon( 'shield', 14 ); ?>Анонимно · лицензия · с <?php echo esc_html( amb_since() ); ?> года</span>
			</div>
			<div class="site-header__meta">
				<span><?php echo amb_icon( 'lock', 14 ); ?>Конфиденциальность гарантируем</span>
				<a href="<?php echo esc_url( amb_phone_href( 'second' ) ); ?>" data-amb-goal="call"><?php echo esc_html( amb_phone( 'second' ) ); ?></a>
			</div>
		</div>
	</div>

	<div class="site-header__main">
		<div class="amb-container">
			<a class="site-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Амбулатория здоровья — на главную">
				<?php if ( has_custom_logo() ) : ?>
					<?php the_custom_logo(); ?>
				<?php else : ?>
					<span class="site-brand__mark" aria-hidden="true"><?php echo amb_icon( 'heart', 26 ); ?></span>
					<span class="site-brand__text">
						<span class="site-brand__name">Амбулатория здоровья</span>
						<span class="site-brand__tag">Наркологическая клиника · Омск</span>
					</span>
				<?php endif; ?>
			</a>

			<nav class="site-nav" id="site-nav" aria-label="Главное меню">
				<?php
				wp_nav_menu( array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'menu',
					'depth'          => 2,
					'fallback_cb'    => 'amb_fallback_menu',
				) );
				?>
			</nav>

			<div class="site-header__actions">
				<div class="site-header__phone">
					<a href="<?php echo esc_url( amb_phone_href() ); ?>" data-amb-goal="call"><?php echo esc_html( amb_phone() ); ?></a>
					<span><?php echo esc_html( amb_hours() ); ?></span>
				</div>
				<a class="btn btn--sm" href="<?php echo esc_url( amb_phone_href() ); ?>" data-amb-goal="call">
					<?php echo amb_icon( 'phone', 18, 'btn__icon' ); ?>
					Вызвать врача
				</a>
				<button class="nav-toggle" type="button" aria-label="Открыть меню" aria-controls="mobile-nav" aria-expanded="false" data-nav-toggle>
					<span></span>
				</button>
			</div>
		</div>
	</div>
</header>

<div class="mobile-nav" id="mobile-nav" data-mobile-nav aria-hidden="true">
	<div class="mobile-nav__head">
		<a class="site-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<span class="site-brand__mark" aria-hidden="true"><?php echo amb_icon( 'heart', 22 ); ?></span>
			<span class="site-brand__text">
				<span class="site-brand__name">Амбулатория здоровья</span>
				<span class="site-brand__tag">Омск · круглосуточно</span>
			</span>
		</a>
		<button class="nav-close" type="button" aria-label="Закрыть меню" data-nav-close>&times;</button>
	</div>

	<?php
	wp_nav_menu( array(
		'theme_location' => 'primary',
		'container'      => false,
		'menu_class'     => 'menu',
		'depth'          => 2,
		'fallback_cb'    => 'amb_fallback_menu',
	) );
	?>
	<div class="mobile-nav__cta">
		<a class="btn btn--block btn--accent" href="<?php echo esc_url( amb_phone_href() ); ?>" data-amb-goal="call">
			<?php echo amb_icon( 'phone', 18, 'btn__icon' ); ?> <?php echo esc_html( amb_phone() ); ?>
		</a>
		<p class="amb-tiny" style="margin:12px 0 0"><?php echo esc_html( amb_hours() ); ?> · <?php echo esc_html( amb_address() ); ?></p>
	</div>
</div>

<main id="main-content" class="site-main">
