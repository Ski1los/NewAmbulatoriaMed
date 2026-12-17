<?php
/**
 * Plugin Name: AMB · Динамический адрес сайта (только для стендов)
 * Description: Позволяет открывать один и тот же стенд по разным адресам (localhost, превью-домен, IP) без «канонических» редиректов. На продакшене не активен.
 * Version: 1.0.0
 * Author: Амбулатория здоровья
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * Хост, для которого разрешён динамический адрес.
 *
 * @return bool
 */
function amb_is_dev_host() {
	if ( defined( 'AMB_DYNAMIC_HOST' ) ) {
		return (bool) AMB_DYNAMIC_HOST;
	}

	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';

	foreach ( array( 'localhost', '127.0.0.1', '.e2b.app', '.local', ':9400', ':8080' ) as $needle ) {
		if ( false !== strpos( $host, $needle ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Текущая схема запроса (с учётом прокси).
 *
 * @return string
 */
function amb_request_scheme() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';

	// Локальный стенд без TLS: всегда http, иначе редиректы уводят на https://127.0.0.1
	if ( preg_match( '/^(127\.0\.0\.1|localhost|\[::1\])(:\d+)?$/', $host ) ) {
		return 'http';
	}

	if ( ! empty( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ) {
		$proto = strtolower( (string) $_SERVER['HTTP_X_FORWARDED_PROTO'] );
		return 'https' === $proto ? 'https' : 'http';
	}
	if ( ! empty( $_SERVER['HTTPS'] ) && 'off' !== $_SERVER['HTTPS'] ) {
		return 'https';
	}
	return 'http';
}

/**
 * Подменяем home/siteurl на текущий хост стенда.
 *
 * @param string $value  Значение опции.
 * @param string $option Имя опции.
 * @return string
 */
function amb_dynamic_site_url( $value, $option ) {
	if ( is_admin() && ! wp_doing_ajax() && ! amb_is_dev_host() ) {
		return $value;
	}
	if ( ! amb_is_dev_host() || empty( $_SERVER['HTTP_HOST'] ) ) {
		return $value;
	}
	if ( 'cli' === PHP_SAPI ) {
		return $value;
	}

	return amb_request_scheme() . '://' . sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) );
}
add_filter( 'option_home', 'amb_dynamic_site_url', 20, 2 );
add_filter( 'option_siteurl', 'amb_dynamic_site_url', 20, 2 );

/**
 * Не уводить на «канонический» хост, если стенд открыт по другому адресу.
 *
 * WordPress хранит абсолютный home (WP_HOME), поэтому запрос по превью-домену
 * иначе получает 301 на сохранённый адрес — и это ломает превью.
 *
 * @param string|false $redirect  Куда редиректить.
 * @param string       $requested Запрошенный адрес.
 * @return string|false
 */
function amb_skip_host_canonical( $redirect, $requested ) {
	$home_host    = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	$request_host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';

	if ( $home_host && $request_host && strtolower( $home_host ) !== $request_host ) {
		return false;
	}

	return $redirect;
}
add_filter( 'redirect_canonical', 'amb_skip_host_canonical', 10, 2 );
