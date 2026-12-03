<?php
/**
 * Удаление плагина из админки: стираем ключ API и служебные данные опроса.
 * Ручные цифры (dtp_fund_settings) сохраняются — они нужны и при повторной
 * установке, и прежней логике темы.
 *
 * @package dtpstat-fund
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'dtp_fund_api_secret' );
delete_option( 'dtp_fund_api_status' );
wp_clear_scheduled_hook( 'dtpstat_fund_refresh' );
