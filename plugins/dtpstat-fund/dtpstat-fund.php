<?php
/**
 * Plugin Name:       Карта ДТП — сбор средств
 * Plugin URI:        https://github.com/dtpstat/dtpstat-wp-theme
 * Description:       Данные сбора «Поддержать проект»: собрано, цель, дней до конца. Ручной ввод в админке или автоматическое получение с внешнего API по расписанию. Полоса сбора — шорткод [dtp_fund_bar] и блок «Полоса сбора».
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            dtpstat
 * License:           GPL-2.0-or-later
 * Text Domain:       dtpstat-fund
 *
 * Плагин отвечает только за ДАННЫЕ сбора и их получение. Тема берёт
 * готовые цифры через dtpstat_fund_get() и отвечает за оформление.
 * Сайт никогда не ждёт внешний API при показе страницы: API опрашивается
 * WP-Cron'ом в фоне, страницы читают последние удачные данные из БД.
 *
 * @package dtpstat-fund
 */

defined( 'ABSPATH' ) || exit;

define( 'DTPSTAT_FUND_VERSION', '1.0.0' );
define( 'DTPSTAT_FUND_FILE', __FILE__ );
define( 'DTPSTAT_FUND_DIR', __DIR__ );

/**
 * Прежняя тема dtpstat-child сама содержит логику сбора (dtp_fund() и
 * страницу «Данные сбора»). Пока она активна, плагин не включается —
 * иначе две реализации конфликтуют. Плагин можно спокойно активировать
 * до смены темы: заработает сразу после переключения на тему «Карта ДТП».
 */
function dtpstat_fund_legacy_theme_active() {
	return function_exists( 'dtp_fund_api_data' ) || function_exists( 'dtp_fund_settings_page' );
}

/** Подключение модулей — после загрузки темы (её functions.php). */
function dtpstat_fund_boot() {
	static $booted = false;
	if ( $booted ) {
		return;
	}
	$booted = true;

	if ( dtpstat_fund_legacy_theme_active() ) {
		add_action( 'admin_notices', function () {
			if ( current_user_can( 'switch_themes' ) ) {
				echo '<div class="notice notice-info"><p>Плагин «Карта ДТП — сбор средств» ждёт переключения темы: '
					. 'сейчас активна прежняя тема dtpstat-child со своей логикой сбора. '
					. 'Активируйте тему «Карта ДТП» — цифры и настройки сбора сохранятся.</p></div>';
			}
		} );
		return;
	}

	require_once __DIR__ . '/includes/settings.php';
	require_once __DIR__ . '/includes/secret.php';
	require_once __DIR__ . '/includes/data.php';
	require_once __DIR__ . '/includes/api.php';
	require_once __DIR__ . '/includes/render.php';
	if ( is_admin() ) {
		require_once __DIR__ . '/includes/admin.php';
	}
	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		require_once __DIR__ . '/includes/cli.php';
	}

	// Публичные константы окружения (DTP_FUND_*), если тема их ещё не подключила.
	if ( is_file( WP_CONTENT_DIR . '/dtpstat-config.php' ) ) {
		require_once WP_CONTENT_DIR . '/dtpstat-config.php';
	}
}

if ( did_action( 'after_setup_theme' ) ) {
	dtpstat_fund_boot(); // активация из админки: тема уже загружена
} else {
	add_action( 'after_setup_theme', 'dtpstat_fund_boot', 0 );
}

register_activation_hook( __FILE__, function () {
	dtpstat_fund_boot();
	if ( function_exists( 'dtpstat_fund_reschedule' ) ) {
		dtpstat_fund_reschedule();
	}
} );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'dtpstat_fund_refresh' );
} );
