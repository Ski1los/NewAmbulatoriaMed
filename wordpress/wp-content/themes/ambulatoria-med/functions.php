<?php
/**
 * Тема «Амбулатория здоровья» — точка входа.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

define( 'AMB_VERSION', '1.0.0' );
define( 'AMB_DIR', get_template_directory() );
define( 'AMB_URI', get_template_directory_uri() );

require_once AMB_DIR . '/inc/helpers.php';
require_once AMB_DIR . '/inc/setup.php';
require_once AMB_DIR . '/inc/assets.php';
require_once AMB_DIR . '/inc/customizer.php';
require_once AMB_DIR . '/inc/content-types.php';
require_once AMB_DIR . '/inc/blocks.php';
require_once AMB_DIR . '/inc/shortcodes.php';
require_once AMB_DIR . '/inc/reference.php';
require_once AMB_DIR . '/inc/leads.php';
require_once AMB_DIR . '/inc/ref-layout.php';
require_once AMB_DIR . '/inc/seo.php';
require_once AMB_DIR . '/inc/seed.php';

if ( is_admin() ) {
	require_once AMB_DIR . '/inc/admin.php';
	require_once AMB_DIR . '/inc/ref-admin.php';
}
