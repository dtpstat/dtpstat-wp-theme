<?php
/**
 * Тема подключает заранее сгенерированный WP_CONTENT_DIR/dtpstat-config.php:
 * константы — значения по умолчанию, настройки из «Настроить» (theme_mods)
 * имеют приоритет. Без WordPress и без записи на сайт.
 *   php tests/theme_env_fixture.php <dtpstat-config.php>
 */

$config_file = $argv[1] ?? '';
if ( ! is_file( $config_file ) ) {
	fwrite( STDERR, "Expected existing generated PHP config as first argument\n" );
	exit( 2 );
}
define( 'WP_CONTENT_DIR', dirname( $config_file ) );
require __DIR__ . '/wp_stubs.php';
define( 'DTPSTAT_THEME_DIR', dirname( __DIR__ ) . '/theme/dtpstat' );
define( 'DTPSTAT_THEME_URI', 'https://site.example/wp-content/themes/dtpstat' );
putenv( 'DTP_FRONTEND_URL=https://runtime-ignored.example.org' );

foreach ( [ 'config', 'customizer', 'map' ] as $module ) {
	require DTPSTAT_THEME_DIR . '/inc/' . $module . '.php';
}

check( 'generated map', dtp_map_url(), 'https://map.example.org' );
check( 'map iframe src has trailing slash', dtpstat_map_src(), 'https://map.example.org/' );
check( 'generated details', dtp_pages_url(), 'https://details.example.org' );
check( 'email constant', dtp_config( 'DTP_CONTACT_EMAIL' ), 'team@example.org' );
check( 'email default in customizer', dtpstat_option( 'dtp_contact_email' ), 'team@example.org' );
check( 'missing key', dtp_config( 'NONEXISTENT_KEY' ), '' );

// Настройщик важнее константы; очищенное поле = не выводить.
$GLOBALS['theme_mods']['dtp_map_url']       = 'https://other-map.example.org/embed?lang=ru';
$GLOBALS['theme_mods']['dtp_contact_email'] = '';
check( 'customizer map url wins', dtp_map_url(), 'https://other-map.example.org/embed?lang=ru' );
check( 'map query kept', dtpstat_map_src(), 'https://other-map.example.org/embed?lang=ru' );
check( 'cleared email hidden', dtpstat_option( 'dtp_contact_email' ), '' );

// Опасный адрес карты не принимается — остаётся адрес по умолчанию.
$GLOBALS['theme_mods']['dtp_map_url'] = 'javascript:alert(1)';
check( 'bad map url falls back', dtp_map_url(), 'https://fe.dtp-stat.ru' );
$GLOBALS['theme_mods']['dtp_map_url'] = 'https://user:pw@evil.example';
check( 'credentials rejected', dtp_map_url(), 'https://fe.dtp-stat.ru' );

// Высота карты: только CSS-размеры.
check( 'css size calc', dtpstat_sanitize_css_size( 'calc(100vh - 100px)' ), 'calc(100vh - 100px)' );
check( 'css size injection', dtpstat_sanitize_css_size( '1px}body{display:none' ), '' );

// Контент главной: iframe получает адрес из настроек; без iframe — карта добавляется.
unset( $GLOBALS['theme_mods']['dtp_map_url'] );
$html = dtpstat_map_content_fallback( '<p>Текст</p>' );
check( 'iframe added when missing', strpos( $html, '<iframe' ) === 0 && strpos( $html, 'src="https://map.example.org/"' ) !== false, true );
$html = dtpstat_map_content_fallback( '<iframe src="about:blank" style="height:calc(100vh - 100px)"></iframe>' );
check( 'iframe src replaced', substr_count( $html, '<iframe' ) === 1 && strpos( $html, 'https://map.example.org/' ) !== false, true );

echo "theme compiled PHP config tests passed\n";

/** dtpstat_map_content() без WP_HTML_Tag_Processor — запасная ветка на регулярном выражении. */
function dtpstat_map_content_fallback( $content ) {
	return dtpstat_map_content( $content );
}
