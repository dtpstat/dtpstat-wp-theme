<?php
/**
 * Получение цифр сбора с внешнего API.
 *
 * - Опрос идёт ТОЛЬКО в фоне (WP-Cron, событие dtpstat_fund_refresh) или по
 *   кнопке «Обновить сейчас» / `wp dtpstat-fund refresh`. Показ страниц API
 *   не трогает, поэтому сайт не зависит от его доступности и скорости.
 * - Удачный ответ сохраняется в dtp_fund_api_last (data + время), неудачный
 *   только пишется в статус dtp_fund_api_status — на сайте остаются
 *   последние удачные цифры.
 * - Соответствие полей настраивается путями вида data.campaign.collected
 *   или items[0].amount; дни до конца — числом или датой окончания.
 *
 * @package dtpstat-fund
 */

defined( 'ABSPATH' ) || exit;

const DTPSTAT_FUND_CRON_HOOK = 'dtpstat_fund_refresh';

/** Интервал WP-Cron, равный настройке периодичности. */
add_filter( 'cron_schedules', function ( $schedules ) {
	$schedules['dtpstat_fund'] = [
		'interval' => dtpstat_fund_interval_seconds(),
		'display'  => 'Карта ДТП: опрос API сбора',
	];
	return $schedules;
} );

add_action( DTPSTAT_FUND_CRON_HOOK, 'dtpstat_fund_refresh' );

/**
 * Запланировать (или снять) фоновый опрос в соответствии с настройками.
 *
 * @param bool $force перепланировать заново (после смены настроек) и сразу опросить.
 */
function dtpstat_fund_reschedule( $force = false ) {
	$next = wp_next_scheduled( DTPSTAT_FUND_CRON_HOOK );
	if ( ! dtpstat_fund_api_enabled() ) {
		if ( $next ) {
			wp_clear_scheduled_hook( DTPSTAT_FUND_CRON_HOOK );
		}
		return;
	}
	if ( $next && ! $force ) {
		return;
	}
	wp_clear_scheduled_hook( DTPSTAT_FUND_CRON_HOOK );
	// Первый опрос — как можно скорее, дальше — по интервалу.
	wp_schedule_event( time() + 5, 'dtpstat_fund', DTPSTAT_FUND_CRON_HOOK );
}

function dtpstat_fund_unschedule() {
	wp_clear_scheduled_hook( DTPSTAT_FUND_CRON_HOOK );
}

/** Самовосстановление расписания (например, после переноса БД или сбоя cron). */
add_action( 'init', function () {
	if ( dtpstat_fund_api_enabled() && ! wp_next_scheduled( DTPSTAT_FUND_CRON_HOOK ) ) {
		dtpstat_fund_reschedule();
	} elseif ( ! dtpstat_fund_api_enabled() && wp_next_scheduled( DTPSTAT_FUND_CRON_HOOK ) ) {
		dtpstat_fund_unschedule();
	}
} );

/**
 * Опросить API и сохранить результат.
 *
 * @return true|WP_Error
 */
function dtpstat_fund_refresh() {
	$s = dtpstat_fund_settings();
	if ( ! dtpstat_fund_api_enabled( $s ) ) {
		return new WP_Error( 'dtpstat_fund_disabled', 'Режим API выключен или не задан адрес API.' );
	}
	$result = dtpstat_fund_fetch( $s );
	$status = [
		'at'    => time(),
		'ok'    => ! is_wp_error( $result ),
		'error' => is_wp_error( $result ) ? $result->get_error_message() : '',
	];
	if ( is_wp_error( $result ) ) {
		$sample = $result->get_error_data();
		if ( is_array( $sample ) && isset( $sample['body'] ) ) {
			$status['sample'] = $sample['body'];
		}
		update_option( 'dtp_fund_api_status', $status, false );
		return $result;
	}
	update_option( 'dtp_fund_api_last', [ 'data' => $result, 'at' => time() ], false );
	update_option( 'dtp_fund_api_status', $status, false );
	do_action( 'dtpstat_fund_updated', $result );
	return true;
}

/**
 * HTTP-аргументы и адрес с учётом авторизации.
 *
 * @return array{0:string,1:array}
 */
function dtpstat_fund_request( array $s ) {
	$url    = trim( (string) $s['api_url'] );
	$secret = dtpstat_fund_secret_get();
	$args   = [
		'timeout'             => (int) $s['timeout'],
		'redirection'         => 3,
		'limit_response_size' => 1024 * 1024,
		'headers'             => [ 'Accept' => 'application/json' ],
		'user-agent'          => 'dtpstat-fund/' . DTPSTAT_FUND_VERSION . '; ' . home_url( '/' ),
	];
	switch ( $s['auth_type'] ) {
		case 'bearer':
			$args['headers']['Authorization'] = 'Bearer ' . $secret;
			break;
		case 'header':
			if ( '' !== $s['auth_name'] ) {
				$args['headers'][ $s['auth_name'] ] = $secret;
			}
			break;
		case 'basic':
			$args['headers']['Authorization'] = 'Basic ' . base64_encode( $s['auth_user'] . ':' . $secret );
			break;
		case 'query':
			if ( '' !== $s['auth_name'] ) {
				$url = add_query_arg( rawurlencode( $s['auth_name'] ), rawurlencode( $secret ), $url );
			}
			break;
	}
	return [ $url, apply_filters( 'dtpstat_fund_request_args', $args, $s ) ];
}

/**
 * Запрос и разбор ответа.
 *
 * @return array{raised?:int,goal?:int,days?:int,end?:int}|WP_Error
 */
function dtpstat_fund_fetch( array $s ) {
	if ( in_array( $s['auth_type'], [ 'bearer', 'header', 'basic', 'query' ], true ) && '' === dtpstat_fund_secret_get() ) {
		return new WP_Error( 'dtpstat_fund_secret', 'Выбрана авторизация, но ключ/пароль не задан.' );
	}
	[ $url, $args ] = dtpstat_fund_request( $s );
	$res = wp_remote_get( $url, $args );
	if ( is_wp_error( $res ) ) {
		return new WP_Error( 'dtpstat_fund_http', 'Нет соединения с API: ' . $res->get_error_message() );
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	$body = (string) wp_remote_retrieve_body( $res );
	if ( 200 !== $code ) {
		return new WP_Error( 'dtpstat_fund_status', sprintf( 'API ответил кодом HTTP %d.', $code ), [ 'body' => dtpstat_fund_sample( $body ) ] );
	}
	$json = json_decode( $body, true );
	if ( ! is_array( $json ) ) {
		return new WP_Error( 'dtpstat_fund_json', 'Ответ API — не JSON-объект: ' . json_last_error_msg() . '.', [ 'body' => dtpstat_fund_sample( $body ) ] );
	}
	return dtpstat_fund_parse( $json, $s, $body );
}

/**
 * Достать поля по настроенным путям.
 * Пустой путь — поле не берётся из API (остаётся ручное значение).
 * Путь задан, но в ответе нет или значение не число — ошибка: молча
 * подставлять ручные цифры вместо «сломанных» нельзя.
 *
 * @return array|WP_Error
 */
function dtpstat_fund_parse( array $json, array $s, $body = '' ) {
	$out    = [];
	$errors = [];
	$fields = [
		'raised' => [ $s['map_raised'], 'собрано' ],
		'goal'   => [ $s['map_goal'], 'цель' ],
		'days'   => [ $s['map_days'], 'date' === $s['days_kind'] ? 'дата окончания' : 'дней до конца' ],
	];
	foreach ( $fields as $key => [ $path, $label ] ) {
		if ( '' === (string) $path ) {
			continue;
		}
		$found = dtpstat_fund_path( $json, (string) $path );
		if ( null === $found ) {
			$errors[] = sprintf( 'нет поля «%s» (%s)', $path, $label );
			continue;
		}
		if ( 'days' === $key && 'date' === $s['days_kind'] ) {
			$ts = dtpstat_fund_to_timestamp( $found );
			if ( null === $ts ) {
				$errors[] = sprintf( 'поле «%s» (%s) — не дата', $path, $label );
				continue;
			}
			$out['end'] = $ts;
			continue;
		}
		$num = dtpstat_fund_to_number( $found );
		if ( null === $num || $num < 0 ) {
			$errors[] = sprintf( 'поле «%s» (%s) — не неотрицательное число', $path, $label );
			continue;
		}
		$out[ $key ] = (int) round( $num );
	}
	if ( $errors ) {
		return new WP_Error( 'dtpstat_fund_fields', 'Некорректный ответ API: ' . implode( '; ', $errors ) . '.', [ 'body' => dtpstat_fund_sample( $body ) ] );
	}
	if ( ! $out ) {
		return new WP_Error( 'dtpstat_fund_fields', 'Не настроено ни одно поле ответа API.' );
	}
	if ( isset( $out['goal'] ) && 0 === $out['goal'] ) {
		return new WP_Error( 'dtpstat_fund_fields', 'API вернул нулевую цель сбора.', [ 'body' => dtpstat_fund_sample( $body ) ] );
	}
	return $out;
}

/** Значение по пути «a.b[0].c» / «a.b.0.c»; null — если пути нет. */
function dtpstat_fund_path( $data, $path ) {
	$path = preg_replace( '/\[(\d+)\]/', '.$1', $path );
	foreach ( explode( '.', trim( $path, '.' ) ) as $part ) {
		if ( '' === $part ) {
			continue;
		}
		if ( ! is_array( $data ) || ! array_key_exists( $part, $data ) ) {
			return null;
		}
		$data = $data[ $part ];
	}
	return is_array( $data ) ? null : $data;
}

/** «15 546,50» / «15546.5» / 15546 → 15546.5; не число → null. */
function dtpstat_fund_to_number( $v ) {
	if ( is_int( $v ) || is_float( $v ) ) {
		return (float) $v;
	}
	if ( ! is_string( $v ) ) {
		return null;
	}
	$v = str_replace( [ ' ', "\u{00a0}", "\u{202f}", '₽' ], '', trim( $v ) );
	$v = str_replace( ',', '.', $v );
	return is_numeric( $v ) ? (float) $v : null;
}

/** Unix-время (сек/мс) или строка даты → timestamp; иначе null. */
function dtpstat_fund_to_timestamp( $v ) {
	if ( is_int( $v ) || is_float( $v ) || ( is_string( $v ) && ctype_digit( $v ) ) ) {
		$n = (float) $v;
		return (int) ( $n > 1e11 ? $n / 1000 : $n );
	}
	if ( ! is_string( $v ) || '' === trim( $v ) ) {
		return null;
	}
	try {
		return ( new DateTimeImmutable( trim( $v ), wp_timezone() ) )->getTimestamp();
	} catch ( Exception $e ) {
		return null;
	}
}

/** Начало ответа для диагностики в админке. */
function dtpstat_fund_sample( $body ) {
	$body = trim( (string) $body );
	return function_exists( 'mb_substr' ) ? mb_substr( $body, 0, 600 ) : substr( $body, 0, 600 );
}
