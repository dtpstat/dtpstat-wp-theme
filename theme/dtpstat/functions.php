<?php
/**
 * Тема «Карта ДТП» (dtpstat) — самостоятельная, без родительской темы.
 *
 * Код разложен по модулям inc/:
 *   config.php       — публичные адреса и контакты из сгенерированного dtpstat-config.php;
 *   setup.php        — возможности темы, меню, области виджетов, размеры картинок;
 *   assets.php       — стили и скрипты сайта и редактора;
 *   customizer.php   — «Внешний вид → Настроить»: шапка, подвал, контакты, соцсети, карта;
 *   template-tags.php— функции вывода для шаблонов;
 *   fund.php         — связь с плагином «Карта ДТП — сбор средств» (только отображение);
 *   map.php          — карта на главной (iframe fe.dtp-stat.ru) и карточки /dtp/<id>/;
 *   page-options.php — параметры страницы в редакторе (скрыть заголовок, выравнивание);
 *   content-types.php— «Команда», «Спонсоры» и шорткоды [dtp_team] [dtp_sponsors] [dtp_vacancies];
 *   blog.php         — фильтры блога и поиск;
 *   redirects.php    — 301 со старых адресов;
 *   migrate.php      — перенос настроек с прежней дочерней темы dtpstat-child.
 *
 * @package dtpstat
 */

defined( 'ABSPATH' ) || exit;

define( 'DTPSTAT_THEME_DIR', get_template_directory() );
define( 'DTPSTAT_THEME_URI', get_template_directory_uri() );

foreach ( [
	'config',
	'setup',
	'assets',
	'customizer',
	'template-tags',
	'fund',
	'map',
	'page-options',
	'content-types',
	'blog',
	'redirects',
	'migrate',
] as $dtpstat_module ) {
	require_once DTPSTAT_THEME_DIR . '/inc/' . $dtpstat_module . '.php';
}
unset( $dtpstat_module );
