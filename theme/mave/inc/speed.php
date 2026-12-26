<?php
/**
 * Speed: only what a page really uses is loaded, photos come in the size the screen needs,
 * and the ready-made pages (mu/mave-cache.php) are emptied when something changes.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Fewer files per page ---------- */
add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
	remove_action( 'wp_head', 'feed_links_extra', 3 );
	remove_action( 'wp_head', 'feed_links', 2 );
} );
add_filter( 'the_generator', '__return_empty_string' );

/** Does this page need WooCommerce's own scripts? (cart, order form, account, a product with colours) */
function mave_needs_wc_scripts() {
	if ( ! function_exists( 'is_cart' ) || is_cart() || is_checkout() || is_account_page() ) {
		return true;
	}
	if ( is_product() ) {
		$p = wc_get_product( get_queried_object_id() );
		return $p && ! $p->is_type( 'simple' );
	}
	return false;
}

add_action( 'wp_enqueue_scripts', function () {
	// Adding to the cart from a card is done by mave.js; visit tracking isn't used
	foreach ( array( 'wc-add-to-cart', 'sourcebuster-js', 'wc-order-attribution' ) as $h ) {
		wp_dequeue_script( $h );
	}
	foreach ( array( 'classic-theme-styles', 'global-styles', 'woocommerce-inline' ) as $h ) {
		wp_dequeue_style( $h );
	}
	if ( ! mave_needs_wc_scripts() ) {
		foreach ( array( 'woocommerce', 'wc-jquery-blockui', 'jquery-blockui', 'wc-js-cookie', 'js-cookie', 'wc-cart-fragments', 'jquery' ) as $h ) {
			wp_dequeue_script( $h );
		}
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'wc-blocks-style' );
	}
}, 200 );
add_action( 'wp_default_scripts', function ( $scripts ) {
	if ( ! is_admin() && isset( $scripts->registered['jquery'] ) ) {
		$scripts->registered['jquery']->deps = array_diff( $scripts->registered['jquery']->deps, array( 'jquery-migrate' ) );
	}
} );

// The page shows right away; the letters' shapes arrive a moment later instead of holding it back
add_filter( 'style_loader_tag', function ( $tag, $handle ) {
	if ( 'mave-fonts' !== $handle ) {
		return $tag;
	}
	$lazy = preg_replace( '/\smedia=([\'"])[^\'"]*\1/', '', $tag );
	$lazy = str_replace( '<link ', '<link media="print" onload="this.media=\'all\'" ', $lazy );
	return $lazy . '<noscript>' . trim( $tag ) . "</noscript>\n";
}, 10, 2 );
add_filter( 'wp_resource_hints', function ( $urls, $type ) {
	if ( 'preconnect' === $type && ! is_admin() ) {
		$urls[] = 'https://fonts.googleapis.com';
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' => 'anonymous' );
	}
	return $urls;
}, 10, 2 );

/* ---------- Photos in the size the screen needs ---------- */

/** " srcset=… sizes=…" for a photo from the media library. */
function mave_srcset( $id, $size, $sizes ) {
	$set = $id ? wp_get_attachment_image_srcset( $id, $size ) : '';
	return $set ? ' srcset="' . esc_attr( $set ) . '" sizes="' . esc_attr( $sizes ) . '"' : '';
}

/** Same for the homepage photos (the design's own, or one the manager uploaded). */
function mave_site_srcset( $key, $sizes ) {
	$saved = mave_site_saved();
	if ( ! empty( $saved[ $key ] ) ) {
		return mave_srcset( (int) $saved[ $key ], 'full', $sizes );
	}
	$file = mave_site_field_list()[ $key ][2];
	return ' srcset="' . esc_attr( mave_img( str_replace( '.webp', '-sm.webp', $file ) ) . ' 760w, ' . mave_img( $file ) . ' 1152w' ) . '" sizes="' . esc_attr( $sizes ) . '"';
}

/* ---------- Empty the ready-made pages when something changes ---------- */
function mave_cache_clear() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	add_action( 'shutdown', function () { // once, after everything in this request is saved
		foreach ( glob( WP_CONTENT_DIR . '/cache/mave/*.html' ) ?: array() as $f ) {
			@unlink( $f );
		}
	}, 1 );
}
add_action( 'init', function () {
	foreach ( array( 'deleted_post', 'trashed_post', 'untrashed_post', 'created_term', 'edited_term', 'delete_term', 'woocommerce_product_set_stock', 'woocommerce_variation_set_stock', 'woocommerce_product_set_stock_status', 'switch_theme', 'updated_term_meta', 'added_term_meta', 'woocommerce_shipping_zone_method_status_toggled' ) as $hook ) {
		add_action( $hook, 'mave_cache_clear' );
	}
	add_action( 'save_post', function ( $id, $post ) {
		if ( in_array( $post->post_type, array( 'product', 'product_variation', 'page', 'attachment' ), true ) ) {
			mave_cache_clear();
		}
	}, 10, 2 );
	$option = function ( $name ) {
		if ( preg_match( '/^(mave_site_text|mave_home_picks|blogname|blogdescription|permalink_structure|woocommerce_(flat_rate|specific|allowed|currency|price|default|cod|hide|manage))/', (string) $name ) ) {
			mave_cache_clear();
		}
	};
	add_action( 'updated_option', $option );
	add_action( 'added_option', $option );
} );
