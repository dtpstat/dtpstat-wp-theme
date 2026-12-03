<?php
/**
 * Сбор средств: тема только ОТОБРАЖАЕТ данные, которые даёт плагин
 * «Карта ДТП — сбор средств» (plugins/dtpstat-fund). Ручной ввод, API,
 * расписание и хранение — в плагине.
 *
 * Без плагина полосы сбора не выводятся (кнопка «Поддержать проект»
 * остаётся), а администратор видит напоминание установить плагин.
 *
 * @package dtpstat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Данные сбора от плагина или null, если плагин не активен.
 *
 * @return array{raised:int,goal:int,days:int,pct:float,source:string,updated_at:int}|null
 */
function dtpstat_fund() {
	return function_exists( 'dtpstat_fund_get' ) ? dtpstat_fund_get() : null;
}

/** Полоса + подписи (разметка темы, цифры и тексты подписей — из плагина). */
function dtpstat_fund_bar() {
	$f = dtpstat_fund();
	if ( ! $f ) {
		return;
	}
	?>
	<div class="dtp-fund__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100"
		aria-valuenow="<?php echo esc_attr( min( 100, round( $f['pct'] ) ) ); ?>" aria-label="Прогресс сбора"><i class="dtp-fund__fill"></i></div>
	<div class="dtp-fund__row">
		<span class="dtp-fund__raised"><?php echo esc_html( dtpstat_fund_raised_label( $f ) ); ?></span>
		<span class="dtp-fund__days"><?php echo esc_html( dtpstat_fund_days_label( $f ) ); ?></span>
	</div>
	<?php
}

/** Напоминание в админке, если плагин сбора не активен. */
add_action( 'admin_notices', function () {
	if ( dtpstat_fund() || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	$installed = file_exists( WP_PLUGIN_DIR . '/dtpstat-fund/dtpstat-fund.php' );
	printf(
		'<div class="notice notice-warning"><p>Тема «Карта ДТП»: %s плагин <strong>«Карта ДТП — сбор средств»</strong> — без него в шапке, подвале и на странице «Поддержать проект» не показывается прогресс сбора. <a href="%s">%s</a></p></div>',
		$installed ? 'активируйте' : 'установите (ZIP dtpstat-fund.zip) и активируйте',
		esc_url( admin_url( $installed ? 'plugins.php' : 'plugin-install.php?tab=upload' ) ),
		$installed ? 'Перейти к плагинам' : 'Загрузить плагин'
	);
} );

/** Без плагина шорткод из контента «Поддержать проект» не должен светиться как текст. */
add_action( 'init', function () {
	if ( ! shortcode_exists( 'dtp_fund_bar' ) ) {
		add_shortcode( 'dtp_fund_bar', '__return_empty_string' );
	}
}, 20 );
