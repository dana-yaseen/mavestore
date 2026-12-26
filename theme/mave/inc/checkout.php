<?php
/**
 * Order form details: mobile number with its WhatsApp prefix, only the delivery areas that are on,
 * and no stock numbers shown to customers.
 */

defined( 'ABSPATH' ) || exit;

const MAVE_PHONE_PREFIXES = array( '970', '972' );

function mave_latin_digits( $s ) {
	return strtr( (string) $s, array( '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9' ) );
}

/** Any way of writing the number → array( prefix, 9 digits ): 059…, 59…, +97059…, 0097259… */
function mave_phone_parts( $raw, $prefix = '970' ) {
	$prefix = in_array( $prefix, MAVE_PHONE_PREFIXES, true ) ? $prefix : '970';
	$d      = preg_replace( '/\D+/', '', mave_latin_digits( $raw ) );
	$d      = preg_replace( '/^00/', '', $d );
	if ( preg_match( '/^(970|972)(\d+)$/', $d, $m ) ) {
		$prefix = $m[1];
		$d      = $m[2];
	}
	return array( $prefix, ltrim( $d, '0' ) );
}

/* ---------- Mobile number: prefix list + number in one row ---------- */
add_filter( 'woocommerce_form_field_tel', function ( $field, $key, $args, $value ) {
	if ( 'billing_phone' !== $key || ! is_checkout() ) {
		return $field;
	}
	[ $prefix, $number ] = mave_phone_parts( $value );
	$options             = '';
	foreach ( MAVE_PHONE_PREFIXES as $p ) {
		$options .= '<option value="' . $p . '"' . selected( $prefix, $p, false ) . '>+' . $p . '</option>';
	}
	$html = '<span class="mave-phone" dir="ltr"><select name="mave_phone_prefix" id="mave_phone_prefix" aria-label="مقدمة الواتساب">' . $options . '</select>'
		. '<input type="tel" class="input-text" name="billing_phone" id="billing_phone" inputmode="tel" autocomplete="tel" aria-required="true" placeholder="' . esc_attr( $args['placeholder'] ) . '" value="' . esc_attr( $number ? '0' . $number : '' ) . '"></span>'
		. '<span class="mave-field-note">اختاري مقدمة رقم الواتساب تبعك، عليه منتواصل معك.</span>';
	return preg_replace( '/<input\b[^>]*>/', $html, $field, 1 );
}, 10, 4 );

add_filter( 'woocommerce_checkout_posted_data', function ( $data ) {
	if ( ! empty( $data['billing_phone'] ) ) {
		$prefix                 = sanitize_text_field( wp_unslash( $_POST['mave_phone_prefix'] ?? '970' ) ); // phpcs:ignore WordPress.Security.NonceVerification
		[ $prefix, $number ]    = mave_phone_parts( $data['billing_phone'], $prefix );
		$data['billing_phone'] = '+' . $prefix . $number;
	}
	return $data;
} );
add_action( 'woocommerce_after_checkout_validation', function ( $data, $errors ) {
	if ( ! empty( $data['billing_phone'] ) && ! preg_match( '/^\+97[02]5\d{8}$/', $data['billing_phone'] ) ) {
		$errors->remove( 'billing_phone_validation' );
		$errors->add( 'billing_phone_validation', 'رقم الجوال مش كامل. لازم 10 أرقام، مثلاً <strong dir="ltr">0591234567</strong>', array( 'id' => 'billing_phone' ) );
	}
}, 10, 2 );

/* ---------- Only the delivery areas that are switched on ---------- */

/** Which country code a delivery price belongs to (WooCommerce only knows countries). */
function mave_method_country( $title ) {
	return str_contains( (string) $title, 'داخل' ) ? 'IL' : 'PS';
}

/** Delivery areas that are on: array( array( name, price, country ) ). */
function mave_delivery_areas( $fresh = false ) {
	static $areas = null;
	if ( null === $areas || $fresh ) {
		$areas = array();
		foreach ( mave_manage_delivery_methods() as $m ) {
			if ( $m->is_enabled() ) {
				$title   = $m->get_title();
				$areas[] = array( trim( preg_replace( '/^توصيل\s+/u', '', $title ) ), (float) $m->get_option( 'cost' ), mave_method_country( $title ) );
			}
		}
	}
	return $areas;
}

/** "الضفة 20 ₪، القدس 30 ₪" */
function mave_delivery_line() {
	return implode( '، ', array_map( fn( $a ) => $a[0] . ' ' . wp_strip_all_tags( wc_price( $a[1], array( 'decimals' => floor( $a[1] ) === $a[1] ? 0 : 2 ) ) ), mave_delivery_areas() ) );
}

function mave_only_enabled_areas( $countries ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $countries;
	}
	$names = array();
	foreach ( mave_delivery_areas() as $a ) {
		$names[ $a[2] ][] = $a[0];
	}
	if ( ! $names ) {
		return $countries; // everything is off: the order form then says there is no delivery
	}
	$out = array();
	foreach ( $countries as $code => $label ) {
		if ( isset( $names[ $code ] ) ) {
			$out[ $code ] = implode( ' و', $names[ $code ] );
		}
	}
	return $out ?: $countries;
}
add_filter( 'woocommerce_countries_allowed_countries', 'mave_only_enabled_areas' );
add_filter( 'woocommerce_countries_shipping_countries', 'mave_only_enabled_areas' );

// An area remembered from an earlier visit may be off now
add_filter( 'woocommerce_checkout_get_value', function ( $value, $input ) {
	if ( 'billing_country' === $input ) {
		$allowed = WC()->countries->get_allowed_countries();
		$now     = $value ?: ( WC()->customer ? WC()->customer->get_billing_country() : '' );
		return isset( $allowed[ $now ] ) ? $now : (string) array_key_first( $allowed );
	}
	return $value;
}, 10, 2 );

// Each area sees its own delivery price only
add_filter( 'woocommerce_package_rates', function ( $rates, $package ) {
	$country = $package['destination']['country'] ?? '';
	return array_filter( $rates, fn( $r ) => ! in_array( $country, array( 'PS', 'IL' ), true ) || mave_method_country( $r->get_label() ) === $country );
}, 10, 2 );

/* ---------- Stock numbers are for the manager only ---------- */
add_filter( 'woocommerce_get_availability_text', function ( $text, $product ) {
	return $product->is_in_stock() ? '' : 'نفدت الكمية';
}, 10, 2 );
add_filter( 'gettext_woocommerce', function ( $t, $text ) {
	if ( ! is_admin() || wp_doing_ajax() ) {
		if ( str_contains( $text, 'not enough stock (%' ) || str_contains( $text, 'in stock to fulfill your order (%' ) ) {
			return 'الكمية اللي طلبتيها من «%1$s» مش متوفرة حالياً، جرّبي كمية أقل.';
		}
		if ( str_contains( $text, 'in stock and you already have' ) ) {
			return 'ما في كمية أكتر من هاد المنتج، واللي بدك ياه موجود بالسلة.';
		}
	}
	return $t;
}, 10, 2 );

// No e-mail on orders: the thank-you page must not ask the customer to confirm one
add_filter( 'woocommerce_order_email_verification_required', function ( $required, $order ) {
	return $order && '' === $order->get_billing_email() ? false : $required;
}, 10, 2 );

/* ---------- Customers never land on a WordPress page ---------- */
add_filter( 'show_admin_bar', '__return_false' ); // the dark WordPress bar over the store
add_action( 'template_redirect', function () {
	if ( is_author() || is_date() || is_attachment() || is_category() || is_tag() || is_singular( 'post' ) || is_feed() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
	if ( is_account_page() && current_user_can( 'manage_woocommerce' ) && ! is_wc_endpoint_url( 'customer-logout' ) ) {
		wp_safe_redirect( mave_manage_url() );
		exit;
	}
}, 2 );
add_filter( 'login_display_language_dropdown', '__return_false' );
// Signing in always opens the manager's panel, not the WordPress dashboard
add_filter( 'login_redirect', function ( $to, $requested, $user ) {
	return $user instanceof WP_User && user_can( $user, 'manage_woocommerce' ) && ( ! $requested || rtrim( $requested, '/' ) === rtrim( admin_url(), '/' ) ) ? mave_manage_url() : $to;
}, 10, 3 );

// WooCommerce's English privacy note, in the store's words
add_filter( 'woocommerce_get_privacy_policy_text', function ( $text, $type ) {
	return 'checkout' === $type ? 'معلوماتك بنستعملها بس عشان نوصّلك الطلب. [privacy_policy]' : $text;
}, 10, 2 );

// The area of an order: the delivery line she paid for («توصيل القدس» → «القدس»)
function mave_order_area( $order ) {
	foreach ( $order->get_shipping_methods() as $line ) {
		return trim( preg_replace( '/^توصيل\s+/u', '', $line->get_name() ) );
	}
	return WC()->countries->get_countries()[ $order->get_billing_country() ] ?? '';
}
