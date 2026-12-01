<?php
/**
 * Логика API-режима данных сбора (dtp_fund_api_*), без WordPress:
 * заглушки опций/транзиентов/HTTP в $GLOBALS. Запуск:
 *   php tests/theme_fund_fixture.php          — цикл API: успех → кэш → сбой → last good
 *   php tests/theme_fund_fixture.php manual   — dtp_fund() в ручном режиме
 *   php tests/theme_fund_fixture.php api      — dtp_fund() в api-режиме
 * (dtp_fund() кэширует ответ в static на процесс, поэтому кейсы dtp_fund
 * запускаются отдельными процессами.)
 */
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function add_shortcode( ...$args ) {}
function apply_filters( $tag, $value ) { return $value; }
function wp_parse_url( $url ) { return parse_url( $url ); }
function esc_url_raw( $url, $protocols = [] ) { return $url; }
function untrailingslashit( $value ) { return rtrim( $value, '/\\' ); }
function is_wp_error( $thing ) { return false; }

$GLOBALS['options']    = [];
$GLOBALS['transients'] = [];
$GLOBALS['http']       = null;

function get_option( $key, $default = false ) { return $GLOBALS['options'][ $key ] ?? $default; }
function update_option( $key, $value, $autoload = null ) { $GLOBALS['options'][ $key ] = $value; return true; }
function get_transient( $key ) { return $GLOBALS['transients'][ $key ] ?? false; }
function set_transient( $key, $value, $expiry = 0 ) { $GLOBALS['transients'][ $key ] = $value; return true; }
function delete_transient( $key ) { unset( $GLOBALS['transients'][ $key ] ); return true; }

function wp_remote_get( $url, $args = [] ) { return $GLOBALS['http']; }
function wp_remote_retrieve_response_code( $response ) { return is_array( $response ) ? ( $response['code'] ?? 0 ) : 0; }
function wp_remote_retrieve_body( $response ) { return is_array( $response ) ? ( $response['body'] ?? '' ) : ''; }

define( 'WP_CONTENT_DIR', sys_get_temp_dir() );
require dirname( __DIR__ ) . '/theme/dtpstat-child/functions.php';

function check( $label, $actual, $expected ) {
	if ( $actual != $expected || gettype( $actual ) !== gettype( $expected ) ) {
		fwrite( STDERR, "$label: expected " . json_encode( $expected ) . ', got ' . json_encode( $actual ) . "\n" );
		exit( 1 );
	}
	echo "ok: $label\n";
}

$API    = [ 'mode' => 'api', 'api_url' => 'https://api.example/fund' ];
$MANUAL = [ 'raised' => 111, 'goal' => 50000, 'days' => 6 ];

// Цифры с API: числа и числовые строки; кэш переживает падение HTTP;
// сбой после кэша → последние удачные данные (option dtp_fund_api_last).
$GLOBALS['http'] = [ 'code' => 200, 'body' => '{"raised":"22222","goal":60000,"days":3}' ];
check( 'api success', dtp_fund_api_data( $API ), [ 'raised' => 22222, 'goal' => 60000, 'days' => 3 ] );
$GLOBALS['http'] = null;
check( 'cache hit', dtp_fund_api_data( $API ), [ 'raised' => 22222, 'goal' => 60000, 'days' => 3 ] );
delete_transient( 'dtp_fund_api' );
check( 'fallback to last good', dtp_fund_api_data( $API ), [ 'raised' => 22222, 'goal' => 60000, 'days' => 3 ] );
check( 'failure marker stored', get_transient( 'dtp_fund_api' ), [] );

// Маркер неудачи читается как null и не затирает ручные значения.
check( 'failure marker reads as null', dtp_fund_api_data( $API ), null );
check( 'manual survives failure', dtp_fund_api_merge( $MANUAL, dtp_fund_api_data( $API ) ), $MANUAL );

// Частичный ответ: только raised, остальное остаётся ручным.
update_option( 'dtp_fund_api_last', false );
delete_transient( 'dtp_fund_api' );
$GLOBALS['http'] = [ 'code' => 200, 'body' => '{"raised":"300"}' ];
check( 'partial answer', dtp_fund_api_merge( $MANUAL, dtp_fund_api_data( $API ) ), [ 'raised' => 300, 'goal' => 50000, 'days' => 6 ] );

// Мусор и HTTP 500 → последний удачный (raised:300 из шага выше).
delete_transient( 'dtp_fund_api' );
$GLOBALS['http'] = [ 'code' => 200, 'body' => '<html>502</html>' ];
check( 'garbage body', dtp_fund_api_data( $API ), [ 'raised' => 300 ] );
delete_transient( 'dtp_fund_api' );
$GLOBALS['http'] = [ 'code' => 500, 'body' => '' ];
check( 'http 500', dtp_fund_api_data( $API ), [ 'raised' => 300 ] );

// Ручной режим и пустой адрес API не дёргают.
check( 'manual mode', dtp_fund_api_data( [ 'mode' => 'manual', 'api_url' => 'https://api.example/fund' ] ), null );
check( 'no url', dtp_fund_api_data( [ 'mode' => 'api', 'api_url' => '' ] ), null );

// Отрицательные и мусорные значения отбрасываются, дробные → целые.
delete_transient( 'dtp_fund_api' );
$GLOBALS['http'] = [ 'code' => 200, 'body' => '{"raised":-5,"goal":"x","days":2.9}' ];
check( 'negatives dropped', dtp_fund_api_data( $API ), [ 'days' => 2 ] );

// Санитайзер: мусорный режим → manual, http(s)-адрес сохраняется.
check( 'sanitize', dtp_fund_sanitize( [ 'raised' => '5', 'goal' => '', 'days' => '7', 'mode' => 'api', 'api_url' => ' https://a.example/f ' ] ), [ 'raised' => 5, 'goal' => '', 'days' => 7, 'mode' => 'api', 'api_url' => 'https://a.example/f' ] );
check( 'sanitize junk mode', dtp_fund_sanitize( [ 'mode' => 'junk' ] ), [ 'raised' => '', 'goal' => '', 'days' => '', 'mode' => 'manual', 'api_url' => '' ] );

if ( 'manual' === ( $argv[1] ?? '' ) ) {
	$GLOBALS['options'] = [];
	update_option( 'dtp_fund_settings', [ 'mode' => 'manual', 'raised' => '111', 'goal' => '', 'days' => '' ] );
	check( 'dtp_fund manual', dtp_fund(), [ 'raised' => 111, 'goal' => 50000, 'days' => 6 ] );
}
if ( 'api' === ( $argv[1] ?? '' ) ) {
	$GLOBALS['http'] = [ 'code' => 200, 'body' => '{"raised":"9999","goal":60000,"days":3}' ];
	update_option( 'dtp_fund_settings', [ 'mode' => 'api', 'api_url' => 'https://api.example/fund', 'raised' => '111' ] );
	check( 'dtp_fund api', dtp_fund(), [ 'raised' => 9999, 'goal' => 60000, 'days' => 3 ] );
}

echo "theme fund tests passed\n";
