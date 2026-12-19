<?php
/**
 * Подсказки в админке.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * Виджет на дашборде.
 *
 * @return void
 */
function amb_dashboard_widget() {
	wp_add_dashboard_widget( 'amb_help', 'Амбулатория: с чего начать', function () {
		$private = defined( 'AMB_PRIVATE_SITE' ) && AMB_PRIVATE_SITE;
		?>
		<div style="font-size:13px;line-height:1.6">
			<p><strong>Шаблоны страниц.</strong> Для лендинга услуги выберите шаблон «Сервисный лендинг», для главной — «Лендинг (полная ширина)».</p>
			<p><strong>Секции.</strong> В редакторе блоков откройте «Вставить паттерн» → «Амбулатория: секции сайта»: hero, калькулятор, цены, FAQ, врачи, отзывы, литература.</p>
			<p><strong>Новости.</strong> Публикуются как обычные записи. ИИ-агент загружает их из .docx командой <code>amb-agent news</code>.</p>
			<p><strong>Приватный режим:</strong> <?php echo $private ? '<span style="color:#a00;font-weight:600">включён</span> — сайт видят только авторизованные пользователи и поисковые роботы исключены.' : '<span style="color:#060;font-weight:600">выключен</span> — сайт доступен публично.'; ?></p>
			<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=amb_contacts' ) ); ?>">Заполнить контакты клиники</a></p>
		</div>
		<?php
	} );
}
add_action( 'wp_dashboard_setup', 'amb_dashboard_widget' );

/**
 * Колонка «Описание» для страниц: видно, задано ли SEO-описание.
 *
 * @param array $columns Колонки.
 * @return array
 */
function amb_pages_columns( $columns ) {
	$columns['amb_desc'] = 'SEO-описание';
	return $columns;
}
add_filter( 'manage_pages_columns', 'amb_pages_columns' );

/**
 * Значение колонки.
 *
 * @param string $column  Колонка.
 * @param int    $post_id ID.
 * @return void
 */
function amb_pages_column_value( $column, $post_id ) {
	if ( 'amb_desc' === $column ) {
		$desc = (string) get_post_meta( $post_id, 'amb_meta_description', true );
		if ( ! $desc ) {
			$desc = (string) get_post_meta( $post_id, '_amb_meta_description', true );
		}
		echo $desc ? '<span style="color:#060">✓ ' . esc_html( mb_strimwidth( $desc, 0, 60, '…' ) ) . '</span>' : '<span style="color:#a00">не задано</span>';
	}
}
add_action( 'manage_pages_custom_column', 'amb_pages_column_value', 10, 2 );
