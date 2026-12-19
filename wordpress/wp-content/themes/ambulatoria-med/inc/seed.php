<?php
/**
 * Демо-контент и импорт структуры сайта.
 *
 * Данные лежат в theme/content/seed-data.json, разметка страниц —
 * в theme/content/pages/*.html. Импорт идемпотентный: повторный запуск
 * обновляет страницы по slug, не создавая дублей.
 *
 * Запуск:
 *   wp eval 'amb_seed_all();'          (WP-CLI)
 *   php tools/seed-run.php             (из корня WordPress)
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * Заменить токены в контенте.
 *
 * @param string $html Разметка.
 * @return string
 */
function amb_seed_tokens( $html ) {
	$replace = array(
		'{{THEME_URI}}'  => AMB_URI,
		'{{HOME}}'       => home_url( '/' ),
		'{{PHONE}}'      => amb_phone(),
		'{{PHONE_HREF}}' => amb_phone_href(),
		'{{PHONE2}}'     => amb_phone( 'second' ),
		'{{PHONE2_HREF}}'=> amb_phone_href( 'second' ),
		'{{ADDRESS}}'    => amb_address(),
		'{{EMAIL}}'      => amb_email(),
		'{{HOURS}}'      => amb_hours(),
	);

	return strtr( $html, $replace );
}

/**
 * Прочитать JSON-файл из content/.
 *
 * @param string $rel Путь.
 * @return array|null
 */
function amb_seed_json( $rel ) {
	$path = AMB_DIR . '/content/' . ltrim( $rel, '/' );
	if ( ! file_exists( $path ) ) {
		return null;
	}
	$data = json_decode( (string) file_get_contents( $path ), true );
	return is_array( $data ) ? $data : null;
}

/**
 * Создать или обновить страницу по slug.
 *
 * @param array $page Данные страницы.
 * @return int ID страницы.
 */
function amb_seed_page( $page ) {
	$slug = sanitize_title( $page['slug'] );
	$html = '';

	if ( ! empty( $page['content_file'] ) ) {
		$file = AMB_DIR . '/content/pages/' . basename( $page['content_file'] );
		if ( file_exists( $file ) ) {
			$html = amb_seed_tokens( (string) file_get_contents( $file ) );
		}
	} elseif ( ! empty( $page['content'] ) ) {
		$html = amb_seed_tokens( (string) $page['content'] );
	}

	$existing = get_page_by_path( $slug, OBJECT, 'page' );

	$args = array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => $page['title'],
		'post_name'    => $slug,
		'post_content' => $html,
		'post_excerpt' => $page['excerpt'] ?? '',
	);

	if ( $existing ) {
		$args['ID'] = $existing->ID;
		$id = wp_update_post( $args, true );
	} else {
		$id = wp_insert_post( $args, true );
	}

	if ( is_wp_error( $id ) ) {
		return 0;
	}

	if ( ! empty( $page['template'] ) ) {
		update_post_meta( $id, '_wp_page_template', $page['template'] );
	}
	if ( ! empty( $page['meta_description'] ) ) {
		update_post_meta( $id, '_amb_meta_description', $page['meta_description'] );
	}
	if ( ! empty( $page['menu_order'] ) ) {
		wp_update_post( array( 'ID' => $id, 'menu_order' => (int) $page['menu_order'] ) );
	}

	return (int) $id;
}

/**
 * Импорт записей кастомных типов.
 *
 * @param array $items Элементы.
 * @return array Соответствие slug → ID.
 */
function amb_seed_items( $items ) {
	$map = array();

	foreach ( $items as $item ) {
		$type = $item['type'] ?? 'post';
		$slug = sanitize_title( $item['slug'] ?? $item['title'] );

		$existing = get_posts( array(
			'post_type'      => $type,
			'name'           => $slug,
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		) );

		$args = array(
			'post_type'    => $type,
			'post_status'  => 'publish',
			'post_title'   => $item['title'],
			'post_name'    => $slug,
			'post_content' => amb_seed_tokens( $item['content'] ?? '' ),
			'post_excerpt' => $item['excerpt'] ?? '',
			'menu_order'   => (int) ( $item['order'] ?? 0 ),
		);

		if ( $existing ) {
			$args['ID'] = (int) $existing[0];
			$id = wp_update_post( $args, true );
		} else {
			$id = wp_insert_post( $args, true );
		}

		if ( is_wp_error( $id ) || ! $id ) {
			continue;
		}

		foreach ( (array) ( $item['meta'] ?? array() ) as $key => $value ) {
			if ( 'features' === $key && is_array( $value ) ) {
				$value = implode( "\n", $value );
			}
			update_post_meta( $id, $key, $value );
		}

		if ( $type === 'post' && ! empty( $item['category'] ) ) {
			$term = term_exists( $item['category'], 'category' );
			if ( ! $term ) {
				$term = wp_insert_term( $item['category'], 'category' );
			}
			if ( ! is_wp_error( $term ) ) {
				wp_set_post_terms( $id, array( (int) ( is_array( $term ) ? $term['term_id'] : $term ) ), 'category' );
			}
		}

		$map[ $slug ] = (int) $id;
	}

	return $map;
}

/**
 * Меню сайта.
 *
 * @param array $ids ID страниц по slug.
 * @return void
 */
function amb_seed_menu( $ids ) {
	$menu_name = 'Главное меню';
	$menu      = wp_get_nav_menu_object( $menu_name );

	if ( ! $menu ) {
		$menu_id = wp_create_nav_menu( $menu_name );
	} else {
		$menu_id = $menu->term_id;
		foreach ( wp_get_nav_menu_items( $menu_id ) as $item ) {
			wp_delete_post( $item->ID, true );
		}
	}

	if ( is_wp_error( $menu_id ) ) {
		return;
	}

	$structure = array(
		'vyvod-iz-zapoya'                => 'Вывод из запоя',
		'kodirovanie-ot-alkogolya'       => 'Кодирование',
		'lechenie-alkogolizma'           => 'Лечение алкоголизма',
		'narkologicheskaya-pomosch'      => 'Наркология',
		'lechenie-psihicheskih-rasstroystv' => 'Психиатрия',
		'ceny'                           => 'Цены',
		'news'                           => 'Новости',
		'kontakty'                       => 'Контакты',
	);

	foreach ( $structure as $slug => $label ) {
		if ( empty( $ids[ $slug ] ) ) {
			continue;
		}
		wp_update_nav_menu_item( $menu_id, 0, array(
			'menu-item-title'     => $label,
			'menu-item-object'    => 'page',
			'menu-item-object-id' => (int) $ids[ $slug ],
			'menu-item-type'      => 'post_type',
			'menu-item-status'    => 'publish',
		) );
	}

	$locations            = (array) get_theme_mod( 'nav_menu_locations', array() );
	$locations['primary'] = $menu_id;
	set_theme_mod( 'nav_menu_locations', $locations );
}

/**
 * Полный импорт демо-структуры.
 *
 * @return array Отчёт.
 */
function amb_seed_all() {
	$data = amb_seed_json( 'seed-data.json' );
	if ( ! $data ) {
		return array( 'error' => 'Не найден content/seed-data.json' );
	}

	// Базовые настройки сайта.
	update_option( 'blogname', 'Амбулатория здоровья' );
	update_option( 'blogdescription', 'Наркологическая клиника в Омске' );
	update_option( 'timezone_string', 'Asia/Omsk' );
	update_option( 'date_format', 'd.m.Y' );
	update_option( 'start_of_week', 1 );
	update_option( 'permalink_structure', '/%postname%/' );
	update_option( 'default_ping_status', 'closed' );
	update_option( 'default_comment_status', 'closed' );

	if ( ! empty( $data['settings'] ) ) {
		$current = (array) get_option( 'amb_settings', array() );
		update_option( 'amb_settings', array_merge( $current, $data['settings'] ) );
	}

	// Страницы.
	$ids = array();
	foreach ( (array) ( $data['pages'] ?? array() ) as $page ) {
		$id = amb_seed_page( $page );
		if ( $id ) {
			$ids[ sanitize_title( $page['slug'] ) ] = $id;
		}
	}

	// Записи и кастомные типы.
	if ( ! empty( $data['items'] ) ) {
		$map = amb_seed_items( (array) $data['items'] );
		$ids = array_merge( $ids, $map );
	}

	// Главная и страница новостей.
	if ( ! empty( $ids['glavnaya'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', (int) $ids['glavnaya'] );
	}
	if ( ! empty( $ids['news'] ) && 'news' !== get_option( 'page_for_posts' ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_for_posts', (int) ( $ids['news'] ?? 0 ) );
	}

	// Чистим демо-контент WordPress (Hello world, Sample Page).
	amb_seed_cleanup();

	// Страницы в дизайне референса.
	amb_seed_ref_pages();

	// Меню.
	amb_seed_menu( $ids );

	// Права на постоянные ссылки.
	flush_rewrite_rules( false );

	return array(
		'pages' => count( $ids ),
		'front' => (int) get_option( 'page_on_front' ),
	);
}

/**
 * Страницы в дизайне референса.
 *
 * Разметка берётся из content/ref/*.html, поэтому контент записи очищается:
 * иначе шаблон покажет содержимое из базы.
 *
 * @return void
 */
function amb_seed_ref_pages() {
	$data = amb_seed_json( 'ref/index.json' );

	if ( ! $data || empty( $data['pages'] ) ) {
		return;
	}

	$front_id = 0;

	foreach ( $data['pages'] as $page ) {
		$slug = sanitize_title( $page['slug'] );
		$existing = get_page_by_path( $slug, OBJECT, 'page' );

		$args = array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $page['title'],
			'post_name'    => $slug,
			'post_content' => '',
			'menu_order'   => (int) ( $page['menu_order'] ?? 0 ),
		);

		if ( $existing ) {
			$args['ID'] = $existing->ID;
			$id = wp_update_post( $args, true );
		} else {
			$id = wp_insert_post( $args, true );
		}

		if ( is_wp_error( $id ) || ! $id ) {
			continue;
		}

		update_post_meta( $id, '_wp_page_template', 'templates/ref.php' );

		if ( ! empty( $page['front'] ) ) {
			$front_id = (int) $id;
		}
	}

	if ( $front_id ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $front_id );
	}
}

/**
 * Удалить стандартные записи и страницы WordPress.
 *
 * @return void
 */
function amb_seed_cleanup() {
	$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
	if ( $hello ) {
		wp_delete_post( $hello->ID, true );
	}
	$sample = get_page_by_path( 'sample-page', OBJECT, 'page' );
	if ( $sample ) {
		wp_delete_post( $sample->ID, true );
	}
	$privacy = get_option( 'wp_page_for_privacy_policy' );
	if ( $privacy && get_post_status( $privacy ) === 'draft' ) {
		// оставляем страницу политики, но не показываем в меню как черновик
		update_post_meta( $privacy, '_wp_page_template', 'default' );
	}
}

/**
 * Заполнить сайт сразу после активации темы (чистая установка на хостинге).
 *
 * @return void
 */
function amb_seed_on_activation() {
	if ( get_option( 'amb_seeded_at' ) ) {
		return;
	}

	amb_seed_all();
	update_option( 'amb_seeded_at', time() );
}
add_action( 'after_switch_theme', 'amb_seed_on_activation' );

/**
 * Инструменты → «Амбулатория: заполнить сайт».
 *
 * @return void
 */
function amb_seed_tools_menu() {
	add_management_page(
		'Амбулатория: заполнить сайт',
		'Амбулатория: контент',
		'manage_options',
		'amb-seed',
		'amb_seed_tools_page'
	);
}
add_action( 'admin_menu', 'amb_seed_tools_menu' );

/**
 * Страница инструмента.
 *
 * @return void
 */
function amb_seed_tools_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.' );
	}

	$done = null;

	if ( isset( $_POST['amb_seed_run'] ) ) {
		check_admin_referer( 'amb_seed_run' );
		$done = amb_seed_all();
		update_option( 'amb_seeded_at', time() );
	}

	$seeded = (int) get_option( 'amb_seeded_at' );
	?>
	<div class="wrap">
		<h1>Амбулатория: заполнить сайт</h1>
		<p>Создаёт (или обновляет) страницы, записи, меню и страницы в дизайне референса из файлов темы.
			Повторный запуск безопасен: существующие страницы обновляются, новые добавляются.</p>
		<p>Последний запуск: <strong><?php echo $seeded ? esc_html( date_i18n( 'd.m.Y H:i', $seeded ) ) : 'ещё не запускалось'; ?></strong></p>
		<form method="post">
			<?php wp_nonce_field( 'amb_seed_run' ); ?>
			<p><button class="button button-primary" name="amb_seed_run" value="1">Заполнить сайт</button></p>
		</form>
		<?php if ( is_array( $done ) ) : ?>
			<div class="notice notice-success"><p>Готово: страниц <?php echo (int) ( $done['pages'] ?? 0 ); ?>,
				главная — #<?php echo (int) ( $done['front'] ?? 0 ); ?>.</p></div>
		<?php endif; ?>
		<hr>
		<h2>Как править страницы в дизайне референса</h2>
		<ol>
			<li>«Страницы» → нужная страница.</li>
			<li>В блоке «Разметка страницы (из референса)» правьте текст прямо в поле.</li>
			<li>«Обновить». Правка хранится в базе и перекрывает файл темы.</li>
			<li>Сбросить правку — ссылка «Сбросить правку разметки» в списке страниц.</li>
		</ol>
	</div>
	<?php
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'amb seed', function () {
		$report = amb_seed_all();
		WP_CLI::success( 'Импорт завершён: ' . wp_json_encode( $report, JSON_UNESCAPED_UNICODE ) );
	} );
}
