<?php
/**
 * المتجر على الجوال: a simple, phone-first panel for the store manager at /manage.
 *
 * Laid out like the admin of the earlier store: الرئيسية، الطلبات، المنتجات، الأقسام، المزيد,
 * as bottom tabs, in the store's own look. Everything it changes goes through WooCommerce,
 * so the full WordPress dashboard (linked from المزيد) always shows the same data.
 * Only users who can manage WooCommerce get in. Every change is a POST with a nonce.
 */

defined( 'ABSPATH' ) || exit;

const MAVE_MANAGE_SLUG   = 'manage';
const MAVE_MANAGE_RULES  = 1; // bump to re-flush the rewrite rule
const MAVE_COLOUR        = 'اللون';

require_once __DIR__ . '/manager-views.php';

function mave_manage_url( $view = '', $args = array() ) {
	$url = home_url( '/' . MAVE_MANAGE_SLUG . '/' );
	if ( $view ) {
		$args = array( 'v' => $view ) + $args;
	}
	return $args ? add_query_arg( array_map( 'rawurlencode', $args ), $url ) : $url;
}

/* ---------- /manage address ---------- */
add_action( 'init', function () {
	add_rewrite_rule( '^' . MAVE_MANAGE_SLUG . '/?$', 'index.php?mave_manage=1', 'top' );
	if ( (int) get_option( 'mave_manage_rules' ) !== MAVE_MANAGE_RULES ) {
		flush_rewrite_rules( false );
		update_option( 'mave_manage_rules', MAVE_MANAGE_RULES );
	}
} );
add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'mave_manage';
	return $vars;
} );

// The panel's own ?cat=… and ?page=… must not make WordPress look for (and miss) a blog page
add_filter( 'request', fn( $q ) => empty( $q['mave_manage'] ) ? $q : array( 'mave_manage' => 1 ) );

/* ---------- Order statuses in the store's words, plus "قيد التوصيل" ---------- */
add_action( 'init', function () {
	register_post_status( 'wc-shipping', array(
		'label'                     => 'قيد التوصيل',
		'public'                    => false,
		'exclude_from_search'       => false,
		'show_in_admin_all_list'    => true,
		'show_in_admin_status_list' => true,
		/* translators: %s: number of orders */
		'label_count'               => _n_noop( 'قيد التوصيل <span class="count">(%s)</span>', 'قيد التوصيل <span class="count">(%s)</span>' ),
	) );
} );
add_filter( 'wc_order_statuses', function ( $statuses ) {
	$out = array();
	foreach ( $statuses as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'wc-processing' === $key ) {
			$out['wc-shipping'] = 'قيد التوصيل';
		}
	}
	$out['wc-processing'] = 'جديد';
	$out['wc-completed']  = 'تم التسليم';
	$out['wc-cancelled']  = 'ملغي';
	return $out;
} );
// "قيد التوصيل" counts as a sale in reports, and its stock stays taken
add_filter( 'woocommerce_reports_order_statuses', function ( $s ) {
	if ( is_array( $s ) && in_array( 'processing', $s, true ) ) {
		$s[] = 'shipping';
	}
	return $s;
} );
add_filter( 'woocommerce_valid_order_statuses_for_order_again', fn( $s ) => array_merge( $s, array( 'shipping' ) ) );

/* ---------- The manager's way in: profile icon, login, "my account" all lead here ---------- */
add_filter( 'show_admin_bar', function ( $show ) {
	return get_query_var( 'mave_manage' ) ? false : $show;
} );

/* ---------- Router ---------- */
add_action( 'template_redirect', function () {
	if ( ! get_query_var( 'mave_manage' ) ) {
		return;
	}
	$v = sanitize_key( $_GET['v'] ?? '' );
	if ( 'manifest' === $v || 'sw' === $v ) { // the phone asks for these on its own, without the sign-in
		'sw' === $v ? mave_push_worker() : mave_manage_manifest();
		exit;
	}
	nocache_headers();
	status_header( 200 );
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( wp_login_url( mave_manage_url() ) );
		exit;
	}
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'هاي الصفحة لإدارة المتجر بس.', 'MAVE', array( 'response' => 403 ) );
	}
	if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		mave_manage_handle_post();
		exit;
	}
	mave_manage_render();
	exit;
}, 1 );

/** Photos that could not be saved in this request (counted, so the manager is told). */
function mave_manage_photo_failed( $add = 0 ) {
	static $n = 0;
	return $n += $add;
}

/** Redirect back with a short message for the next page. */
function mave_manage_done( $view, $args = array(), $msg = '', $bad = false ) {
	$lost = mave_manage_photo_failed();
	if ( $lost && ! $bad ) {
		$msg = 'انحفظ، بس ' . ( 1 === $lost ? 'في صورة ما انرفعت' : 'في ' . $lost . ' صور ما انرفعوا' ) . '. جرّبي صورة JPG أو PNG، أو أصغر.';
		$bad = true;
	}
	if ( $msg ) {
		set_transient( 'mave_manage_msg_' . get_current_user_id(), array( $msg, $bad ), 60 );
	}
	wp_safe_redirect( mave_manage_url( $view, $args ) );
	exit;
}

function mave_manage_take_msg() {
	$key = 'mave_manage_msg_' . get_current_user_id();
	$msg = get_transient( $key );
	delete_transient( $key );
	return $msg ?: null;
}

function mave_manage_handle_post() {
	if ( ! $_POST && (int) ( $_SERVER['CONTENT_LENGTH'] ?? 0 ) > 0 ) { // more than the server takes in one go: PHP drops everything
		mave_manage_done( '', array(), 'الصور كبيرة كتير على مرة وحدة، وما انحفظ إشي. ارفعي عدد أقل كل مرة.', true );
	}
	if ( ! isset( $_POST['_mave'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_mave'] ) ), 'mave_manage' ) ) {
		mave_manage_done( '', array(), 'انتهت صلاحية الصفحة، جرّبي كمان مرة.', true );
	}
	$do = sanitize_key( $_POST['do'] ?? '' );
	switch ( $do ) {
		case 'order_status':
			mave_manage_order_status();
			break;
		case 'order_note':
			mave_manage_order_note();
			break;
		case 'product_save':
			mave_manage_product_save();
			break;
		case 'product_trash':
			mave_manage_product_trash();
			break;
		case 'cat_save':
			mave_manage_cat_save();
			break;
		case 'cat_delete':
			mave_manage_cat_delete();
			break;
		case 'delivery_save':
			mave_manage_delivery_save();
			break;
		case 'account_save':
			mave_manage_account_save();
			break;
		case 'site_save':
			mave_manage_site_save();
			break;
		case 'page_save':
			mave_manage_page_save();
			break;
		case 'page_trash':
			mave_manage_page_trash();
			break;
		case 'page_restore':
			mave_manage_page_restore();
			break;
		case 'picks_save':
			mave_manage_picks_save();
			break;
		case 'wa_save':
			mave_manage_wa_save();
			break;
		case 'mail_save':
			mave_mail_save();
			break;
		case 'push_on':
		case 'push_off':
		case 'push_test':
			mave_push_handle( $do );
			break;
		case 'photo_fix':
			wp_send_json( array( 'left' => mave_photo_fix_step() ) );
			break;
	}
	mave_manage_done( '' );
}

/* ---------- Orders ---------- */
const MAVE_ORDER_STEPS = array( 'processing', 'shipping', 'completed', 'cancelled' );

function mave_manage_order_status() {
	$order  = wc_get_order( absint( $_POST['id'] ?? 0 ) );
	$status = sanitize_key( $_POST['status'] ?? '' );
	if ( ! $order || ! in_array( $status, MAVE_ORDER_STEPS, true ) ) {
		mave_manage_done( 'orders', array(), 'ما لقيت الطلب.', true );
	}
	$order->update_status( $status, 'من لوحة الجوال: ' );
	$words = array(
		'processing' => 'رجع الطلب لـ«جديد».',
		'shipping'   => 'الطلب صار «قيد التوصيل».',
		'completed'  => 'تمام! الطلب «تم التسليم».',
		'cancelled'  => 'انلغى الطلب، والقطع رجعت للمخزون.',
	);
	mave_manage_done( 'order', array( 'id' => $order->get_id() ), $words[ $status ] );
}

function mave_manage_order_note() {
	$order = wc_get_order( absint( $_POST['id'] ?? 0 ) );
	$note  = sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) );
	if ( $order && $note ) {
		$order->add_order_note( $note, 0, true );
	}
	mave_manage_done( 'order', array( 'id' => $order ? $order->get_id() : 0 ), $note ? 'انحفظت الملاحظة.' : '' );
}

/** wa.me number from a local mobile number (05x… → 9725x…). */
function mave_manage_wa_number( $phone ) {
	$d = preg_replace( '/\D/', '', (string) $phone );
	if ( str_starts_with( $d, '00' ) ) {
		$d = substr( $d, 2 );
	}
	if ( str_starts_with( $d, '0' ) ) {
		$d = '972' . substr( $d, 1 );
	}
	return $d;
}

/* ---------- Photos ---------- */
function mave_manage_media_includes() {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
}

/**
 * Upload one file from $_FILES[$field] (optionally [$field][$index]) and attach it to $post_id.
 * Product photos get the MAVE background automatically (inc/product-photo.php).
 * Returns the attachment id or 0.
 */
function mave_manage_upload( $field, $index = null, $post_id = 0 ) {
	if ( empty( $_FILES[ $field ] ) ) {
		return 0;
	}
	$f = $_FILES[ $field ];
	if ( null !== $index ) {
		if ( ! isset( $f['name'][ $index ] ) ) {
			return 0;
		}
		$f = array(
			'name'     => $f['name'][ $index ],
			'type'     => $f['type'][ $index ],
			'tmp_name' => $f['tmp_name'][ $index ],
			'error'    => $f['error'][ $index ],
			'size'     => $f['size'][ $index ],
		);
	}
	if ( UPLOAD_ERR_NO_FILE === (int) $f['error'] ) {
		return 0;
	}
	if ( UPLOAD_ERR_OK !== (int) $f['error'] || empty( $f['tmp_name'] ) || ! wp_getimagesize( $f['tmp_name'] ) ) {
		mave_manage_photo_failed( 1 );
		return 0;
	}
	mave_manage_media_includes();
	$_FILES['mave_one'] = $f;
	$_REQUEST['post_id'] = $post_id; // tells the photo tool this is a product photo
	$id = media_handle_upload( 'mave_one', $post_id, array(), array( 'test_form' => false, 'mimes' => array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'heic' => 'image/heic' ) ) );
	unset( $_FILES['mave_one'], $_REQUEST['post_id'] );
	if ( is_wp_error( $id ) ) {
		mave_manage_photo_failed( 1 );
		return 0;
	}
	return (int) $id;
}

/* ---------- Products ---------- */
function mave_manage_price( $raw ) {
	$raw = trim( str_replace( array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '٫', ',' ), array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '.', '.' ), (string) $raw ) );
	return '' === $raw ? '' : wc_format_decimal( $raw );
}

function mave_manage_qty( $raw ) {
	$raw = str_replace( array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ), array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' ), (string) $raw );
	return max( 0, (int) $raw );
}

function mave_manage_product_save() {
	$id      = absint( $_POST['id'] ?? 0 );
	$product = $id ? wc_get_product( $id ) : null;
	if ( $id && ( ! $product || $product->is_type( 'variation' ) ) ) {
		mave_manage_done( 'products', array(), 'ما لقيت المنتج.', true );
	}
	$name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	if ( '' === $name ) {
		mave_manage_done( $id ? 'product' : 'product', $id ? array( 'id' => $id ) : array( 'new' => 1 ), 'اكتبي اسم المنتج.', true );
	}

	// Which colours will the product have after this save?
	$existing = array();
	foreach ( (array) ( $_POST['colours'] ?? array() ) as $vid => $row ) {
		$row = wp_unslash( $row );
		if ( empty( $row['remove'] ) && '' !== trim( (string) ( $row['name'] ?? '' ) ) ) {
			$existing[ absint( $vid ) ] = $row;
		} else {
			$existing[ absint( $vid ) ] = null; // to delete
		}
	}
	$new = array();
	foreach ( (array) ( $_POST['new_colours'] ?? array() ) as $i => $row ) {
		$row = wp_unslash( $row );
		if ( '' !== trim( (string) ( $row['name'] ?? '' ) ) ) {
			$new[ (int) $i ] = $row;
		}
	}
	// The same colour twice can't be sold: keep the first
	$twice = false;
	$used  = array();
	foreach ( array_filter( $existing ) as $row ) {
		$used[] = sanitize_text_field( $row['name'] );
	}
	foreach ( $new as $i => $row ) {
		$n = sanitize_text_field( $row['name'] );
		if ( in_array( $n, $used, true ) ) {
			unset( $new[ $i ] );
			$twice = true;
		}
		$used[] = $n;
	}
	$twice       = $twice || count( $used ) !== count( array_unique( $used ) );
	$has_colours = (bool) array_filter( $existing ) || (bool) $new;

	// Simple ↔ with colours
	if ( $has_colours && ( ! $product || ! $product->is_type( 'variable' ) ) ) {
		if ( $id ) {
			wp_set_object_terms( $id, 'variable', 'product_type' );
			$product = new WC_Product_Variable( $id );
		} else {
			$product = new WC_Product_Variable();
		}
	} elseif ( ! $has_colours && ( ! $product || $product->is_type( 'variable' ) ) ) {
		if ( $product && $product->is_type( 'variable' ) ) {
			foreach ( $product->get_children() as $child ) {
				$v = wc_get_product( $child );
				if ( $v ) {
					$v->delete( true );
				}
			}
			wp_set_object_terms( $id, 'simple', 'product_type' );
			$product = new WC_Product_Simple( $id );
		} elseif ( ! $product ) {
			$product = new WC_Product_Simple();
		}
	}

	$price = mave_manage_price( $_POST['price'] ?? '' );
	$sale  = mave_manage_price( $_POST['sale'] ?? '' );
	if ( '' !== $sale && '' !== $price && (float) $sale >= (float) $price ) {
		$sale = ''; // a sale price must be lower
	}
	$product->set_name( $name );
	$product->set_status( empty( $_POST['visible'] ) ? 'draft' : 'publish' );
	$product->set_short_description( wp_kses_post( wp_unslash( $_POST['short'] ?? '' ) ) );
	$product->set_description( wp_kses_post( wp_unslash( $_POST['desc'] ?? '' ) ) );
	$cat = absint( $_POST['cat'] ?? 0 );
	if ( $cat ) {
		$product->set_category_ids( array( $cat ) );
	}
	if ( ! $product->is_type( 'variable' ) ) {
		$product->set_regular_price( $price );
		$product->set_sale_price( $sale );
		$product->set_manage_stock( true );
		$product->set_stock_quantity( mave_manage_qty( $_POST['qty'] ?? 0 ) );
	}
	$product->save();
	$id = $product->get_id();

	// Photos
	$main = mave_manage_upload( 'main_photo', null, $id );
	if ( $main ) {
		$product->set_image_id( $main );
	}
	$gallery = array_map( 'absint', $product->get_gallery_image_ids() );
	$drop    = array_map( 'absint', (array) ( $_POST['gallery_remove'] ?? array() ) );
	$gallery = array_values( array_diff( $gallery, $drop ) );
	if ( ! empty( $_FILES['gallery']['name'] ) && is_array( $_FILES['gallery']['name'] ) ) {
		foreach ( array_keys( $_FILES['gallery']['name'] ) as $i ) {
			$g = mave_manage_upload( 'gallery', $i, $id );
			if ( $g ) {
				$gallery[] = $g;
			}
		}
	}
	$product->set_gallery_image_ids( $gallery );
	$product->save();

	// Colours
	if ( $product->is_type( 'variable' ) ) {
		$key   = sanitize_title( MAVE_COLOUR );
		$names = array();
		foreach ( array_filter( $existing ) as $row ) {
			$names[] = sanitize_text_field( $row['name'] );
		}
		foreach ( $new as $row ) {
			$names[] = sanitize_text_field( $row['name'] );
		}
		$names = array_values( array_unique( $names ) );

		$attrs = array();
		foreach ( $product->get_attributes() as $k => $a ) {
			if ( $k !== $key ) {
				$attrs[ $k ] = $a;
			}
		}
		$colour = new WC_Product_Attribute();
		$colour->set_name( MAVE_COLOUR );
		$colour->set_options( $names );
		$colour->set_visible( true );
		$colour->set_variation( true );
		$colour->set_position( 0 );
		$attrs[ $key ] = $colour;
		$product->set_attributes( $attrs );
		$product->set_default_attributes( array() );
		$product->save();

		$fill = function ( WC_Product_Variation $v, array $row ) use ( $key, $price, $sale ) {
			$v->set_attributes( array( $key => sanitize_text_field( $row['name'] ) ) );
			$own = mave_manage_price( $row['price'] ?? '' );
			$v->set_regular_price( '' !== $own ? $own : $price );
			$v->set_sale_price( '' !== $own ? '' : $sale );
			$v->set_manage_stock( true );
			$v->set_stock_quantity( mave_manage_qty( $row['qty'] ?? 0 ) );
			$v->set_status( 'publish' );
		};
		foreach ( $existing as $vid => $row ) {
			$v = wc_get_product( $vid );
			if ( ! $v || ! $v->is_type( 'variation' ) || (int) $v->get_parent_id() !== $id ) {
				continue;
			}
			if ( null === $row ) {
				$v->delete( true );
				continue;
			}
			$fill( $v, $row );
			$img = mave_manage_upload( 'colour_photo', $vid, $id );
			if ( $img ) {
				$v->set_image_id( $img );
			}
			$v->save();
		}
		foreach ( $new as $i => $row ) {
			$v = new WC_Product_Variation();
			$v->set_parent_id( $id );
			$fill( $v, $row );
			$img = mave_manage_upload( 'new_colour_photo', $i, $id );
			$v->set_image_id( $img ?: $product->get_image_id() );
			$v->save();
		}
		WC_Product_Variable::sync( $id );
		if ( ! $product->get_image_id() ) {
			// no main photo yet: use the first colour's
			$first = wc_get_product( current( wc_get_product( $id )->get_children() ) ?: 0 );
			if ( $first && $first->get_image_id() ) {
				$p = wc_get_product( $id );
				$p->set_image_id( $first->get_image_id() );
				$p->save();
			}
		}
	}
	wc_delete_product_transients( $id );
	if ( $twice ) {
		mave_manage_done( 'product', array( 'id' => $id ), 'انحفظ، بس في لونين بنفس الاسم. كل لون لازم يكون إله اسم لحاله.', true );
	}
	if ( '' === (string) wc_get_product( $id )->get_price() ) {
		mave_manage_done( 'product', array( 'id' => $id ), 'انحفظ، بس بدون سعر. الزبونة ما بتقدر تطلبه لحد ما تحطي سعر.', true );
	}
	mave_manage_done( 'product', array( 'id' => $id ), 'انحفظ المنتج ✓' );
}

function mave_manage_product_trash() {
	$id = absint( $_POST['id'] ?? 0 );
	if ( $id && 'product' === get_post_type( $id ) ) {
		wp_trash_post( $id ); // stays in the bin (سلة المهملات) for 30 days
	}
	mave_manage_done( 'products', array(), 'انحذف المنتج (بيضل بسلة المهملات 30 يوم).' );
}

/* ---------- Categories ---------- */
function mave_manage_cat_save() {
	$id   = absint( $_POST['id'] ?? 0 );
	$name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	if ( '' === $name ) {
		mave_manage_done( 'cat', $id ? array( 'id' => $id ) : array( 'new' => 1 ), 'اكتبي اسم القسم.', true );
	}
	if ( $id ) {
		$r = wp_update_term( $id, 'product_cat', array( 'name' => $name ) );
	} else {
		$r = wp_insert_term( $name, 'product_cat' );
	}
	if ( is_wp_error( $r ) ) {
		mave_manage_done( 'cats', array(), 'في قسم بنفس الاسم.', true );
	}
	$id  = (int) $r['term_id'];
	$img = mave_manage_upload( 'photo', null, 0 );
	if ( $img ) {
		update_term_meta( $id, 'thumbnail_id', $img );
	}
	mave_manage_done( 'cats', array(), 'انحفظ القسم ✓' );
}

function mave_manage_cat_delete() {
	$id = absint( $_POST['id'] ?? 0 );
	if ( $id && (int) get_option( 'default_product_cat' ) !== $id ) {
		wp_delete_term( $id, 'product_cat' );
	}
	mave_manage_done( 'cats', array(), 'انحذف القسم.' );
}

/* ---------- Homepage, footer and contact texts and photos ---------- */
function mave_manage_site_save() {
	$saved  = mave_site_saved();
	$texts  = wp_unslash( (array) ( $_POST['site'] ?? array() ) );
	$resets = (array) ( $_POST['site_reset'] ?? array() );
	foreach ( mave_site_field_list() as $key => $f ) {
		if ( 'img' === $f[0] ) {
			$id = mave_manage_upload( 'site_img_' . $key, null, 0 );
			if ( $id ) {
				$saved[ $key ] = $id;
			} elseif ( ! empty( $resets[ $key ] ) ) {
				unset( $saved[ $key ] );
			}
			continue;
		}
		if ( ! array_key_exists( $key, $texts ) ) {
			continue;
		}
		$v = 'area' === $f[0] ? sanitize_textarea_field( $texts[ $key ] ) : sanitize_text_field( $texts[ $key ] );
		if ( 'cat' === $f[0] ) {
			$v = sanitize_title( $v );
		}
		// Same as the design's wording, or empty: keep following the default.
		if ( '' === trim( $v ) || $v === $f[2] ) {
			unset( $saved[ $key ] );
		} else {
			$saved[ $key ] = $v;
		}
	}
	update_option( MAVE_SITE_OPTION, $saved, true );
	$open = sanitize_key( $_POST['open'] ?? '' );
	mave_manage_done( 'site', $open ? array( 'open' => $open ) : array(), 'انحفظت الكتابات والصور ✓' );
}

/* ---------- Store pages (about, policies, FAQ, contact) ---------- */
function mave_manage_page_save() {
	$page = get_post( absint( $_POST['id'] ?? 0 ) );
	if ( ! $page || 'page' !== $page->post_type || ! in_array( $page->ID, wp_list_pluck( mave_editable_pages(), 'ID' ), true ) ) {
		mave_manage_done( 'pages', array(), 'ما لقيت هاي الصفحة.', true );
	}
	$title = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) );
	if ( '' === $title ) {
		mave_manage_done( 'page', array( 'id' => $page->ID ), 'اكتبي عنوان الصفحة.', true );
	}
	wp_update_post( array(
		'ID'           => $page->ID,
		'post_title'   => $title,
		'post_content' => mave_text_to_page( sanitize_textarea_field( wp_unslash( $_POST['body'] ?? '' ) ) ),
	) );
	mave_manage_done( 'pages', array(), 'انحفظت الصفحة ✓' );
}

/* ---------- Delivery: prices and on/off per area ---------- */
function mave_manage_delivery_methods() {
	$out = array();
	foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
		foreach ( $zone['shipping_methods'] as $m ) {
			if ( 'flat_rate' === $m->id ) {
				$out[ (int) $m->instance_id ] = $m;
			}
		}
	}
	return $out;
}

function mave_manage_delivery_save() {
	global $wpdb;
	$rows = (array) ( $_POST['delivery'] ?? array() );
	foreach ( mave_manage_delivery_methods() as $iid => $m ) {
		$row  = wp_unslash( $rows[ $iid ] ?? array() );
		$cost = mave_manage_price( $row['cost'] ?? $m->get_option( 'cost' ) );
		$m->init_instance_settings();
		$settings         = $m->instance_settings;
		$settings['cost'] = '' === $cost ? '0' : $cost;
		update_option( $m->get_instance_option_key(), $settings, 'yes' );
		$wpdb->update( "{$wpdb->prefix}woocommerce_shipping_zone_methods", array( 'is_enabled' => empty( $row['on'] ) ? 0 : 1 ), array( 'instance_id' => $iid ) );
	}
	WC_Cache_Helper::get_transient_version( 'shipping', true );
	mave_cache_clear();
	mave_manage_done( 'delivery', array(), 'انحفظت أسعار التوصيل ✓' );
}

/* ---------- Her account: name, e-mail, password (current password needed for e-mail / password) ---------- */
function mave_manage_account_save() {
	$user  = wp_get_current_user();
	$name  = sanitize_text_field( wp_unslash( $_POST['display_name'] ?? '' ) );
	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$cur   = (string) wp_unslash( $_POST['current'] ?? '' ); // passwords are not sanitised: any character is allowed
	$new   = (string) wp_unslash( $_POST['pass1'] ?? '' );
	$new2  = (string) wp_unslash( $_POST['pass2'] ?? '' );

	$changes = array( 'ID' => $user->ID );
	if ( $name && $name !== $user->display_name ) {
		$changes['display_name'] = $name;
		$changes['first_name']   = $name;
	}
	$email_changed = $email && strtolower( $email ) !== strtolower( $user->user_email );
	if ( $email_changed || '' !== $new ) {
		if ( '' === $cur || ! wp_check_password( $cur, $user->user_pass, $user->ID ) ) {
			mave_manage_done( 'account', array(), 'كلمة السر الحالية مش صحيحة.', true );
		}
	}
	if ( $email && ! is_email( $email ) ) {
		mave_manage_done( 'account', array(), 'الإيميل مش مكتوب صح.', true );
	}
	if ( $email_changed ) {
		$owner = email_exists( $email );
		if ( $owner && (int) $owner !== (int) $user->ID ) {
			mave_manage_done( 'account', array(), 'هاد الإيميل مستعمل بحساب تاني.', true );
		}
		$changes['user_email'] = $email;
	}
	if ( '' !== $new ) {
		if ( strlen( $new ) < 8 ) {
			mave_manage_done( 'account', array(), 'كلمة السر الجديدة لازم تكون 8 أحرف أو أكتر.', true );
		}
		if ( $new !== $new2 ) {
			mave_manage_done( 'account', array(), 'كلمتين السر الجديدة مش متطابقات.', true );
		}
		$changes['user_pass'] = $new; // WordPress keeps her signed in on this device
	}
	if ( count( $changes ) > 1 ) {
		$r = wp_update_user( $changes );
		if ( is_wp_error( $r ) ) {
			mave_manage_done( 'account', array(), 'ما انحفظ: ' . $r->get_error_message(), true );
		}
		if ( $email_changed && get_option( 'admin_email' ) === $user->user_email ) {
			update_option( 'admin_email', $email ); // site e-mail = where "new order" e-mails go
		}
	}
	mave_manage_done( 'account', array(), count( $changes ) > 1 ? 'انحفظ ✓' : 'ما في تغيير.' );
}

/* ---------- "Add to home screen": opens like an app ---------- */
function mave_manage_manifest() {
	header( 'Content-Type: application/manifest+json; charset=utf-8' );
	echo wp_json_encode( array(
		'name'             => 'MAVE — إدارة المتجر',
		'short_name'       => 'MAVE',
		'lang'             => 'ar',
		'dir'              => 'rtl',
		'start_url'        => mave_manage_url(),
		'scope'            => home_url( '/' ),
		'display'          => 'standalone',
		'background_color' => '#F8F5F0',
		'theme_color'      => '#F8F5F0',
		'icons'            => array(
			array( 'src' => mave_img( 'app-192.png' ), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any' ),
			array( 'src' => mave_img( 'app-512.png' ), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any' ),
			array( 'src' => mave_img( 'app-512.png' ), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable' ),
		),
	), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
}
