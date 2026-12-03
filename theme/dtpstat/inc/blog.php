<?php
/**
 * Блог: фильтры и поиск.
 *
 * @package dtpstat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Фильтры блога (GET-параметры формы в home.php):
 *   topic  — категория,  order=old — сначала старые,
 *   date   — YYYY-MM-DD (календарь), month — YYYY-MM (старые ссылки), s — поиск.
 */
add_action( 'pre_get_posts', function ( \WP_Query $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	if ( $q->is_home() ) {
		if ( ! empty( $_GET['topic'] ) ) {
			$q->set( 'cat', (int) $_GET['topic'] );
		}
		if ( ( $_GET['order'] ?? '' ) === 'old' ) {
			$q->set( 'orderby', 'date' );
			$q->set( 'order', 'ASC' );
		}
		if ( ! empty( $_GET['date'] ) && preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $_GET['date'], $d ) ) {
			$q->set( 'year', (int) $d[1] );
			$q->set( 'monthnum', (int) $d[2] );
			$q->set( 'day', (int) $d[3] );
		} elseif ( ! empty( $_GET['month'] ) && preg_match( '/^(\d{4})-(\d{2})$/', $_GET['month'], $m ) ) {
			$q->set( 'year', (int) $m[1] );
			$q->set( 'monthnum', (int) $m[2] );
		}
	}
	// поиск «по записям» — ищем только в постах (не в страницах)
	if ( $q->is_search() ) {
		$q->set( 'post_type', 'post' );
	}
} );

/** Результаты поиска по записям показываем сеткой блога (home.php). */
add_filter( 'template_include', function ( $tpl ) {
	return ( is_search() && locate_template( 'home.php' ) ) ? locate_template( 'home.php' ) : $tpl;
} );
