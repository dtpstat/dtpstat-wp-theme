<?php
/**
 * Содержимое, редактируемое из админки, и шорткоды для вставки его в страницы.
 *
 * @package dtpstat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Сущности, редактируемые из админки (пункты «Команда» и «Спонсоры» в меню):
 *   dtp_person  — участники проекта: заголовок = имя, цитата = роль,
 *                 миниатюра = фото, «Порядок страницы» = порядок карточек;
 *   dtp_sponsor — спонсоры («Особая благодарность»): заголовок = имя, тот же порядок.
 * На страницы вставляются шорткодами [dtp_team] и [dtp_sponsors] — правка
 * карточек не требует трогать контент страниц.
 */
add_action( 'init', function () {
	register_post_type( 'dtp_person', [
		'labels'            => [
			'name'          => 'Команда',
			'singular_name' => 'Участник команды',
			'add_new_item'  => 'Добавить участника',
			'edit_item'     => 'Редактировать участника',
		],
		'public'            => false,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'rest_base'         => 'team',
		'supports'          => [ 'title', 'excerpt', 'thumbnail', 'page-attributes' ],
		'has_archive'       => false,
		'rewrite'           => false,
		'menu_icon'         => 'dashicons-groups',
		'menu_position'     => 21,
	] );
	register_post_type( 'dtp_sponsor', [
		'labels'            => [
			'name'          => 'Спонсоры',
			'singular_name' => 'Спонсор',
			'add_new_item'  => 'Добавить спонсора',
			'edit_item'     => 'Редактировать спонсора',
		],
		'public'            => false,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'rest_base'         => 'sponsors',
		'supports'          => [ 'title', 'page-attributes' ],
		'has_archive'       => false,
		'rewrite'           => false,
		'menu_icon'         => 'dashicons-heart',
		'menu_position'     => 22,
	] );
} );

/**
 * [dtp_team] — сетка «Команда некоммерческого проекта» на «О проекте»:
 * участники из dtp_person + плитка «Станьте частью команды» (ссылка на join-team).
 */
add_shortcode( 'dtp_team', function () {
	$q = new \WP_Query( [
		'post_type'      => 'dtp_person',
		'posts_per_page' => 50,
		'orderby'        => 'menu_order title',
		'order'          => 'ASC',
		'no_found_rows'  => true,
	] );
	if ( ! $q->have_posts() ) {
		return '';
	}
	$out = '<div class="dtp-team">';
	foreach ( $q->posts as $person ) {
		$img = get_the_post_thumbnail( $person, 'dtp-person', [
			'class' => 'dtp-person__img',
			'alt'   => get_the_title( $person ),
		] );
		// без фото — серая заглушка той же карточки 272×345
		$out .= '<div class="dtp-person">' . ( $img ?: '<div class="dtp-person__img"></div>' )
			. '<div class="dtp-person__name">' . esc_html( get_the_title( $person ) ) . '</div>'
			. '<div class="dtp-person__role">' . esc_html( $person->post_excerpt ) . '</div></div>';
	}
	$out .= '<a class="dtp-person dtp-person--join" href="' . esc_url( home_url( '/join-team/' ) ) . '">'
		. '<div class="dtp-plus">+</div><div>Станьте частью<br>команды</div></a></div>';
	return $out;
} );

/** [dtp_sponsors] — «Особая благодарность»: имена через красные точки. */
add_shortcode( 'dtp_sponsors', function () {
	$q = new \WP_Query( [
		'post_type'      => 'dtp_sponsor',
		'posts_per_page' => 50,
		'orderby'        => 'menu_order title',
		'order'          => 'ASC',
		'no_found_rows'  => true,
	] );
	$names = wp_list_pluck( $q->posts, 'post_title' );
	if ( ! $names ) {
		return '';
	}
	return '<div class="dtp-dots"><b>' . implode( '</b><i></i><b>', array_map( 'esc_html', $names ) ) . '</b></div>';
} );

/**
 * [dtp_vacancies] — карточки «Станьте частью команды» собираются автоматически
 * из записей с меткой «Вакансия» (slug vacancy): фото = миниатюра записи
 * (целиком — на баннерах текст, кроп его режет), заголовок = название записи
 * (ссылка ведёт на полный текст), скилы = первый <ul> из текста записи либо
 * абзац «Если вы:» со строками через <br> (старый формат записей), кнопка —
 * письмо на почту.
 */
add_shortcode( 'dtp_vacancies', function () {
	$tag = get_term_by( 'slug', 'vacancy', 'post_tag' );
	if ( ! $tag ) {
		return '';
	}
	$q = new \WP_Query( [
		'post_type'      => 'post',
		'tag_id'         => $tag->term_id,
		'posts_per_page' => 12,
		'no_found_rows'  => true,
	] );
	if ( ! $q->have_posts() ) {
		// подсказка видна только редакторам — посетителям пусто
		return current_user_can( 'edit_posts' )
			? '<p><em>Вакансий нет: создайте запись с меткой «Вакансия», и карточка появится здесь сама.</em></p>'
			: '';
	}
	$out = '<div class="dtp-jobs">';
	// полный размер без srcset: в srcset просачиваются кропы старых генераций
	add_filter( 'wp_calculate_image_srcset', '__return_empty_array' );
	foreach ( $q->posts as $vacancy ) {
		$title = get_the_title( $vacancy );
		$img   = get_the_post_thumbnail( $vacancy, 'full', [ 'class' => 'dtp-job__img', 'alt' => $title ] );
		$out  .= '<div class="dtp-job">' . ( $img ?: '<div class="dtp-job__img"></div>' )
			. '<h3 class="dtp-job__title"><a href="' . esc_url( get_permalink( $vacancy ) ) . '">' . esc_html( $title ) . '</a></h3>';
		// скилы: первый <ul> в тексте записи (убрав gutenberg-комментарии)
		if ( preg_match( '/<ul[^>]*>(.*?)<\/ul>/s', $vacancy->post_content, $ul ) ) {
			$inner = preg_replace( '/<!--.*?-->/s', '', $ul[1] );
			if ( preg_match_all( '/<li[^>]*>(.*?)<\/li>/s', $inner, $lis ) ) {
				$out .= '<p>Если вы:</p><ul>';
				foreach ( $lis[1] as $li ) {
					$out .= '<li>' . wp_kses_post( trim( $li ) ) . '</li>';
				}
				$out .= '</ul>';
			}
		} elseif ( preg_match( '/Если вы:((?:(?!<\/p>).)*)/s', $vacancy->post_content, $req ) ) {
			// старый формат: «…Если вы:</strong><br>- пункт<br>- пункт</p>» —
			// строки одного абзаца через <br>, без списка
			$chunk = preg_replace( '/<!--.*?-->/s', '', $req[1] );
			$out  .= '<p>Если вы:</p><ul>';
			foreach ( preg_split( '/<br\s*\/?>/i', $chunk ) as $li ) {
				$li = trim( wp_strip_all_tags( $li ) );
				$li = preg_replace( '/^[-–—]\s*/u', '', $li );
				if ( $li !== '' ) {
					$out .= '<li>' . esc_html( $li ) . '</li>';
				}
			}
			$out .= '</ul>';
		}
		// футер-обёртка: авто-отступ сверху прижимает кнопку к низу плитки,
		// чтобы в ряду карточек кнопки стояли на одной высоте
		$email = sanitize_email( dtpstat_option( 'dtp_contact_email' ) );
		$out .= '<div class="dtp-job__footer">';
		if ( is_email( $email ) ) {
			$out .= '<a class="dtp-btn" href="' . esc_url( 'mailto:' . $email . '?subject='
				. rawurlencode( 'Волонтёрство: ' . $title ) ) . '">Откликнуться</a>';
		}
		$out .= '</div></div>';
	}
	remove_filter( 'wp_calculate_image_srcset', '__return_empty_array' );
	return $out . '</div>';
} );
