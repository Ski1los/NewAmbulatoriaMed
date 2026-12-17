<?php
/**
 * Подвал сайта.
 *
 * @package ambulatoria
 */

defined( 'ABSPATH' ) || exit;
?>
</main>

<footer class="site-footer">
	<div class="amb-container">
		<div class="footer-grid">
			<div>
				<a class="site-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<span class="site-brand__mark" aria-hidden="true"><?php echo amb_icon( 'heart', 24 ); ?></span>
					<span class="site-brand__text">
						<span class="site-brand__name">Амбулатория здоровья</span>
						<span class="site-brand__tag">Наркология · Омск · с <?php echo esc_html( amb_since() ); ?></span>
					</span>
				</a>
				<p style="margin-top:16px;max-width:36ch">Анонимная наркологическая клиника: вывод из запоя, кодирование, лечение алкоголизма и наркомании, помощь психиатра и психотерапевта.</p>
				<div class="footer-contacts">
					<a href="<?php echo esc_url( amb_phone_href() ); ?>" data-amb-goal="call" style="font-size:1.2rem;font-weight:800"><?php echo esc_html( amb_phone() ); ?></a>
					<span><?php echo esc_html( amb_hours() ); ?></span>
				</div>
			</div>

			<div>
				<h3>Услуги</h3>
				<?php
				wp_nav_menu( array(
					'theme_location' => 'footer-srv',
					'container'      => false,
					'menu_class'     => 'menu',
					'depth'          => 1,
					'fallback_cb'    => function () {
						$links = array(
							'Вывод из запоя'          => '/vyvod-iz-zapoya/',
							'Кодирование от алкоголя' => '/kodirovanie-ot-alkogolya/',
							'Лечение алкоголизма'     => '/lechenie-alkogolizma/',
							'Наркологическая помощь'  => '/narkologicheskaya-pomosch/',
							'Лечение наркомании'      => '/lechenie-narkomanii/',
							'Психиатрия'              => '/lechenie-psihicheskih-rasstroystv/',
						);
						echo '<ul class="menu">';
						foreach ( $links as $label => $path ) {
							printf( '<li><a href="%s">%s</a></li>', esc_url( home_url( $path ) ), esc_html( $label ) );
						}
						echo '</ul>';
					},
				) );
				?>
			</div>

			<div>
				<h3>Информация</h3>
				<?php
				wp_nav_menu( array(
					'theme_location' => 'footer-info',
					'container'      => false,
					'menu_class'     => 'menu',
					'depth'          => 1,
					'fallback_cb'    => function () {
						$links = array(
							'О клинике'      => '/o-klinike/',
							'Врачи'          => '/vrachi/',
							'Цены'           => '/ceny/',
							'Новости'        => '/news/',
							'Контакты'       => '/kontakty/',
							'Политика данных' => '/politika-konfidencialnosti/',
						);
						echo '<ul class="menu">';
						foreach ( $links as $label => $path ) {
							printf( '<li><a href="%s">%s</a></li>', esc_url( home_url( $path ) ), esc_html( $label ) );
						}
						echo '</ul>';
					},
				) );
				?>
			</div>

			<div>
				<h3>Контакты</h3>
				<ul>
					<li><?php echo esc_html( amb_address() ); ?></li>
					<li><a href="<?php echo esc_url( amb_map_url() ); ?>" target="_blank" rel="noopener">Показать на карте →</a></li>
					<li><a href="mailto:<?php echo esc_attr( antispambot( amb_email() ) ); ?>"><?php echo esc_html( amb_email() ); ?></a></li>
					<li><?php echo esc_html( amb_hours() ); ?></li>
					<?php if ( amb_opt( 'telegram' ) ) : ?>
						<li><a href="<?php echo esc_url( amb_opt( 'telegram' ) ); ?>" target="_blank" rel="noopener">Telegram</a></li>
					<?php endif; ?>
				</ul>
				<a class="btn btn--white btn--sm" style="margin-top:16px" href="<?php echo esc_url( amb_phone_href() ); ?>" data-amb-goal="call">Заказать звонок</a>
			</div>
		</div>

		<div class="footer-legal">
			<span class="badge badge--18" aria-label="Информация 18+">18+</span>
			<p class="footer-legal__note" style="margin:0">
				<b>Имеются противопоказания. Необходима консультация специалиста.</b>
				Сайт носит информационный характер и не является публичной офертой. Услуги оказываются на основании лицензии.
				Материалы не заменяют очную консультацию врача.
			</p>
			<p class="footer-legal__note" style="margin:0;flex-basis:100%"><?php echo esc_html( amb_legal() ); ?></p>
			<p style="margin:0;flex-basis:100%">
				© <?php echo esc_html( gmdate( 'Y' ) ); ?> «Амбулатория здоровья». Все права защищены.
				<a href="<?php echo esc_url( home_url( '/politika-konfidencialnosti/' ) ); ?>">Политика конфиденциальности</a>
			</p>
		</div>
	</div>
</footer>

<div class="mobile-cta">
	<a class="btn btn--accent" href="<?php echo esc_url( amb_phone_href() ); ?>" data-amb-goal="call">
		<?php echo amb_icon( 'phone', 18, 'btn__icon' ); ?> Позвонить
	</a>
	<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/kontakty/' ) ); ?>">
		<?php echo amb_icon( 'pin', 18, 'btn__icon' ); ?> Контакты
	</a>
</div>

<?php wp_footer(); ?>
</body>
</html>
