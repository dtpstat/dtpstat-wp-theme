<?php
/**
 * 301 со старых адресов.
 *
 * @package dtpstat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Исторические адреса страниц (как на старом сайте). Страницы переехали:
 *   news → blog, download → opendata, support-project → donate,
 * «О проекте» уже на /project/. Прежние адреса обоих сайтов отдаём 301-м:
 *   /news/<что-то>/ → /blog/<что-то>/ (посты и так живут на /blog/<slug>/),
 *   /pages/about/ (и соседние /pages/…) → актуальные адреса.
 */
add_action( 'template_redirect', function () {
	$path = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ), '/' );
	if ( preg_match( '#^news/(.+)$#', $path, $m ) ) {
		wp_redirect( home_url( '/blog/' . $m[1] . '/' ), 301 );
		exit;
	}
	$map = [
		'pages/about'      => '/project/',
		'pages/opendata'   => '/opendata/',
		'pages/donate'     => '/donate/',
		'news'             => '/blog/',
		'download'         => '/opendata/',
		'support-project'  => '/donate/',
	];
	if ( isset( $map[ $path ] ) ) {
		wp_redirect( home_url( $map[ $path ] ), 301 );
		exit;
	}
} );
