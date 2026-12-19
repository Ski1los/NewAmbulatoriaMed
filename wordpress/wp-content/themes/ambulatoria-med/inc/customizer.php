<?php
/**
 * Настройки темы в Кастомайзере (контакты, реквизиты, рейтинги).
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * Дефолтные значения настроек.
 *
 * @return array
 */
function amb_settings_defaults() {
	return array(
		'phone_main'    => '+7 (3812) 35-67-03',
		'phone_second'  => '+7 (904) 327-30-03',
		'address'       => 'г. Омск, ул. Взлётная, 3',
		'hours'         => 'Круглосуточно, без выходных',
		'email'         => 'info@ambulatoriamed.ru',
		'map_url'       => 'https://yandex.ru/maps/?text=Омск, улица Взлётная, 3',
		'legal'         => 'ООО «Амбулатория здоровья» · Лицензия № ЛО-55-01-002111 от 12.03.2021',
		'since'         => '1998',
		'rating_yandex' => '4.9',
		'rating_2gis'   => '4.8',
		'rating_pd'     => '4.9',
		'reviews_count' => '187',
		'telegram'      => '',
		'whatsapp'      => '',
	);
}

/**
 * Текущие значения настроек.
 *
 * @return array
 */
function amb_settings() {
	return wp_parse_args( (array) get_option( 'amb_settings', array() ), amb_settings_defaults() );
}

/**
 * Регистрация настроек.
 *
 * @param WP_Customize_Manager $wp_customize Менеджер.
 * @return void
 */
function amb_customize_register( $wp_customize ) {
	$wp_customize->add_section( 'amb_contacts', array(
		'title'       => 'Контакты и реквизиты клиники',
		'priority'    => 20,
		'description' => 'Эти данные подставляются в шапку, футер, CTA-блоки и микроразметку.',
	) );

	$fields = array(
		'phone_main'    => array( 'Телефон основной', 'text' ),
		'phone_second'  => array( 'Телефон дополнительный', 'text' ),
		'address'       => array( 'Адрес', 'text' ),
		'hours'         => array( 'График работы', 'text' ),
		'email'         => array( 'E-mail', 'text' ),
		'map_url'       => array( 'Ссылка на карту', 'url' ),
		'legal'         => array( 'Юридические реквизиты', 'textarea' ),
		'since'         => array( 'Год начала работы', 'text' ),
		'rating_yandex' => array( 'Рейтинг Яндекс', 'text' ),
		'rating_2gis'   => array( 'Рейтинг 2ГИС', 'text' ),
		'rating_pd'     => array( 'Рейтинг ПроДокторов', 'text' ),
		'reviews_count' => array( 'Количество отзывов', 'text' ),
		'telegram'      => array( 'Telegram', 'url' ),
		'whatsapp'      => array( 'WhatsApp', 'url' ),
	);

	$defaults = amb_settings_defaults();

	foreach ( $fields as $key => $meta ) {
		$wp_customize->add_setting( 'amb_settings[' . $key . ']', array(
			'default'           => $defaults[ $key ] ?? '',
			'type'              => 'option',
			'sanitize_callback' => 'url' === $meta[1] ? 'esc_url_raw' : 'sanitize_text_field',
			'transport'         => 'refresh',
		) );

		if ( 'textarea' === $meta[1] ) {
			$wp_customize->add_control( 'amb_settings[' . $key . ']', array(
				'label'   => $meta[0],
				'section' => 'amb_contacts',
				'type'    => 'textarea',
			) );
		} else {
			$wp_customize->add_control( 'amb_settings[' . $key . ']', array(
				'label'   => $meta[0],
				'section' => 'amb_contacts',
				'type'    => 'url' === $meta[1] ? 'url' : 'text',
			) );
		}
	}
}
add_action( 'customize_register', 'amb_customize_register' );

/**
 * Санитизация массива настроек.
 *
 * @param array $value Значения.
 * @return array
 */
function amb_sanitize_settings( $value ) {
	$clean = array();
	foreach ( (array) $value as $key => $val ) {
		$clean[ sanitize_key( $key ) ] = wp_kses_post( $val );
	}
	return $clean;
}
