<?php
/**
 * Секрет авторизации API (токен, ключ или пароль).
 *
 * Варианты хранения, по убыванию надёжности:
 *  1. Константа DTP_FUND_API_SECRET в wp-config.php — секрета нет в БД
 *     вообще, поле в админке блокируется.
 *  2. Опция dtp_fund_api_secret — зашифрована AES-256-CBC ключом, выведенным
 *     из солей WordPress (AUTH_KEY/AUTH_SALT) или DTP_FUND_SECRET_KEY.
 *     Утечка дампа БД без wp-config.php не раскрывает секрет. Опция не
 *     автозагружается и в админке не показывается — только «задан, …1234».
 *
 * @package dtpstat-fund
 */

defined( 'ABSPATH' ) || exit;

/** Секрет задан константой в wp-config.php. */
function dtpstat_fund_secret_from_constant() {
	return defined( 'DTP_FUND_API_SECRET' ) && '' !== (string) DTP_FUND_API_SECRET;
}

/** Ключ шифрования (32 байта). */
function dtpstat_fund_secret_key() {
	$material = defined( 'DTP_FUND_SECRET_KEY' ) && DTP_FUND_SECRET_KEY
		? (string) DTP_FUND_SECRET_KEY
		: wp_salt( 'auth' );
	return hash( 'sha256', 'dtpstat-fund|' . $material, true );
}

/** Сохранить секрет (пустая строка — удалить). */
function dtpstat_fund_secret_set( $plain ) {
	$plain = (string) $plain;
	if ( '' === $plain ) {
		delete_option( 'dtp_fund_api_secret' );
		return;
	}
	if ( function_exists( 'openssl_encrypt' ) ) {
		$iv     = random_bytes( 16 );
		$cipher = openssl_encrypt( $plain, 'aes-256-cbc', dtpstat_fund_secret_key(), OPENSSL_RAW_DATA, $iv );
		$mac    = hash_hmac( 'sha256', $iv . $cipher, dtpstat_fund_secret_key(), true );
		$stored = 'v1:' . base64_encode( $iv . $mac . $cipher );
	} else {
		// Без OpenSSL шифровать нечем — храним как есть (админка об этом предупреждает).
		$stored = 'p:' . base64_encode( $plain );
	}
	update_option( 'dtp_fund_api_secret', $stored, false );
}

/** Расшифрованный секрет или пустая строка. */
function dtpstat_fund_secret_get() {
	if ( dtpstat_fund_secret_from_constant() ) {
		return (string) DTP_FUND_API_SECRET;
	}
	$stored = (string) get_option( 'dtp_fund_api_secret', '' );
	if ( 0 === strpos( $stored, 'p:' ) ) {
		return (string) base64_decode( substr( $stored, 2 ) );
	}
	if ( 0 !== strpos( $stored, 'v1:' ) || ! function_exists( 'openssl_decrypt' ) ) {
		return '';
	}
	$raw = base64_decode( substr( $stored, 3 ), true );
	if ( false === $raw || strlen( $raw ) < 49 ) {
		return '';
	}
	$iv     = substr( $raw, 0, 16 );
	$mac    = substr( $raw, 16, 32 );
	$cipher = substr( $raw, 48 );
	if ( ! hash_equals( hash_hmac( 'sha256', $iv . $cipher, dtpstat_fund_secret_key(), true ), $mac ) ) {
		return ''; // соли поменялись — секрет нужно ввести заново
	}
	$plain = openssl_decrypt( $cipher, 'aes-256-cbc', dtpstat_fund_secret_key(), OPENSSL_RAW_DATA, $iv );
	return false === $plain ? '' : $plain;
}

/** Описание для админки: «задан в wp-config.php» / «задан (…1234)» / «не задан». */
function dtpstat_fund_secret_hint() {
	if ( dtpstat_fund_secret_from_constant() ) {
		return 'задан константой DTP_FUND_API_SECRET в wp-config.php';
	}
	$secret = dtpstat_fund_secret_get();
	if ( '' === $secret ) {
		return get_option( 'dtp_fund_api_secret' ) ? 'сохранён, но не расшифровывается (менялись ключи wp-config.php) — введите заново' : 'не задан';
	}
	return 'задан (…' . ( strlen( $secret ) > 8 ? substr( $secret, -4 ) : '' ) . ')';
}
