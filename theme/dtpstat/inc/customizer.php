<?php
/**
 * «Внешний вид → Настроить → Карта ДТП»: всё, что раньше было зашито
 * в PHP-шаблоны или задавалось только через .env на сервере.
 *
 * Значения хранятся в theme_mods. Константы из dtpstat-config.php служат
 * значениями по умолчанию — пока поле в настройщике не меняли, работает
 * серверная конфигурация. Очищенное поле (контакт, соцсеть) = не выводить.
 *
 * @package dtpstat
 */

defined( 'ABSPATH' ) || exit;

/** Адрес карты по умолчанию — приложение fe.dtp-stat.ru. */
const DTPSTAT_DEFAULT_MAP_URL = 'https://fe.dtp-stat.ru';

/**
 * Описание всех настроек: id => [ секция, подпись, тип, значение по умолчанию, описание ].
 *
 * @return array<string,array>
 */
function dtpstat_option_defs() {
	static $defs = null;
	if ( null !== $defs ) {
		return $defs;
	}
	$map_default = dtp_external_url( 'DTP_MAP_URL' ) ?: dtp_external_url( 'DTP_FRONTEND_URL' ) ?: DTPSTAT_DEFAULT_MAP_URL;
	$tg          = dtp_external_url( 'DTP_CONTACT_TELEGRAM_URL' );
	$defs        = [
		// Шапка.
		'dtp_header_button_text'    => [ 'header', 'Текст кнопки в шапке', 'text', 'Поддержать проект', '' ],
		'dtp_header_button_url'     => [ 'header', 'Ссылка кнопки в шапке', 'link', '/donate/', 'Адрес на сайте (/donate/) или полный URL.' ],
		'dtp_header_fund_bar'       => [ 'header', 'Мини-полоса сбора под кнопкой', 'checkbox', true, 'Цифры — «Настройки → Данные сбора».' ],

		// Подвал.
		'dtp_footer_fund'           => [ 'footer', 'Показывать полосу сбора в подвале', 'checkbox', true, '' ],
		'dtp_footer_fund_button'    => [ 'footer', 'Текст кнопки у полосы сбора', 'text', 'Поддержать проект', 'Ссылка — та же, что у кнопки в шапке.' ],
		'dtp_footer_about'          => [ 'footer', 'Текст «О проекте»', 'textarea', 'Проект посвящен проблеме дорожно-транспортных происшествий в России. Цель проекта — повышение безопасности дорожного движения и снижение смертности в ДТП.', 'Можно заменить блоками: «Внешний вид → Виджеты → Подвал: о проекте».' ],
		'dtp_footer_contacts_title' => [ 'footer', 'Заголовок колонки контактов', 'text', 'Связаться:', '' ],
		'dtp_footer_menu_title'     => [ 'footer', 'Заголовок колонки меню', 'text', 'Карта сайта:', 'Пункты — «Внешний вид → Меню», область «Меню футера».' ],
		'dtp_footer_license'        => [ 'footer', 'Значки Creative Commons BY', 'checkbox', true, '' ],
		'dtp_footer_copy'           => [ 'footer', 'Строка внизу подвала', 'text', 'Использование материалов возможно с указанием активной ссылки на сайт.', '' ],

		// Контакты и соцсети.
		'dtp_contact_telegram_url'   => [ 'contacts', 'Telegram для связи (ссылка)', 'url', $tg, 'Пусто — не показывать.' ],
		'dtp_contact_telegram_label' => [ 'contacts', 'Telegram для связи (подпись)', 'text', (string) dtp_config( 'DTP_CONTACT_TELEGRAM_LABEL', $tg ), '' ],
		'dtp_contact_email'          => [ 'contacts', 'E-mail для связи', 'email', sanitize_email( dtp_config( 'DTP_CONTACT_EMAIL' ) ), 'Также адрес для кнопок «Откликнуться» у вакансий.' ],
		'dtp_social_telegram'        => [ 'contacts', 'Соцсети: Telegram', 'url', dtp_external_url( 'DTP_SOCIAL_TELEGRAM_URL' ), '' ],
		'dtp_social_x'               => [ 'contacts', 'Соцсети: X (Twitter)', 'url', dtp_external_url( 'DTP_SOCIAL_X_URL' ), '' ],
		'dtp_social_instagram'       => [ 'contacts', 'Соцсети: Instagram', 'url', dtp_external_url( 'DTP_SOCIAL_INSTAGRAM_URL' ), '' ],
		'dtp_social_patreon'         => [ 'contacts', 'Соцсети: Patreon', 'url', dtp_external_url( 'DTP_SOCIAL_PATREON_URL' ), '' ],
		'dtp_social_boosty'          => [ 'contacts', 'Соцсети: Boosty', 'url', dtp_external_url( 'DTP_SOCIAL_BOOSTY_URL' ), '' ],

		// Карта.
		'dtp_map_url'            => [ 'map', 'Адрес приложения карты', 'map_url', $map_default, 'Открывается в iframe на главной. По умолчанию https://fe.dtp-stat.ru/.' ],
		'dtp_map_height'         => [ 'map', 'Высота карты (компьютер, планшет)', 'css_size', '', 'Пусто — весь экран под шапкой (как сейчас). Любое CSS-значение: calc(100vh - 100px), 600px, 80vh.' ],
		'dtp_map_height_mobile'  => [ 'map', 'Высота карты на телефоне (до 782px)', 'css_size', '', 'Пусто — как для компьютера.' ],
		'dtp_map_title'          => [ 'map', 'Название iframe (для экранного чтения)', 'text', 'Интерактивная карта ДТП', '' ],
		'dtp_map_allow'          => [ 'map', 'Разрешения iframe (атрибут allow)', 'text', 'geolocation; fullscreen; clipboard-write', 'Например, geolocation нужна кнопке «Моё местоположение».' ],
		'dtp_map_forward_params' => [ 'map', 'Передавать в карту параметры адреса', 'checkbox', true, '?popup, ?center, ?zoom, ?region, ?lang из адреса страницы уходят в iframe (ссылки на конкретное ДТП/место).' ],
		'dtp_pages_url'          => [ 'map', 'Адрес карточек ДТП (/dtp/<номер>/)', 'url', dtp_external_url( 'DTP_FRONTEND_URL' ) ?: $map_default, 'Приложение, отдающее /details/?id=<номер>.' ],
	];
	return $defs;
}

/** Значение настройки темы с учётом значения по умолчанию. */
function dtpstat_option( $id ) {
	$defs = dtpstat_option_defs();
	$def  = $defs[ $id ][3] ?? '';
	$val  = get_theme_mod( $id, $def );
	if ( isset( $defs[ $id ] ) && 'checkbox' === $defs[ $id ][2] ) {
		return (bool) $val;
	}
	return is_string( $val ) ? trim( $val ) : $val;
}

/** «/donate/» → полный адрес на сайте; внешний URL — как есть. */
function dtpstat_link( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return '';
	}
	if ( '/' === $value[0] && ( ! isset( $value[1] ) || '/' !== $value[1] ) ) {
		return home_url( $value );
	}
	return esc_url_raw( $value );
}

/** CSS-размер: числа, единицы, calc()/min()/max()/clamp(), var(--…); без ; { } и кавычек. */
function dtpstat_sanitize_css_size( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value || strlen( $value ) > 120 ) {
		return '';
	}
	return preg_match( '/^[0-9a-z%().,+\-*\/\s]+$/i', $value ) ? $value : '';
}

/** Адрес карты: http(s), query разрешён (параметры приложения). */
function dtpstat_sanitize_map_url( $value ) {
	return dtpstat_clean_url( $value, true );
}

add_action( 'customize_register', function ( WP_Customize_Manager $wp_customize ) {
	$wp_customize->add_panel( 'dtpstat', [
		'title'       => 'Карта ДТП',
		'description' => 'Тексты, контакты и карта сайта dtp-stat.ru. Меню — в разделе «Меню», иконка сайта — «Свойства сайта», цифры сбора — «Настройки → Данные сбора».',
		'priority'    => 30,
	] );
	$sections = [
		'header'   => 'Шапка',
		'footer'   => 'Подвал',
		'contacts' => 'Контакты и соцсети',
		'map'      => 'Карта на главной',
	];
	$priority = 10;
	foreach ( $sections as $id => $title ) {
		$wp_customize->add_section( 'dtpstat_' . $id, [
			'title'    => $title,
			'panel'    => 'dtpstat',
			'priority' => $priority += 10,
		] );
	}

	// Логотип шапки и подвала: пусто — фирменный векторный логотип темы.
	$wp_customize->add_setting( 'dtp_logo', [ 'default' => 0, 'sanitize_callback' => 'absint' ] );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'dtp_logo', [
		'section'     => 'dtpstat_header',
		'label'       => 'Логотип',
		'description' => 'Не выбран — фирменный логотип «карта дтп» из темы. Лучше SVG или PNG высотой от 68px.',
		'mime_type'   => 'image',
		'priority'    => 1,
	] ) );

	$sanitizers = [
		'text'     => 'sanitize_text_field',
		'textarea' => 'sanitize_textarea_field',
		'url'      => 'esc_url_raw',
		'map_url'  => 'dtpstat_sanitize_map_url',
		'link'     => 'sanitize_text_field',
		'email'    => 'sanitize_email',
		'css_size' => 'dtpstat_sanitize_css_size',
		'checkbox' => 'rest_sanitize_boolean',
	];
	foreach ( dtpstat_option_defs() as $id => [ $section, $label, $type, $default, $description ] ) {
		$wp_customize->add_setting( $id, [
			'default'           => $default,
			'sanitize_callback' => $sanitizers[ $type ],
			'transport'         => 'refresh',
		] );
		$wp_customize->add_control( $id, [
			'section'     => 'dtpstat_' . $section,
			'label'       => $label,
			'description' => $description,
			'type'        => in_array( $type, [ 'map_url', 'link', 'css_size' ], true ) ? 'text' : $type,
		] );
	}
} );
