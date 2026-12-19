<?php
/**
 * Редактирование разметки страниц референса прямо в админке WordPress.
 *
 * Разметка страницы обычно лежит в файле content/ref/<slug>.html. Чтобы страницу
 * можно было править на живом сайте (без FTP), в редакторе страницы показывается
 * блок «Разметка страницы (из референса)»: содержимое сохраняется в мета-поле
 * _amb_ref_html и имеет приоритет над файлом.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * HTML разметки из файла темы.
 *
 * @param string $slug Ярлык страницы.
 * @return string
 */
function amb_ref_file_html( $slug ) {
	$file = AMB_DIR . '/content/ref/' . sanitize_title( $slug ) . '.html';

	return file_exists( $file ) ? (string) file_get_contents( $file ) : '';
}

/**
 * HTML из мета-поля (правка в админке).
 *
 * @param int $post_id ID страницы.
 * @return string
 */
function amb_ref_meta_html( $post_id ) {
	return (string) get_post_meta( $post_id, '_amb_ref_html', true );
}

/**
 * Показать блок редактирования разметки.
 *
 * @return void
 */
function amb_ref_add_meta_box() {
	$screen = get_current_screen();

	// Разметка выводится на сайте без экранирования, поэтому доступ к ней
	// даём только администратору: иначе редактор страницы мог бы внедрить
	// произвольный скрипт (хранимая XSS для всех посетителей).
	if ( ! $screen || 'page' !== $screen->post_type || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	add_meta_box(
		'amb-ref-html',
		'Разметка страницы (из референса)',
		'amb_ref_meta_box',
		'page',
		'normal',
		'low'
	);
}
add_action( 'add_meta_boxes', 'amb_ref_add_meta_box' );

/**
 * Содержимое блока редактирования.
 *
 * @param WP_Post $post Страница.
 * @return void
 */
function amb_ref_meta_box( $post ) {
	$file_html = amb_ref_file_html( $post->post_name );
	$meta_html = amb_ref_meta_html( $post->ID );
	$is_ref    = 'templates/ref.php' === get_page_template_slug( $post );

	if ( ! $file_html && ! $meta_html ) {
		echo '<p style="margin:0;color:#646970">У этой страницы нет файла в <code>content/ref/</code>. '
			. 'Обычное содержимое редактируется выше.</p>';
		return;
	}

	wp_nonce_field( 'amb_ref_html', 'amb_ref_html_nonce' );
	?>
	<p style="margin-top:0">
		Шаблон: <strong><?php echo $is_ref ? 'Референс — страница услуги' : 'не выбран (выберите «Референс — страница услуги» в блоке «Атрибуты страницы»)' ?></strong>.
	</p>
	<p style="color:#646970;margin-top:0">
		Меняйте текст прямо в этом поле и нажмите «Обновить» — файл в теме не трогается,
		правка хранится в базе и перекрывает файл.
		<?php if ( $meta_html ) : ?>
			<br><span style="color:#a00">Сейчас страница показывает правку из админки (<?php echo esc_html( size_format( strlen( $meta_html ) ) ); ?>).</span>
		<?php else : ?>
			<br><span style="color:#060">Сейчас страница показывает файл темы (<?php echo esc_html( size_format( strlen( $file_html ) ) ); ?>).</span>
		<?php endif; ?>
	</p>
	<textarea name="amb_ref_html" id="amb_ref_html" rows="22"
		style="width:100%;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px;line-height:1.5;white-space:pre"><?php
			echo esc_textarea( $meta_html ? $meta_html : $file_html );
		?></textarea>
	<p>
		<label>
			<input type="checkbox" name="amb_ref_html_reset" value="1">
			Сбросить правку и снова показывать файл темы
		</label>
	</p>
	<?php
}

/**
 * Сохранить разметку.
 *
 * @param int $post_id ID страницы.
 * @return void
 */
function amb_ref_save_meta( $post_id ) {
	if ( ! isset( $_POST['amb_ref_html_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['amb_ref_html_nonce'] ) ), 'amb_ref_html' ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}

	if ( ! empty( $_POST['amb_ref_html_reset'] ) ) {
		delete_post_meta( $post_id, '_amb_ref_html' );
		return;
	}

	if ( ! isset( $_POST['amb_ref_html'] ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- это готовая HTML-разметка страницы.
	$html = (string) wp_unslash( $_POST['amb_ref_html'] );
	$file = amb_ref_file_html( get_post_field( 'post_name', $post_id ) );

	if ( trim( $html ) === '' ) {
		delete_post_meta( $post_id, '_amb_ref_html' );
		return;
	}

	// Если пользователь ничего не менял, не плодим дубль файла в базе.
	if ( '' !== $file && trim( $html ) === trim( $file ) ) {
		delete_post_meta( $post_id, '_amb_ref_html' );
		return;
	}

	update_post_meta( $post_id, '_amb_ref_html', $html );
}
add_action( 'save_post', 'amb_ref_save_meta' );

/**
 * Кнопка «Сбросить правку» в списке страниц.
 *
 * @param array $actions Действия.
 * @param WP_Post $post Страница.
 * @return array
 */
function amb_ref_row_action( $actions, $post ) {
	if ( 'page' === $post->post_type && amb_ref_meta_html( $post->ID ) && current_user_can( 'edit_post', $post->ID ) ) {
		$url = wp_nonce_url(
			admin_url( 'admin-post.php?action=amb_ref_reset&post=' . $post->ID ),
			'amb_ref_reset_' . $post->ID
		);
		$actions['amb_ref_reset'] = '<a href="' . esc_url( $url ) . '">Сбросить правку разметки</a>';
	}

	return $actions;
}
add_filter( 'page_row_actions', 'amb_ref_row_action', 10, 2 );

/**
 * Обработчик кнопки сброса.
 *
 * @return void
 */
function amb_ref_reset_handler() {
	$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;

	check_admin_referer( 'amb_ref_reset_' . $post_id );

	if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die( 'Недостаточно прав.' );
	}

	delete_post_meta( $post_id, '_amb_ref_html' );

	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=page' ) );
	exit;
}
add_action( 'admin_post_amb_ref_reset', 'amb_ref_reset_handler' );
