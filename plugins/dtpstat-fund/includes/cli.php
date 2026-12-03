<?php
/**
 * WP-CLI: `wp dtpstat-fund status` и `wp dtpstat-fund refresh`.
 *
 * @package dtpstat-fund
 */

defined( 'ABSPATH' ) || exit;

WP_CLI::add_command( 'dtpstat-fund', new class() {
	/**
	 * Текущие цифры сбора и состояние API.
	 *
	 * @when after_wp_load
	 */
	public function status() {
		$f      = dtpstat_fund_get();
		$status = get_option( 'dtp_fund_api_status' );
		WP_CLI::line( wp_json_encode( [
			'fund'      => $f,
			'mode'      => dtpstat_fund_settings()['mode'],
			'api'       => is_array( $status ) ? array_diff_key( $status, [ 'sample' => 1 ] ) : null,
			'next_cron' => wp_next_scheduled( DTPSTAT_FUND_CRON_HOOK ) ?: null,
		], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) );
	}

	/**
	 * Опросить API сейчас.
	 *
	 * @when after_wp_load
	 */
	public function refresh() {
		$result = dtpstat_fund_refresh();
		if ( is_wp_error( $result ) ) {
			WP_CLI::error( $result->get_error_message() );
		}
		WP_CLI::success( 'Данные сбора обновлены: ' . wp_json_encode( get_option( 'dtp_fund_api_last' ), JSON_UNESCAPED_UNICODE ) );
	}
} );
