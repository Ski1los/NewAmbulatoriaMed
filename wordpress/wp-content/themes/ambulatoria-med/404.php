<?php
/**
 * Страница 404.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<section class="amb-section">
	<div class="amb-container amb-container--narrow" style="text-align:center">
		<span class="amb-eyebrow">404</span>
		<h1>Такой страницы нет, но помощь рядом</h1>
		<p class="amb-lead" style="margin-inline:auto">Возможно, страница переехала. Позвоните нам — подскажем нужный раздел или сразу соединим с врачом.</p>
		<div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin:28px 0">
			<a class="btn btn--accent" href="<?php echo esc_url( amb_phone_href() ); ?>" data-amb-goal="call"><?php echo esc_html( amb_phone() ); ?></a>
			<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>">На главную</a>
		</div>
		<div style="max-width:440px;margin-inline:auto"><?php get_search_form(); ?></div>
	</div>
</section>

<?php
get_footer();
