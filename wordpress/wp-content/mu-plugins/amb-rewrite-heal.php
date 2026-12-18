<?php
/**
 * Mu-plugin: самовосстановление корневого .htaccess.
 *
 * Если файл пропал (хостинг, ручная правка, неудачная выкладка), «красивые»
 * адреса перестают работать: сервер отдаёт свою статическую 404-страницу,
 * потому что запрос не доходит до index.php. WordPress умеет записывать этот
 * файл сам — этим и пользуемся.
 *
 * Проверка идёт не чаще раза в 10 минут и только в админке/кроне,
 * чтобы не трогать файловую систему на каждом запросе.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * Проверить корневой .htaccess и при необходимости восстановить.
 *
 * @param bool $force Выполнить проверку немедленно.
 * @return string ok | missing | no-rewrite | locked
 */
function amb_heal_rewrite_rules( $force = false ) {
	if ( ! $force && get_transient( 'amb_rewrite_check' ) ) {
		return (string) get_option( 'amb_rewrite_state', 'ok' );
	}

	set_transient( 'amb_rewrite_check', 1, 10 * MINUTE_IN_SECONDS );

	$file = ABSPATH . '.htaccess';

	if ( ! function_exists( 'save_mod_rewrite_rules' ) ) {
		require_once ABSPATH . 'wp-admin/includes/misc.php';
	}

	$state = 'ok';
	$body  = file_exists( $file ) ? (string) @file_get_contents( $file ) : '';

	if ( '' === $body ) {
		$state = 'missing';
	} elseif ( false === strpos( $body, 'RewriteRule . /index.php' ) ) {
		$state = 'no-rewrite';
	}

	if ( 'ok' !== $state ) {
		// Перегенерировать правила и записать файл заново.
		flush_rewrite_rules( true );

		$body = file_exists( $file ) ? (string) @file_get_contents( $file ) : '';
		if ( false === strpos( $body, 'RewriteRule . /index.php' ) ) {
			$state = 'locked'; // файл защищён от записи — нужна правка в панели хостинга
		} else {
			$state = 'fixed';
		}
	}

	update_option( 'amb_rewrite_state', $state, false );

	return $state;
}

/**
 * Проверка при входе в админку и по крону.
 *
 * @return void
 */
function amb_heal_rewrite_rules_hook() {
	amb_heal_rewrite_rules();
}
add_action( 'admin_init', 'amb_heal_rewrite_rules_hook' );
add_action( 'amb_daily_healthcheck', 'amb_heal_rewrite_rules_hook' );

/**
 * Предупреждение в админке, если восстановить не удалось.
 *
 * @return void
 */
function amb_heal_rewrite_notice() {
	if ( 'locked' !== get_option( 'amb_rewrite_state' ) ) {
		return;
	}

	echo '<div class="notice notice-error"><p><strong>Амбулатория:</strong> не удалось записать корневой <code>.htaccess</code>. '
		. 'Внутренние ссылки могут отдавать 404. Проверьте права на файл или создайте его вручную — '
		. 'образец лежит в репозитории, файл <code>deploy/root.htaccess</code>.</p></div>';
}
add_action( 'admin_notices', 'amb_heal_rewrite_notice' );
