<?php
/**
 * Локальная подготовка стенда: администратор + Application Password для агента.
 *
 * Работает только в локальном окружении (WP_ENVIRONMENT_TYPE=local / Playground).
 * На продакшене функция ничего не делает — пароли и пользователей создают вручную.
 *
 * @package ambulatoria
 */

if ( ! defined( 'ABSPATH' ) ) {
	require_once dirname( __DIR__, 5 ) . '/wp-load.php';
}

$environment = function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production';
if ( 'production' === $environment && 'cli' !== PHP_SAPI ) {
	return;
}

$login = getenv( 'AMB_ADMIN_LOGIN' ) ?: 'ambadmin';
$email = getenv( 'AMB_ADMIN_EMAIL' ) ?: 'admin@ambulatoriamed.ru';

// Пароль не храним в коде: он задаётся переменной окружения, а если её нет —
// генерируем случайный и печатаем один раз в консоль.
$password = (string) getenv( 'AMB_ADMIN_PASSWORD' );

if ( '' === $password ) {
	if ( 'cli' !== PHP_SAPI ) {
		return;
	}

	$password = wp_generate_password( 24, true, false );
	fwrite( STDOUT, "Сгенерирован пароль администратора: {$password}\nСохраните его — больше он не покажется.\n" );
}

$user = get_user_by( 'login', $login );

if ( ! $user ) {
	$user_id = wp_create_user( $login, $password, $email );
	if ( is_wp_error( $user_id ) ) {
		fwrite( STDERR, 'Не удалось создать администратора: ' . $user_id->get_error_message() . "\n" );
		return;
	}
	$user = get_user_by( 'id', $user_id );
} else {
	wp_set_password( $password, $user->ID );
}

$user->set_role( 'administrator' );
update_user_meta( $user->ID, 'show_admin_bar_front', 'false' );

// Application Password для агента (только локально).
$credentials_file = WP_CONTENT_DIR . '/amb-agent-credentials.json';

if ( ! file_exists( $credentials_file ) && class_exists( 'WP_Application_Passwords' ) ) {
	$created = WP_Application_Passwords::create_new_application_password(
		$user->ID,
		array( 'name' => 'ambagent (local)' )
	);

	if ( ! is_wp_error( $created ) ) {
		$record = array(
			'url'          => home_url( '/' ),
			'user'         => $login,
			'app_password' => $created[0],
			'created_at'   => gmdate( 'c' ),
		);
		file_put_contents( $credentials_file, wp_json_encode( $record, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
		@chmod( $credentials_file, 0600 );
	}
}

if ( PHP_SAPI === 'cli' ) {
	echo "Администратор готов: {$login}\n";
}
