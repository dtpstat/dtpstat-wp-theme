<?php
/**
 * Функции вывода для шаблонов.
 *
 * @package dtpstat
 */

defined( 'ABSPATH' ) || exit;

/** Логотип: загруженный в «Настроить → Карта ДТП → Шапка», иначе векторный из темы. */
function dtpstat_logo( $alt = '' ) {
	$id = (int) get_theme_mod( 'dtp_logo' );
	if ( $id && wp_attachment_is_image( $id ) ) {
		echo wp_get_attachment_image( $id, 'full', false, [ 'alt' => $alt, 'class' => 'dtp-logo__img' ] );
		return;
	}
	// Вектор, трассированный с logo.png старого сайта (2280×340).
	printf(
		'<img src="%s" width="2280" height="340" alt="%s">',
		esc_url( DTPSTAT_THEME_URI . '/assets/img/logo.svg' ),
		esc_attr( $alt )
	);
}

/** Встроить SVG-иконку из assets/img (иконки красятся через CSS fill). */
function dtpstat_svg( $relative ) {
	$path = DTPSTAT_THEME_DIR . '/assets/img/' . ltrim( $relative, '/' );
	if ( is_file( $path ) ) {
		echo file_get_contents( $path ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped,WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- собственные файлы темы.
	}
}

/** Адрес кнопки «Поддержать проект». */
function dtpstat_support_url() {
	return dtpstat_link( dtpstat_option( 'dtp_header_button_url' ) ) ?: home_url( '/donate/' );
}

/** Карточка поста: категории для чипов (служебные «Без рубрики»/«Uncategorized» не показываем). */
function dtpstat_post_categories( $post_id = null ) {
	$post_id  = $post_id ?: get_the_ID();
	$defaults = [ (int) get_option( 'default_category' ) ];
	$out      = [];
	foreach ( wp_get_post_categories( $post_id ) as $cid ) {
		$t = get_term( $cid );
		if ( $t && ! is_wp_error( $t ) && ! in_array( (int) $cid, $defaults, true )
			&& ! in_array( $t->name, [ 'Без рубрики', 'Uncategorized' ], true ) ) {
			$out[] = $t;
		}
	}
	return $out;
}

/** Обрезка цитаты для карточки. */
function dtpstat_excerpt( $words = 20 ) {
	$text  = get_the_excerpt();
	$parts = preg_split( '/\s+/', wp_strip_all_tags( $text ) );
	if ( count( $parts ) > $words ) {
		$text = implode( ' ', array_slice( $parts, 0, $words ) ) . '…';
	}
	return $text;
}

/** Карточка записи в сетке блога/архива/поиска. */
function dtpstat_card() {
	$cats = dtpstat_post_categories();
	?>
	<a class="dtp-card" href="<?php the_permalink(); ?>">
		<div class="dtp-card__img">
			<?php if ( has_post_thumbnail() ) : ?>
				<?php the_post_thumbnail( 'dtp-card' ); ?>
			<?php endif; ?>
			<?php if ( $cats ) : ?>
				<div class="dtp-card__chips">
					<?php foreach ( array_slice( $cats, 0, 3 ) as $cat ) : ?>
						<span class="dtp-chip"><?php echo esc_html( $cat->name ); ?></span>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<h2 class="dtp-card__title"><?php the_title(); ?></h2>
	</a>
	<?php
}

/** 15546 → «15 546». */
if ( ! function_exists( 'dtp_num' ) ) {
	function dtp_num( $n ) {
		return number_format( (float) $n, 0, '', ' ' );
	}
}
