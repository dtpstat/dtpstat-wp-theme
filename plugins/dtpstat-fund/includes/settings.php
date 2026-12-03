<?php
/**
 * Настройки плагина. Хранятся в опции dtp_fund_settings — той же, что
 * раньше использовала тема dtpstat-child, поэтому уже введённые на сайте
 * цифры и адрес API подхватываются без миграции.
 *
 * Секрет авторизации API хранится отдельно (см. secret.php).
 *
 * @package dtpstat-fund
 */

defined( 'ABSPATH' ) || exit;

/** Встроенные значения: показываются, пока ничего не задано ни в админке, ни в конфигурации. */
const DTPSTAT_FUND_DEFAULTS = [
	'raised' => 15546,
	'goal'   => 50000,
	'days'   => 6,
];

/** Константы окружения (wp-config.php или dtpstat-config.php) — запасные ручные значения. */
const DTPSTAT_FUND_CONSTANTS = [
	'raised' => 'DTP_FUND_RAISED',
	'goal'   => 'DTP_FUND_GOAL',
	'days'   => 'DTP_FUND_DAYS',
];

/** Способы авторизации API. */
const DTPSTAT_FUND_AUTH_TYPES = [
	'none'   => 'Без авторизации',
	'bearer' => 'Заголовок Authorization: Bearer <ключ>',
	'header' => 'Свой заголовок: <имя>: <ключ>',
	'basic'  => 'HTTP Basic (логин + пароль)',
	'query'  => 'Параметр в адресе: ?<имя>=<ключ>',
];

/** Периодичность опроса API, минуты. */
const DTPSTAT_FUND_INTERVALS = [ 5, 15, 30, 60, 180, 360, 720, 1440 ];

/**
 * Все настройки с значениями по умолчанию.
 *
 * @return array<string,mixed>
 */
function dtpstat_fund_settings() {
	$o = get_option( 'dtp_fund_settings' );
	$o = is_array( $o ) ? $o : [];
	return array_merge(
		[
			'raised'     => '',
			'goal'       => '',
			'days'       => '',
			'mode'       => 'manual',
			'api_url'    => '',
			'auth_type'  => 'none',
			'auth_name'  => '',
			'auth_user'  => '',
			'map_raised' => 'raised',
			'map_goal'   => 'goal',
			'map_days'   => 'days',
			'days_kind'  => 'days',
			'interval'   => 15,
			'timeout'    => 10,
		],
		$o
	);
}

/** Режим API включён и адрес задан. */
function dtpstat_fund_api_enabled( ?array $s = null ) {
	$s = $s ?? dtpstat_fund_settings();
	return 'api' === $s['mode'] && '' !== trim( (string) $s['api_url'] );
}

/** Периодичность опроса в секундах (с защитой от мусора в опции). */
function dtpstat_fund_interval_seconds( ?array $s = null ) {
	$s   = $s ?? dtpstat_fund_settings();
	$min = (int) $s['interval'];
	return 60 * ( in_array( $min, DTPSTAT_FUND_INTERVALS, true ) ? $min : 15 );
}

/**
 * Санитизация формы настроек. В опцию попадают только известные ключи;
 * поле секрета обрабатывается отдельно и в dtp_fund_settings НЕ сохраняется.
 *
 * Внимание: при самом первом сохранении WordPress вызывает этот колбэк
 * дважды (update_option → add_option), поэтому обработка секрета
 * идемпотентна: на втором проходе ключа secret во входных данных уже нет.
 */
function dtpstat_fund_sanitize( $in ) {
	$in  = is_array( $in ) ? $in : [];
	$out = [];

	foreach ( [ 'raised', 'goal', 'days' ] as $key ) {
		$v           = str_replace( [ ' ', "\u{00a0}" ], '', (string) ( $in[ $key ] ?? '' ) );
		$out[ $key ] = is_numeric( $v ) && (float) $v >= 0 ? (int) $v : '';
	}

	$out['mode'] = 'api' === ( $in['mode'] ?? '' ) ? 'api' : 'manual';

	$url            = trim( (string) ( $in['api_url'] ?? '' ) );
	$out['api_url'] = '' === $url ? '' : esc_url_raw( $url, [ 'http', 'https' ] );

	$auth             = (string) ( $in['auth_type'] ?? 'none' );
	$out['auth_type'] = isset( DTPSTAT_FUND_AUTH_TYPES[ $auth ] ) ? $auth : 'none';
	// Имя заголовка/параметра: только безопасные символы токена HTTP.
	$out['auth_name'] = preg_replace( '/[^A-Za-z0-9_\-\.]/', '', (string) ( $in['auth_name'] ?? '' ) );
	$out['auth_user'] = sanitize_text_field( (string) ( $in['auth_user'] ?? '' ) );

	foreach ( [ 'map_raised', 'map_goal', 'map_days' ] as $key ) {
		$out[ $key ] = preg_replace( '/[^\p{L}\p{N}_\-\.\[\]]/u', '', (string) ( $in[ $key ] ?? '' ) );
	}
	$out['days_kind'] = 'date' === ( $in['days_kind'] ?? '' ) ? 'date' : 'days';

	$interval        = (int) ( $in['interval'] ?? 15 );
	$out['interval'] = in_array( $interval, DTPSTAT_FUND_INTERVALS, true ) ? $interval : 15;
	$out['timeout']  = max( 2, min( 30, (int) ( $in['timeout'] ?? 10 ) ) );

	// Секрет: новое значение — сохранить, флажок «удалить» — стереть, пусто — не трогать.
	if ( ! empty( $in['secret_clear'] ) ) {
		dtpstat_fund_secret_set( '' );
	} elseif ( isset( $in['secret'] ) && '' !== trim( (string) $in['secret'] ) ) {
		dtpstat_fund_secret_set( trim( (string) $in['secret'] ) );
	}

	return $out;
}

/** Смена источника/адреса/расписания — сразу перепланировать опрос и сбросить статус. */
add_action(
	'update_option_dtp_fund_settings',
	function ( $old, $new ) {
		$old = is_array( $old ) ? $old : [];
		$new = is_array( $new ) ? $new : [];
		$keys = [ 'mode', 'api_url', 'interval', 'auth_type', 'auth_name', 'auth_user', 'map_raised', 'map_goal', 'map_days', 'days_kind' ];
		foreach ( $keys as $key ) {
			if ( (string) ( $old[ $key ] ?? '' ) !== (string) ( $new[ $key ] ?? '' ) ) {
				dtpstat_fund_reschedule( true );
				return;
			}
		}
	},
	10,
	2
);
add_action( 'add_option_dtp_fund_settings', function () {
	dtpstat_fund_reschedule( true );
} );
