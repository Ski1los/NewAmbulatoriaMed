<?php
/**
 * Форма поиска.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;
?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>" style="display:flex;gap:10px">
	<label class="screen-reader-text" for="search-field-<?php echo esc_attr( wp_unique_id() ); ?>">Поиск по сайту</label>
	<input id="search-field-<?php echo esc_attr( wp_unique_id() ); ?>" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="Что вы ищете?"
		style="flex:1;padding:14px 18px;border:1.5px solid var(--line-2);border-radius:100px;font:inherit">
	<button class="btn" type="submit">Найти</button>
</form>
