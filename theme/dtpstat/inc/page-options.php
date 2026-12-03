<?php
/**
 * Параметры оформления страницы — в редакторе, панель «Оформление страницы»
 * в правой колонке. Заменяют прежние проверки по ярлыку в PHP-шаблонах
 * (is_page( 'download' )): редактор сам решает, как выглядит страница.
 *
 *   _dtp_hide_title  — не выводить H1 из шаблона (заголовок есть в контенте);
 *   _dtp_align_left  — заголовок и текст по левому краю (по умолчанию H1 по центру);
 *   _dtp_full_width  — без колонки 856px: контент во всю ширину окна.
 *
 * @package dtpstat
 */

defined( 'ABSPATH' ) || exit;

const DTPSTAT_PAGE_OPTIONS = [
	'_dtp_hide_title' => 'Скрыть заголовок страницы',
	'_dtp_align_left' => 'Выравнивание по левому краю',
	'_dtp_full_width' => 'Во всю ширину (без колонки)',
];

add_action( 'init', function () {
	foreach ( array_keys( DTPSTAT_PAGE_OPTIONS ) as $key ) {
		register_post_meta( 'page', $key, [
			'type'          => 'boolean',
			'single'        => true,
			'default'       => false,
			'show_in_rest'  => true,
			'auth_callback' => function ( $allowed, $meta_key, $post_id ) {
				return current_user_can( 'edit_post', $post_id );
			},
		] );
	}
} );

/** Значение параметра страницы. Для старой страницы «download» — прежнее поведение. */
function dtpstat_page_option( $key, $post_id = null ) {
	$post_id = $post_id ?: get_queried_object_id();
	if ( metadata_exists( 'post', $post_id, $key ) ) {
		return (bool) get_post_meta( $post_id, $key, true );
	}
	if ( in_array( $key, [ '_dtp_hide_title', '_dtp_align_left' ], true ) && 'download' === get_post_field( 'post_name', $post_id ) ) {
		return true;
	}
	return false;
}

/** Панель в редакторе блоков. */
add_action( 'enqueue_block_editor_assets', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'page' !== $screen->post_type ) {
		return;
	}
	wp_enqueue_script(
		'dtpstat-page-options',
		DTPSTAT_THEME_URI . '/assets/js/editor-page-options.js',
		[ 'wp-plugins', 'wp-element', 'wp-components', 'wp-data', 'wp-core-data', 'wp-editor' ],
		dtpstat_version(),
		true
	);
	wp_add_inline_script(
		'dtpstat-page-options',
		'window.dtpstatPageOptions=' . wp_json_encode( DTPSTAT_PAGE_OPTIONS, JSON_UNESCAPED_UNICODE ) . ';',
		'before'
	);
} );

/** Классы body по параметрам страницы. */
add_filter( 'body_class', function ( $classes ) {
	if ( is_page() ) {
		foreach ( array_keys( DTPSTAT_PAGE_OPTIONS ) as $key ) {
			if ( dtpstat_page_option( $key ) ) {
				// _dtp_hide_title → page-hide-title
				$classes[] = 'page-' . str_replace( '_', '-', substr( $key, 5 ) );
			}
		}
		// Совместимость с прежним классом страницы «Скачать данные».
		if ( 'download' === get_post_field( 'post_name', get_queried_object_id() ) ) {
			$classes[] = 'page-download';
		}
	}
	return $classes;
} );
