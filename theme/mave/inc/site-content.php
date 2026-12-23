<?php
/**
 * Store texts and photos the manager edits from the phone panel (المزيد ← الصفحة الرئيسية والكتابات):
 * homepage sections, the top bar, the footer and the contact details.
 * Saved in one option; an empty field falls back to the approved design's wording.
 */

const MAVE_SITE_OPTION = 'mave_site_text';

/** Editable fields, grouped as they appear on the page. Type: text, area, img or cat. */
function mave_site_fields() {
	return array(
		'hero'   => array( 'الواجهة الأولى (أول ما يفتح الموقع)', array(
			'hero_img'     => array( 'img', 'الصورة', 'hero-still-life.webp' ),
			'hero_eyebrow' => array( 'text', 'السطر الصغير فوق', 'MAVE — مختارات كل يوم' ),
			'hero_title1'  => array( 'text', 'العنوان الكبير', 'تفاصيل صغيرة.' ),
			'hero_title2'  => array( 'text', 'السطر التاني من العنوان (بالذهبي)', 'مختارة بعناية.' ),
			'hero_text'    => array( 'area', 'الجملة تحت العنوان', 'اكتشفي الأزياء والجمال وأساسيات كل يوم التي تجعل كل يوم مميزاً.' ),
			'hero_button'  => array( 'text', 'كتابة الزر', 'اكتشفي المجموعة' ),
		) ),
		'cats'   => array( 'قسم «تسوّقي حسب القسم»', array(
			'cats_eyebrow' => array( 'text', 'السطر الصغير', 'تسوّقي حسب القسم' ),
			'cats_title'   => array( 'text', 'العنوان', 'اكتشفي جمالك على طريقتك' ),
			'cats_note'    => array( 'text', 'الجملة الجانبية (بالكمبيوتر)', 'مختارات لكل لحظة من يومك.' ),
		) ),
		'new'    => array( 'قسم «وصل حديثاً»', array(
			'new_eyebrow' => array( 'text', 'السطر الصغير', 'وصل حديثاً' ),
			'new_title'   => array( 'text', 'العنوان', 'جديد يستحق الانتباه' ),
			'new_text'    => array( 'area', 'الجملة', 'تفاصيل صغيرة جديدة لخزانتك، ولروتين جمالك، ولبيتك.' ),
		) ),
		'gift'   => array( 'بنر الهدايا', array(
			'gift_img'     => array( 'img', 'الصورة', 'editorial-gifting.webp' ),
			'gift_badge'   => array( 'text', 'الكتابة على الصورة', 'دفتر الهدايا · العدد 01' ),
			'gift_eyebrow' => array( 'text', 'السطر الصغير', 'فنّ اللفتة الصغيرة' ),
			'gift_title1'  => array( 'text', 'العنوان', 'لهم.' ),
			'gift_title2'  => array( 'text', 'السطر التاني من العنوان', 'أو ببساطة، لكِ.' ),
			'gift_text'    => array( 'area', 'الجملة', 'هدايا مختارة بعناية لمناسبات الحياة الصغيرة — وللأيام التي تستحق شيئاً خاصاً بها.' ),
			'gift_button'  => array( 'text', 'كتابة الزر', 'اكتشفي الهدايا' ),
			'gift_cat'     => array( 'cat', 'الزر بيفتح قسم', 'lifestyle-gifts' ),
		) ),
		'best'   => array( 'قسم «الأكثر حبّاً»', array(
			'best_eyebrow' => array( 'text', 'السطر الصغير', 'الأكثر حبّاً' ),
			'best_title'   => array( 'text', 'العنوان', 'مفضّلات كل يوم' ),
			'best_text'    => array( 'area', 'الجملة', 'مختارات من الأكثر مبيعاً، بجمال لا يبهت مع الوقت.' ),
		) ),
		'quote'  => array( 'الاقتباس والمميزات (آخر الصفحة)', array(
			'quote_eyebrow' => array( 'text', 'السطر الصغير', 'تجربة MAVE' ),
			'quote1'        => array( 'area', 'الاقتباس', 'أجمل الأشياء غالباً أصغرها —' ),
			'quote2'        => array( 'area', 'تكملة الاقتباس (بالذهبي)', 'نختارها بعناية، ونحبّها كل يوم.' ),
			'f1_title'      => array( 'text', 'الميزة ١', 'اختيار مدروس' ),
			'f1_text'       => array( 'area', 'شرح الميزة ١', 'مجموعة متناسقة من الأزياء والجمال وأساسيات الحياة اليومية.' ),
			'f2_title'      => array( 'text', 'الميزة ٢', 'لمسة شخصية' ),
			'f2_text'       => array( 'area', 'شرح الميزة ٢', 'قطع يسهل أن تصبح لكِ، ويجمل أن تُهدى.' ),
			'f3_title'      => array( 'text', 'الميزة ٣', 'تقديم أنيق' ),
			'f3_text'       => array( 'area', 'شرح الميزة ٣', 'تغليف نهتمّ به بنفس عناية الاختيار.' ),
		) ),
		'footer' => array( 'أسفل الموقع والتواصل', array(
			'footer_tagline' => array( 'text', 'الجملة تحت اللوجو', 'تفاصيل صغيرة، مختارة بعناية.' ),
			'footer_text'    => array( 'area', 'النبذة', 'مختارات مدروسة من الأزياء والجمال وقطع كل يوم، تجتمع ببساطة وأناقة.' ),
			'footer_bottom'  => array( 'text', 'السطر الأخير', 'الدفع عند الاستلام · توصيل لكل الضفة' ),
			'whatsapp'       => array( 'text', 'رقم الواتساب', MAVE_WHATSAPP_DISPLAY ),
			'instagram'      => array( 'text', 'حساب الإنستغرام (بدون @)', MAVE_INSTAGRAM ),
		) ),
	);
}

/** Flat list: key => array( type, label, default ). */
function mave_site_field_list() {
	static $flat = null;
	if ( null === $flat ) {
		$flat = array();
		foreach ( mave_site_fields() as $group ) {
			$flat += $group[1];
		}
	}
	return $flat;
}

function mave_site_saved() {
	$saved = get_option( MAVE_SITE_OPTION, array() );
	return is_array( $saved ) ? $saved : array();
}

/** A text (or category slug) as the store shows it. */
function mave_t( $key ) {
	$saved  = mave_site_saved();
	$fields = mave_site_field_list();
	if ( isset( $saved[ $key ] ) && '' !== trim( (string) $saved[ $key ] ) ) {
		return (string) $saved[ $key ];
	}
	return isset( $fields[ $key ] ) ? $fields[ $key ][2] : '';
}

/** A photo's URL: the uploaded one, or the design's original. */
function mave_site_img( $key ) {
	$saved = mave_site_saved();
	if ( ! empty( $saved[ $key ] ) ) {
		$url = wp_get_attachment_image_url( (int) $saved[ $key ], 'full' );
		if ( $url ) {
			return $url;
		}
	}
	$fields = mave_site_field_list();
	return mave_img( $fields[ $key ][2] );
}

/** WhatsApp number in wa.me form: 0569… → 972569…, +972 56-… → 97256…. */
function mave_wa_digits() {
	$d = preg_replace( '/\D+/', '', strtr( mave_t( 'whatsapp' ), array_combine( array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ), range( 0, 9 ) ) ) );
	if ( 0 === strpos( $d, '00' ) ) {
		$d = substr( $d, 2 );
	} elseif ( 0 === strpos( $d, '0' ) ) {
		$d = '972' . substr( $d, 1 );
	}
	return $d ?: MAVE_WHATSAPP;
}

function mave_instagram_handle() {
	return ltrim( trim( mave_t( 'instagram' ) ), '@' );
}

function mave_instagram_url() {
	return 'https://www.instagram.com/' . rawurlencode( mave_instagram_handle() ) . '/';
}

/* ---- Store pages as plain text for the phone ----
 * "## " starts a heading, "- " a list line, a blank line splits paragraphs,
 * and a link is written as: الكلمة (https://…).
 */

function mave_page_inline_to_text( $html ) {
	$html = preg_replace_callback( '#<a\s[^>]*href="([^"]+)"[^>]*>(.*?)</a>#is', function ( $m ) {
		return wp_strip_all_tags( $m[2] ) . ' (' . html_entity_decode( $m[1] ) . ')';
	}, $html );
	return trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) );
}

function mave_page_to_text( $content ) {
	$out = array();
	foreach ( parse_blocks( $content ) as $b ) {
		$html = $b['innerHTML'] ?? '';
		if ( 'core/heading' === $b['blockName'] ) {
			$out[] = '## ' . mave_page_inline_to_text( $html );
		} elseif ( 'core/list' === $b['blockName'] ) {
			$items = array();
			$src   = $b['innerBlocks'] ? implode( '', array_map( function ( $i ) {
				return $i['innerHTML'];
			}, $b['innerBlocks'] ) ) : $html;
			preg_match_all( '#<li[^>]*>(.*?)</li>#is', $src, $m );
			foreach ( $m[1] as $li ) {
				$items[] = '- ' . mave_page_inline_to_text( $li );
			}
			$out[] = implode( "\n", $items );
		} elseif ( $b['blockName'] || '' !== trim( $html ) ) {
			$text = mave_page_inline_to_text( $html ?: render_block( $b ) );
			if ( '' !== $text ) {
				$out[] = $text;
			}
		}
	}
	return implode( "\n\n", $out );
}

function mave_page_inline_to_html( $text ) {
	$html = esc_html( trim( $text ) );
	return preg_replace_callback( '#([^()\n:،]+?)\s*\((https?://[^\s)]+)\)#u', function ( $m ) {
		$label = trim( $m[1] );
		$lead  = preg_match( '/^\s+/u', $m[1] ) ? ' ' : '';
		$dir   = preg_match( '/^[@+\d\s\-.a-z_]+$/i', $label ) ? ' dir="ltr"' : '';
		return $lead . '<a href="' . esc_url( html_entity_decode( $m[2] ) ) . '"' . $dir . '>' . $label . '</a>';
	}, $html );
}

function mave_text_to_page( $text ) {
	$text   = str_replace( "\r", '', $text );
	$blocks = array();
	foreach ( preg_split( '/\n\s*\n/', trim( $text ) ) as $chunk ) {
		$lines = array_values( array_filter( array_map( 'trim', explode( "\n", $chunk ) ), 'strlen' ) );
		if ( ! $lines ) {
			continue;
		}
		$para = array();
		$list = array();
		$flush_para = function () use ( &$para, &$blocks ) {
			if ( $para ) {
				$blocks[] = "<!-- wp:paragraph -->\n<p>" . implode( '<br>', array_map( 'mave_page_inline_to_html', $para ) ) . "</p>\n<!-- /wp:paragraph -->";
				$para = array();
			}
		};
		$flush_list = function () use ( &$list, &$blocks ) {
			if ( $list ) {
				$li = '';
				foreach ( $list as $item ) {
					$li .= "<!-- wp:list-item -->\n<li>" . mave_page_inline_to_html( $item ) . "</li>\n<!-- /wp:list-item -->\n";
				}
				$blocks[] = "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . $li . "</ul>\n<!-- /wp:list -->";
				$list = array();
			}
		};
		foreach ( $lines as $line ) {
			if ( preg_match( '/^\[[^\[\]]+\]$/u', $line ) ) {
				$flush_para();
				$flush_list();
				$blocks[] = "<!-- wp:shortcode -->\n" . esc_html( $line ) . "\n<!-- /wp:shortcode -->";
			} elseif ( 0 === strpos( $line, '#' ) ) {
				$flush_para();
				$flush_list();
				$blocks[] = "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . mave_page_inline_to_html( ltrim( $line, '# ' ) ) . "</h2>\n<!-- /wp:heading -->";
			} elseif ( preg_match( '/^[-•*]\s*(.+)$/u', $line, $m ) ) {
				$flush_para();
				$list[] = $m[1];
			} else {
				$flush_list();
				$para[] = $line;
			}
		}
		$flush_para();
		$flush_list();
	}
	return implode( "\n\n", $blocks );
}

/**
 * [أسعار_التوصيل] in a page: the delivery areas that are on, with today's prices
 * from التوصيل وأسعاره, so the pages never show an old price.
 */
const MAVE_DELIVERY_TAG = 'أسعار_التوصيل';

add_shortcode( MAVE_DELIVERY_TAG, function () {
	if ( ! function_exists( 'mave_manage_delivery_methods' ) ) {
		return '';
	}
	$li = '';
	foreach ( mave_manage_delivery_methods() as $m ) {
		if ( $m->is_enabled() ) {
			$li .= '<li>' . esc_html( $m->get_title() ) . ': ' . wp_strip_all_tags( wc_price( (float) $m->get_option( 'cost' ) ) ) . '</li>';
		}
	}
	return $li ? '<ul class="wp-block-list">' . $li . '</ul>' : '';
} );

/** Text pages the manager can edit (not cart, checkout, account or shop). */
function mave_editable_pages() {
	$skip = array_filter( array_map( 'wc_get_page_id', array( 'cart', 'checkout', 'myaccount', 'shop' ) ) );
	return get_pages( array( 'exclude' => $skip, 'sort_column' => 'menu_order,post_title', 'post_status' => 'publish,draft' ) );
}
