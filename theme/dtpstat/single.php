<?php
/**
 * Запись: заголовок, дата | автор · рубрики, обложка целиком, текст.
 *
 * @package dtpstat
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'dtp-container dtp-page dtp-page--left' ); ?>>
		<h1 class="dtp-page__title"><?php the_title(); ?></h1>
		<div class="dtp-postmeta">
			<?php
			echo esc_html( get_the_date() );
			// автор — как на старом сайте («14.08.2025 | Velonation»); технические
			// учётки, у которых display_name совпадает с логином, не показываем
			$dtpstat_author = get_the_author_meta( 'display_name' );
			if ( $dtpstat_author && strtolower( $dtpstat_author ) !== strtolower( get_the_author_meta( 'user_login' ) ) ) {
				echo ' | ' . esc_html( $dtpstat_author );
			}
			$dtpstat_cats = dtpstat_post_categories();
			if ( $dtpstat_cats ) {
				echo ' · ' . esc_html( implode( ', ', wp_list_pluck( $dtpstat_cats, 'name' ) ) );
			}
			?>
		</div>
		<?php if ( has_post_thumbnail() ) : ?>
			<?php
			// Обложка целиком, без кропа; srcset выключен, чтобы браузер не
			// подставил кропнутые размеры старых генераций (dtp-card 480×270).
			add_filter( 'wp_calculate_image_srcset', '__return_empty_array' );
			?>
			<div class="dtp-cover"><?php the_post_thumbnail( 'full' ); ?></div>
			<?php remove_filter( 'wp_calculate_image_srcset', '__return_empty_array' ); ?>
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
