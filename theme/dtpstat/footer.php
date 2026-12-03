<?php
/**
 * Подвал: полоса сбора, колонки «О проекте» / «Связаться» / «Карта сайта»,
 * лицензия CC BY, соцсети.
 *
 * Тексты, контакты и соцсети — «Внешний вид → Настроить → Карта ДТП»;
 * колонки можно заменить блоками в «Внешний вид → Виджеты»;
 * меню — «Внешний вид → Меню», область «Меню футера»;
 * цифры сбора — «Настройки → Данные сбора» (плагин).
 *
 * @package dtpstat
 */

$dtpstat_show_fund = dtpstat_option( 'dtp_footer_fund' ) && dtpstat_fund();
?>
</main><!-- /.dtp-main -->

<footer class="dtp-footer">
	<div class="dtp-container">

		<?php if ( $dtpstat_show_fund ) : ?>
			<div class="dtp-fund">
				<div class="dtp-fund__main">
					<?php dtpstat_fund_bar(); ?>
				</div>
				<?php if ( dtpstat_option( 'dtp_footer_fund_button' ) ) : ?>
					<a class="dtp-btn" href="<?php echo esc_url( dtpstat_support_url() ); ?>"><?php echo esc_html( dtpstat_option( 'dtp_footer_fund_button' ) ); ?></a>
				<?php endif; ?>
			</div>

			<hr>
		<?php endif; ?>

		<div class="dtp-fcols">
			<div class="dtp-fcol dtp-fcol--about">
				<a class="dtp-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<?php dtpstat_logo( get_bloginfo( 'name' ) ); ?>
				</a>
				<?php if ( is_active_sidebar( 'footer-about' ) ) : ?>
					<?php dynamic_sidebar( 'footer-about' ); ?>
				<?php elseif ( dtpstat_option( 'dtp_footer_about' ) ) : ?>
					<p><?php echo nl2br( esc_html( dtpstat_option( 'dtp_footer_about' ) ) ); ?></p>
				<?php endif; ?>
			</div>

			<div class="dtp-fcol">
				<?php if ( dtpstat_option( 'dtp_footer_contacts_title' ) ) : ?>
					<h4><?php echo esc_html( dtpstat_option( 'dtp_footer_contacts_title' ) ); ?></h4>
				<?php endif; ?>
				<?php if ( is_active_sidebar( 'footer-contacts' ) ) : ?>
					<?php dynamic_sidebar( 'footer-contacts' ); ?>
				<?php else : ?>
					<?php
					$dtpstat_tg    = esc_url( dtpstat_option( 'dtp_contact_telegram_url' ) );
					$dtpstat_email = sanitize_email( dtpstat_option( 'dtp_contact_email' ) );
					?>
					<?php if ( $dtpstat_tg ) : ?>
						<p class="dtp-contact dtp-contact--icon">
							<?php dtpstat_svg( 'social/telegram-sm.svg' ); ?>
							<a href="<?php echo esc_url( $dtpstat_tg ); ?>" target="_blank" rel="noopener"><?php echo esc_html( dtpstat_option( 'dtp_contact_telegram_label' ) ?: $dtpstat_tg ); ?></a>
						</p>
					<?php endif; ?>
					<?php if ( is_email( $dtpstat_email ) ) : ?>
						<p class="dtp-contact dtp-contact--icon">
							<?php dtpstat_svg( 'envelope-sm.svg' ); ?>
							<a href="<?php echo esc_url( 'mailto:' . $dtpstat_email ); ?>"><?php echo esc_html( $dtpstat_email ); ?></a>
						</p>
					<?php endif; ?>
				<?php endif; ?>
			</div>

			<div class="dtp-fcol">
				<?php if ( dtpstat_option( 'dtp_footer_menu_title' ) ) : ?>
					<h4><?php echo esc_html( dtpstat_option( 'dtp_footer_menu_title' ) ); ?></h4>
				<?php endif; ?>
				<?php
				wp_nav_menu( [
					'theme_location' => 'footer',
					'container'      => false,
					'menu_class'     => 'dtp-fmenu',
					'fallback_cb'    => false,
					'depth'          => 1,
				] );
				?>
			</div>
		</div>

		<?php if ( is_active_sidebar( 'footer-bottom' ) ) : ?>
			<div class="dtp-fextra"><?php dynamic_sidebar( 'footer-bottom' ); ?></div>
		<?php endif; ?>

		<hr>

		<div class="dtp-fbottom">
			<?php if ( dtpstat_option( 'dtp_footer_license' ) ) : ?>
				<div class="dtp-cc" title="Creative Commons BY">
					<?php
					dtpstat_svg( 'cc.svg' );
					dtpstat_svg( 'by.svg' );
					?>
				</div>
			<?php endif; ?>
			<div class="dtp-fcopy"><?php echo esc_html( dtpstat_option( 'dtp_footer_copy' ) ); ?></div>

			<div class="dtp-socials">
				<?php
				// Порядок и иконки — из макета; адреса — «Настроить → Контакты и соцсети».
				$dtpstat_socials = [
					'Telegram'  => [ 'dtp_social_telegram', 'telegram.svg', '' ],
					'X'         => [ 'dtp_social_x', 'twitter.svg', '' ],
					'Instagram' => [ 'dtp_social_instagram', 'instagram.svg', '' ],
					'Patreon'   => [ 'dtp_social_patreon', 'patreon.svg', 'dtp-socials__black' ],
					'Boosty'    => [ 'dtp_social_boosty', 'boosty.svg', 'dtp-socials__black' ],
				];
				foreach ( $dtpstat_socials as $dtpstat_name => [ $dtpstat_key, $dtpstat_file, $dtpstat_class ] ) {
					$dtpstat_url = esc_url( dtpstat_option( $dtpstat_key ) );
					if ( ! $dtpstat_url ) {
						continue;
					}
					printf(
						'<a href="%s" aria-label="%s" class="%s">',
						esc_url( $dtpstat_url ),
						esc_attr( $dtpstat_name ),
						esc_attr( $dtpstat_class )
					);
					dtpstat_svg( 'social/' . $dtpstat_file );
					echo '</a>';
				}
				?>
			</div>
		</div>

	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
