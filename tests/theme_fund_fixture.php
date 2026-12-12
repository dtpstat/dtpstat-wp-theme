<?php
/**
 * Логика API-режима данных сбора (dtp_fund_api_*), без WordPress:
 * заглушки опций/транзиентов/HTTP в $GLOBALS. Запуск:
 *   php tests/theme_fund_fixture.php          — цикл API: успех → кэш → сбой → last good
 *   php tests/theme_fund_fixture.php manual   — dtp_fund() в ручном режиме
 *   php tests/theme_fund_fixture.php api      — dtp_fund() в api-режиме
 * (dtp_fund() кэширует ответ в static на процесс, поэтому кейсы dtp_fund
 * запускаются отдельными процессами.)
 *
 * Контракт ответа — docs/wordpress-monthly-progress.md сервиса краудфандинга
 * (schemaVersion 1, копейки, текущий месяц по Москве).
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

function wp_safe_remote_get( $url, $args = [] ) { return $GLOBALS['http']; }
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

/** Ответ API для текущего месяца по Москве (границы месяца в ISO Z). */
function fund_answer( array $overrides = [] ): array {
	$m0 = new DateTimeImmutable( 'first day of this month midnight', new DateTimeZone( 'Europe/Moscow' ) );
	$m1 = $m0->modify( 'first day of next month midnight' );
	$iso = static function ( DateTimeImmutable $t ): string {
		return $t->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d\TH:i:s.v\Z' );
	};
	return array_merge( [
		'schemaVersion'    => 1,
		'amountUnit'       => 'minor',
		'basis'            => 'expected_month_net',
		'quality'          => 'estimated',
		'status'           => 'complete',
		'currency'         => 'RUB',
		'timezone'         => 'Europe/Moscow',
		'month'            => $m0->format( 'Y-m' ),
		'startsAt'         => $iso( $m0 ),
		'endsAtExclusive'  => $iso( $m1 ),
		'collectedMinor'   => 1822096,
		'targetMinor'      => 5000000,
		'fullDaysRemaining' => 29,
	], $overrides );
}

$API    = [ 'mode' => 'api', 'api_url' => 'https://crowdfunding.crash-map.org/public/metrics/monthly-progress' ];
$MANUAL = [ 'raised' => 111, 'goal' => 50000, 'days' => 6 ];

// 1) Удачный ответ: копейки → рубли (float), пометки estimated/partial.
$GLOBALS['http'] = [ 'code' => 200, 'body' => json_encode( fund_answer( [ 'status' => 'partial' ] ) ) ];
check( 'api success', dtp_fund_api_data( $API ), [ 'raised' => 18220.96, 'goal' => 50000.0, 'days' => 29, 'estimated' => true, 'partial' => true ] );

// 2) Кэш отдаёт цифры, пока HTTP лежит.
$GLOBALS['http'] = null;
check( 'cache hit', dtp_fund_api_data( $API ), [ 'raised' => 18220.96, 'goal' => 50000.0, 'days' => 29, 'estimated' => true, 'partial' => true ] );

// 3) Сбой после кэша → последние удачные цифры (option dtp_fund_api_last).
delete_transient( 'dtp_fund_api' );
check( 'fallback to last good', dtp_fund_api_data( $API ), [ 'raised' => 18220.96, 'goal' => 50000.0, 'days' => 29, 'estimated' => true, 'partial' => true ] );
check( 'failure marker stored', get_transient( 'dtp_fund_api' ), [] );

// 4) Старый плоский формат и чужой месяц — как недоступность (last good).
delete_transient( 'dtp_fund_api' );
$GLOBALS['http'] = [ 'code' => 200, 'body' => '{"raised":15546,"goal":50000,"days":6}' ];
check( 'flat legacy format rejected', dtp_fund_api_data( $API ), [ 'raised' => 18220.96, 'goal' => 50000.0, 'days' => 29, 'estimated' => true, 'partial' => true ] );
delete_transient( 'dtp_fund_api' );
$GLOBALS['http'] = [ 'code' => 200, 'body' => json_encode( fund_answer( [ 'month' => '2000-01', 'startsAt' => '2000-01-01T00:00:00.000Z' ] ) ) ];
check( 'stale month rejected', dtp_fund_api_data( $API ), [ 'raised' => 18220.96, 'goal' => 50000.0, 'days' => 29, 'estimated' => true, 'partial' => true ] );

// 5) collectedMinor: null → метка unknown; merge оставляет ручные цифры, текст — «Данные уточняются».
delete_transient( 'dtp_fund_api' );
$GLOBALS['http'] = [ 'code' => 200, 'body' => json_encode( fund_answer( [ 'collectedMinor' => null ] ) ) ];
check( 'null amount → unknown', dtp_fund_api_data( $API ), [ 'unknown' => true ] );
check( 'unknown not saved as last good', ( get_option( 'dtp_fund_api_last' )['data']['raised'] ?? null ), 18220.96 );
$merged = dtp_fund_api_merge( $MANUAL, dtp_fund_api_data( $API ) );
check( 'unknown merge keeps manual numbers', [ $merged['raised'], $merged['goal'], $merged['unknown'] ], [ 111, 50000, true ] );
check( 'unknown label', dtp_fund_raised_text( $merged ), 'Данные уточняются' );

// 6) status: unavailable → тоже unknown.
delete_transient( 'dtp_fund_api' );
$GLOBALS['http'] = [ 'code' => 200, 'body' => json_encode( fund_answer( [ 'status' => 'unavailable' ] ) ) ];
check( 'unavailable → unknown', dtp_fund_api_data( $API ), [ 'unknown' => true ] );

// 7) Цель 0 — валидно: проценты не считаются, цифры проходят.
delete_transient( 'dtp_fund_api' );
$GLOBALS['http'] = [ 'code' => 200, 'body' => json_encode( fund_answer( [ 'targetMinor' => 0 ] ) ) ];
check( 'zero target accepted', dtp_fund_api_data( $API ), [ 'raised' => 18220.96, 'goal' => 0.0, 'days' => 29, 'estimated' => true, 'partial' => false ] );

// 8) HTTP 500 → null; без истории (last good удалён) — ручные значения без пометок.
delete_transient( 'dtp_fund_api' );
update_option( 'dtp_fund_api_last', false );
$GLOBALS['http'] = [ 'code' => 500, 'body' => '' ];
check( 'http 500 → null', dtp_fund_api_data( $API ), null );
check( 'failure merge = manual', dtp_fund_api_merge( $MANUAL, dtp_fund_api_data( $API ) ), array_merge( $MANUAL, [ 'estimated' => false, 'partial' => false, 'unknown' => false ] ) );

// 9) Ручной режим и пустой адрес API не дёргают.
check( 'manual mode', dtp_fund_api_data( [ 'mode' => 'manual', 'api_url' => $API['api_url'] ] ), null );
check( 'no url', dtp_fund_api_data( [ 'mode' => 'api', 'api_url' => '' ] ), null );

// 10) Текст estimated/partial: «Ожидается после комиссий: ≈…».
$est = [ 'raised' => 18220.96, 'goal' => 50000.0, 'estimated' => true, 'partial' => true, 'unknown' => false ];
check( 'estimated text', dtp_fund_raised_text( $est ), 'Ожидается после комиссий: ≈18 221 ₽ из 50 000 ₽ · не все данные получены' );
$est_complete = array_merge( $est, [ 'partial' => false ] );
check( 'estimated complete text', dtp_fund_raised_text( $est_complete ), 'Ожидается после комиссий: ≈18 221 ₽ из 50 000 ₽' );

// 11) Санитайзер: мусорный режим → manual, http(s)-адрес сохраняется.
check( 'sanitize', dtp_fund_sanitize( [ 'raised' => '5', 'goal' => '', 'days' => '7', 'mode' => 'api', 'api_url' => ' https://a.example/f ' ] ), [ 'raised' => 5, 'goal' => '', 'days' => 7, 'mode' => 'api', 'api_url' => 'https://a.example/f' ] );
check( 'sanitize junk mode', dtp_fund_sanitize( [ 'mode' => 'junk' ] ), [ 'raised' => '', 'goal' => '', 'days' => '', 'mode' => 'manual', 'api_url' => '' ] );

// dtp_fund() — static-кэш живёт один запрос, поэтому кейсы — отдельные процессы.
if ( 'manual' === ( $argv[1] ?? '' ) ) {
	$GLOBALS['options']    = [];
	$GLOBALS['transients'] = [];
	update_option( 'dtp_fund_settings', [ 'mode' => 'manual', 'raised' => '111', 'goal' => '', 'days' => '' ] );
	check( 'dtp_fund manual', dtp_fund(), array_merge( $MANUAL, [ 'estimated' => false, 'partial' => false, 'unknown' => false ] ) );
	check( 'manual label', dtp_fund_raised_text(), 'Собрано: 111 ₽ из 50 000 ₽' );
}
if ( 'api' === ( $argv[1] ?? '' ) ) {
	$GLOBALS['options']    = [];
	$GLOBALS['transients'] = [];
	$GLOBALS['http'] = [ 'code' => 200, 'body' => json_encode( fund_answer( [ 'status' => 'partial' ] ) ) ];
	update_option( 'dtp_fund_settings', array_merge( $API, [ 'raised' => '111' ] ) );
	check( 'dtp_fund api', dtp_fund(), [ 'raised' => 18220.96, 'goal' => 50000.0, 'days' => 29, 'estimated' => true, 'partial' => true, 'unknown' => false ] );
}

echo "theme fund tests passed\n";
