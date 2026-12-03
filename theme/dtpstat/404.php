<?php
/**
 * Страница не найдена.
 *
 * @package dtpstat
 */

get_header();
?>
<div class="dtp-container dtp-page dtp-404">
	<h1 class="dtp-page__title">Страница не найдена</h1>
	<div class="dtp-entry">
		<p>Такой страницы нет или она переехала. Начните с <a href="<?php echo esc_url( home_url( '/' ) ); ?>">карты ДТП</a>
			или найдите материал в <a href="<?php echo esc_url( get_permalink( (int) get_option( 'page_for_posts' ) ) ?: home_url( '/blog/' ) ); ?>">блоге</a>.</p>
		<?php get_search_form(); ?>
	</div>
</div>
<?php
get_footer();
