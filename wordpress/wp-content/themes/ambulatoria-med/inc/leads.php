<?php
/**
 * Приём заявок с форм на страницах-референсах.
 *
 * Формы на страницах — копии разметки исходного сайта: у них нет action
 * и обработчика. Здесь они получают рабочий приём: заявка сохраняется
 * в админке («Заявки») и уходит письмом на почту клиники.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * Тип записи для заявок.
 *
 * @return void
 */
function amb_register_leads() {
	register_post_type(
		'amb_lead',
		array(
			'labels'          => array(
				'name'          => 'Заявки',
				'singular_name' => 'Заявка',
				'menu_name'     => 'Заявки',
				'all_items'     => 'Все заявки',
				'edit_item'     => 'Заявка',
				'search_items'  => 'Искать заявку',
				'not_found'     => 'Заявок пока нет',
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_icon'       => 'dashicons-phone',
			'menu_position'   => 26,
			'capability_type' => 'post',
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'    => true,
			'supports'        => array( 'title', 'editor' ),
		)
	);
}
add_action( 'init', 'amb_register_leads' );

/**
 * Колонки списка заявок.
 *
 * @param array $columns Колонки.
 * @return array
 */
function amb_leads_columns( $columns ) {
	return array(
		'cb'             => isset( $columns['cb'] ) ? $columns['cb'] : '',
		'title'          => 'Телефон',
		'amb_lead_page'  => 'Страница',
		'amb_lead_date'  => 'Дата',
	);
}
add_filter( 'manage_amb_lead_posts_columns', 'amb_leads_columns' );

/**
 * Содержимое колонок.
 *
 * @param string $column  Имя колонки.
 * @param int    $post_id ID заявки.
 * @return void
 */
function amb_leads_column_content( $column, $post_id ) {
	if ( 'amb_lead_page' === $column ) {
		echo esc_html( (string) get_post_meta( $post_id, '_amb_lead_page', true ) );
	} elseif ( 'amb_lead_date' === $column ) {
		echo esc_html( get_the_date( 'd.m.Y H:i', $post_id ) );
	}
}
add_action( 'manage_amb_lead_posts_custom_column', 'amb_leads_column_content', 10, 2 );

/**
 * Номер телефона в виде +7 (999) 123-45-67 и цифры для проверки.
 *
 * @param string $raw Сырой ввод.
 * @return array{pretty:string,digits:string}
 */
function amb_lead_phone( $raw ) {
	$digits = preg_replace( '/\D+/', '', (string) $raw );
	if ( 11 === strlen( $digits ) && '8' === $digits[0] ) {
		$digits = '7' . substr( $digits, 1 );
	}
	if ( 10 === strlen( $digits ) ) {
		$digits = '7' . $digits;
	}

	$pretty = $digits;
	if ( 11 === strlen( $digits ) ) {
		$pretty = sprintf(
			'+%s (%s) %s-%s-%s',
			$digits[0],
			substr( $digits, 1, 3 ),
			substr( $digits, 4, 3 ),
			substr( $digits, 7, 2 ),
			substr( $digits, 9, 2 )
		);
	}

	return array(
		'pretty' => $pretty,
		'digits' => $digits,
	);
}

/**
 * REST-приёмник заявок.
 *
 * @param WP_REST_Request $request Запрос.
 * @return WP_REST_Response
 */
function amb_lead_endpoint( WP_REST_Request $request ) {
	$phone = amb_lead_phone( $request->get_param( 'phone' ) );

	if ( strlen( $phone['digits'] ) < 10 ) {
		return new WP_REST_Response(
			array(
				'ok'      => false,
				'message' => 'Проверьте номер телефона — в нём должно быть 11 цифр.',
			),
			400
		);
	}

	// Мягкий ограничитель: не больше 10 заявок с одного адреса за 10 минут.
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'amb_lead_' . md5( $ip );
	$hit = (int) get_transient( $key );

	if ( $hit >= 10 ) {
		return new WP_REST_Response(
			array(
				'ok'      => false,
				'message' => 'Слишком много заявок подряд. Позвоните нам, пожалуйста, по телефону.',
			),
			429
		);
	}
	set_transient( $key, $hit + 1, 10 * MINUTE_IN_SECONDS );

	$page = $request->get_param( 'page' );
	$url  = $request->get_param( 'url' );

	$lead_id = wp_insert_post(
		array(
			'post_type'    => 'amb_lead',
			'post_status'  => 'publish',
			'post_title'   => $phone['pretty'],
			'post_content' => sprintf(
				"Телефон: %s\nСтраница: %s\nАдрес: %s\nIP: %s",
				$phone['pretty'],
				$page ? $page : '—',
				$url ? $url : '—',
				$ip ? $ip : '—'
			),
		),
		true
	);

	if ( $lead_id && ! is_wp_error( $lead_id ) ) {
		update_post_meta( $lead_id, '_amb_lead_page', (string) $page );
		update_post_meta( $lead_id, '_amb_lead_url', esc_url_raw( (string) $url ) );
		update_post_meta( $lead_id, '_amb_lead_phone', $phone['digits'] );
	}

	// Уведомление на почту клиники (не блокирует ответ, ошибки не показываем).
	$to = apply_filters( 'amb_lead_email', get_option( 'admin_email' ) );
	if ( $to && apply_filters( 'amb_lead_send_email', true ) ) {
		wp_mail(
			$to,
			sprintf( 'Заявка с сайта: %s', $phone['pretty'] ),
			sprintf(
				"Новая заявка с сайта.\n\nТелефон: %s\nСтраница: %s\nАдрес: %s\nВремя: %s",
				$phone['pretty'],
				$page ? $page : '—',
				$url ? $url : '—',
				current_time( 'd.m.Y H:i' )
			)
		);
	}

	return new WP_REST_Response(
		array(
			'ok'      => true,
			'message' => 'Спасибо! Заявка принята — врач-нарколог перезвонит в течение 5 минут.',
		),
		200
	);
}

/**
 * Регистрация маршрута.
 *
 * @return void
 */
function amb_register_lead_route() {
	register_rest_route(
		'amb/v1',
		'/lead',
		array(
			'methods'             => 'POST',
			'callback'            => 'amb_lead_endpoint',
			'permission_callback' => '__return_true',
			'args'                => array(
				'phone' => array( 'required' => true ),
				'page'  => array( 'required' => false ),
				'url'   => array( 'required' => false ),
			),
		)
	);
}
add_action( 'rest_api_init', 'amb_register_lead_route' );

/**
 * Адрес приёмника для скрипта.
 *
 * @return void
 */
function amb_lead_config() {
	if ( ! amb_is_ref_page() ) {
		return;
	}
	?>
	<script>
		window.ambLeadApi = <?php echo wp_json_encode( esc_url_raw( rest_url( 'amb/v1/lead' ) ) ); ?>;
	</script>
	<?php
}
add_action( 'wp_footer', 'amb_lead_config', 5 );
