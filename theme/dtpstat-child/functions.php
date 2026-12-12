<?php
/**
 * Functions: dtpstat-child
 * Вёрстка по макету design/ (Figma). Дочерняя тема Neve.
 */

add_action( 'wp_enqueue_scripts', function () {
	$dir = get_stylesheet_directory_uri();
	$ver = '0.2.47';

	// Бургер-меню — на всех страницах (на главной футера нет).
	wp_enqueue_script( 'dtpstat-main', $dir . '/assets/js/main.js', [], $ver, true );

	// Шрифты — раньше стилей.
	wp_enqueue_style( 'dtpstat-fonts', $dir . '/assets/css/fonts.css', [], $ver );
	// Основной стиль темы.
	wp_enqueue_style( 'dtpstat-main', $dir . '/assets/css/main.css', [ 'dtpstat-fonts' ], $ver );
	// Базовый style.css дочерней темы (заголовок темы).
	wp_enqueue_style( 'dtpstat-child', $dir . '/style.css', [ 'dtpstat-main' ], $ver );

	// Neve подключает основной CSS под handle 'neve-style' на приоритете 10.
	// Наш обработчик (приоритет 20) снимает его и связанную динамическую
	// типографику, не затрагивая стили плагинов и собственные стили темы.
	wp_dequeue_style( 'neve-style' );
	wp_deregister_style( 'neve-style' );

	// Скачивание файлов на странице «Скачать данные» (исторический адрес /opendata/).
	if ( is_page( 'opendata' ) ) {
		wp_enqueue_script( 'dtpstat-download', $dir . '/assets/js/download.js', [], $ver, true );
	}

	// Блог: рабочие фильтры (селекты, месяц, поиск) + светлые чипы на тёмных обложках.
	if ( is_home() || is_search() ) {
		wp_enqueue_script( 'dtpstat-blog', $dir . '/assets/js/blog.js', [], $ver, true );
	}
}, 20 );

/** Меню. */
add_action( 'after_setup_theme', function () {
	register_nav_menus( [
		'primary' => __( 'Главное меню', 'dtpstat-child' ),
		'footer'  => __( 'Меню футера (карта сайта)', 'dtpstat-child' ),
	] );
	add_theme_support( 'post-thumbnails' );
	/*
	 * Форматы картинок = финальные пропорции в вёрстке (hard crop).
	 * Под них плагин crop-thumbnails даёт в админке интерактивный кроп
	 * («подвигать» картинку при назначении), поэтому размеры должны
	 * совпадать с тем, что реально видно на сайте:
	 *   dtp-card   — обложки карточек блога, 16:9 (как в вёрстке);
	 *   dtp-person — фото команды 272×345 @2x.
	 * Обложка записи и фото вакансий выводятся целиком (full): на картинках
	 * вакансий текст, кроп его режет.
	 */
	add_image_size( 'dtp-card', 480, 270, true );
	add_image_size( 'dtp-person', 544, 690, true );
} );

/** Размер основного контента (колонка 656px по макету + запас для медиа). */
add_filter( 'embed_defaults', fn() => [ 'width' => 856, 'height' => 482 ] );

/** Класс body для страницы «Скачать данные»: её H1 живёт в контенте (рядом с «Инструкция для API»). */
add_filter( 'body_class', function ( $classes ) {
	return is_page( 'download' ) ? array_merge( $classes, [ 'page-download' ] ) : $classes;
} );

/** Карточка поста: категории для чипов (служебные «Без рубрики»/«Uncategorized» не показываем). */
function dtpstat_post_categories( $post_id = null ) {
	$post_id  = $post_id ?: get_the_ID();
	$defaults = [ (int) get_option( 'default_category' ) ];
	$cats     = wp_get_post_categories( $post_id );
	$out      = [];
	foreach ( $cats as $cid ) {
		$t = get_term( $cid );
		if ( $t && ! is_wp_error( $t ) && ! in_array( (int) $cid, $defaults, true )
			&& ! in_array( $t->name, [ 'Без рубрики', 'Uncategorized' ], true ) ) {
			$out[] = $t;
		}
	}
	return $out;
}

/**
 * Данные сбора — ЕДИНСТВЕННЫЙ источник цифр для всех полос и подписей
 * (мини-бар в хедере, полоса в футере, блок на «Поддержать проект»).
 * В макете полоса была нарисована на 78%, а подпись говорила 15 546 из
 * 50 000 (31%) — противоречие макета; по решению Ильи цифра и шкала
 * считаются из одной переменной, так что полоса всегда = raised/goal.
 * Источник цифр — переключатель в админке (dtp_fund_settings['mode']):
 *   manual — значения из админки → .env сервера (DTP_FUND_RAISED/GOAL/DAYS
 *   → dtpstat-config.php) → встроенные значения ниже;
 *   api    — цифры раз в минуту тянутся с внешнего API (dtp_fund_api_data(),
 *   сервис краудфандинга, schemaVersion 1, деньги в минорных единицах):
 *   при недоступности API показываются последние удачные данные, а до первого
 *   удачного запроса — ручные значения. Дополнительно массив несёт состояние:
 *   estimated (это ожидаемый итог месяца после комиссий, ≈), partial
 *   (не все данные получены), unknown (сумма пока не считается —
 *   «Данные уточняются», цифры не показываем).
 */
function dtp_fund() {
	static $fund = null;
	if ( null === $fund ) {
		$o      = get_option( 'dtp_fund_settings' );
		$o      = is_array( $o ) ? $o : [];
		$manual = [
			'raised'    => dtp_fund_value( $o['raised'] ?? '', 'DTP_FUND_RAISED', 15546 ),
			'goal'      => dtp_fund_value( $o['goal'] ?? '', 'DTP_FUND_GOAL', 50000 ),
			'days'      => dtp_fund_value( $o['days'] ?? '', 'DTP_FUND_DAYS', 6 ),
			'estimated' => false,
			'partial'   => false,
			'unknown'   => false,
		];
		$fund = apply_filters( 'dtp_fund', dtp_fund_api_merge( $manual, dtp_fund_api_data( $o ) ) );
	}
	return $fund;
}

/**
 * Первое непустое число из: значение в админке → константа окружения →
 * встроенный запасной вариант. Пустые строки/мусор пропускает.
 */
function dtp_fund_value( $admin, $env_key, $default ) {
	foreach ( [ $admin, dtp_config( $env_key ) ] as $v ) {
		if ( is_numeric( $v ) && (float) $v >= 0 ) {
			return (int) $v;
		}
	}
	return $default;
}

/**
 * Цифры сбора с внешнего API. Включено, когда в админке mode=api и задан
 * api_url; ответ кэшируется в транзиенте на 60 секунд, так что каждый
 * запрос страницы дёргает API не чаще раза в минуту.
 *
 * Контракт (docs/wordpress-monthly-progress.md сервиса краудфандинга):
 * JSON schemaVersion 1 с полями collectedMinor/targetMinor (копейки,
 * делить на 100), fullDaysRemaining (0..31), currency, amountUnit=minor,
 * basis=expected_month_net, quality=estimated, status
 * complete|partial|unavailable, timezone=Europe/Moscow, month=Y-m и
 * startsAt/endsAtExclusive. Ответ другого месяца не используется.
 *
 * Возвращаемые значения:
 *   массив с raised/goal/days (+ estimated/partial) — удачный расчёт,
 *     он же сохраняется в option dtp_fund_api_last как «последние удачные»;
 *   ['unknown' => true] — API доступен, но сумма ещё не считается
 *     (collectedMinor: null или status: unavailable) — «Данные уточняются»;
 *   null — сеть/схема/чужой месяц: используются последние удачные цифры,
 *     а до первого удачного ответа — ручные значения.
 */
function dtp_fund_api_data( array $settings ) {
	if ( 'api' !== ( $settings['mode'] ?? '' ) || '' === trim( (string) ( $settings['api_url'] ?? '' ) ) ) {
		return null;
	}
	$cache = get_transient( 'dtp_fund_api' );
	if ( false !== $cache ) {
		return is_array( $cache ) && $cache ? $cache : null; // [] — недавняя неудача
	}
	$fund = dtp_fund_api_fetch( trim( (string) $settings['api_url'] ) );
	set_transient( 'dtp_fund_api', $fund ?? [], 60 );
	if ( null === $fund ) {
		$last = get_option( 'dtp_fund_api_last' );
		return is_array( $last ) ? ( $last['data'] ?? null ) : null;
	}
	if ( ! empty( $fund['unknown'] ) ) {
		return $fund; // сумма не считается — честная метка вместо устаревших цифр
	}
	update_option( 'dtp_fund_api_last', [ 'data' => $fund, 'at' => time() ], false );
	return $fund;
}

/**
 * Запрос к API сбора: HTTP 200 + валидный JSON → расчёт/метка, иначе null.
 * wp_safe_remote_get (не обычный) — блокирует приватные адреса; без
 * редиректов, лимит тела 64 КБ, как в гайде сервиса.
 */
function dtp_fund_api_fetch( $url ) {
	$res = wp_safe_remote_get( $url, [
		'timeout'             => 5,
		'redirection'         => 0,
		'sslverify'           => true,
		'limit_response_size' => 65536,
		'headers'             => [ 'Accept' => 'application/json' ],
	] );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return null;
	}
	return dtp_fund_api_pick( json_decode( (string) wp_remote_retrieve_body( $res ), true ) );
}

/**
 * Проверка ответа по контракту и перевод в цифры темы. Чужая схема или
 * чужой месяц → null (недоступность); суммы нет → ['unknown' => true].
 */
function dtp_fund_api_pick( $data ) {
	if ( ! is_array( $data )
		|| 1 !== ( $data['schemaVersion'] ?? null )
		|| 'minor' !== ( $data['amountUnit'] ?? null )
		|| 'expected_month_net' !== ( $data['basis'] ?? null )
		|| 'estimated' !== ( $data['quality'] ?? null )
		|| 'Europe/Moscow' !== ( $data['timezone'] ?? null )
		|| ! in_array( $data['status'] ?? '', [ 'complete', 'partial', 'unavailable' ], true )
		|| ! is_string( $data['currency'] ?? null )
		|| ! preg_match( '/^[A-Z]{3}$/D', $data['currency'] )
		|| ! is_int( $data['targetMinor'] ?? null ) || $data['targetMinor'] < 0
		|| ! is_int( $data['fullDaysRemaining'] ?? null )
		|| $data['fullDaysRemaining'] < 0 || $data['fullDaysRemaining'] > 31
		|| ! array_key_exists( 'collectedMinor', $data )
		|| ( null !== $data['collectedMinor']
			&& ( ! is_int( $data['collectedMinor'] ) || $data['collectedMinor'] < 0 ) ) ) {
		return null;
	}
	if ( ! dtp_fund_api_month_current( $data ) ) {
		return null; // чужой месяц — декабрьскую сумму в январе не показываем
	}
	if ( null === $data['collectedMinor'] || 'unavailable' === $data['status'] ) {
		return [ 'unknown' => true ];
	}
	return [
		'raised'    => $data['collectedMinor'] / 100, // копейки → рубли
		'goal'      => $data['targetMinor'] / 100,
		'days'      => $data['fullDaysRemaining'],
		'estimated' => true,
		'partial'   => 'partial' === $data['status'],
	];
}

/** Ответ относится к текущему месяцу по Москве: month + границы периода. */
function dtp_fund_api_month_current( array $data ) {
	try {
		$now   = new DateTimeImmutable( 'now', new DateTimeZone( 'Europe/Moscow' ) );
		$start = new DateTimeImmutable( (string) ( $data['startsAt'] ?? '' ) );
		$end   = new DateTimeImmutable( (string) ( $data['endsAtExclusive'] ?? '' ) );
	} catch ( Exception $e ) {
		return false;
	}
	return ( $data['month'] ?? '' ) === $now->format( 'Y-m' )
		&& $start->getTimestamp() === $now->modify( 'first day of this month' )->setTime( 0, 0 )->getTimestamp()
		&& $end->getTimestamp() === $now->modify( 'first day of next month' )->setTime( 0, 0 )->getTimestamp();
}

/**
 * Наложение данных API на ручные значения. null (недоступность) — ручные
 * цифры; unknown — ручные цифры + метка «Данные уточняются»; удачный
 * расчёт — его цифры и пометки (≈, «не все данные получены»).
 */
function dtp_fund_api_merge( array $manual, ?array $api ) {
	if ( is_array( $api ) && empty( $api['unknown'] ) ) {
		return array_merge( $manual, [ 'estimated' => false, 'partial' => false, 'unknown' => false ], $api );
	}
	$unknown = is_array( $api ) && ! empty( $api['unknown'] );
	return array_merge( $manual, [
		'estimated' => false,
		'partial'   => false,
		'unknown'   => $unknown,
	] );
}

/** Строка «Собрано: …» с учётом estimated/partial/unknown из dtp_fund(). */
function dtp_fund_raised_text( ?array $f = null ) {
	$f = $f ?? dtp_fund();
	if ( ! empty( $f['unknown'] ) ) {
		return 'Данные уточняются';
	}
	$prefix = ! empty( $f['estimated'] ) ? 'Ожидается после комиссий: ≈' : 'Собрано: ';
	$note   = ! empty( $f['partial'] ) ? ' · не все данные получены' : '';
	return $prefix . dtp_num( $f['raised'] ) . ' ₽ из ' . dtp_num( $f['goal'] ) . ' ₽' . $note;
}

/** 15546 → «15 546» (в макете пробельные группы тысяч). */
function dtp_num( $n ) {
	return number_format( (float) $n, 0, '', ' ' );
}

/** Русские множественные формы: dtp_plural(6, 'день', 'дня', 'дней') → «дней». */
function dtp_plural( $n, $one, $few, $many ) {
	$n = abs( (int) $n );
	if ( $n % 10 === 1 && $n % 100 !== 11 ) {
		return $one;
	}
	if ( $n % 10 >= 2 && $n % 10 <= 4 && ( $n % 100 < 12 || $n % 100 > 14 ) ) {
		return $few;
	}
	return $many;
}

/** Подпись «До конца сбора N дней» из dtp_fund(). */
function dtp_fund_days() {
	$f = dtp_fund();
	/* translators: %d — дней до конца сбора */
	return sprintf( 'До конца сбора %d %s', (int) $f['days'], dtp_plural( $f['days'], 'день', 'дня', 'дней' ) );
}

/**
 * CSS-переменные сбора: от них считается и ширина заливки полосы
 * (--fund-pct), и растяжка радужного градиента на весь трек
 * (--fund-stretch = goal/raised). Меняется цифра здесь — полосы
 * и подписи согласуются сами.
 */
function dtp_fund_css() {
	$f   = dtp_fund();
	/* Суммы нет («Данные уточняются») — без заполнения; выше цели — 100%. */
	$pct = empty( $f['unknown'] ) && $f['goal'] > 0 ? min( 1.0, $f['raised'] / $f['goal'] ) : 0;
	printf(
		'<style id="dtp-fund-vars">:root{--fund-pct:%s%%;--fund-stretch:%s;}</style>',
		esc_attr( round( $pct * 100, 2 ) ),
		esc_attr( $pct > 0 ? max( 1.0, round( 1 / $pct, 4 ) ) : 1 )
	);
}
add_action( 'wp_head', 'dtp_fund_css', 1 );

/** Полоса сбора + подпись (шорткод [dtp_fund_bar] в контенте «Поддержать проект»). */
add_shortcode( 'dtp_fund_bar', function () {
	return '<div class="dtp-fund__bar"><i class="dtp-fund__fill"></i></div>'
		. '<div class="dtp-fund__row">'
		. '<span class="dtp-fund__raised">' . esc_html( dtp_fund_raised_text() ) . '</span>'
		. '<span class="dtp-fund__days">' . esc_html( dtp_fund_days() ) . '</span>'
		. '</div>';
} );

/**
 * Админка «Настройки → Данные сбора»: собрано/цель/дней до конца,
 * переключатель ручного режима и API. Стандартный Settings API;
 * пустое поле = значение из .env или встроенное (подсказка справа
 * показывает, что именно подставится сейчас).
 */
add_action( 'admin_menu', function () {
	add_options_page(
		'Данные сбора «Поддержать проект»',
		'Данные сбора',
		'manage_options',
		'dtp-fund',
		'dtp_fund_settings_page'
	);
} );

add_action( 'admin_init', function () {
	register_setting( 'dtp_fund_settings', 'dtp_fund_settings', [
		'type'              => 'array',
		'sanitize_callback' => 'dtp_fund_sanitize',
	] );
	add_settings_section( 'dtp_fund_main', '', '__return_false', 'dtp-fund' );
	$fields = [
		'raised' => [ 'Собрано, ₽', 'DTP_FUND_RAISED', 15546 ],
		'goal'   => [ 'Цель, ₽', 'DTP_FUND_GOAL', 50000 ],
		'days'   => [ 'Дней до конца сбора', 'DTP_FUND_DAYS', 6 ],
	];
	foreach ( $fields as $key => [ $label, $env_key, $default ] ) {
		add_settings_field(
			$key,
			$label,
			function () use ( $key, $env_key, $default ) {
				$o   = get_option( 'dtp_fund_settings' );
				$val = is_array( $o ) && isset( $o[ $key ] ) ? $o[ $key ] : '';
				$fb  = dtp_fund_value( '', $env_key, $default );
				printf(
					'<input type="number" min="0" step="1" name="dtp_fund_settings[%s]" value="%s" placeholder="%s" style="width:110px" /> <span class="description">пусто — из конфигурации: %s</span>',
					esc_attr( $key ),
					esc_attr( $val ),
					esc_attr( number_format( (float) $fb, 0, '', ' ' ) ),
					esc_html( dtp_num( $fb ) )
				);
			},
			'dtp-fund',
			'dtp_fund_main'
		);
	}
	add_settings_field( 'mode', 'Источник данных', function () {
		$o    = get_option( 'dtp_fund_settings' );
		$mode = is_array( $o ) ? ( $o['mode'] ?? 'manual' ) : 'manual';
		?>
		<label><input type="radio" name="dtp_fund_settings[mode]" value="manual" <?php checked( $mode, 'manual' ); ?> />
			Ручное — цифры из полей выше</label><br />
		<label><input type="radio" name="dtp_fund_settings[mode]" value="api" <?php checked( $mode, 'api' ); ?> />
			API — цифры с внешнего адреса, обновление раз в минуту</label>
		<?php
	}, 'dtp-fund', 'dtp_fund_main' );
	add_settings_field( 'api_url', 'Адрес API', function () {
		$o = get_option( 'dtp_fund_settings' );
		$u = is_array( $o ) ? ( $o['api_url'] ?? '' ) : '';
		?>
		<input type="url" class="regular-text code" name="dtp_fund_settings[api_url]"
			value="<?php echo esc_attr( $u ); ?>"
			placeholder="https://crowdfunding.crash-map.org/public/metrics/monthly-progress" />
		<p class="description">Адрес <code>…/public/metrics/monthly-progress</code> сервиса
			краудфандинга (формат — schemaVersion 1, суммы в копейках, доступ без ключа).
			Опрашивается не чаще раза в минуту (кэш 60 с); при недоступности — последние
			удачные цифры, если сумма ещё не считается — подпись «Данные уточняются».</p>
		<?php
	}, 'dtp-fund', 'dtp_fund_main' );
} );

/** В опцию идут только целые ≥ 0; пустое поле сохраняется пустым (значит «не задано»). */
function dtp_fund_sanitize( $in ) {
	$out = [];
	foreach ( [ 'raised', 'goal', 'days' ] as $key ) {
		$v        = is_array( $in ) && isset( $in[ $key ] ) ? $in[ $key ] : '';
		$out[ $key ] = is_numeric( $v ) && (float) $v >= 0 ? (int) $v : '';
	}
	$mode           = is_array( $in ) ? ( $in['mode'] ?? '' ) : '';
	$out['mode']    = 'api' === $mode ? 'api' : 'manual';
	$api_url        = is_array( $in ) ? trim( (string) ( $in['api_url'] ?? '' ) ) : '';
	$out['api_url'] = '' === $api_url ? '' : esc_url_raw( $api_url, [ 'http', 'https' ] );
	return $out;
}

/** Смена режима или адреса — сбрасываем кэш, чтобы цифры подтянулись сразу. */
add_action( 'update_option_dtp_fund_settings', function ( $old, $new ) {
	if ( ( $old['mode'] ?? '' ) !== ( $new['mode'] ?? '' )
		|| trim( (string) ( $old['api_url'] ?? '' ) ) !== trim( (string) ( $new['api_url'] ?? '' ) ) ) {
		delete_transient( 'dtp_fund_api' );
	}
}, 10, 2 );

function dtp_fund_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( isset( $_GET['dtp_fund_refresh'] ) && check_admin_referer( 'dtp_fund_refresh' ) ) {
		delete_transient( 'dtp_fund_api' );
		wp_safe_redirect( remove_query_arg( [ 'dtp_fund_refresh', '_wpnonce' ] ) );
		exit;
	}
	$f    = dtp_fund();
	$o    = get_option( 'dtp_fund_settings' );
	$mode = is_array( $o ) ? ( $o['mode'] ?? 'manual' ) : 'manual';
	$last = get_option( 'dtp_fund_api_last' );
	?>
	<div class="wrap">
		<h1>Данные сбора «Поддержать проект»</h1>
		<p>Эти цифры показываются в футере, шапке и на странице «Поддержать проект»;
			ширина полосы считается из них: <?php echo esc_html( dtp_num( $f['raised'] ) ); ?> из
			<?php echo esc_html( dtp_num( $f['goal'] ) ); ?> ₽ = <?php echo esc_html( round( $f['goal'] > 0 ? 100 * $f['raised'] / $f['goal'] : 0, 2 ) ); ?>%.</p>
		<?php if ( 'api' === $mode ) : ?>
			<?php
			$live = get_transient( 'dtp_fund_api' );
			$data = is_array( $last ) ? ( $last['data'] ?? null ) : null;
			$days = is_array( $data ) ? (int) ( $data['days'] ?? $f['days'] ) : (int) $f['days'];
			?>
			<p>
				<?php if ( is_array( $live ) && ! empty( $live['unknown'] ) ) : ?>
					API отвечает, но сумма пока не считается — на сайте подпись
					«Данные уточняются».
				<?php elseif ( is_array( $data ) && isset( $data['raised'], $last['at'] ) ) : ?>
					API, последние удачные данные от
					<?php echo esc_html( wp_date( 'd.m.Y H:i', (int) $last['at'] ) ); ?>:
					<?php echo esc_html( dtp_fund_raised_text( $data ) ); ?>,
					<?php echo $days; ?> <?php echo esc_html( dtp_plural( $days, 'день', 'дня', 'дней' ) ); ?>.
				<?php else : ?>
					API ещё не ответил удачно — показываются ручные значения.
				<?php endif; ?>
				<a href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'dtp_fund_refresh', '1' ), 'dtp_fund_refresh' ) ); ?>">Обновить сейчас</a>
			</p>
		<?php endif; ?>
		<form method="post" action="options.php">
			<?php
			settings_fields( 'dtp_fund_settings' );
			do_settings_sections( 'dtp-fund' );
			submit_button( 'Сохранить' );
			?>
		</form>
		<script>
			( function () {
				function dtpFundMode() {
					var api = document.querySelector( 'input[name="dtp_fund_settings[mode]"][value="api"]' ).checked;
					document.querySelector( 'input[name="dtp_fund_settings[api_url]"]' ).closest( 'tr' ).style.display = api ? '' : 'none';
				}
				document.querySelectorAll( 'input[name="dtp_fund_settings[mode]"]' ).forEach( function ( r ) {
					r.addEventListener( 'change', dtpFundMode );
				} );
				dtpFundMode();
			}() );
		</script>
	</div>
	<?php
}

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

/**
 * Весь конфиг темы импортируется ОДИН РАЗ из сгенерированного PHP-файла.
 * Файл создаёт bin/generate-config.py из проектного .env при настройке/
 * деплое. PHP-FPM и WordPress никогда не открывают и не разбирают .env.
 * WP_CONTENT_DIR поддерживает нестандартное расположение wp-content.
 */
$dtp_generated_config = WP_CONTENT_DIR . '/dtpstat-config.php';
if ( is_file( $dtp_generated_config ) ) {
	require_once $dtp_generated_config;
}

/** Значение ранее сгенерированной PHP-константы, без getenv() или чтения .env. */
function dtp_config( $key, $default = '' ) {
	return defined( $key ) ? constant( $key ) : $default;
}

/**
 * Публичный адрес из конфигурации окружения.
 * Без жёстко заданных доменов в теме. Значение должно быть http(s) URL без credentials.
 */
function dtp_external_url( $key ) {
	$url = trim( (string) dtp_config( $key ) );
	if ( '' === $url ) {
		return '';
	}
	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || ! in_array( strtolower( $parts['scheme'] ?? '' ), [ 'http', 'https' ], true )
		|| empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] )
		|| isset( $parts['query'] ) || isset( $parts['fragment'] ) ) {
		return '';
	}
	return untrailingslashit( esc_url_raw( $url, [ 'http', 'https' ] ) );
}

/** Внешний фронтенд страниц /dtp/<id>/details/ (DTP_FRONTEND_URL). */
function dtp_pages_url() {
	return dtp_external_url( 'DTP_FRONTEND_URL' );
}

/**
 * Главная карта: отдельный DTP_MAP_URL, при отсутствии — DTP_FRONTEND_URL.
 * Не зависит от URL, сохранённого в post_content страницы «Главная».
 */
function dtp_map_url() {
	return dtp_external_url( 'DTP_MAP_URL' ) ?: dtp_pages_url();
}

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

/**
 * Индивидуальные ДТП: /dtp/<EM_NUMBER>/ — карточка аварии из dtpstat-pages
 * (details/?id=…) в айфрейме, как карта на главной. Правила ЧПУ не нужны:
 * перехватываем любой такой запрос до раздачи 404.
 */
add_action( 'template_redirect', function () {
	$path = (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
	if ( ! preg_match( '#^/dtp/(\d+)/?$#', $path, $m ) ) {
		return;
	}
	status_header( 200 );
	nocache_headers();
	get_header();
	?>
	<div class="dtp-map">
		<?php // Тот же details, что открывается по «Подробнее о ДТП» из попапа карты. ?>
		<?php if ( dtp_pages_url() ) : ?>
			<iframe title="Подробности ДТП" src="<?php echo esc_url( dtp_pages_url() . '/details/?id=' . rawurlencode( $m[1] ) ); ?>"></iframe>
		<?php elseif ( current_user_can( 'manage_options' ) ) : ?>
			<p>Настройте DTP_FRONTEND_URL в проектном .env и создайте WP_CONTENT_DIR/dtpstat-config.php.</p>
		<?php endif; ?>
	</div>
	<?php
	// footer.php не подключаем — у карточки внутри айфрейма свой футер
	// (статичная копия footer.php), но wp_footer() нужен для скриптов.
	wp_footer();
	exit;
} );

/** Обрезка цитаты для карточки. */
function dtpstat_excerpt( $words = 20 ) {
	$text = get_the_excerpt();
	$parts = preg_split( '/\s+/', wp_strip_all_tags( $text ) );
	if ( count( $parts ) > $words ) {
		$parts = array_slice( $parts, 0, $words );
		$text  = implode( ' ', $parts ) . '…';
	}
	return $text;
}

/**
 * Сущности, редактируемые из админки (пункты «Команда» и «Спонсоры» в меню):
 *   dtp_person  — участники проекта: заголовок = имя, цитата = роль,
 *                 миниатюра = фото, «Порядок страницы» = порядок карточек;
 *   dtp_sponsor — спонсоры («Особая благодарность»): заголовок = имя, тот же порядок.
 * На страницы вставляются шорткодами [dtp_team] и [dtp_sponsors] — правка
 * карточек не требует трогать контент страниц.
 */
add_action( 'init', function () {
	register_post_type( 'dtp_person', [
		'labels'            => [
			'name'          => 'Команда',
			'singular_name' => 'Участник команды',
			'add_new_item'  => 'Добавить участника',
			'edit_item'     => 'Редактировать участника',
		],
		'public'            => false,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'rest_base'         => 'team',
		'supports'          => [ 'title', 'excerpt', 'thumbnail', 'page-attributes' ],
		'has_archive'       => false,
		'rewrite'           => false,
		'menu_icon'         => 'dashicons-groups',
		'menu_position'     => 21,
	] );
	register_post_type( 'dtp_sponsor', [
		'labels'            => [
			'name'          => 'Спонсоры',
			'singular_name' => 'Спонсор',
			'add_new_item'  => 'Добавить спонсора',
			'edit_item'     => 'Редактировать спонсора',
		],
		'public'            => false,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'rest_base'         => 'sponsors',
		'supports'          => [ 'title', 'page-attributes' ],
		'has_archive'       => false,
		'rewrite'           => false,
		'menu_icon'         => 'dashicons-heart',
		'menu_position'     => 22,
	] );
} );

/**
 * [dtp_team] — сетка «Команда некоммерческого проекта» на «О проекте»:
 * участники из dtp_person + плитка «Станьте частью команды» (ссылка на join-team).
 */
add_shortcode( 'dtp_team', function () {
	$q = new \WP_Query( [
		'post_type'      => 'dtp_person',
		'posts_per_page' => 50,
		'orderby'        => 'menu_order title',
		'order'          => 'ASC',
		'no_found_rows'  => true,
	] );
	if ( ! $q->have_posts() ) {
		return '';
	}
	$out = '<div class="dtp-team">';
	foreach ( $q->posts as $person ) {
		$img = get_the_post_thumbnail( $person, 'dtp-person', [
			'class' => 'dtp-person__img',
			'alt'   => get_the_title( $person ),
		] );
		// без фото — серая заглушка той же карточки 272×345
		$out .= '<div class="dtp-person">' . ( $img ?: '<div class="dtp-person__img"></div>' )
			. '<div class="dtp-person__name">' . esc_html( get_the_title( $person ) ) . '</div>'
			. '<div class="dtp-person__role">' . esc_html( $person->post_excerpt ) . '</div></div>';
	}
	$out .= '<a class="dtp-person dtp-person--join" href="' . esc_url( home_url( '/join-team/' ) ) . '">'
		. '<div class="dtp-plus">+</div><div>Станьте частью<br>команды</div></a></div>';
	return $out;
} );

/** [dtp_sponsors] — «Особая благодарность»: имена через красные точки. */
add_shortcode( 'dtp_sponsors', function () {
	$q = new \WP_Query( [
		'post_type'      => 'dtp_sponsor',
		'posts_per_page' => 50,
		'orderby'        => 'menu_order title',
		'order'          => 'ASC',
		'no_found_rows'  => true,
	] );
	$names = wp_list_pluck( $q->posts, 'post_title' );
	if ( ! $names ) {
		return '';
	}
	return '<div class="dtp-dots"><b>' . implode( '</b><i></i><b>', array_map( 'esc_html', $names ) ) . '</b></div>';
} );

/**
 * [dtp_vacancies] — карточки «Станьте частью команды» собираются автоматически
 * из записей с меткой «Вакансия» (slug vacancy): фото = миниатюра записи
 * (целиком — на баннерах текст, кроп его режет), заголовок = название записи
 * (ссылка ведёт на полный текст), скилы = первый <ul> из текста записи либо
 * абзац «Если вы:» со строками через <br> (старый формат записей), кнопка —
 * письмо на почту.
 */
add_shortcode( 'dtp_vacancies', function () {
	$tag = get_term_by( 'slug', 'vacancy', 'post_tag' );
	if ( ! $tag ) {
		return '';
	}
	$q = new \WP_Query( [
		'post_type'      => 'post',
		'tag_id'         => $tag->term_id,
		'posts_per_page' => 12,
		'no_found_rows'  => true,
	] );
	if ( ! $q->have_posts() ) {
		// подсказка видна только редакторам — посетителям пусто
		return current_user_can( 'edit_posts' )
			? '<p><em>Вакансий нет: создайте запись с меткой «Вакансия», и карточка появится здесь сама.</em></p>'
			: '';
	}
	$out = '<div class="dtp-jobs">';
	// полный размер без srcset: в srcset просачиваются кропы старых генераций
	add_filter( 'wp_calculate_image_srcset', '__return_empty_array' );
	foreach ( $q->posts as $vacancy ) {
		$title = get_the_title( $vacancy );
		$img   = get_the_post_thumbnail( $vacancy, 'full', [ 'class' => 'dtp-job__img', 'alt' => $title ] );
		$out  .= '<div class="dtp-job">' . ( $img ?: '<div class="dtp-job__img"></div>' )
			. '<h3 class="dtp-job__title"><a href="' . esc_url( get_permalink( $vacancy ) ) . '">' . esc_html( $title ) . '</a></h3>';
		// скилы: первый <ul> в тексте записи (убрав gutenberg-комментарии)
		if ( preg_match( '/<ul[^>]*>(.*?)<\/ul>/s', $vacancy->post_content, $ul ) ) {
			$inner = preg_replace( '/<!--.*?-->/s', '', $ul[1] );
			if ( preg_match_all( '/<li[^>]*>(.*?)<\/li>/s', $inner, $lis ) ) {
				$out .= '<p>Если вы:</p><ul>';
				foreach ( $lis[1] as $li ) {
					$out .= '<li>' . wp_kses_post( trim( $li ) ) . '</li>';
				}
				$out .= '</ul>';
			}
		} elseif ( preg_match( '/Если вы:((?:(?!<\/p>).)*)/s', $vacancy->post_content, $req ) ) {
			// старый формат: «…Если вы:</strong><br>- пункт<br>- пункт</p>» —
			// строки одного абзаца через <br>, без списка
			$chunk = preg_replace( '/<!--.*?-->/s', '', $req[1] );
			$out  .= '<p>Если вы:</p><ul>';
			foreach ( preg_split( '/<br\s*\/?>/i', $chunk ) as $li ) {
				$li = trim( wp_strip_all_tags( $li ) );
				$li = preg_replace( '/^[-–—]\s*/u', '', $li );
				if ( $li !== '' ) {
					$out .= '<li>' . esc_html( $li ) . '</li>';
				}
			}
			$out .= '</ul>';
		}
		// футер-обёртка: авто-отступ сверху прижимает кнопку к низу плитки,
		// чтобы в ряду карточек кнопки стояли на одной высоте
		$email = sanitize_email( dtp_config( 'DTP_CONTACT_EMAIL' ) );
		$out .= '<div class="dtp-job__footer">';
		if ( is_email( $email ) ) {
			$out .= '<a class="dtp-btn" href="' . esc_url( 'mailto:' . $email . '?subject='
				. rawurlencode( 'Волонтёрство: ' . $title ) ) . '">Откликнуться</a>';
		}
		$out .= '</div></div>';
	}
	remove_filter( 'wp_calculate_image_srcset', '__return_empty_array' );
	return $out . '</div>';
} );
