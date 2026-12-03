<?php
/**
 * Интерактивная карта ДТП на главной и карточки отдельных ДТП.
 *
 * Карта — отдельное приложение (по умолчанию https://fe.dtp-stat.ru/),
 * встраивается iframe'ом; его логика в WordPress не переносится.
 * Адрес, высота, название и разрешения iframe меняются в «Настроить →
 * Карта ДТП → Карта на главной» без правки PHP.
 *
 * Если в содержимом страницы «Главная» есть iframe (так исторически
 * хранится карта: блок «HTML» с <iframe src="about:blank" …>), тема
 * подставляет в него адрес из настроек. Если iframe из контента удалить,
 * тема выводит карту сама — главная без карты не останется.
 *
 * @package dtpstat
 */

defined( 'ABSPATH' ) || exit;

/** Адрес приложения карты (без завершающего «/»). */
function dtp_map_url() {
	return dtpstat_sanitize_map_url( dtpstat_option( 'dtp_map_url' ) ) ?: DTPSTAT_DEFAULT_MAP_URL;
}

/** Адрес приложения карточек /dtp/<id>/details/. */
function dtp_pages_url() {
	return dtpstat_clean_url( dtpstat_option( 'dtp_pages_url' ) ) ?: dtp_map_url();
}

/** src iframe: адрес приложения со «/» перед query, как в исходном коде интеграции. */
function dtpstat_map_src() {
	$url   = dtp_map_url();
	$parts = explode( '?', $url, 2 );
	$path  = wp_parse_url( $parts[0], PHP_URL_PATH );
	$base  = ( '' === (string) $path || '/' === $path ) ? untrailingslashit( $parts[0] ) . '/' : $parts[0];
	return $base . ( isset( $parts[1] ) ? '?' . $parts[1] : '' );
}

/** Атрибуты iframe карты из настроек. */
function dtpstat_map_attrs() {
	return [
		'src'             => dtpstat_map_src(),
		'title'           => dtpstat_option( 'dtp_map_title' ) ?: 'Интерактивная карта ДТП',
		'allow'           => preg_replace( '/[^a-z0-9\-;\s\'*:\/\.]/i', '', (string) dtpstat_option( 'dtp_map_allow' ) ),
		'allowfullscreen' => 'allowfullscreen',
		'width'           => '100%',
		'height'          => '600',
		'loading'         => 'eager',
		'referrerpolicy'  => 'strict-origin-when-cross-origin',
	];
}

/** Готовый iframe карты (если контент страницы его не содержит). */
function dtpstat_map_iframe() {
	$html = '<iframe';
	foreach ( dtpstat_map_attrs() as $name => $value ) {
		if ( '' !== $value ) {
			$html .= ' ' . $name . '="' . ( 'src' === $name ? esc_url( $value ) : esc_attr( $value ) ) . '"';
		}
	}
	return $html . '></iframe>';
}

/**
 * Контент главной с картой: в ПЕРВЫЙ iframe контента подставляются адрес
 * и атрибуты из настроек; размеры задаёт тема (inline-стили из контента
 * перекрываются CSS .dtp-map iframe). Нет iframe — карта добавляется сама.
 *
 * @param string $content HTML после the_content.
 */
function dtpstat_map_content( $content ) {
	if ( class_exists( 'WP_HTML_Tag_Processor' ) ) {
		$p = new WP_HTML_Tag_Processor( $content );
		if ( $p->next_tag( 'IFRAME' ) ) {
			foreach ( dtpstat_map_attrs() as $name => $value ) {
				if ( in_array( $name, [ 'src', 'title', 'allow', 'allowfullscreen', 'referrerpolicy' ], true ) && '' !== $value ) {
					$p->set_attribute( $name, $value );
				}
			}
			return $p->get_updated_html();
		}
	} elseif ( false !== stripos( $content, '<iframe' ) ) {
		return preg_replace( '/(<iframe\b[^>]*\bsrc=)(["\'])[^"\']*\2/i', '$1"' . esc_url( dtpstat_map_src() ) . '"', $content, 1 );
	}
	return dtpstat_map_iframe() . $content;
}

/** Своя высота карты из настроек — переменными CSS (см. .dtp-map в main.css). */
add_action( 'wp_head', function () {
	if ( ! is_front_page() ) {
		return;
	}
	$desktop = dtpstat_sanitize_css_size( dtpstat_option( 'dtp_map_height' ) );
	$mobile  = dtpstat_sanitize_css_size( dtpstat_option( 'dtp_map_height_mobile' ) );
	$css     = '';
	if ( $desktop ) {
		$css .= '.dtp-map,.admin-bar .dtp-map{height:' . $desktop . '}';
	}
	if ( $mobile ) {
		$css .= '@media (max-width:782px){.dtp-map,.admin-bar .dtp-map{height:' . $mobile . '}}';
	}
	if ( $css ) {
		echo '<style id="dtp-map-size">' . $css . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- значения прошли dtpstat_sanitize_css_size().
	}
}, 20 );

/** Настройки карты для main.js (пересылка параметров адреса в iframe). */
add_action( 'wp_enqueue_scripts', function () {
	wp_add_inline_script(
		'dtpstat-main',
		'window.dtpstatMap=' . wp_json_encode( [ 'forwardParams' => (bool) dtpstat_option( 'dtp_map_forward_params' ) ] ) . ';',
		'before'
	);
}, 20 );

/**
 * Карточки отдельных ДТП: /dtp/<EM_NUMBER>/ — details/?id=… из приложения
 * карточек в iframe. Правила ЧПУ не нужны: перехватываем такой адрес до 404.
 */
add_action( 'template_redirect', function () {
	$path = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( '' !== $home && '/' !== $home && 0 === strpos( $path, rtrim( $home, '/' ) ) ) {
		$path = substr( $path, strlen( rtrim( $home, '/' ) ) );
	}
	if ( ! preg_match( '#^/dtp/(\d+)/?$#', $path, $m ) ) {
		return;
	}
	status_header( 200 );
	nocache_headers();
	add_filter( 'document_title_parts', function ( $parts ) use ( $m ) {
		$parts['title'] = 'ДТП № ' . $m[1];
		return $parts;
	} );
	add_filter( 'body_class', function ( $classes ) {
		$classes[] = 'dtp-details';
		return $classes;
	} );
	get_header();
	?>
	<div class="dtp-map">
		<iframe title="<?php echo esc_attr( 'Подробности ДТП № ' . $m[1] ); ?>"
			src="<?php echo esc_url( dtp_pages_url() . '/details/?id=' . rawurlencode( $m[1] ) ); ?>"></iframe>
	</div>
	<?php
	// Подвал не выводим — у карточки внутри iframe свой; wp_footer() нужен для скриптов.
	get_template_part( 'template-parts/document-end' );
	exit;
} );
