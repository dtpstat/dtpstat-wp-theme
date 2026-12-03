<?php
/**
 * Возможности темы. Раньше часть из них (title-tag, html5, custom-logo,
 * поддержка блоков) давала родительская Neve — теперь тема объявляет их сама.
 *
 * @package dtpstat
 */

defined( 'ABSPATH' ) || exit;

/** Ширина основной колонки (856px по макету) — для oEmbed и медиа. */
if ( ! isset( $content_width ) ) {
	$content_width = 856; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
}

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'dtpstat', DTPSTAT_THEME_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', [ 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ] );
	// Логотип — своя настройка dtp_logo («Настроить → Карта ДТП → Шапка»), а не
	// стандартный custom-logo: WordPress подставляет в него опцию site_logo, где
	// на текущем сайте лежит старая иконка из Neve, а не фирменный логотип.
	add_theme_support( 'customize-selective-refresh-widgets' );

	// Редактор блоков: широкие/во всю ширину блоки, адаптивные встраивания,
	// стили редактора, совпадающие с сайтом, палитра макета.
	add_theme_support( 'align-wide' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_editor_style( [ 'assets/css/fonts.css', 'assets/css/main.css', 'assets/css/editor.css' ] );
	add_theme_support( 'editor-color-palette', [
		[ 'name' => 'Тёмно-синий', 'slug' => 'navy', 'color' => '#18334a' ],
		[ 'name' => 'Серо-синий', 'slug' => 'navy-soft', 'color' => '#4e6e87' ],
		[ 'name' => 'Красный', 'slug' => 'red', 'color' => '#ff001a' ],
		[ 'name' => 'Светлый фон', 'slug' => 'bg-soft', 'color' => '#f4f8fa' ],
		[ 'name' => 'Голубой', 'slug' => 'chip', 'color' => '#b7d7e6' ],
		[ 'name' => 'Белый', 'slug' => 'white', 'color' => '#ffffff' ],
	] );

	// Плагин «Карта ДТП — сбор средств»: полосы оформляет тема.
	add_theme_support( 'dtpstat-fund' );

	register_nav_menus( [
		'primary' => __( 'Главное меню', 'dtpstat' ),
		'footer'  => __( 'Меню футера (карта сайта)', 'dtpstat' ),
	] );

	/*
	 * Форматы картинок = финальные пропорции в вёрстке (hard crop).
	 * Под них плагин crop-thumbnails даёт в админке интерактивный кроп,
	 * поэтому размеры совпадают с тем, что реально видно на сайте:
	 *   dtp-card   — обложки карточек блога, 16:9;
	 *   dtp-person — фото команды 272×345 @2x.
	 * Обложка записи и фото вакансий выводятся целиком (full).
	 */
	add_image_size( 'dtp-card', 480, 270, true );
	add_image_size( 'dtp-person', 544, 690, true );
} );

/** Встраивания (YouTube и т. п.) — по ширине колонки. */
add_filter( 'embed_defaults', function () {
	return [ 'width' => 856, 'height' => 482 ];
} );

/**
 * Области виджетов. Если в области есть виджеты/блоки, они выводятся
 * вместо стандартного текста (см. footer.php).
 */
add_action( 'widgets_init', function () {
	$common = [
		'before_widget' => '<div id="%1$s" class="dtp-widget %2$s">',
		'after_widget'  => '</div>',
		'before_title'  => '<h4 class="dtp-widget__title">',
		'after_title'   => '</h4>',
	];
	register_sidebar( $common + [
		'id'          => 'footer-about',
		'name'        => 'Подвал: о проекте',
		'description' => 'Левая колонка подвала под логотипом. Пусто — текст из «Настроить → Подвал».',
	] );
	register_sidebar( $common + [
		'id'          => 'footer-contacts',
		'name'        => 'Подвал: связаться',
		'description' => 'Колонка «Связаться». Пусто — контакты из «Настроить → Контакты и соцсети».',
	] );
	register_sidebar( $common + [
		'id'          => 'footer-bottom',
		'name'        => 'Подвал: нижняя строка',
		'description' => 'Дополнительный текст/блоки в самом низу подвала (над строкой с лицензией).',
	] );
} );

/** Классы body: карта на главной, наличие плагина сбора. */
add_filter( 'body_class', function ( $classes ) {
	if ( ! dtpstat_fund() ) {
		$classes[] = 'no-dtp-fund';
	}
	if ( ! dtpstat_option( 'dtp_header_fund_bar' ) ) {
		$classes[] = 'no-header-fund';
	}
	return $classes;
} );
