<?php
/**
 * Итоговые цифры сбора — ЕДИНСТВЕННЫЙ источник для всех полос и подписей
 * (мини-полоса в шапке, полоса в подвале, блок на «Поддержать проект»).
 *
 * Ручной режим: поле в админке → константа DTP_FUND_* → встроенное значение.
 * Режим API: последние удачно полученные с API поля поверх ручных значений.
 * Пока API ни разу не ответил удачно — показываются ручные значения.
 *
 * @package dtpstat-fund
 */

defined( 'ABSPATH' ) || exit;

/**
 * Первое неотрицательное число из: значение в админке → константа →
 * встроенный запасной вариант.
 */
function dtpstat_fund_manual_value( $key, ?array $s = null ) {
	$s = $s ?? dtpstat_fund_settings();
	$candidates = [ $s[ $key ] ?? '' ];
	if ( defined( DTPSTAT_FUND_CONSTANTS[ $key ] ) ) {
		$candidates[] = constant( DTPSTAT_FUND_CONSTANTS[ $key ] );
	}
	foreach ( $candidates as $v ) {
		if ( is_numeric( $v ) && (float) $v >= 0 ) {
			return (int) $v;
		}
	}
	return DTPSTAT_FUND_DEFAULTS[ $key ];
}

/** Значение, которое подставится при пустом поле в админке (подсказка). */
function dtpstat_fund_fallback_value( $key ) {
	return dtpstat_fund_manual_value( $key, [ $key => '' ] );
}

/**
 * Данные сбора.
 *
 * @return array{raised:int,goal:int,days:int,pct:float,source:string,updated_at:int}
 *   pct — процент выполнения 0…100 (может быть > 100, если сбор перевыполнен);
 *   source — manual | api | api-pending (API включён, удачных данных ещё нет);
 *   updated_at — время последнего удачного ответа API (0 для ручного режима).
 */
function dtpstat_fund_get() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$s    = dtpstat_fund_settings();
	$fund = [
		'raised' => dtpstat_fund_manual_value( 'raised', $s ),
		'goal'   => dtpstat_fund_manual_value( 'goal', $s ),
		'days'   => dtpstat_fund_manual_value( 'days', $s ),
	];
	$source     = 'manual';
	$updated_at = 0;

	if ( 'api' === $s['mode'] ) {
		$last = get_option( 'dtp_fund_api_last' );
		if ( is_array( $last ) && ! empty( $last['data'] ) && is_array( $last['data'] ) ) {
			$api = $last['data'];
			// Дата окончания из API: дни пересчитываются при каждом показе,
			// поэтому счётчик идёт, даже если API временно недоступен.
			if ( isset( $api['end'] ) ) {
				$api['days'] = dtpstat_fund_days_until( (int) $api['end'] );
				unset( $api['end'] );
			}
			foreach ( [ 'raised', 'goal', 'days' ] as $key ) {
				if ( isset( $api[ $key ] ) && is_numeric( $api[ $key ] ) && $api[ $key ] >= 0 ) {
					$fund[ $key ] = (int) $api[ $key ];
				}
			}
			$source     = 'api';
			$updated_at = (int) ( $last['at'] ?? 0 );
		} else {
			$source = 'api-pending';
		}
	}

	$fund['pct']        = $fund['goal'] > 0 ? round( 100 * $fund['raised'] / $fund['goal'], 2 ) : 0.0;
	$fund['source']     = $source;
	$fund['updated_at'] = $updated_at;

	/**
	 * Фильтр итоговых данных сбора (совместим с прежним фильтром темы).
	 *
	 * @param array $fund raised, goal, days, pct, source, updated_at.
	 */
	$cache = apply_filters( 'dtp_fund', $fund );
	return $cache;
}

/** Полных дней до даты окончания (по часовому поясу сайта), не меньше 0. */
function dtpstat_fund_days_until( $end_ts ) {
	$tz    = wp_timezone();
	$today = new DateTimeImmutable( 'today', $tz );
	$end   = ( new DateTimeImmutable( '@' . (int) $end_ts ) )->setTimezone( $tz )->setTime( 0, 0 );
	$diff  = (int) $today->diff( $end )->format( '%r%a' );
	return max( 0, $diff );
}

/** 15546 → «15 546» (неразрывные пробелы не нужны: блоки не переносятся). */
function dtpstat_fund_num( $n ) {
	return number_format( (float) $n, 0, '', ' ' );
}

/** Русские множественные формы: (6, 'день', 'дня', 'дней') → «дней». */
function dtpstat_fund_plural( $n, $one, $few, $many ) {
	$n = abs( (int) $n );
	if ( 1 === $n % 10 && 11 !== $n % 100 ) {
		return $one;
	}
	if ( $n % 10 >= 2 && $n % 10 <= 4 && ( $n % 100 < 12 || $n % 100 > 14 ) ) {
		return $few;
	}
	return $many;
}

/** «До конца сбора 6 дней» / «Сбор завершён» при 0 дней. */
function dtpstat_fund_days_label( ?array $fund = null ) {
	$fund = $fund ?? dtpstat_fund_get();
	$days = (int) $fund['days'];
	if ( $days <= 0 && 'manual' !== $fund['source'] ) {
		return 'Сбор завершён';
	}
	return sprintf( 'До конца сбора %d %s', $days, dtpstat_fund_plural( $days, 'день', 'дня', 'дней' ) );
}

/** «Собрано: 15 546 ₽ из 50 000 ₽». */
function dtpstat_fund_raised_label( ?array $fund = null ) {
	$fund = $fund ?? dtpstat_fund_get();
	return sprintf( 'Собрано: %s ₽ из %s ₽', dtpstat_fund_num( $fund['raised'] ), dtpstat_fund_num( $fund['goal'] ) );
}

/*
 * Совместимость с прежними именами из темы dtpstat-child: сторонний код и
 * сниппеты могли звать dtp_fund()/dtp_fund_days(). Объявляем, только если
 * имена свободны.
 */
if ( ! function_exists( 'dtp_fund' ) ) {
	function dtp_fund() {
		return dtpstat_fund_get();
	}
}
if ( ! function_exists( 'dtp_fund_days' ) ) {
	function dtp_fund_days() {
		return dtpstat_fund_days_label();
	}
}
