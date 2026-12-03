<?php
/**
 * Шапка: логотип, главное меню, кнопка «Поддержать проект» с мини-полосой сбора.
 * Меню — «Внешний вид → Меню» (область «Главное меню»); кнопка и логотип —
 * «Внешний вид → Настроить».
 *
 * @package dtpstat
 */

$dtpstat_support_text = dtpstat_option( 'dtp_header_button_text' );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text skip-link" href="#content"><?php esc_html_e( 'Перейти к содержимому', 'dtpstat' ); ?></a>

<header class="dtp-header">
	<div class="dtp-header__in">
		<a class="dtp-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) . ' — на главную' ); ?>">
			<?php dtpstat_logo(); ?>
		</a>

		<nav class="dtp-nav" aria-label="<?php esc_attr_e( 'Главное меню', 'dtpstat' ); ?>">
			<?php
			wp_nav_menu( [
				'theme_location' => 'primary',
				'container'      => false,
				'fallback_cb'    => false,
				'depth'          => 1,
			] );
			?>
			<?php if ( $dtpstat_support_text ) : ?>
				<?php // на мобильных кнопка из шапки скрыта — дублируем её ссылкой в открывающемся меню ?>
				<a class="dtp-nav__support" href="<?php echo esc_url( dtpstat_support_url() ); ?>"><?php echo esc_html( $dtpstat_support_text ); ?></a>
			<?php endif; ?>
		</nav>

		<button class="dtp-burger" type="button" aria-label="<?php esc_attr_e( 'Меню', 'dtpstat' ); ?>" aria-expanded="false">
			<span></span><span></span><span></span>
		</button>

		<?php if ( $dtpstat_support_text ) : ?>
			<a class="dtp-btn" href="<?php echo esc_url( dtpstat_support_url() ); ?>"><?php echo esc_html( $dtpstat_support_text ); ?></a>
		<?php endif; ?>
	</div>
</header>

<main id="content" class="dtp-main">
