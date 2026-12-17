<?php
/**
 * Шорткоды динамических секций.
 *
 * Все секции можно вставлять из редактора блоков (категория «Амбулатория»)
 * или писать вручную: [amb_programs limit="3"].
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;

/**
 * Программы/тарифы — карточки цен.
 *
 * @param array $atts Атрибуты.
 * @return string
 */
function amb_sc_programs( $atts ) {
	$atts = shortcode_atts( array(
		'limit'    => 3,
		'ids'      => '',
		'featured' => '',
		'group'    => '',
	), $atts, 'amb_programs' );

	$args = array(
		'post_type'      => 'amb_program',
		'posts_per_page' => (int) $atts['limit'],
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
		'no_found_rows'  => true,
	);

	if ( $atts['ids'] ) {
		$args['post__in'] = array_map( 'absint', explode( ',', $atts['ids'] ) );
		$args['orderby']  = 'post__in';
	}

	if ( $atts['group'] ) {
		$args['meta_query'] = array(
			array(
				'key'   => 'group',
				'value' => sanitize_text_field( $atts['group'] ),
			),
		);
	}

	$q = new WP_Query( $args );
	if ( ! $q->have_posts() ) {
		return '';
	}

	ob_start();
	echo '<div class="price-grid">';
	while ( $q->have_posts() ) {
		$q->the_post();
		$price    = (string) get_post_meta( get_the_ID(), 'price', true );
		$unit     = (string) get_post_meta( get_the_ID(), 'unit', true ) ?: 'руб.';
		$features = (string) get_post_meta( get_the_ID(), 'features', true );
		$featured = (bool) get_post_meta( get_the_ID(), 'featured', true );
		$badge    = (string) get_post_meta( get_the_ID(), 'badge', true );
		$list     = array_filter( array_map( 'trim', explode( "\n", $features ) ) );
		?>
		<article class="price-card<?php echo $featured ? ' price-card--featured' : ''; ?>">
			<?php if ( $badge ) : ?>
				<span class="price-card__ribbon"><?php echo esc_html( $badge ); ?></span>
			<?php endif; ?>
			<h3><?php the_title(); ?></h3>
			<?php if ( $price ) : ?>
				<div class="price-card__price">
					<?php echo esc_html( amb_price_format( (float) $price ) ); ?>
					<small>₽ / <?php echo esc_html( mb_strtolower( $unit ) ); ?></small>
				</div>
			<?php endif; ?>
			<div class="price-card__desc"><?php echo wp_kses_post( wpautop( get_the_content() ) ); ?></div>
			<?php if ( $list ) : ?>
				<ul>
					<?php foreach ( $list as $item ) : ?>
						<li><?php echo esc_html( $item ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<div class="price-card__foot">
				<a class="btn <?php echo $featured ? 'btn--white' : 'btn--ghost'; ?> btn--block" href="<?php echo esc_url( amb_phone_href() ); ?>" data-amb-goal="call">
					<?php echo esc_html( $featured ? 'Записаться на приём' : 'Уточнить стоимость' ); ?>
				</a>
			</div>
		</article>
		<?php
	}
	echo '</div>';
	wp_reset_postdata();

	return ob_get_clean();
}
add_shortcode( 'amb_programs', 'amb_sc_programs' );

/**
 * Прайс-таблица.
 *
 * @param array $atts Атрибуты.
 * @return string
 */
function amb_sc_price_table( $atts ) {
	$atts = shortcode_atts( array(
		'group' => '',
		'title' => 'Цены на медицинские услуги',
		'limit' => 50,
	), $atts, 'amb_price_table' );

	$args = array(
		'post_type'      => 'amb_price_item',
		'posts_per_page' => (int) $atts['limit'],
		'orderby'        => array( 'menu_order' => 'ASC' ),
		'no_found_rows'  => true,
	);
	if ( $atts['group'] ) {
		$args['meta_query'] = array(
			array(
				'key'   => 'group',
				'value' => sanitize_text_field( $atts['group'] ),
			),
		);
	}

	$q = new WP_Query( $args );
	if ( ! $q->have_posts() ) {
		return '';
	}

	ob_start();
	?>
	<div class="table-wrap">
		<table class="price-table">
			<caption><?php echo esc_html( $atts['title'] ); ?></caption>
			<thead>
				<tr>
					<th scope="col">Услуга</th>
					<th scope="col">Длительность</th>
					<th scope="col">Цена</th>
				</tr>
			</thead>
			<tbody>
			<?php
			while ( $q->have_posts() ) :
				$q->the_post();
				$price    = (string) get_post_meta( get_the_ID(), 'price', true );
				$duration = (string) get_post_meta( get_the_ID(), 'duration', true );
				$note     = (string) get_post_meta( get_the_ID(), 'note', true );
				?>
				<tr>
					<td>
						<?php the_title(); ?>
						<?php if ( $note ) : ?><small><?php echo esc_html( $note ); ?></small><?php endif; ?>
					</td>
					<td><?php echo esc_html( $duration ?: '—' ); ?></td>
					<td><?php echo $price ? esc_html( amb_price_format( (float) $price ) . ' ₽' ) : 'по запросу'; ?></td>
				</tr>
				<?php
			endwhile;
			?>
			</tbody>
		</table>
	</div>
	<?php
	wp_reset_postdata();

	return ob_get_clean();
}
add_shortcode( 'amb_price_table', 'amb_sc_price_table' );

/**
 * Врачи клиники.
 *
 * @param array $atts Атрибуты.
 * @return string
 */
function amb_sc_doctors( $atts ) {
	$atts = shortcode_atts( array( 'limit' => 3 ), $atts, 'amb_doctors' );

	$q = new WP_Query( array(
		'post_type'      => 'amb_doctor',
		'posts_per_page' => (int) $atts['limit'],
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'ASC' ),
		'no_found_rows'  => true,
	) );
	if ( ! $q->have_posts() ) {
		return '';
	}

	ob_start();
	echo '<div class="amb-grid amb-grid--3">';
	while ( $q->have_posts() ) {
		$q->the_post();
		$role = (string) get_post_meta( get_the_ID(), 'role', true );
		$cred = (string) get_post_meta( get_the_ID(), 'credentials', true );
		$exp  = (string) get_post_meta( get_the_ID(), 'experience', true );
		$tags = array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( get_the_ID(), 'tags', true ) ) ) );
		?>
		<article class="doctor-card">
			<div class="doctor-card__avatar">
				<?php
				if ( has_post_thumbnail() ) {
					the_post_thumbnail( 'thumbnail', array( 'alt' => get_the_title() ) );
				} else {
					echo esc_html( amb_initials( get_the_title() ) );
				}
				?>
			</div>
			<div>
				<h3><?php the_title(); ?></h3>
				<?php if ( $role ) : ?><div class="doctor-card__role"><?php echo esc_html( $role ); ?></div><?php endif; ?>
			</div>
			<p><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_excerpt() ?: get_the_content() ), 28 ) ); ?></p>
			<?php if ( $cred ) : ?><p class="amb-tiny"><?php echo esc_html( $cred ); ?></p><?php endif; ?>
			<div class="doctor-card__tags">
				<?php if ( $exp ) : ?><span>Стаж <?php echo esc_html( $exp ); ?></span><?php endif; ?>
				<?php foreach ( array_slice( $tags, 0, 3 ) as $tag ) : ?>
					<span><?php echo esc_html( $tag ); ?></span>
				<?php endforeach; ?>
			</div>
		</article>
		<?php
	}
	echo '</div>';
	wp_reset_postdata();

	return ob_get_clean();
}
add_shortcode( 'amb_doctors', 'amb_sc_doctors' );

/**
 * Отзывы пациентов.
 *
 * @param array $atts Атрибуты.
 * @return string
 */
function amb_sc_reviews( $atts ) {
	$atts = shortcode_atts( array( 'limit' => 4 ), $atts, 'amb_reviews' );

	$q = new WP_Query( array(
		'post_type'      => 'amb_review',
		'posts_per_page' => (int) $atts['limit'],
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
		'no_found_rows'  => true,
	) );
	if ( ! $q->have_posts() ) {
		return '';
	}

	ob_start();
	echo '<div class="reviews">';
	while ( $q->have_posts() ) {
		$q->the_post();
		$rating = max( 1, min( 5, (int) get_post_meta( get_the_ID(), 'rating', true ) ?: 5 ) );
		$source = (string) get_post_meta( get_the_ID(), 'source', true );
		$url    = (string) get_post_meta( get_the_ID(), 'source_url', true );
		$date   = (string) get_post_meta( get_the_ID(), 'review_date', true );
		?>
		<article class="review">
			<div class="review__stars" aria-label="Оценка: <?php echo (int) $rating; ?> из 5">
				<?php echo esc_html( str_repeat( '★', $rating ) . str_repeat( '☆', 5 - $rating ) ); ?>
			</div>
			<blockquote><?php echo wp_kses_post( wpautop( get_the_content() ) ); ?></blockquote>
			<div class="review__author">
				<span class="review__initials" aria-hidden="true"><?php echo esc_html( amb_initials( get_the_title() ) ); ?></span>
				<span>
					<b><?php the_title(); ?></b><br>
					<?php
					$meta_line = array_filter( array( $source, $date ) );
					if ( $meta_line ) {
						$label = implode( ' · ', $meta_line );
						echo $url
							? '<a href="' . esc_url( $url ) . '" target="_blank" rel="nofollow noopener">' . esc_html( $label ) . '</a>'
							: esc_html( $label );
					}
					?>
				</span>
			</div>
		</article>
		<?php
	}
	echo '</div>';
	wp_reset_postdata();

	return ob_get_clean();
}
add_shortcode( 'amb_reviews', 'amb_sc_reviews' );

/**
 * Калькулятор стоимости.
 *
 * Данные шагов задаются в атрибутах: [amb_calc base="2200" city="Омск"]
 * Модификаторы — коэффициенты к базовой цене.
 *
 * @param array $atts Атрибуты.
 * @return string
 */
function amb_sc_calc( $atts ) {
	$atts = shortcode_atts( array(
		'base'   => 2200,
		'title'  => 'Онлайн-расчёт стоимости вывода из запоя',
		'intro'  => 'Ответьте на 4 вопроса — покажем состав программы и ориентировочную цену.',
		'call'   => 'Вызвать врача',
		'note'   => 'Расчёт ориентировочный. Точную стоимость врач называет до начала процедуры.',
	), $atts, 'amb_calc' );

	$steps = array(
		array(
			'id'       => 'duration',
			'question' => 'Как долго длится текущий запой?',
			'hint'     => 'Длительность напрямую влияет на объём растворов и состав капельницы.',
			'options'  => array(
				array( 'label' => '1–2 дня',    'value' => '1–2 дня',    'k' => 1.0 ),
				array( 'label' => '3–5 дней',   'value' => '3–5 дней',   'k' => 1.3 ),
				array( 'label' => '6–10 дней',  'value' => '6–10 дней',  'k' => 1.6 ),
				array( 'label' => 'более 10',   'value' => 'более 10 дней', 'k' => 2.0 ),
			),
		),
		array(
			'id'       => 'state',
			'question' => 'Состояние пациента сейчас?',
			'hint'     => 'Оцениваем риски: давление, сердце, риск психоза.',
			'options'  => array(
				array( 'label' => 'Умеренное',              'value' => 'умеренное',            'k' => 1.0 ),
				array( 'label' => 'Тяжёлое',                'value' => 'тяжёлое',              'k' => 1.35 ),
				array( 'label' => 'Критическое / психоз',   'value' => 'критическое/психоз',   'k' => 1.8 ),
			),
		),
		array(
			'id'       => 'age',
			'question' => 'Возраст и хронические заболевания',
			'hint'     => 'Позволяет исключить препараты с нагрузкой на сердце и почки.',
			'options'  => array(
				array( 'label' => 'до 45 лет',        'value' => 'до 45',   'k' => 1.0 ),
				array( 'label' => '45–60 лет',        'value' => '45–60',   'k' => 1.15 ),
				array( 'label' => '60+ / хронические', 'value' => '60+',    'k' => 1.4 ),
			),
		),
		array(
			'id'       => 'place',
			'question' => 'Где провести процедуру?',
			'hint'     => 'От места зависит логистика и время приезда врача.',
			'options'  => array(
				array( 'label' => 'В клинике',        'value' => 'клиника',  'k' => 1.0,  'program' => 'Стандарт-Мини' ),
				array( 'label' => 'Выезд по городу',  'value' => 'город',    'k' => 1.25, 'program' => 'Стандарт' ),
				array( 'label' => 'Выезд за город',   'value' => 'за город', 'k' => 1.6,  'program' => 'Максимум' ),
			),
		),
	);

	$config = array(
		'base'  => (float) $atts['base'],
		'steps' => $steps,
	);

	ob_start();
	?>
	<div class="calc" data-calc='<?php echo esc_attr( wp_json_encode( $config ) ); ?>'>
		<div class="calc__body">
			<div class="calc__progress" aria-hidden="true">
				<span class="calc__dot is-active"></span>
				<span class="calc__dot"></span>
				<span class="calc__dot"></span>
				<span class="calc__dot"></span>
			</div>
			<?php foreach ( $steps as $index => $step ) : ?>
				<fieldset class="calc__step<?php echo 0 === $index ? ' is-active' : ''; ?>" data-step="<?php echo (int) $index; ?>">
					<legend class="screen-reader-text"><?php echo esc_html( $step['question'] ); ?></legend>
					<h3><?php echo esc_html( $step['question'] ); ?></h3>
					<p><?php echo esc_html( $step['hint'] ); ?></p>
					<div class="calc__options<?php echo 'age' === $step['id'] ? '' : ''; ?>">
						<?php foreach ( $step['options'] as $opt ) : ?>
							<label class="calc-option">
								<input type="radio" name="calc-<?php echo esc_attr( $step['id'] ); ?>" value="<?php echo esc_attr( $opt['value'] ); ?>" data-k="<?php echo esc_attr( $opt['k'] ); ?>" data-program="<?php echo esc_attr( $opt['program'] ?? '' ); ?>" data-step="<?php echo (int) $index; ?>">
								<span><?php echo esc_html( $opt['label'] ); ?><?php if ( ! empty( $opt['program'] ) ) : ?><em><?php echo esc_html( $opt['program'] ); ?></em><?php endif; ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endforeach; ?>
			<div class="calc__nav">
				<button type="button" class="btn btn--ghost btn--sm" data-calc-back hidden>Назад</button>
				<span class="calc__hint">Шаг <span data-calc-current>1</span> из <?php echo count( $steps ); ?></span>
				<button type="button" class="btn btn--sm" data-calc-next>Далее</button>
			</div>
		</div>
		<aside class="calc__aside">
			<h3><?php echo esc_html( $atts['title'] ); ?></h3>
			<p><?php echo esc_html( $atts['intro'] ); ?></p>
			<div class="calc__price-label">Ориентировочная стоимость</div>
			<div class="calc__price"><span data-calc-price><?php echo esc_html( amb_price_format( (float) $atts['base'] ) ); ?></span> <small>₽</small></div>
			<p class="amb-tiny" data-calc-program>Программа уточняется на приёме</p>
			<a class="btn btn--accent btn--block" href="<?php echo esc_url( amb_phone_href() ); ?>" data-amb-goal="call">
				<?php echo esc_html( $atts['call'] ); ?>
			</a>
			<p class="amb-tiny"><?php echo esc_html( $atts['note'] ); ?></p>
		</aside>
	</div>
	<?php

	return ob_get_clean();
}
add_shortcode( 'amb_calc', 'amb_sc_calc' );

/**
 * Контейнер для автособираемого содержания статьи.
 *
 * @return string
 */
function amb_sc_toc() {
	return '<div class="toc" data-amb-toc><div class="toc__head">' . amb_icon( 'doc', 18 ) . ' Содержание</div><ol></ol></div>';
}
add_shortcode( 'amb_toc', 'amb_sc_toc' );

/**
 * CTA-полоса.
 *
 * @param array  $atts    Атрибуты.
 * @param string $content Внутренний контент.
 * @return string
 */
function amb_sc_cta( $atts, $content = '' ) {
	$atts = shortcode_atts( array(
		'title' => 'Нужна помощь сейчас?',
		'text'  => 'Позвоните — врач ответит круглосуточно и подскажет, что делать дальше.',
		'button'=> 'Вызвать врача',
	), $atts, 'amb_cta' );

	ob_start();
	?>
	<div class="cta-band">
		<div>
			<h2><?php echo esc_html( $atts['title'] ); ?></h2>
			<p><?php echo wp_kses_post( $atts['text'] ); ?></p>
		</div>
		<div class="cta-band__phone">
			<a href="<?php echo esc_url( amb_phone_href() ); ?>" data-amb-goal="call"><?php echo esc_html( amb_phone() ); ?></a>
			<span><?php echo esc_html( amb_hours() ); ?></span>
			<a class="btn btn--accent" style="margin-top:10px" href="<?php echo esc_url( amb_phone_href() ); ?>" data-amb-goal="call"><?php echo esc_html( $atts['button'] ); ?></a>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'amb_cta', 'amb_sc_cta' );

/**
 * Краткий блок контактов.
 *
 * @return string
 */
function amb_sc_contacts() {
	$items = array(
		array( 'pin', 'Адрес', esc_html( amb_address() ), amb_map_url() ),
		array( 'phone', 'Телефон', esc_html( amb_phone() ), amb_phone_href() ),
		array( 'phone', 'Дежурный врач', esc_html( amb_phone( 'second' ) ), amb_phone_href( 'second' ) ),
		array( 'clock', 'Режим работы', esc_html( amb_hours() ), '' ),
		array( 'mail', 'E-mail', esc_html( amb_email() ), 'mailto:' . antispambot( amb_email() ) ),
	);

	ob_start();
	echo '<ul class="contact-list">';
	foreach ( $items as $item ) {
		echo '<li>';
		echo '<span class="contact-list__icon">' . amb_icon( $item[0], 20 ) . '</span>';
		echo '<span><b>' . esc_html( $item[1] ) . '</b>';
		if ( $item[3] ) {
			echo '<a href="' . esc_url( $item[3] ) . '">' . $item[2] . '</a>';
		} else {
			echo '<span>' . $item[2] . '</span>';
		}
		echo '</span></li>';
	}
	echo '</ul>';
	return ob_get_clean();
}
add_shortcode( 'amb_contacts', 'amb_sc_contacts' );

/**
 * Лента новостей/статей.
 *
 * @param array $atts Атрибуты.
 * @return string
 */
function amb_sc_news( $atts ) {
	$atts = shortcode_atts( array( 'limit' => 3, 'category' => '' ), $atts, 'amb_news' );

	$args = array(
		'post_type'           => 'post',
		'posts_per_page'      => (int) $atts['limit'],
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);
	if ( $atts['category'] ) {
		$args['category_name'] = sanitize_title( $atts['category'] );
	}

	$q = new WP_Query( $args );
	if ( ! $q->have_posts() ) {
		return '';
	}

	ob_start();
	echo '<div class="amb-grid amb-grid--3">';
	while ( $q->have_posts() ) {
		$q->the_post();
		get_template_part( 'template-parts/card', 'post' );
	}
	echo '</div>';
	wp_reset_postdata();

	return ob_get_clean();
}
add_shortcode( 'amb_news', 'amb_sc_news' );
