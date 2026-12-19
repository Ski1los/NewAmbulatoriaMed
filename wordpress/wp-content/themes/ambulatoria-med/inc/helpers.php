<?php
/**
 * Хелперы темы: контакты, иконки, форматирование.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * Значение настройки темы с дефолтом.
 *
 * @param string $key     Ключ.
 * @param mixed  $default Дефолт.
 * @return mixed
 */
function amb_opt( $key, $default = '' ) {
	static $cache = null;
	if ( null === $cache ) {
		$cache = (array) get_option( 'amb_settings', array() );
	}
	return isset( $cache[ $key ] ) && '' !== $cache[ $key ] ? $cache[ $key ] : $default;
}

/**
 * Телефон для отображения.
 *
 * @param string $which main|second.
 * @return string
 */
function amb_phone( $which = 'main' ) {
	$defaults = array(
		'main'   => '+7 (3812) 35-67-03',
		'second' => '+7 (904) 327-30-03',
	);
	return (string) amb_opt( 'phone_' . $which, $defaults[ $which ] ?? '' );
}

/**
 * Телефон в формате tel:.
 *
 * @param string $which main|second.
 * @return string
 */
function amb_phone_href( $which = 'main' ) {
	$digits = preg_replace( '/[^0-9+]/', '', amb_phone( $which ) );
	return 'tel:' . $digits;
}

/**
 * Адрес клиники.
 *
 * @return string
 */
function amb_address() {
	return (string) amb_opt( 'address', 'г. Омск, ул. Взлётная, 3' );
}

/**
 * Ссылка на карту.
 *
 * @return string
 */
function amb_map_url() {
	return (string) amb_opt( 'map_url', 'https://yandex.ru/maps/?text=Омск, улица Взлётная, 3' );
}

/**
 * График работы.
 *
 * @return string
 */
function amb_hours() {
	return (string) amb_opt( 'hours', 'Круглосуточно, без выходных' );
}

/**
 * E-mail.
 *
 * @return string
 */
function amb_email() {
	return (string) amb_opt( 'email', 'info@ambulatoriamed.ru' );
}

/**
 * Юридические реквизиты для футера.
 *
 * @return string
 */
function amb_legal() {
	return (string) amb_opt(
		'legal',
		'ООО «Амбулатория здоровья» · Лицензия № ЛО-55-01-002111 от 12.03.2021 · ОГРН 1155543000000 · ИНН 5500000000'
	);
}

/**
 * Строка «с 1998 года».
 *
 * @return string
 */
function amb_since() {
	return (string) amb_opt( 'since', '1998' );
}

/**
 * Инлайн SVG-иконка.
 *
 * @param string $name Имя иконки.
 * @param int    $size Размер.
 * @param string $class Класс.
 * @return string
 */
function amb_icon( $name, $size = 24, $class = '' ) {
	$paths = array(
		'phone'      => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.2-1.2a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.7 2Z"/>',
		'pin'        => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
		'clock'      => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'check'      => '<path d="M20 6 9 17l-5-5"/>',
		'shield'     => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>',
		'stethoscope'=> '<path d="M4 3v6a6 6 0 0 0 12 0V3"/><path d="M4 3h3M13 3h3"/><path d="M10 15v2a5 5 0 0 0 10 0v-2"/><circle cx="20" cy="11" r="2"/>',
		'drop'       => '<path d="M12 3s6 6.5 6 10.5A6 6 0 0 1 6 13.5C6 9.5 12 3 12 3Z"/>',
		'pill'       => '<path d="m10.5 20.5-7-7a5 5 0 0 1 7-7l7 7a5 5 0 0 1-7 7Z"/><path d="m8.5 8.5 7 7"/>',
		'heart'      => '<path d="M20.8 5.6a5.5 5.5 0 0 0-7.8 0L12 6.6l-1-1a5.5 5.5 0 0 0-7.8 7.8l8.8 8.8 8.8-8.8a5.5 5.5 0 0 0 0-7.8Z"/>',
		'brain'      => '<path d="M12 5a3 3 0 0 0-3 3 3 3 0 0 0-1 5.8V16a3 3 0 0 0 4 2.8V5Z"/><path d="M12 5a3 3 0 0 1 3 3 3 3 0 0 1 1 5.8V16a3 3 0 0 1-4 2.8V5Z"/>',
		'users'      => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/>',
		'calendar'   => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 11h18"/>',
		'home'       => '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1Z"/>',
		'car'        => '<path d="M5 17h14M6 17a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm12 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4Z"/><path d="M3 17v-4l2-5h14l2 5v4"/>',
		'doc'        => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M9 13h6M9 17h6"/>',
		'star'       => '<path d="m12 3 2.9 5.9 6.5.9-4.7 4.6 1.1 6.5-5.8-3-5.8 3 1.1-6.5L2.6 9.8l6.5-.9Z"/>',
		'arrow'      => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'plus'       => '<path d="M12 5v14M5 12h14"/>',
		'mail'       => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'info'       => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
		'lock'       => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
		'cart'       => '<circle cx="9" cy="20" r="1.6"/><circle cx="18" cy="20" r="1.6"/><path d="M2 3h3l2.6 12h11L21 7H6"/>',
	);

	$path = $paths[ $name ] ?? $paths['check'];

	return sprintf(
		'<svg class="%1$s" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%3$s</svg>',
		esc_attr( $class ),
		(int) $size,
		$path
	);
}

/**
 * Формат цены: 1200 → 1 200.
 *
 * @param int|float $value Значение.
 * @return string
 */
function amb_price_format( $value ) {
	$value = (float) $value;
	$decimals = ( $value - floor( $value ) > 0 ) ? 2 : 0;
	return number_format( $value, $decimals, ',', ' ' );
}

/**
 * Первые буквы имени для аватара-заглушки.
 *
 * @param string $name Имя.
 * @return string
 */
function amb_initials( $name ) {
	$parts = preg_split( '/\s+/u', trim( (string) $name ) );
	$out   = '';
	foreach ( array_slice( $parts, 0, 2 ) as $part ) {
		$out .= mb_substr( $part, 0, 1 );
	}
	return mb_strtoupper( $out );
}

/**
 * Читаемое время чтения.
 *
 * @param int|null $post_id ID.
 * @return string
 */
function amb_reading_time( $post_id = null ) {
	$content = get_post_field( 'post_content', $post_id ?: get_the_ID() );
	$words   = str_word_count( wp_strip_all_tags( (string) $content ) );
	$minutes = max( 2, (int) round( $words / 180 ) );
	/* translators: %d — минуты */
	return sprintf( _n( '%d минута', '%d минут', $minutes, 'ambulatoria' ), $minutes );
}

/**
 * Дата в формате «22.10.2026».
 *
 * @param int|null $post_id ID.
 * @return string
 */
function amb_date( $post_id = null ) {
	return get_the_date( 'd.m.Y', $post_id ?: get_the_ID() );
}

/**
 * Телефон-ссылка в виде кнопки.
 *
 * @param string $label Текст.
 * @param string $class Классы.
 * @return string
 */
function amb_call_button( $label = '', $class = 'btn btn--accent' ) {
	$label = $label ?: 'Вызвать врача';
	return sprintf(
		'<a class="%s" href="%s" data-amb-goal="call">%s%s</a>',
		esc_attr( $class ),
		esc_attr( amb_phone_href() ),
		amb_icon( 'phone', 20, 'btn__icon' ),
		esc_html( $label )
	);
}

/**
 * Хлебные крошки (Yoast/RankMath не обязателен).
 *
 * @return void
 */
function amb_breadcrumbs() {
	if ( is_front_page() ) {
		return;
	}
	$items = array( array( 'label' => 'Главная', 'url' => home_url( '/' ) ) );

	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			if ( 'post' === $post->post_type ) {
				$items[] = array( 'label' => 'Новости', 'url' => get_permalink( get_option( 'page_for_posts' ) ) ?: home_url( '/news/' ) );
			} elseif ( $post->post_parent ) {
				$parent  = get_post( $post->post_parent );
				$items[] = array( 'label' => $parent->post_title, 'url' => get_permalink( $parent ) );
			}
			$items[] = array( 'label' => get_the_title(), 'url' => '' );
		}
	} elseif ( is_archive() ) {
		$items[] = array( 'label' => wp_strip_all_tags( get_the_archive_title() ), 'url' => '' );
	} elseif ( is_search() ) {
		$items[] = array( 'label' => 'Поиск', 'url' => '' );
	} elseif ( is_404() ) {
		$items[] = array( 'label' => 'Страница не найдена', 'url' => '' );
	}

	echo '<nav class="crumbs" aria-label="Хлебные крошки"><div class="amb-container"><ol>';
	foreach ( $items as $item ) {
		if ( $item['url'] ) {
			printf( '<li><a href="%s">%s</a></li>', esc_url( $item['url'] ), esc_html( $item['label'] ) );
		} else {
			printf( '<li aria-current="page">%s</li>', esc_html( $item['label'] ) );
		}
	}
	echo '</ol></div></nav>';
}
