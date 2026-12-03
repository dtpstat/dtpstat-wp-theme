<?php
/**
 * Переход с дочерней темы dtpstat-child (Neve) на самостоятельную тему.
 *
 * WordPress хранит часть настроек отдельно для каждой темы: привязку меню
 * к областям и «Дополнительные стили» из настройщика. При первой
 * активации темы переносим их из dtpstat-child, чтобы после смены темы
 * меню и CSS остались на месте. Уже заданное в новой теме не
 * перезаписывается. Запускается один раз (флаг dtpstat_migrated).
 *
 * @package dtpstat
 */

defined( 'ABSPATH' ) || exit;

const DTPSTAT_LEGACY_THEME = 'dtpstat-child';

function dtpstat_migrate_from_child() {
	$stylesheet = get_stylesheet();
	if ( get_option( 'dtpstat_migrated' ) === $stylesheet ) {
		return;
	}

	$old = get_option( 'theme_mods_' . DTPSTAT_LEGACY_THEME );
	if ( is_array( $old ) ) {
		$mods = get_theme_mods();
		$mods = is_array( $mods ) ? $mods : [];

		// Меню: только области, которые в новой теме ещё пусты.
		$old_locations = is_array( $old['nav_menu_locations'] ?? null ) ? $old['nav_menu_locations'] : [];
		$locations     = is_array( $mods['nav_menu_locations'] ?? null ) ? $mods['nav_menu_locations'] : [];
		foreach ( $old_locations as $location => $menu_id ) {
			if ( empty( $locations[ $location ] ) && $menu_id && wp_get_nav_menu_object( $menu_id ) ) {
				$locations[ $location ] = (int) $menu_id;
			}
		}
		set_theme_mod( 'nav_menu_locations', $locations );

	}

	// «Дополнительные стили» (custom_css привязан к имени темы).
	if ( function_exists( 'wp_get_custom_css_post' ) ) {
		$old_css = wp_get_custom_css_post( DTPSTAT_LEGACY_THEME );
		$new_css = wp_get_custom_css_post( $stylesheet );
		if ( $old_css && '' !== trim( $old_css->post_content ) && ( ! $new_css || '' === trim( $new_css->post_content ) ) ) {
			wp_update_custom_css_post( $old_css->post_content, [ 'stylesheet' => $stylesheet ] );
		}
	}

	update_option( 'dtpstat_migrated', $stylesheet, false );
}
add_action( 'after_switch_theme', 'dtpstat_migrate_from_child' );

/**
 * Тема могла быть активирована без after_switch_theme (подмена файлов,
 * wp option update) — догоняем один раз в админке.
 */
add_action( 'admin_init', function () {
	if ( get_option( 'dtpstat_migrated' ) !== get_stylesheet() ) {
		dtpstat_migrate_from_child();
	}
} );
