<?php
/**
 * Главная: интерактивная карта ДТП во весь экран под шапкой, без подвала.
 *
 * Карта — отдельное приложение (fe.dtp-stat.ru) в iframe. Адрес и размеры
 * задаются в «Внешний вид → Настроить → Карта ДТП → Карта на главной»
 * (см. inc/map.php); содержимое страницы «Главная» редактируется как
 * обычно — iframe в нём получает адрес из настроек.
 *
 * Если в «Настройки → Чтение» главной назначена лента записей, а не
 * страница, карта всё равно выводится (без содержимого страницы).
 *
 * @package dtpstat
 */

get_header();
?>
<div class="dtp-map">
	<div class="dtp-map__in">
		<?php
		if ( 'page' === get_option( 'show_on_front' ) && have_posts() ) {
			while ( have_posts() ) {
				the_post();
				echo dtpstat_map_content( apply_filters( 'the_content', get_the_content() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML из the_content, атрибуты iframe экранирует WP_HTML_Tag_Processor.
			}
		} else {
			echo dtpstat_map_iframe(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- экранировано в dtpstat_map_iframe().
		}
		?>
	</div>
</div>
<?php
get_template_part( 'template-parts/document-end' );
