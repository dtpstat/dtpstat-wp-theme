<?php
/**
 * Тема самостоятельная: style.css без «Template:», стили и скрипты темы
 * подключаются из её собственного каталога, ничего от Neve.
 * Без WordPress:  php tests/theme_assets_fixture.php
 */

require __DIR__ . '/wp_stubs.php';
define( 'DTPSTAT_THEME_DIR', dirname( __DIR__ ) . '/theme/dtpstat' );
define( 'DTPSTAT_THEME_URI', 'https://site.example/wp-content/themes/dtpstat' );
function wp_get_theme( $s = null ) {
	return new class() {
		public function get( $k ) { return '1.0.0'; }
	};
}
function get_template() { return 'dtpstat'; }

$style = file_get_contents( DTPSTAT_THEME_DIR . '/style.css' );
check( 'style.css has no parent Template', (bool) preg_match( '/^\s*Template\s*:/mi', $style ), false );
check( 'style.css has Theme Name', (bool) preg_match( '/^Theme Name:\s*\S/m', $style ), true );

require DTPSTAT_THEME_DIR . '/inc/assets.php';
foreach ( $GLOBALS['actions']['wp_enqueue_scripts'] ?? [] as $callbacks ) {
	foreach ( $callbacks as $cb ) {
		$cb();
	}
}
foreach ( [ 'dtpstat-fonts', 'dtpstat-main' ] as $handle ) {
	check( "style $handle enqueued from theme", strpos( $GLOBALS['styles'][ $handle ] ?? '', DTPSTAT_THEME_URI . '/assets/css/' ), 0 );
}
check( 'main script enqueued', isset( $GLOBALS['scripts']['dtpstat-main'] ), true );

// Ни один PHP/JS/CSS-файл темы не ссылается на функции или ассеты Neve.
$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( DTPSTAT_THEME_DIR, FilesystemIterator::SKIP_DOTS ) );
foreach ( $it as $file ) {
	if ( ! preg_match( '/\.(php|js|css)$/', $file->getFilename() ) ) {
		continue;
	}
	$code = file_get_contents( $file->getPathname() );
	if ( preg_match( '/\bneve_\w+\s*\(|neve-style|get_template_directory_uri\(\)\s*\.\s*[\'"]\/neve|\bnv-/i', $code ) ) {
		fwrite( STDERR, 'Neve dependency in ' . $file->getPathname() . "\n" );
		exit( 1 );
	}
}
echo "ok: no Neve dependencies\n";
echo "theme standalone tests passed\n";
