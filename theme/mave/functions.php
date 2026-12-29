<?php
/**
 * MAVE theme: Arabic RTL WooCommerce theme built from the approved Lovable design.
 */

defined( 'ABSPATH' ) || exit;

const MAVE_VERSION = '0.2.0';

/* Store contact (shown in the footer). */
const MAVE_WHATSAPP         = '972569337579';      // international format, digits only
const MAVE_WHATSAPP_DISPLAY = '+972 56-933-7579';
const MAVE_INSTAGRAM        = 'mave.store_1';
const MAVE_INSTAGRAM_URL    = 'https://www.instagram.com/mave.store_1/';

function mave_whatsapp_url( $text = '' ) {
	return 'https://wa.me/' . mave_wa_digits() . ( $text ? '?text=' . rawurlencode( $text ) : '' );
}
/** Design images (hero, categories, gift banner, logo) shipped with the theme. */
function mave_img( $file ) {
	return get_template_directory_uri() . '/assets/img/' . $file;
}

/* ---------- Setup ---------- */
add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'woocommerce', array(
		'thumbnail_image_width' => 800,
		'single_image_width'    => 1100,
	) );
} );

/* ---------- Styles & scripts ---------- */
add_action( 'wp_enqueue_scripts', function () {
	$dir = get_template_directory();
	$uri = get_template_directory_uri();
	$ver = fn( $f ) => MAVE_VERSION . '.' . filemtime( "$dir/$f" ); // cache-buster

	wp_enqueue_style( 'mave-fonts', 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Manrope:wght@400;500;600&family=El+Messiri:wght@400;500;600&family=Tajawal:wght@300;400;500&display=swap', array(), null );
	wp_enqueue_style( 'mave-lovable', "$uri/assets/lovable.css", array(), $ver( 'assets/lovable.css' ) );
	wp_enqueue_style( 'mave-rtl', "$uri/assets/rtl.css", array( 'mave-lovable' ), $ver( 'assets/rtl.css' ) );
	wp_enqueue_style( 'mave-theme', "$uri/assets/theme.css", array( 'mave-rtl' ), $ver( 'assets/theme.css' ) );
	wp_enqueue_script( 'mave', "$uri/assets/mave.js", array(), $ver( 'assets/mave.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script( 'mave', 'maveShop', array(
		'add'  => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( 'add_to_cart' ) : '',
		'cart' => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '',
	) );
} );

// WooCommerce's own look is replaced by the design, except on cart / checkout / account
add_filter( 'woocommerce_enqueue_styles', function ( $styles ) {
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		unset( $styles['woocommerce-general'] ); // its purple buttons and boxes: theme.css draws these instead
		return $styles;
	}
	return array();
} );

/* ---------- Helpers ---------- */
function mave_shop_url() {
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
}

function mave_category_url( $slug ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	return $term ? get_term_link( $term ) : mave_shop_url();
}

/** Categories in the store's order (the order set by setup/backend-setup.php), without "uncategorized". */
function mave_categories() {
	$terms = get_terms( array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => false,
		'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
	) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	// By the store's order. A category the manager just added has no order yet: it goes last.
	$place = function ( $t ) {
		$o = get_term_meta( $t->term_id, 'order', true );
		return '' === $o ? 100000 + $t->term_id : (int) $o;
	};
	usort( $terms, fn( $a, $b ) => $place( $a ) <=> $place( $b ) );
	return $terms;
}

/** Category image: the one set in the dashboard, else the design's image for that category. */
function mave_category_image( $term ) {
	$id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( $id ) {
		return wp_get_attachment_image_url( $id, 'medium_large' );
	}
	$design = array(
		'bags'            => 'category-bags-sm.webp',
		'beauty-makeup'   => 'category-beauty-sm.webp',
		'accessories'     => 'category-accessories-sm.webp',
		'shawls-scarves'  => 'category-shawls-sm.webp',
		'cups-drinkware'  => 'category-cups-sm.webp',
		'lifestyle-gifts' => 'category-lifestyle-sm.webp',
	);
	return isset( $design[ $term->slug ] ) ? mave_img( $design[ $term->slug ] ) : wc_placeholder_img_src( 'large' );
}

function mave_logo_url() {
	return mave_img( 'MAVE-logo-sm.webp' ); // without the small tagline under the logo
}

/** Price as in the design: current price, then the old price struck through. */
function mave_price( $product, $with_badge = false ) {
	if ( '' === $product->get_price() ) {
		return '';
	}
	$off = $with_badge ? mave_sale_percent( $product ) : 0;
	$tag = $off ? '<span class="mave-off">خصم ' . $off . '%</span>' : '';
	if ( $product->is_type( 'variable' ) ) {
		$prices = $product->get_variation_prices( true );
		if ( ! $prices['price'] ) {
			return '';
		}
		$min  = min( $prices['price'] );
		$max  = max( $prices['price'] );
		$now  = $min === $max ? wc_price( $min ) : wc_price( $min ) . ' – ' . wc_price( $max );
		$html = '<span>' . $now . '</span>';
		$reg  = min( $prices['regular_price'] );
		if ( $product->is_on_sale() && $min === $max && (float) $reg > (float) $min ) {
			$html .= '<span class="text-muted-foreground line-through">' . wc_price( $reg ) . '</span>';
		}
		return $html . $tag;
	}
	$html = '<span>' . wc_price( wc_get_price_to_display( $product ) ) . '</span>';
	if ( $product->is_on_sale() ) {
		$html .= '<span class="text-muted-foreground line-through">' . wc_price( wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) ) ) . '</span>';
	}
	return $html . $tag;
}

/** Biggest discount on a product, in whole percent (0 when not on sale). */
function mave_sale_percent( $product ) {
	if ( ! $product->is_on_sale() ) {
		return 0;
	}
	$pairs = array();
	if ( $product->is_type( 'variable' ) ) {
		$prices = $product->get_variation_prices( true );
		foreach ( $prices['regular_price'] as $id => $reg ) {
			$pairs[] = array( (float) $reg, (float) $prices['price'][ $id ] );
		}
	} else {
		$pairs[] = array( (float) $product->get_regular_price(), (float) $product->get_price() );
	}
	$best = 0;
	foreach ( $pairs as [ $reg, $now ] ) {
		if ( $reg > 0 && $now < $reg ) {
			$best = max( $best, (int) round( ( $reg - $now ) / $reg * 100 ) );
		}
	}
	return $best;
}

/** First category name of a product (shown above the name on cards). */
function mave_product_category( $product ) {
	$terms = get_the_terms( $product->get_id(), 'product_cat' );
	return ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : '';
}

function mave_card( $product ) {
	if ( $product ) {
		get_template_part( 'parts/product-card', null, array( 'product' => $product ) );
	}
}

/** Lucide icons used by the design (same paths as Lovable). */
function mave_icon( $name, $class = 'size-4', $stroke = '2' ) {
	$paths = array(
		'search'        => '<path d="m21 21-4.34-4.34"></path><circle cx="11" cy="11" r="8"></circle>',
		'user-round'    => '<circle cx="12" cy="8" r="5"></circle><path d="M20 21a8 8 0 0 0-16 0"></path>',
		'shopping-bag'  => '<path d="M16 10a4 4 0 0 1-8 0"></path><path d="M3.103 6.034h17.794"></path><path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z"></path>',
		'menu'          => '<path d="M4 5h16"></path><path d="M4 12h16"></path><path d="M4 19h16"></path>',
		'x'             => '<path d="M18 6 6 18"></path><path d="m6 6 12 12"></path>',
		'chevron-down'  => '<path d="m6 9 6 6 6-6"></path>',
		'arrow-right'   => '<path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path>',
		'arrow-left'    => '<path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path>',
		'arrow-up-right' => '<path d="M7 7h10v10"></path><path d="M7 17 17 7"></path>',
		'plus'          => '<path d="M5 12h14"></path><path d="M12 5v14"></path>',
		'minus'         => '<path d="M5 12h14"></path>',
		'sliders-horizontal' => '<path d="M10 5H3"></path><path d="M12 19H3"></path><path d="M14 3v4"></path><path d="M16 17v4"></path><path d="M21 12h-9"></path><path d="M21 19h-5"></path><path d="M21 5h-7"></path><path d="M8 10v4"></path><path d="M8 12H3"></path>',
	);
	return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . esc_attr( $stroke ) . '" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-' . esc_attr( $name ) . ' ' . esc_attr( $class ) . '" aria-hidden="true">' . ( $paths[ $name ] ?? '' ) . '</svg>';
}

/* ---------- Product photos on the MAVE background (automatic) ---------- */
require_once __DIR__ . '/inc/product-photo.php';

/* ---------- Dashboard for the store owner ---------- */
require_once __DIR__ . '/inc/admin.php';

/* ---------- New order → WhatsApp to the manager ---------- */
require_once __DIR__ . '/inc/notifications.php';

/* ---------- The manager's phone panel at /manage ---------- */
require_once __DIR__ . '/inc/site-content.php';
require_once __DIR__ . '/inc/manager.php';
require_once __DIR__ . '/inc/manager-extra.php';
require_once __DIR__ . '/inc/push.php';
require_once __DIR__ . '/inc/mail.php';
require_once __DIR__ . '/inc/vault.php';
require_once __DIR__ . '/inc/demo.php';
require_once __DIR__ . '/inc/backup.php';

/* ---------- Order form details, delivery areas, speed ---------- */
require_once __DIR__ . '/inc/checkout.php';
require_once __DIR__ . '/inc/speed.php';

/* ---------- WooCommerce behaviour ---------- */

// Cart count in the header updates after "quick add" without a reload
add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
	ob_start();
	mave_cart_count();
	$fragments['span.mave-cart-count'] = ob_get_clean();
	return $fragments;
} );

function mave_cart_count() {
	$n = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
	printf(
		'<span class="mave-cart-count absolute -top-0.5 -left-0.5 flex size-4 items-center justify-center rounded-full bg-primary text-[0.55rem] text-primary-foreground%s">%d</span>',
		$n ? '' : ' hidden',
		$n
	);
}

// 12 products per page on the shop
add_filter( 'loop_shop_per_page', fn() => 12 );

// The design shows its own breadcrumbs / titles / result count
remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );

// Store search (header / shop) shows products in the shop layout
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && $q->is_search() && empty( $_GET['post_type'] ) ) {
		$q->set( 'post_type', 'product' );
	}
} );

// Address format for Palestine / Inside (WooCommerce re-applies it in the browser when the area
// changes, so labels and order must match the order form above): no postcode, state or last name.
function mave_address_locale( $f = array() ) {
	$f['first_name'] = array( 'label' => 'الاسم الكامل', 'priority' => 10, 'required' => true );
	$f['phone']      = array( 'label' => 'رقم الجوال', 'priority' => 20, 'required' => true, 'placeholder' => '0591234567' );
	$f['last_name']  = array( 'required' => false, 'hidden' => true );
	$f['company']    = array( 'required' => false, 'hidden' => true );
	$f['country']    = array( 'label' => 'المنطقة', 'priority' => 30, 'required' => true );
	$f['city']       = array( 'label' => 'المدينة / البلدة', 'priority' => 40, 'required' => true );
	$f['address_1']  = array( 'label' => 'العنوان بالتفصيل', 'priority' => 50, 'required' => true, 'placeholder' => 'الحي، الشارع، أقرب معلم' );
	$f['address_2']  = array( 'required' => false, 'hidden' => true );
	$f['state']      = array( 'required' => false, 'hidden' => true );
	$f['postcode']   = array( 'required' => false, 'hidden' => true );
	return $f;
}
add_filter( 'woocommerce_get_country_locale', function ( $locale ) {
	foreach ( array( 'PS', 'IL' ) as $c ) {
		$locale[ $c ] = mave_address_locale( $locale[ $c ] ?? array() );
	}
	return $locale;
} );
add_filter( 'woocommerce_get_country_locale_default', 'mave_address_locale' );
// "Billing & Shipping" heading → delivery details
add_filter( 'gettext', function ( $t, $text, $domain ) {
	if ( 'woocommerce' === $domain && ( 'Billing &amp; Shipping' === $text || 'Billing details' === $text ) ) {
		return 'معلومات التوصيل';
	}
	if ( 'woocommerce' === $domain && 'Billing address' === $text ) {
		return 'عنوان التوصيل';
	}
	return $t;
}, 10, 3 );

/* ---------- Order form (checkout) ----------
 * Classic checkout (set up by setup/backend-setup.php): what the courier needs, in this order:
 * full name, mobile (with its WhatsApp prefix), area, city, detailed address, all required. No e-mail.
 * The delivery address is the same as these details (no separate shipping form).
 */
add_filter( 'woocommerce_checkout_fields', function ( $fields ) {
	foreach ( array( 'billing_last_name', 'billing_company', 'billing_address_2', 'billing_postcode', 'billing_state', 'billing_email' ) as $k ) {
		unset( $fields['billing'][ $k ] );
	}
	$set = array(
		'billing_first_name' => array( 'الاسم الكامل', 10, true, 'text', 'name', '' ),
		'billing_phone'      => array( 'رقم الجوال', 20, true, 'tel', 'tel', '0591234567' ),
		'billing_country'    => array( 'المنطقة', 30, true, 'country', 'country', '' ),
		'billing_city'       => array( 'المدينة / البلدة', 40, true, 'text', 'address-level2', '' ),
		'billing_address_1'  => array( 'العنوان بالتفصيل', 50, true, 'text', 'street-address', 'الحي، الشارع، أقرب معلم' ),
	);
	foreach ( $set as $key => $f ) {
		if ( ! isset( $fields['billing'][ $key ] ) ) {
			continue;
		}
		$fields['billing'][ $key ] = array_merge( $fields['billing'][ $key ], array(
			'label'        => $f[0],
			'priority'     => $f[1],
			'required'     => $f[2],
			'type'         => $f[3],
			'autocomplete' => $f[4],
			'placeholder'  => $f[5],
			'class'        => array( 'form-row-wide' ),
		) );
	}
	if ( isset( $fields['order']['order_comments'] ) ) {
		$fields['order']['order_comments']['label']       = 'ملاحظات على الطلب';
		$fields['order']['order_comments']['placeholder'] = 'مثلاً: وقت مناسب للتوصيل';
	}
	return $fields;
}, 20 );
// The country's address format must not bring back the removed fields or relabel ours
add_filter( 'woocommerce_default_address_fields', function ( $f ) {
	foreach ( array( 'last_name', 'company', 'address_2', 'postcode', 'state' ) as $k ) {
		if ( isset( $f[ $k ] ) ) {
			$f[ $k ]['required'] = false;
		}
	}
	return $f;
} );
add_filter( 'woocommerce_checkout_required_field_notice', function ( $notice, $label ) {
	$label = trim( preg_replace( '/^(فوترة|الفوترة|Billing)\s+/u', '', wp_strip_all_tags( $label ) ) ); // WooCommerce prefixes "Billing"
	return sprintf( 'الرجاء كتابة %s', '<strong>' . esc_html( $label ) . '</strong>' );
}, 10, 2 );

// Signing in from the store's "my account" page: the manager lands on her dashboard
add_filter( 'woocommerce_login_redirect', function ( $redirect, $user ) {
	return ( $user instanceof WP_User && user_can( $user, 'manage_woocommerce' ) ) ? mave_manage_url() : $redirect;
}, 10, 2 );
// …and WooCommerce must not keep her out of the dashboard
add_filter( 'woocommerce_prevent_admin_access', function ( $prevent ) {
	return current_user_can( 'manage_woocommerce' ) ? false : $prevent;
} );

// Country names in the store's own words (delivery areas: West Bank & Jerusalem, Inside)
add_filter( 'woocommerce_countries', function ( $countries ) {
	$countries['PS'] = 'الضفة الغربية والقدس';
	$countries['IL'] = 'الداخل';
	return $countries;
} );

// Options (colour, size…) are never pre-chosen: the customer picks them herself, so nobody
// buys a colour by accident. Adding to cart without choosing shows "الرجاء اختيار …" (mave.js).
add_filter( 'woocommerce_product_get_default_attributes', '__return_empty_array' );

// Arabic labels for WooCommerce buttons that the design shows
add_filter( 'woocommerce_product_single_add_to_cart_text', fn() => 'أضيفي إلى السلة' );

// The store's icon on every page (browser tab, "add to home screen"), unless one is chosen in WordPress
add_filter( 'get_site_icon_url', function ( $url, $size ) {
	if ( $url && false === strpos( $url, 'images/w-logo' ) ) { // not WordPress's own W
		return $url;
	}
	return mave_img( $size <= 48 ? 'tab-48.png' : ( $size <= 180 ? 'mave-app-180.png' : ( $size <= 192 ? 'mave-app-192.png' : 'mave-app-512.png' ) ) );
}, 10, 2 );
add_action( 'wp_head', function () {
	echo '<meta name="apple-mobile-web-app-title" content="MAVE"><meta name="application-name" content="MAVE">' . "\n";
	echo '<link rel="manifest" crossorigin="use-credentials" href="' . esc_url( get_template_directory_uri() . '/assets/app/store.css' ) . '">' . "\n";
} );
add_action( 'login_head', function () { // the manager may add the app from the sign-in page
	echo '<meta name="apple-mobile-web-app-title" content="MAVE"><link rel="manifest" crossorigin="use-credentials" href="' . esc_url( get_template_directory_uri() . '/assets/app/panel.css' ) . '">' . "\n";
} );
