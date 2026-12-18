<?php
/**
 * Mu-plugin: самовосстановление корневого .htaccess.
 *
 * Если файл пропал (хостинг, ручная правка, неудачная выкладка), «красивые»
 * адреса перестают работать: сервер отдаёт свою статическую 404-страницу,
 * потому что запрос не доходит до index.php.
 *
 * Плагин проверяет файл не чаще раза в 10 минут, при необходимости дописывает
 * канонический блок WordPress (или создаёт файл) и сообщает об этом в админке.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * Канонический блок правил перезаписи WordPress.
 *
 * @return string
 */
function amb_rewrite_block() {
	return <<<'HTACCESS'
# BEGIN WordPress
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>
# END WordPress

HTACCESS;
}

/**
 * Проверить корневой .htaccess и при необходимости восстановить.
 *
 * @param bool $force Выполнить проверку немедленно.
 * @return string ok | created | appended | locked
 */
function amb_heal_rewrite_rules( $force = false ) {
	if ( ! $force && get_transient( 'amb_rewrite_check' ) ) {
		return (string) get_option( 'amb_rewrite_state', 'ok' );
	}

	set_transient( 'amb_rewrite_check', 1, 10 * MINUTE_IN_SECONDS );

	$file = ABSPATH . '.htaccess';
	$body = file_exists( $file ) ? (string) @file_get_contents( $file ) : '';
	$has  = ( false !== strpos( $body, 'RewriteRule . /index.php' ) );

	if ( $has ) {
		update_option( 'amb_rewrite_state', 'ok', false );
		return 'ok';
	}

	$state = 'locked';

	if ( '' === $body ) {
		if ( @file_put_contents( $file, amb_rewrite_block() ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
			$state = 'created';
		}
	} elseif ( @file_put_contents( $file, rtrim( $body ) . "\n\n" . amb_rewrite_block() ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		$state = 'appended';
	}

	if ( 'locked' !== $state ) {
		// Постоянные ссылки: без «красивого» формата правила бесполезны.
		$structure = (string) get_option( 'permalink_structure' );
		if ( '' === $structure ) {
			update_option( 'permalink_structure', '/%postname%/' );
		}

		flush_rewrite_rules( false );
	}

	update_option( 'amb_rewrite_state', $state, false );

	return $state;
}

/**
 * Проверка на обычных запросах и в админке (с ограничением по времени).
 *
 * @return void
 */
function amb_heal_rewrite_rules_hook() {
	if ( wp_installing() ) {
		return;
	}

	amb_heal_rewrite_rules();
}
add_action( 'init', 'amb_heal_rewrite_rules_hook', 99 );
add_action( 'admin_init', 'amb_heal_rewrite_rules_hook' );

/**
 * Сообщение в админке: удалось починить или нет.
 *
 * @return void
 */
function amb_heal_rewrite_notice() {
	$state = (string) get_option( 'amb_rewrite_state' );

	if ( 'locked' === $state ) {
		echo '<div class="notice notice-error"><p><strong>Амбулатория:</strong> не удалось записать корневой <code>.htaccess</code>. '
			. 'Внутренние ссылки могут отдавать 404. Создайте файл вручную — образец лежит в репозитории '
			. '(<code>deploy/root.htaccess</code>).</p></div>';
	} elseif ( 'created' === $state || 'appended' === $state ) {
		echo '<div class="notice notice-success is-dismissible"><p><strong>Амбулатория:</strong> корневой '
			. '<code>.htaccess</code> был потерян и восстановлен автоматически. Ссылки должны работать.</p></div>';
	}
}
add_action( 'admin_notices', 'amb_heal_rewrite_notice' );
