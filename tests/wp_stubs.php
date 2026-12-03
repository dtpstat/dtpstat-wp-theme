<?php
/**
 * Минимальные заглушки WordPress для unit-фикстур (без БД и сети).
 * Состояние — в $GLOBALS: options, theme_mods, http, actions, styles, scripts.
 */

define( 'ABSPATH', sys_get_temp_dir() . '/' );
if ( ! defined( 'WP_CONTENT_DIR' ) ) {
	define( 'WP_CONTENT_DIR', sys_get_temp_dir() . '/dtpstat-no-config-' . getmypid() );
}

$GLOBALS['options']    = [];
$GLOBALS['theme_mods'] = [];
$GLOBALS['http']       = null;
$GLOBALS['actions']    = [];
$GLOBALS['styles']     = [];
$GLOBALS['scripts']    = [];
$GLOBALS['cron']       = [];

class WP_Error {
	private $code;
	private $message;
	private $data;
	public function __construct( $code = '', $message = '', $data = null ) {
		$this->code    = $code;
		$this->message = $message;
		$this->data    = $data;
	}
	public function get_error_message() { return $this->message; }
	public function get_error_code() { return $this->code; }
	public function get_error_data() { return $this->data; }
}
function is_wp_error( $thing ) { return $thing instanceof WP_Error; }

function add_action( $hook, $cb, $priority = 10, $args = 1 ) { $GLOBALS['actions'][ $hook ][ $priority ][] = $cb; }
function add_filter( $hook, $cb, $priority = 10, $args = 1 ) { add_action( $hook, $cb, $priority, $args ); }
function do_action( ...$args ) {}
function apply_filters( $tag, $value ) { return $value; }
function add_shortcode( ...$args ) {}
function shortcode_exists( $tag ) { return false; }
function register_activation_hook( ...$args ) {}
function did_action( $hook ) { return 1; }
function register_deactivation_hook( ...$args ) {}
function is_admin() { return false; }
function current_theme_supports( $f ) { return false; }

function get_option( $key, $default = false ) { return $GLOBALS['options'][ $key ] ?? $default; }
function update_option( $key, $value, $autoload = null ) { $GLOBALS['options'][ $key ] = $value; return true; }
function delete_option( $key ) { unset( $GLOBALS['options'][ $key ] ); return true; }
function get_theme_mod( $key, $default = false ) { return $GLOBALS['theme_mods'][ $key ] ?? $default; }

function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function esc_url_raw( $url, $protocols = [] ) { return trim( $url ); }
function esc_url( $url ) { return trim( $url ); }
function esc_attr( $v ) { return htmlspecialchars( (string) $v, ENT_QUOTES ); }
function esc_html( $v ) { return htmlspecialchars( (string) $v, ENT_QUOTES ); }
function sanitize_text_field( $v ) { return trim( strip_tags( (string) $v ) ); }
function sanitize_email( $v ) { return filter_var( trim( (string) $v ), FILTER_VALIDATE_EMAIL ) ?: ''; }
function sanitize_html_class( $v ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', $v ); }
function untrailingslashit( $value ) { return rtrim( $value, '/\\' ); }
function home_url( $path = '' ) { return 'https://site.example' . $path; }
function plugins_url( $path = '', $file = '' ) { return 'https://site.example/wp-content/plugins/x/' . $path; }
function wp_salt( $scheme = 'auth' ) { return 'test-salt-' . $scheme; }
function wp_timezone() { return new DateTimeZone( 'Europe/Moscow' ); }
function add_query_arg( $key, $value, $url ) { return $url . ( strpos( $url, '?' ) === false ? '?' : '&' ) . $key . '=' . $value; }
function wp_json_encode( $v, $flags = 0 ) { return json_encode( $v, $flags ); }

function wp_remote_get( $url, $args = [] ) {
	$GLOBALS['last_request'] = [ $url, $args ];
	return $GLOBALS['http'];
}
function wp_remote_retrieve_response_code( $r ) { return is_array( $r ) ? ( $r['code'] ?? 0 ) : 0; }
function wp_remote_retrieve_body( $r ) { return is_array( $r ) ? ( $r['body'] ?? '' ) : ''; }

function wp_next_scheduled( $hook ) { return $GLOBALS['cron'][ $hook ] ?? false; }
function wp_schedule_event( $ts, $recurrence, $hook ) { $GLOBALS['cron'][ $hook ] = $ts; return true; }
function wp_clear_scheduled_hook( $hook ) { unset( $GLOBALS['cron'][ $hook ] ); return 1; }

function wp_enqueue_style( $handle, ...$args ) { $GLOBALS['styles'][ $handle ] = $args[0] ?? ''; }
function wp_enqueue_script( $handle, ...$args ) { $GLOBALS['scripts'][ $handle ] = $args[0] ?? ''; }
function wp_add_inline_script( ...$args ) {}
function is_page( ...$args ) { return false; }
function is_home() { return false; }
function is_search() { return false; }

/** Проверка с понятным сообщением. */
function check( $label, $actual, $expected ) {
	if ( $actual != $expected || gettype( $actual ) !== gettype( $expected ) ) {
		fwrite( STDERR, "$label: expected " . json_encode( $expected, JSON_UNESCAPED_UNICODE ) . ', got ' . json_encode( $actual, JSON_UNESCAPED_UNICODE ) . "\n" );
		exit( 1 );
	}
	echo "ok: $label\n";
}
