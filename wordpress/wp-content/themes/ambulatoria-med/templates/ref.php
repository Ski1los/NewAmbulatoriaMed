<?php
/**
 * Template Name: Референс — страница услуги
 * Template Post Type: page
 *
 * Точная копия дизайна ambulatoriamed.ru/new/*.html:
 * своя шапка, свой подвал, полный CSS референса.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

$amb_ref_phone = amb_phone();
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
<?php echo amb_ref_content(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
<?php echo amb_ref_part( 'footer' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
<?php wp_footer(); ?>
</body>
</html>
