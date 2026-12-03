<?php
/**
 * Стили и скрипты. Все файлы локальные (шрифты Roboto в assets/fonts),
 * без внешних CDN.
 *
 * @package dtpstat
 */

defined( 'ABSPATH' ) || exit;

/** Версия ассетов = версия темы (сброс кэша браузера при обновлении). */
function dtpstat_version() {
	static $ver = null;
	if ( null === $ver ) {
		$ver = (string) wp_get_theme( get_template() )->get( 'Version' );
	}
	return $ver;
}

add_action( 'wp_enqueue_scripts', function () {
	$uri = DTPSTAT_THEME_URI;
	$ver = dtpstat_version();

	wp_enqueue_style( 'dtpstat-fonts', $uri . '/assets/css/fonts.css', [], $ver );
	wp_enqueue_style( 'dtpstat-main', $uri . '/assets/css/main.css', [ 'dtpstat-fonts' ], $ver );

	// Бургер-меню и мост «карта ↔ адресная строка» — на всех страницах.
	wp_enqueue_script( 'dtpstat-main', $uri . '/assets/js/main.js', [], $ver, true );

	// Скачивание файлов на странице «Скачать данные» (исторический адрес /opendata/).
	if ( is_page( [ 'opendata', 'download' ] ) ) {
		wp_enqueue_script( 'dtpstat-download', $uri . '/assets/js/download.js', [], $ver, true );
	}

	// Блог: рабочие фильтры (селекты, календарь, поиск).
	if ( is_home() || is_search() ) {
		wp_enqueue_script( 'dtpstat-blog', $uri . '/assets/js/blog.js', [], $ver, true );
	}
} );

/*
 * Стили редактора блоков подключаются через add_editor_style() (inc/setup.php):
 * WordPress сам ограничивает их областью .editor-styles-wrapper, поэтому
 * main.css не ломает интерфейс админки, а контент в редакторе выглядит
 * как на сайте.
 */
