<?php
/**
 * Архивы (рубрики, метки, даты, авторы): та же сетка карточек, что в блоге.
 *
 * @package dtpstat
 */

get_header();
?>
<div class="dtp-container dtp-page dtp-page--left">
	<h1 class="dtp-blog__title"><?php echo esc_html( is_archive() ? wp_strip_all_tags( get_the_archive_title() ) : wp_get_document_title() ); ?></h1>
	<?php if ( is_archive() && get_the_archive_description() ) : ?>
		<div class="dtp-entry"><?php echo wp_kses_post( get_the_archive_description() ); ?></div>
	<?php endif; ?>
	<div style="height:40px"></div>
	<?php if ( have_posts() ) : ?>
		<div class="dtp-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				dtpstat_card();
			endwhile;
			?>
		</div>
		<?php the_posts_pagination( [ 'mid_size' => 1, 'prev_text' => '←', 'next_text' => '→' ] ); ?>
	<?php else : ?>
		<p>Ничего не найдено.</p>
	<?php endif; ?>
</div>
<?php
get_footer();
