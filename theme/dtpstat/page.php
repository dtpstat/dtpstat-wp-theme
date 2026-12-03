<?php
/**
 * Страница: колонка 856px, H1 по центру (как в макете).
 * Панель «Оформление страницы» в редакторе: скрыть заголовок,
 * выравнивание по левому краю, во всю ширину (inc/page-options.php).
 *
 * @package dtpstat
 */

get_header();

while ( have_posts() ) :
	the_post();
	$dtpstat_classes = [ 'dtp-page' ];
	$dtpstat_classes[] = dtpstat_page_option( '_dtp_full_width' ) ? 'dtp-page--full' : 'dtp-container';
	if ( dtpstat_page_option( '_dtp_align_left' ) ) {
		$dtpstat_classes[] = 'dtp-page--left';
	}
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( $dtpstat_classes ); ?>>
		<?php if ( ! dtpstat_page_option( '_dtp_hide_title' ) ) : ?>
			<h1 class="dtp-page__title"><?php the_title(); ?></h1>
		<?php endif; ?>
		<div class="dtp-entry">
			<?php
			the_content();
			wp_link_pages();
			?>
		</div>
	</article>
	<?php
endwhile;

get_footer();
