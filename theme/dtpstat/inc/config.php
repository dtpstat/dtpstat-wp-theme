<?php
/**
 * Публичная конфигурация окружения.
 *
 * bin/install.sh и bin/deploy.sh генерируют из проектного .env файл
 * WP_CONTENT_DIR/dtpstat-config.php с PHP-константами (DTP_MAP_URL,
 * DTP_CONTACT_EMAIL, …). WordPress никогда не читает .env.
 *
 * Константы — значения ПО УМОЛЧАНИЮ: всё, что задано в «Внешний вид →
 * Настроить», имеет приоритет (см. dtpstat_option()). Без файла
 * конфигурации тема тоже работает: используются встроенные значения.
 *
 * @package dtpstat
 */

defined( 'ABSPATH' ) || exit;

if ( is_file( WP_CONTENT_DIR . '/dtpstat-config.php' ) ) {
	require_once WP_CONTENT_DIR . '/dtpstat-config.php';
}

/** Значение PHP-константы конфигурации (без getenv() и чтения .env). */
function dtp_config( $key, $default = '' ) {
	return defined( $key ) ? constant( $key ) : $default;
}

/**
 * Проверка публичного адреса: http(s), есть хост, без логина/пароля.
 * Возвращает адрес без завершающего «/» или пустую строку.
 *
 * @param string $url         адрес.
 * @param bool   $allow_query разрешить ?query (для карты — параметры приложения).
 */
function dtpstat_clean_url( $url, $allow_query = false ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || ! in_array( strtolower( $parts['scheme'] ?? '' ), [ 'http', 'https' ], true )
		|| empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] )
		|| ( ! $allow_query && ( isset( $parts['query'] ) || isset( $parts['fragment'] ) ) ) ) {
		return '';
	}
	return untrailingslashit( esc_url_raw( $url, [ 'http', 'https' ] ) );
}

/** Публичный адрес из константы конфигурации. */
function dtp_external_url( $key ) {
	return dtpstat_clean_url( dtp_config( $key ) );
}
