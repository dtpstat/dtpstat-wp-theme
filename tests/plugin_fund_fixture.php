<?php
/**
 * Плагин dtpstat-fund без WordPress (заглушки в wp_stubs.php). Запуск:
 *   php tests/plugin_fund_fixture.php          — API: разбор, ошибки, last good, секрет
 *   php tests/plugin_fund_fixture.php manual   — dtpstat_fund_get() в ручном режиме
 *   php tests/plugin_fund_fixture.php api      — dtpstat_fund_get() в режиме API
 *   php tests/plugin_fund_fixture.php pending  — режим API без удачных данных
 * (dtpstat_fund_get() кэширует результат в static, поэтому режимы — отдельными процессами.)
 */

require __DIR__ . '/wp_stubs.php';
require dirname( __DIR__ ) . '/plugins/dtpstat-fund/dtpstat-fund.php';

$mode = $argv[1] ?? '';

if ( 'manual' === $mode ) {
	update_option( 'dtp_fund_settings', [ 'mode' => 'manual', 'raised' => '111', 'goal' => '', 'days' => '' ] );
	$f = dtpstat_fund_get();
	check( 'manual raised', $f['raised'], 111 );
	check( 'manual goal default', $f['goal'], 50000 );
	check( 'manual days default', $f['days'], 6 );
	check( 'manual source', $f['source'], 'manual' );
	check( 'manual pct', $f['pct'], 0.22 );
	check( 'legacy dtp_fund()', dtp_fund()['raised'], 111 );
	check( 'days label', dtpstat_fund_days_label( $f ), 'До конца сбора 6 дней' );
	check( 'raised label', dtpstat_fund_raised_label( $f ), 'Собрано: 111 ₽ из 50 000 ₽' );
	echo "plugin fund tests passed\n";
	exit( 0 );
}
if ( 'api' === $mode ) {
	update_option( 'dtp_fund_settings', [ 'mode' => 'api', 'api_url' => 'https://api.example/fund', 'raised' => '111' ] );
	update_option( 'dtp_fund_api_last', [ 'data' => [ 'raised' => 9999, 'goal' => 60000 ], 'at' => 1700000000 ] );
	$f = dtpstat_fund_get();
	check( 'api raised', $f['raised'], 9999 );
	check( 'api goal', $f['goal'], 60000 );
	check( 'api days stays manual', $f['days'], 6 );
	check( 'api source', $f['source'], 'api' );
	check( 'api updated_at', $f['updated_at'], 1700000000 );
	echo "plugin fund tests passed\n";
	exit( 0 );
}
if ( 'pending' === $mode ) {
	update_option( 'dtp_fund_settings', [ 'mode' => 'api', 'api_url' => 'https://api.example/fund', 'raised' => '111' ] );
	$f = dtpstat_fund_get();
	check( 'pending keeps manual', $f['raised'], 111 );
	check( 'pending source', $f['source'], 'api-pending' );
	echo "plugin fund tests passed\n";
	exit( 0 );
}

// --- Разбор ответа и пути к полям ---
$s = dtpstat_fund_sanitize( [ 'mode' => 'api', 'api_url' => 'https://api.example/fund', 'map_raised' => 'data.campaign.collected', 'map_goal' => 'data.campaign.target', 'map_days' => 'items[0].ends', 'days_kind' => 'date' ] );
check( 'path dots', dtpstat_fund_path( [ 'a' => [ 'b' => 5 ] ], 'a.b' ), 5 );
check( 'path index', dtpstat_fund_path( [ 'items' => [ [ 'x' => '7' ] ] ], 'items[0].x' ), '7' );
check( 'path missing', dtpstat_fund_path( [ 'a' => 1 ], 'a.b' ), null );
check( 'path to array is null', dtpstat_fund_path( [ 'a' => [ 1 ] ], 'a' ), null );
check( 'number string with spaces', dtpstat_fund_to_number( '15 546,50' ), 15546.5 );
check( 'number junk', dtpstat_fund_to_number( 'abc' ), null );
check( 'timestamp ms', dtpstat_fund_to_timestamp( 1700000000000 ), 1700000000 );
check( 'timestamp iso', is_int( dtpstat_fund_to_timestamp( '2030-01-01' ) ), true );
check( 'timestamp junk', dtpstat_fund_to_timestamp( 'не дата' ), null );

$json = [ 'data' => [ 'campaign' => [ 'collected' => '22 222', 'target' => 60000 ] ], 'items' => [ [ 'ends' => '2030-01-01T00:00:00+03:00' ] ] ];
$parsed = dtpstat_fund_parse( $json, dtpstat_fund_settings_with( $s ) );
check( 'parse raised', $parsed['raised'], 22222 );
check( 'parse goal', $parsed['goal'], 60000 );
check( 'parse end date', isset( $parsed['end'] ), true );

$broken = dtpstat_fund_parse( [ 'data' => [] ], dtpstat_fund_settings_with( $s ) );
check( 'missing field is error', is_wp_error( $broken ), true );
$zero = dtpstat_fund_parse( [ 'raised' => 5, 'goal' => 0, 'days' => 1 ], dtpstat_fund_settings_with( [] ) );
check( 'zero goal is error', is_wp_error( $zero ), true );

// --- Цикл обновления: успех → сбой → на сайте последние удачные ---
update_option( 'dtp_fund_settings', [ 'mode' => 'api', 'api_url' => 'https://api.example/fund' ] );
$GLOBALS['http'] = [ 'code' => 200, 'body' => '{"raised":"300","goal":1000,"days":4}' ];
check( 'refresh ok', dtpstat_fund_refresh(), true );
check( 'last saved', get_option( 'dtp_fund_api_last' )['data'], [ 'raised' => 300, 'goal' => 1000, 'days' => 4 ] );
check( 'status ok', get_option( 'dtp_fund_api_status' )['ok'], true );

$GLOBALS['http'] = [ 'code' => 500, 'body' => 'oops' ];
check( 'http 500 is error', is_wp_error( dtpstat_fund_refresh() ), true );
check( 'last good kept after 500', get_option( 'dtp_fund_api_last' )['data']['raised'], 300 );
check( 'status error stored', get_option( 'dtp_fund_api_status' )['ok'], false );
check( 'status sample stored', get_option( 'dtp_fund_api_status' )['sample'], 'oops' );

$GLOBALS['http'] = [ 'code' => 200, 'body' => '<html>502</html>' ];
check( 'garbage is error', is_wp_error( dtpstat_fund_refresh() ), true );
$GLOBALS['http'] = null;
check( 'no connection is error', is_wp_error( dtpstat_fund_refresh() ), true );
$GLOBALS['http'] = [ 'code' => 200, 'body' => '{"raised":-5,"goal":1000,"days":1}' ];
check( 'negative is error', is_wp_error( dtpstat_fund_refresh() ), true );
check( 'last good still kept', get_option( 'dtp_fund_api_last' )['data']['raised'], 300 );

// --- Расписание ---
dtpstat_fund_reschedule( true );
check( 'cron scheduled in api mode', (bool) wp_next_scheduled( 'dtpstat_fund_refresh' ), true );
update_option( 'dtp_fund_settings', [ 'mode' => 'manual' ] );
dtpstat_fund_reschedule();
check( 'cron removed in manual mode', wp_next_scheduled( 'dtpstat_fund_refresh' ), false );
check( 'manual mode refresh refused', is_wp_error( dtpstat_fund_refresh() ), true );

// --- Секрет: шифрование, не хранится открытым, авторизация в запросе ---
dtpstat_fund_secret_set( 'top-secret-token-1234' );
$stored = get_option( 'dtp_fund_api_secret' );
check( 'secret not plain in DB', false === strpos( $stored, 'top-secret' ), true );
check( 'secret roundtrip', dtpstat_fund_secret_get(), 'top-secret-token-1234' );
check( 'secret hint masked', dtpstat_fund_secret_hint(), 'задан (…1234)' );
$GLOBALS['options']['dtp_fund_api_secret'] = substr( $stored, 0, -2 ) . 'AA';
check( 'tampered secret rejected', dtpstat_fund_secret_get(), '' );
dtpstat_fund_secret_set( 'top-secret-token-1234' );

update_option( 'dtp_fund_settings', [ 'mode' => 'api', 'api_url' => 'https://api.example/fund', 'auth_type' => 'bearer' ] );
$GLOBALS['http'] = [ 'code' => 200, 'body' => '{"raised":1,"goal":2,"days":3}' ];
dtpstat_fund_refresh();
check( 'bearer header sent', $GLOBALS['last_request'][1]['headers']['Authorization'], 'Bearer top-secret-token-1234' );
update_option( 'dtp_fund_settings', [ 'mode' => 'api', 'api_url' => 'https://api.example/fund', 'auth_type' => 'header', 'auth_name' => 'X-Api-Key' ] );
dtpstat_fund_refresh();
check( 'custom header sent', $GLOBALS['last_request'][1]['headers']['X-Api-Key'], 'top-secret-token-1234' );
dtpstat_fund_secret_set( '' );
check( 'auth without secret is error', is_wp_error( dtpstat_fund_refresh() ), true );

// --- Санитизация формы ---
$clean = dtpstat_fund_sanitize( [ 'raised' => '15 546', 'goal' => '-1', 'days' => '7', 'mode' => 'junk', 'interval' => '7', 'timeout' => '99', 'auth_type' => 'evil', 'auth_name' => 'X-Key: inj', 'secret' => 'new-secret-abcdef' ] );
check( 'sanitize spaces in number', $clean['raised'], 15546 );
check( 'sanitize negative', $clean['goal'], '' );
check( 'sanitize junk mode', $clean['mode'], 'manual' );
check( 'sanitize interval', $clean['interval'], 15 );
check( 'sanitize timeout cap', $clean['timeout'], 30 );
check( 'sanitize auth type', $clean['auth_type'], 'none' );
check( 'sanitize header name', $clean['auth_name'], 'X-Keyinj' );
check( 'secret not in settings', isset( $clean['secret'] ), false );
check( 'secret saved separately', dtpstat_fund_secret_get(), 'new-secret-abcdef' );
dtpstat_fund_sanitize( [ 'secret' => '' ] );
check( 'empty secret keeps old', dtpstat_fund_secret_get(), 'new-secret-abcdef' );
dtpstat_fund_sanitize( [ 'secret_clear' => '1' ] );
check( 'secret cleared', dtpstat_fund_secret_get(), '' );

echo "plugin fund tests passed\n";

/** Настройки по умолчанию с переопределениями (как их видит плагин). */
function dtpstat_fund_settings_with( array $over ) {
	$GLOBALS['options']['dtp_fund_settings'] = $over;
	return dtpstat_fund_settings();
}
