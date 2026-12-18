<?php
/**
 * SEO-минимум без сторонних плагинов: description, Open Graph,
 * канонический URL и структурированные данные (schema.org).
 *
 * Если на сайте активирован Yoast/RankMath — модуль уступает им.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * Активен ли сторонний SEO-плагин.
 *
 * @return bool
 */
function amb_has_seo_plugin() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' );
}

/**
 * Описание страницы.
 *
 * @return string
 */
function amb_meta_description() {
	$desc = '';

	if ( is_singular() ) {
		$post_id = get_queried_object_id();
		$desc    = (string) get_post_meta( $post_id, 'amb_meta_description', true );
		if ( ! $desc ) {
			$desc = (string) get_post_meta( $post_id, '_amb_meta_description', true );
		}
		if ( ! $desc ) {
			$desc = get_the_excerpt( $post_id );
		}
		if ( ! $desc ) {
			$desc = wp_strip_all_tags( get_post_field( 'post_content', $post_id ) );
		}
	} elseif ( is_home() ) {
		$posts_page = (int) get_option( 'page_for_posts' );
		if ( $posts_page ) {
			$desc = (string) get_post_meta( $posts_page, 'amb_meta_description', true );
			if ( ! $desc ) {
				$desc = get_the_excerpt( $posts_page );
			}
		}
	} elseif ( is_archive() ) {
		$desc = wp_strip_all_tags( get_the_archive_description() );
	}

	if ( ! $desc ) {
		$desc = get_bloginfo( 'description' );
	}

	$desc = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $desc ) ) );
	return mb_strimwidth( $desc, 0, 300, '…', 'UTF-8' );
}

/**
 * Мета-теги в <head>.
 *
 * @return void
 */
function amb_meta_tags() {
	if ( amb_has_seo_plugin() ) {
		return;
	}

	$desc  = amb_meta_description();
	$title = wp_get_document_title();
	$url   = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
	$image = amb_og_image();

	printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
	printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $url ) );

	// Open Graph.
	printf( '<meta property="og:locale" content="ru_RU">' . "\n" );
	printf( '<meta property="og:type" content="%s">' . "\n", is_singular( 'post' ) ? 'article' : 'website' );
	printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( get_bloginfo( 'name' ) ) );
	printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
	printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $desc ) );
	printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
	if ( $image ) {
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image ) );
	}
	printf( '<meta name="twitter:card" content="summary_large_image">' . "\n" );
	printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $title ) );
	printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $desc ) );

	// Приватный стенд: закрываем от индексации.
	if ( defined( 'AMB_PRIVATE_SITE' ) && AMB_PRIVATE_SITE ) {
		echo '<meta name="robots" content="noindex, nofollow, noarchive, nosnippet">' . "\n";
	}
}
add_action( 'wp_head', 'amb_meta_tags', 2 );

/**
 * Картинка для OG.
 *
 * @return string
 */
function amb_og_image() {
	if ( is_singular() && has_post_thumbnail() ) {
		$src = get_the_post_thumbnail_url( null, 'amb-wide' );
		if ( $src ) {
			return $src;
		}
	}
	return amb_default_image();
}

/**
 * Структурированные данные.
 *
 * @return void
 */
function amb_json_ld() {
	$graph = array();

	$clinic = array(
		'@type'       => 'MedicalClinic',
		'@id'         => home_url( '/#clinic' ),
		'name'        => 'Амбулатория здоровья',
		'description' => 'Анонимная наркологическая клиника в Омске: вывод из запоя, кодирование, лечение зависимостей. Работаем с ' . amb_since() . ' года.',
		'url'         => home_url( '/' ),
		'telephone'   => amb_phone(),
		'priceRange'  => 'от 1 200 ₽',
		'address'     => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => 'ул. Взлётная, 3',
			'addressLocality' => 'Омск',
			'addressRegion'   => 'Омская область',
			'postalCode'      => '644024',
			'addressCountry'  => 'RU',
		),
		'openingHoursSpecification' => array(
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' ),
			'opens'     => '00:00',
			'closes'    => '23:59',
		),
		'availableService' => array(
			array( '@type' => 'MedicalTherapy', 'name' => 'Вывод из запоя' ),
			array( '@type' => 'MedicalTherapy', 'name' => 'Кодирование от алкоголизма' ),
			array( '@type' => 'MedicalTherapy', 'name' => 'Лечение алкоголизма' ),
			array( '@type' => 'MedicalTherapy', 'name' => 'Лечение наркомании' ),
		),
	);

	if ( has_custom_logo() ) {
		$logo = wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );
		if ( $logo ) {
			$clinic['logo'] = $logo;
		}
	}
	$graph[] = $clinic;

	$graph[] = array(
		'@type'      => 'WebSite',
		'@id'        => home_url( '/#website' ),
		'url'        => home_url( '/' ),
		'name'       => get_bloginfo( 'name' ),
		'inLanguage' => 'ru-RU',
		'publisher'  => array( '@id' => home_url( '/#clinic' ) ),
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => array(
				'@type'       => 'EntryPoint',
				'urlTemplate' => home_url( '/?s={search_term_string}' ),
			),
			'query-input' => 'required name=search_term_string',
		),
	);

	if ( is_singular() ) {
		$post_id = get_queried_object_id();

		$graph[] = array(
			'@type'            => 'BreadcrumbList',
			'itemListElement'  => amb_breadcrumb_schema(),
		);

		if ( is_singular( 'post' ) ) {
			$graph[] = array(
				'@type'         => 'MedicalWebPage',
				'headline'      => get_the_title(),
				'description'   => amb_meta_description(),
				'datePublished' => get_the_date( 'c' ),
				'dateModified'  => get_the_modified_date( 'c' ),
				'author'        => array(
					'@type' => 'Person',
					'name'  => get_the_author() ?: 'Батурин Евгений Владимирович',
				),
				'publisher'     => array( '@id' => home_url( '/#clinic' ) ),
				'mainEntityOfPage' => get_permalink(),
			);
		}

		if ( is_page_template( 'templates/service.php' ) ) {
			$graph[] = array(
				'@type'       => 'Service',
				'serviceType' => get_the_title(),
				'provider'    => array( '@id' => home_url( '/#clinic' ) ),
				'areaServed'  => array( '@type' => 'City', 'name' => 'Омск' ),
				'offers'      => array(
					'@type'         => 'Offer',
					'priceCurrency' => 'RUB',
					'description'   => 'Стоимость зависит от состояния пациента и формата помощи',
				),
			);
		}

		$faq = amb_extract_faq( get_post_field( 'post_content', $post_id ) );
		if ( $faq ) {
			$items = array();
			foreach ( $faq as $pair ) {
				$items[] = array(
					'@type'          => 'Question',
					'name'           => $pair['q'],
					'acceptedAnswer' => array(
						'@type' => 'Answer',
						'text'  => $pair['a'],
					),
				);
			}
			$graph[] = array(
				'@type'      => 'FAQPage',
				'mainEntity' => $items,
			);
		}
	}

	$schema = array(
		'@context' => 'https://schema.org',
		'@graph'   => $graph,
	);

	printf(
		'<script type="application/ld+json">%s</script>' . "\n",
		wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES )
	);
}
add_action( 'wp_head', 'amb_json_ld', 20 );

/**
 * Хлебные крошки в schema.org.
 *
 * @return array
 */
function amb_breadcrumb_schema() {
	$list = array(
		array(
			'@type'    => 'ListItem',
			'position' => 1,
			'name'     => 'Главная',
			'item'     => home_url( '/' ),
		),
	);

	if ( is_singular() ) {
		$list[] = array(
			'@type'    => 'ListItem',
			'position' => 2,
			'name'     => get_the_title(),
		);
	}

	return $list;
}

/**
 * Вытащить вопросы/ответы из блоков <details class="faq__item">.
 *
 * @param string $content Контент.
 * @return array
 */
function amb_extract_faq( $content ) {
	$faq = array();
	if ( ! $content || false === strpos( $content, 'faq__item' ) ) {
		return $faq;
	}

	if ( preg_match_all( '#<details[^>]*class="[^"]*faq__item[^"]*"[^>]*>(.*?)</details>#is', $content, $matches ) ) {
		foreach ( $matches[1] as $block ) {
			if ( ! preg_match( '#<summary[^>]*>(.*?)</summary>#is', $block, $q ) ) {
				continue;
			}
			$answer = preg_replace( '#<summary[^>]*>.*?</summary>#is', '', $block );
			$question_text = trim( wp_strip_all_tags( $q[1] ) );
			$answer_text   = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $answer ) ) );
			if ( $question_text && $answer_text ) {
				$faq[] = array( 'q' => $question_text, 'a' => $answer_text );
			}
		}
	}
	return $faq;
}

/**
 * Заголовок страницы: убираем «— Амбулатория» для главной.
 *
 * @param array $parts Части.
 * @return array
 */
function amb_document_title_parts( $parts ) {
	if ( is_front_page() ) {
		$parts['title'] = 'Наркологическая клиника в Омске — вывод из запоя от 1 200 ₽';
		$parts['tagline'] = false;
	}
	return $parts;
}
add_filter( 'document_title_parts', 'amb_document_title_parts' );

/**
 * Разделитель в title.
 *
 * @return string
 */
function amb_title_separator() {
	return '|';
}
add_filter( 'document_title_separator', 'amb_title_separator' );

/**
 * 404: отдаём 404-код всегда.
 *
 * @return void
 */
function amb_force_404() {
	if ( is_404() ) {
		status_header( 404 );
		nocache_headers();
	}
}
add_action( 'template_redirect', 'amb_force_404' );

/**
 * Иконки сайта: фирменный знак из логотипа.
 *
 * @return void
 */
function amb_favicon_links() {
	$base = AMB_URI . '/assets/img';

	printf(
		'<link rel="icon" href="%1$s/favicon-32.png" sizes="32x32" type="image/png">' . "\n",
		esc_url( $base )
	);
	printf(
		'<link rel="icon" href="%1$s/favicon-192.png" sizes="192x192" type="image/png">' . "\n",
		esc_url( $base )
	);
	printf(
		'<link rel="apple-touch-icon" href="%1$s/apple-touch-icon.png">' . "\n",
		esc_url( $base )
	);
}
add_action( 'wp_head', 'amb_favicon_links', 1 );
