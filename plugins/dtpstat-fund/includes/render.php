<?php
/**
 * Вывод данных сбора на сайте:
 *  - CSS-переменные --fund-pct / --fund-stretch в <head> (по ним тема рисует
 *    ширину заливки всех полос, включая мини-полосу в шапке);
 *  - шорткод [dtp_fund_bar] и блок «Полоса сбора» (dtpstat/fund-bar) для
 *    вставки полосы в любую страницу через редактор.
 *
 * Разметка — классы .dtp-fund__*; оформление даёт тема. Без темы dtpstat
 * плагин подключает минимальный запасной стиль, чтобы полоса была видна.
 *
 * @package dtpstat-fund
 */

defined( 'ABSPATH' ) || exit;

/** CSS-переменные сбора: доля заливки и растяжка градиента (1 / доля). */
function dtpstat_fund_css_vars() {
	$f     = dtpstat_fund_get();
	$ratio = $f['goal'] > 0 ? min( 1, $f['raised'] / $f['goal'] ) : 0;
	printf(
		'<style id="dtp-fund-vars">:root{--fund-pct:%s%%;--fund-stretch:%s;}</style>' . "\n",
		esc_attr( round( $ratio * 100, 2 ) ),
		esc_attr( $ratio > 0 ? round( 1 / $ratio, 4 ) : 1 )
	);
}
add_action( 'wp_head', 'dtpstat_fund_css_vars', 1 );

/** HTML полосы сбора с подписями. */
function dtpstat_fund_bar_html( array $atts = [] ) {
	$f       = dtpstat_fund_get();
	$classes = 'dtp-fund__widget';
	if ( ! empty( $atts['className'] ) ) {
		$classes .= ' ' . implode( ' ', array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $atts['className'] ) ) );
	}
	return '<div class="' . esc_attr( $classes ) . '">'
		. '<div class="dtp-fund__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . esc_attr( min( 100, round( $f['pct'] ) ) ) . '" aria-label="Прогресс сбора"><i class="dtp-fund__fill"></i></div>'
		. '<div class="dtp-fund__row">'
		. '<span class="dtp-fund__raised">' . esc_html( dtpstat_fund_raised_label( $f ) ) . '</span>'
		. '<span class="dtp-fund__days">' . esc_html( dtpstat_fund_days_label( $f ) ) . '</span>'
		. '</div></div>';
}

add_shortcode( 'dtp_fund_bar', function () {
	return dtpstat_fund_bar_html();
} );

/** Блок «Полоса сбора»: динамический, рендерится сервером — цифры всегда актуальные. */
add_action( 'init', function () {
	wp_register_script(
		'dtpstat-fund-block',
		plugins_url( 'assets/block.js', DTPSTAT_FUND_FILE ),
		[ 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor' ],
		DTPSTAT_FUND_VERSION,
		true
	);
	register_block_type( 'dtpstat/fund-bar', [
		'api_version'     => 2,
		'title'           => 'Полоса сбора',
		'category'        => 'widgets',
		'editor_script'   => 'dtpstat-fund-block',
		'render_callback' => function ( $attributes ) {
			return dtpstat_fund_bar_html( is_array( $attributes ) ? $attributes : [] );
		},
		'attributes'      => [
			'className' => [ 'type' => 'string' ],
		],
		'supports'        => [ 'html' => false ],
	] );
} );

/**
 * Запасной стиль полосы — только если активная тема не оформляет её сама
 * (тема dtpstat объявляет add_theme_support( 'dtpstat-fund' )).
 */
function dtpstat_fund_fallback_style() {
	if ( current_theme_supports( 'dtpstat-fund' ) ) {
		return;
	}
	wp_register_style( 'dtpstat-fund', false, [], DTPSTAT_FUND_VERSION );
	wp_enqueue_style( 'dtpstat-fund' );
	wp_add_inline_style(
		'dtpstat-fund',
		'.dtp-fund__bar{height:20px;border-radius:10px;background:#d1dee4;overflow:hidden}'
		. '.dtp-fund__fill{display:block;height:100%;width:var(--fund-pct,0);border-radius:10px;'
		. 'background:linear-gradient(90deg,#ff001a 0%,#ff7f24 26%,#ffb81f 53%,#17aa14 100%);'
		. 'background-size:calc(100% * var(--fund-stretch,1)) 100%}'
		. '.dtp-fund__row{display:flex;justify-content:space-between;gap:12px;margin-top:4px;font-size:14px}'
	);
}
add_action( 'wp_enqueue_scripts', 'dtpstat_fund_fallback_style' );
add_action( 'enqueue_block_assets', 'dtpstat_fund_fallback_style' );
