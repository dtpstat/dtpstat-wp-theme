<?php
/**
 * Админка «Настройки → Данные сбора» (тот же адрес options-general.php?page=dtp-fund,
 * что был у темы dtpstat-child).
 *
 * @package dtpstat-fund
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_init', function () {
	register_setting( 'dtp_fund_settings', 'dtp_fund_settings', [
		'type'              => 'array',
		'sanitize_callback' => 'dtpstat_fund_sanitize',
		'show_in_rest'      => false,
	] );
} );

add_action( 'admin_menu', function () {
	add_options_page(
		'Данные сбора «Поддержать проект»',
		'Данные сбора',
		'manage_options',
		'dtp-fund',
		'dtpstat_fund_settings_page'
	);
} );

/** Ссылка «Настройки» в списке плагинов. */
add_filter( 'plugin_action_links_' . plugin_basename( DTPSTAT_FUND_FILE ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=dtp-fund' ) ) . '">Настройки</a>' );
	return $links;
} );

/** Кнопка «Обновить сейчас». */
add_action( 'admin_post_dtpstat_fund_refresh', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.', 403 );
	}
	check_admin_referer( 'dtpstat_fund_refresh' );
	$result = dtpstat_fund_refresh();
	set_transient(
		'dtpstat_fund_notice_' . get_current_user_id(),
		is_wp_error( $result )
			? [ 'error', 'Обновление не удалось: ' . $result->get_error_message() . ' На сайте остаются последние удачные данные.' ]
			: [ 'success', 'Данные получены с API и уже показываются на сайте.' ],
		60
	);
	wp_safe_redirect( admin_url( 'options-general.php?page=dtp-fund' ) );
	exit;
} );

/** Строка формы. */
function dtpstat_fund_row( $label, $html, $for = '', $class = '' ) {
	printf(
		'<tr class="%s"><th scope="row">%s</th><td>%s</td></tr>',
		esc_attr( $class ),
		$for ? '<label for="' . esc_attr( $for ) . '">' . esc_html( $label ) . '</label>' : esc_html( $label ),
		$html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- собирается из экранированных частей ниже.
	);
}

function dtpstat_fund_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s      = dtpstat_fund_settings();
	$f      = dtpstat_fund_get();
	$last   = get_option( 'dtp_fund_api_last' );
	$status = get_option( 'dtp_fund_api_status' );
	$notice = get_transient( 'dtpstat_fund_notice_' . get_current_user_id() );
	if ( $notice ) {
		delete_transient( 'dtpstat_fund_notice_' . get_current_user_id() );
	}
	$name = function ( $key ) {
		return 'dtp_fund_settings[' . $key . ']';
	};
	$fmt_time = function ( $ts ) {
		return $ts ? wp_date( 'd.m.Y H:i:s', (int) $ts ) : '—';
	};
	?>
	<div class="wrap dtpstat-fund">
		<h1>Данные сбора «Поддержать проект»</h1>

		<?php if ( is_array( $notice ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $notice[0] ); ?> is-dismissible"><p><?php echo esc_html( $notice[1] ); ?></p></div>
		<?php endif; ?>

		<div class="card" style="max-width:none">
			<h2 class="title">Сейчас на сайте</h2>
			<p style="font-size:15px">
				<?php echo esc_html( dtpstat_fund_raised_label( $f ) ); ?> —
				<strong><?php echo esc_html( $f['pct'] ); ?>%</strong>;
				<?php echo esc_html( dtpstat_fund_days_label( $f ) ); ?>.
			</p>
			<p>
				Источник:
				<?php
				switch ( $f['source'] ) {
					case 'api':
						echo esc_html( 'API, данные от ' . $fmt_time( $f['updated_at'] ) );
						break;
					case 'api-pending':
						echo esc_html( 'режим API, но удачного ответа ещё не было — показываются ручные значения' );
						break;
					default:
						echo esc_html( 'ручной ввод' );
				}
				?>
			</p>
			<p class="description">Эти цифры выводятся в шапке (мини-полоса под кнопкой), в подвале и на странице
				«Поддержать проект». В любую страницу полосу можно вставить блоком «Полоса сбора» или шорткодом
				<code>[dtp_fund_bar]</code>.</p>
		</div>

		<?php if ( dtpstat_fund_api_enabled( $s ) ) : ?>
			<div class="card" style="max-width:none">
				<h2 class="title">Состояние API</h2>
				<table class="widefat striped" style="max-width:760px">
					<tbody>
					<tr><td>Последнее успешное обновление</td><td><strong><?php echo esc_html( $fmt_time( is_array( $last ) ? ( $last['at'] ?? 0 ) : 0 ) ); ?></strong></td></tr>
					<tr><td>Последняя попытка</td><td>
						<?php echo esc_html( $fmt_time( is_array( $status ) ? ( $status['at'] ?? 0 ) : 0 ) ); ?>
						<?php if ( is_array( $status ) && isset( $status['ok'] ) ) : ?>
							— <?php echo $status['ok'] ? '<span style="color:#008a20">успешно</span>' : '<span style="color:#d63638">ошибка</span>'; ?>
						<?php endif; ?>
					</td></tr>
					<?php if ( is_array( $status ) && empty( $status['ok'] ) && ! empty( $status['error'] ) ) : ?>
						<tr><td>Ошибка</td><td><?php echo esc_html( $status['error'] ); ?>
							<?php if ( ! empty( $status['sample'] ) ) : ?>
								<details><summary>Начало ответа API</summary><pre style="white-space:pre-wrap;max-height:200px;overflow:auto"><?php echo esc_html( $status['sample'] ); ?></pre></details>
							<?php endif; ?>
						</td></tr>
					<?php endif; ?>
					<tr><td>Следующий опрос</td><td>
						<?php
						$next = wp_next_scheduled( DTPSTAT_FUND_CRON_HOOK );
						echo esc_html( $next ? $fmt_time( $next ) : 'не запланирован' );
						if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
							echo ' <span class="description">(DISABLE_WP_CRON: нужен системный cron, вызывающий wp-cron.php или «wp cron event run --due-now»)</span>';
						}
						?>
					</td></tr>
					</tbody>
				</table>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px">
					<input type="hidden" name="action" value="dtpstat_fund_refresh">
					<?php wp_nonce_field( 'dtpstat_fund_refresh' ); ?>
					<?php submit_button( 'Обновить сейчас', 'secondary', 'submit', false ); ?>
					<span class="description">Сначала сохраните изменения настроек ниже.</span>
				</form>
			</div>
		<?php endif; ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'dtp_fund_settings' ); ?>

			<h2>Источник данных</h2>
			<table class="form-table" role="presentation"><tbody>
			<?php
			dtpstat_fund_row(
				'Режим',
				sprintf(
					'<fieldset><label><input type="radio" name="%1$s" value="manual" %2$s> Ручной ввод — цифры из полей ниже</label><br>'
					. '<label><input type="radio" name="%1$s" value="api" %3$s> Автоматически с внешнего API</label>'
					. '<p class="description">В режиме API ручные значения остаются запасными: они показываются до первого '
					. 'удачного ответа API и для полей, которые API не отдаёт.</p></fieldset>',
					esc_attr( $name( 'mode' ) ),
					checked( $s['mode'], 'manual', false ),
					checked( $s['mode'], 'api', false )
				)
			);
			?>
			</tbody></table>

			<h2>Ручные значения</h2>
			<table class="form-table" role="presentation"><tbody>
			<?php
			$manual = [
				'raised' => 'Собрано, ₽',
				'goal'   => 'Цель сбора, ₽',
				'days'   => 'Дней до окончания сбора',
			];
			foreach ( $manual as $key => $label ) {
				$fb = dtpstat_fund_fallback_value( $key );
				dtpstat_fund_row(
					$label,
					sprintf(
						'<input type="number" min="0" step="1" id="dtp-fund-%1$s" name="%2$s" value="%3$s" placeholder="%4$s" class="small-text" style="width:120px"> '
						. '<span class="description">пусто — %5$s</span>',
						esc_attr( $key ),
						esc_attr( $name( $key ) ),
						esc_attr( $s[ $key ] ),
						esc_attr( $fb ),
						esc_html( dtpstat_fund_num( $fb ) . ( defined( DTPSTAT_FUND_CONSTANTS[ $key ] ) && is_numeric( constant( DTPSTAT_FUND_CONSTANTS[ $key ] ) ) ? ' (из конфигурации ' . DTPSTAT_FUND_CONSTANTS[ $key ] . ')' : ' (встроенное значение)' ) )
					),
					'dtp-fund-' . $key
				);
			}
			?>
			</tbody></table>

			<div class="dtpstat-fund-api">
				<h2>Подключение к API</h2>
				<table class="form-table" role="presentation"><tbody>
				<?php
				dtpstat_fund_row(
					'Адрес API',
					sprintf(
						'<input type="url" id="dtp-fund-url" class="large-text code" name="%s" value="%s" placeholder="https://example.org/api/fund">'
						. '<p class="description">GET-запрос, ответ — JSON. Например: <code>{"raised":15546,"goal":50000,"days":6}</code></p>',
						esc_attr( $name( 'api_url' ) ),
						esc_attr( $s['api_url'] )
					),
					'dtp-fund-url'
				);
				$auth_options = '';
				foreach ( DTPSTAT_FUND_AUTH_TYPES as $value => $label ) {
					$auth_options .= sprintf( '<option value="%s" %s>%s</option>', esc_attr( $value ), selected( $s['auth_type'], $value, false ), esc_html( $label ) );
				}
				dtpstat_fund_row(
					'Авторизация',
					sprintf( '<select id="dtp-fund-auth" name="%s">%s</select>', esc_attr( $name( 'auth_type' ) ), $auth_options ),
					'dtp-fund-auth'
				);
				dtpstat_fund_row(
					'Имя заголовка / параметра',
					sprintf(
						'<input type="text" id="dtp-fund-auth-name" class="regular-text code" name="%s" value="%s" placeholder="X-Api-Key">',
						esc_attr( $name( 'auth_name' ) ),
						esc_attr( $s['auth_name'] )
					),
					'dtp-fund-auth-name',
					'dtp-auth dtp-auth--header dtp-auth--query'
				);
				dtpstat_fund_row(
					'Логин',
					sprintf(
						'<input type="text" id="dtp-fund-auth-user" class="regular-text" name="%s" value="%s" autocomplete="off">',
						esc_attr( $name( 'auth_user' ) ),
						esc_attr( $s['auth_user'] )
					),
					'dtp-fund-auth-user',
					'dtp-auth dtp-auth--basic'
				);
				$locked = dtpstat_fund_secret_from_constant();
				dtpstat_fund_row(
					'Ключ / токен / пароль',
					sprintf(
						'<input type="password" id="dtp-fund-secret" class="regular-text" name="%s" value="" autocomplete="new-password" %s placeholder="%s"> '
						. '<span class="description">Сейчас: %s.</span>'
						. '%s'
						. '<p class="description">Хранится зашифрованным и на странице не показывается; пустое поле — оставить прежний. '
						. 'Надёжнее задать константой <code>define( \'DTP_FUND_API_SECRET\', \'…\' );</code> в wp-config.php.%s</p>',
						esc_attr( $name( 'secret' ) ),
						$locked ? 'disabled' : '',
						$locked ? '' : 'новое значение',
						esc_html( dtpstat_fund_secret_hint() ),
						( ! $locked && get_option( 'dtp_fund_api_secret' ) )
							? '<br><label><input type="checkbox" name="' . esc_attr( $name( 'secret_clear' ) ) . '" value="1"> удалить сохранённый ключ</label>'
							: '',
						function_exists( 'openssl_encrypt' ) ? '' : ' <strong>На сервере нет OpenSSL — ключ в БД хранится без шифрования.</strong>'
					),
					'dtp-fund-secret',
					'dtp-auth dtp-auth--bearer dtp-auth--header dtp-auth--basic dtp-auth--query'
				);
				?>
				</tbody></table>

				<h2>Соответствие полей ответа</h2>
				<p class="description" style="max-width:760px">Путь к значению в JSON: через точку, номера элементов массива — числом или в скобках,
					например <code>data.campaign.collected</code> или <code>items[0].amount</code>. Пустое поле —
					значение не берётся из API (остаётся ручное). Числа принимаются и строками («15 546,50»).</p>
				<table class="form-table" role="presentation"><tbody>
				<?php
				$maps = [
					'map_raised' => 'Собрано',
					'map_goal'   => 'Цель сбора',
					'map_days'   => 'Окончание сбора',
				];
				foreach ( $maps as $key => $label ) {
					$extra = '';
					if ( 'map_days' === $key ) {
						$extra = sprintf(
							' <select name="%s"><option value="days" %s>число дней до конца</option><option value="date" %s>дата окончания (ISO 8601 или Unix-время)</option></select>',
							esc_attr( $name( 'days_kind' ) ),
							selected( $s['days_kind'], 'days', false ),
							selected( $s['days_kind'], 'date', false )
						);
					}
					dtpstat_fund_row(
						$label,
						sprintf(
							'<input type="text" id="dtp-fund-%1$s" class="regular-text code" name="%2$s" value="%3$s">%4$s',
							esc_attr( $key ),
							esc_attr( $name( $key ) ),
							esc_attr( $s[ $key ] ),
							$extra
						),
						'dtp-fund-' . $key
					);
				}
				?>
				</tbody></table>

				<h2>Обновление</h2>
				<table class="form-table" role="presentation"><tbody>
				<?php
				$labels   = [ 5 => 'каждые 5 минут', 15 => 'каждые 15 минут', 30 => 'каждые 30 минут', 60 => 'каждый час', 180 => 'каждые 3 часа', 360 => 'каждые 6 часов', 720 => 'каждые 12 часов', 1440 => 'раз в сутки' ];
				$interval = '';
				foreach ( DTPSTAT_FUND_INTERVALS as $min ) {
					$interval .= sprintf( '<option value="%d" %s>%s</option>', $min, selected( (int) $s['interval'], $min, false ), esc_html( $labels[ $min ] ) );
				}
				dtpstat_fund_row(
					'Периодичность',
					sprintf(
						'<select id="dtp-fund-interval" name="%s">%s</select><p class="description">Опрос идёт в фоне через WP-Cron и не замедляет страницы. '
						. 'Если API недоступен, на сайте остаются последние удачные данные.</p>',
						esc_attr( $name( 'interval' ) ),
						$interval
					),
					'dtp-fund-interval'
				);
				dtpstat_fund_row(
					'Таймаут запроса, сек',
					sprintf(
						'<input type="number" min="2" max="30" id="dtp-fund-timeout" class="small-text" name="%s" value="%d">',
						esc_attr( $name( 'timeout' ) ),
						(int) $s['timeout']
					),
					'dtp-fund-timeout'
				);
				?>
				</tbody></table>
			</div>

			<?php submit_button( 'Сохранить' ); ?>
		</form>

		<script>
			( function () {
				var form = document.querySelector( '.dtpstat-fund form[action="options.php"]' );
				if ( ! form ) return;
				function sync() {
					var mode = form.querySelector( 'input[name="dtp_fund_settings[mode]"]:checked' );
					var auth = form.querySelector( 'select[name="dtp_fund_settings[auth_type]"]' ).value;
					form.querySelector( '.dtpstat-fund-api' ).style.display = mode && mode.value === 'api' ? '' : 'none';
					form.querySelectorAll( 'tr.dtp-auth' ).forEach( function ( tr ) {
						tr.style.display = tr.classList.contains( 'dtp-auth--' + auth ) ? '' : 'none';
					} );
				}
				form.addEventListener( 'change', sync );
				sync();
			}() );
		</script>
	</div>
	<?php
}
