<?php
/**
 * Plugin Name: MAVE — ready-made pages for visitors
 * Description: Keeps a finished copy of the public store pages for one hour, so the store opens fast on small hosting.
 *
 * Goes in wp-content/mu-plugins/. Only for visitors who are not signed in and have nothing in the cart.
 * Cart, checkout, account, search and the manager's panel are never kept.
 * The theme (inc/speed.php) empties the copies when a product, price, page, text or stock changes.
 */

defined( 'ABSPATH' ) || exit;

const MAVE_CACHE_LIFE = 3600;

function mave_cache_dir() {
	return WP_CONTENT_DIR . '/cache/mave';
}

/** File for this request, or '' when the page must be built fresh. */
function mave_cache_file() {
	static $file = null;
	if ( null !== $file ) {
		return $file;
	}
	$file = '';
	if ( 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || PHP_SAPI === 'cli' || ( defined( 'WP_INSTALLING' ) && WP_INSTALLING ) ) {
		return $file;
	}
	foreach ( array_keys( $_COOKIE ) as $c ) {
		if ( preg_match( '/^(wordpress_logged_in|wordpress_sec|wp_woocommerce_session|woocommerce_items_in_cart|woocommerce_cart_hash|wp-postpass)/', (string) $c ) ) {
			return $file;
		}
	}
	$path = (string) strtok( (string) ( $_SERVER['REQUEST_URI'] ?? '/' ), '?' );
	if ( preg_match( '#^/(wp-|manage|xmlrpc)|\.[a-z0-9]{2,5}$#i', $path ) ) {
		return $file;
	}
	$keep = array();
	foreach ( $_GET as $k => $v ) {
		if ( 'orderby' === $k && is_string( $v ) && preg_match( '/^[a-z_-]{1,20}$/', $v ) ) {
			$keep[ $k ] = $v;
		} elseif ( ! preg_match( '/^(i|fbclid|gclid|igsh|igshid|utm_[a-z]+)$/', (string) $k ) ) {
			return $file; // unknown parameter: build fresh
		}
	}
	$theme = WP_CONTENT_DIR . '/themes/mave/style.css';
	$key   = ( $_SERVER['HTTP_HOST'] ?? '' ) . '|' . ( empty( $_SERVER['HTTPS'] ) ? 0 : 1 ) . '|' . $path . '|' . http_build_query( $keep ) . '|' . ( is_file( $theme ) ? filemtime( $theme ) : 0 );
	$file  = mave_cache_dir() . '/' . md5( $key ) . '.html';
	return $file;
}

// Serve the finished copy before the shop even loads
( function () {
	$f = mave_cache_file();
	if ( ! $f || ! is_file( $f ) || time() - filemtime( $f ) > MAVE_CACHE_LIFE ) {
		return;
	}
	$html = file_get_contents( $f );
	if ( ! $html ) {
		return;
	}
	header( 'Content-Type: text/html; charset=UTF-8' );
	header( 'Cache-Control: no-cache, must-revalidate' );
	header( 'X-Mave-Cache: hit' );
	echo $html; // phpcs:ignore -- our own rendered page
	exit;
} )();

// Keep a copy of pages that look the same for everyone
add_action( 'template_redirect', function () {
	if ( ! mave_cache_file() || ! function_exists( 'is_woocommerce' ) || is_user_logged_in() || is_404() || is_search() || is_preview() || is_feed() ) {
		return;
	}
	if ( is_cart() || is_checkout() || is_account_page() || get_query_var( 'mave_manage' ) || ! ( is_front_page() || is_shop() || is_product_category() || is_product() || is_page() ) ) {
		return;
	}
	if ( post_password_required() || ( WC()->cart && ! WC()->cart->is_empty() ) || wc_notice_count() ) {
		return;
	}
	ob_start( function ( $html ) {
		if ( 200 !== http_response_code() || ! str_contains( $html, '</html>' ) ) {
			return $html;
		}
		foreach ( headers_list() as $h ) {
			if ( 0 === stripos( $h, 'set-cookie:' ) ) {
				return $html;
			}
		}
		$dir = mave_cache_dir();
		if ( ! is_dir( $dir ) ) {
			@mkdir( $dir, 0755, true );
			@file_put_contents( $dir . '/index.php', '<?php // nothing here' );
		}
		$tmp = $dir . '/' . uniqid( 't', true ) . '.tmp';
		if ( @file_put_contents( $tmp, $html ) ) {
			@rename( $tmp, mave_cache_file() );
		}
		return $html;
	} );
}, 5 );
