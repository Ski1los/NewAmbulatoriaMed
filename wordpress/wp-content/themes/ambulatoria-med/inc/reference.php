<?php
/**
 * Страницы в дизайне референса (ambulatoriamed.ru/new/...).
 *
 * Разметка страницы лежит в content/ref/<slug>.html, шапка и подвал — в parts/ref/.
 * Стили — assets/css/ref.css (полный CSS референса без встроенных шрифтов).
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * Мета-поле с правкой разметки доступно REST API (для админки и ИИ-агента).
 *
 * @return void
 */
function amb_ref_register_meta() {
	register_post_meta(
		'page',
		'_amb_ref_html',
		array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => null,
			'auth_callback'     => function () {
				return current_user_can( 'edit_pages' );
			},
		)
	);
}
add_action( 'init', 'amb_ref_register_meta' );

/**
 * Текущая страница использует шаблон референса?
 *
 * @return bool
 */
function amb_is_ref_page() {
	// Весь фронтенд теперь собран на каркасе референса
	// (страницы услуг, лента, записи, архивы, поиск, 404), поэтому стили
	// референса нужны везде, кроме служебных ответов.
	if ( is_admin() || wp_doing_ajax() || is_feed() || is_robots() || is_embed() || is_trackback() ) {
		return false;
	}

	return true;
}

/**
 * Прочитать часть шапки/подвала референса.
 *
 * @param string $name header|footer.
 * @return string
 */
function amb_ref_part( $name ) {
	// Белый список: имя части приходит из кода, но не даём ему стать путём файла.
	if ( ! in_array( (string) $name, array( 'header', 'footer' ), true ) ) {
		return '';
	}

	$file = AMB_DIR . '/parts/ref/' . $name . '.html';

	if ( ! file_exists( $file ) ) {
		return '';
	}

	return (string) file_get_contents( $file );
}

/**
 * Содержимое страницы референса.
 *
 * Порядок: правка из админки (_amb_ref_html) → контент записи → файл content/ref/.
 *
 * @return string
 */
function amb_ref_content() {
	$edited = trim( (string) get_post_meta( get_the_ID(), '_amb_ref_html', true ) );

	if ( '' !== $edited ) {
		return $edited;
	}

	$content = trim( (string) get_the_content() );

	if ( '' !== $content ) {
		return $content;
	}

	// sanitize_file_name убирает «../» и прочие символы пути: имя файла
	// собирается из ярлыка записи и не должно выйти за пределы каталога темы.
	$slug = sanitize_file_name( (string) get_post_field( 'post_name' ) );
	$file = AMB_DIR . '/content/ref/' . $slug . '.html';

	if ( file_exists( $file ) ) {
		return (string) file_get_contents( $file );
	}

	return '<main class="main" id="amb-main"><div class="content" style="padding:60px 0"><p>Контент страницы ещё не заполнен.</p></div></main>';
}

/**
 * Стили референса вместо стилей темы.
 *
 * @return void
 */
function amb_ref_assets() {
	if ( ! amb_is_ref_page() ) {
		return;
	}

	wp_dequeue_style( 'amb-main' );
	wp_deregister_style( 'amb-main' );
	wp_dequeue_style( 'amb-main-inline' );
	wp_deregister_style( 'amb-main-inline' );
	wp_dequeue_script( 'amb-site' );

	// Базовые стили Swiper идут до ref.css, чтобы референс мог их переопределять.
	wp_enqueue_style(
		'amb-swiper',
		AMB_URI . '/assets/js/vendor/swiper-bundle.min.css',
		array(),
		amb_asset_version( 'assets/js/vendor/swiper-bundle.min.css' )
	);

	wp_enqueue_style(
		'amb-ref',
		AMB_URI . '/assets/css/ref.css',
		array( 'amb-swiper' ),
		amb_asset_version( 'assets/css/ref.css' )
	);

	// Шапка, меню и подвал: отдельный слой стилей и поведения.
	wp_enqueue_style(
		'amb-ui',
		AMB_URI . '/assets/css/amb-ui.css',
		array( 'amb-ref' ),
		amb_asset_version( 'assets/css/amb-ui.css' )
	);

	wp_enqueue_script(
		'amb-swiper',
		AMB_URI . '/assets/js/vendor/swiper-bundle.min.js',
		array(),
		amb_asset_version( 'assets/js/vendor/swiper-bundle.min.js' ),
		true
	);

	wp_enqueue_script(
		'amb-ui',
		AMB_URI . '/assets/js/amb-ui.js',
		array( 'amb-swiper' ),
		amb_asset_version( 'assets/js/amb-ui.js' ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'amb_ref_assets', 99 );

/**
 * В шапке референса нет wp_head-разметки темы, поэтому убираем лишние стили блоков.
 *
 * @return void
 */
function amb_ref_clean_head() {
	if ( ! amb_is_ref_page() ) {
		return;
	}

	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
}
add_action( 'init', 'amb_ref_clean_head' );
