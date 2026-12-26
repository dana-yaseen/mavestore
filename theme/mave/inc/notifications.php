<?php
/**
 * New order → WhatsApp message to the store manager's phone.
 *
 * Uses CallMeBot (free, for messages to your own WhatsApp number). One-time setup by the manager:
 * get a personal key from callmebot.com (WhatsApp section), then enter the number and key in
 * the phone panel ← المزيد ← إشعارات الطلبات. The key is stored in the site's database, never in code.
 * The message holds the customer's name, mobile and address, so it passes through CallMeBot.
 */

defined( 'ABSPATH' ) || exit;

const MAVE_NOTIFY_OPTION = 'mave_order_notify';

function mave_notify_settings() {
	return wp_parse_args( get_option( MAVE_NOTIFY_OPTION, array() ), array(
		'enabled' => 0,
		'phone'   => '+' . MAVE_WHATSAPP,
		'apikey'  => '',
	) );
}

/** Send a WhatsApp text to the manager. Returns true or an error message. */
function mave_notify_send( $text ) {
	$s = mave_notify_settings();
	if ( ! $s['phone'] || ! $s['apikey'] ) {
		return 'الرقم أو المفتاح ناقص';
	}
	$url = add_query_arg( array(
		'phone'  => rawurlencode( preg_replace( '/[^\d+]/', '', $s['phone'] ) ),
		'text'   => rawurlencode( $text ),
		'apikey' => rawurlencode( $s['apikey'] ),
	), 'https://api.callmebot.com/whatsapp.php' );
	$res = wp_remote_get( $url, array( 'timeout' => 15 ) );
	if ( is_wp_error( $res ) ) {
		return $res->get_error_message();
	}
	$code = wp_remote_retrieve_response_code( $res );
	return ( $code >= 200 && $code < 300 ) ? true : 'الخدمة ردّت برمز ' . $code;
}

function mave_notify_order_text( $order ) {
	$lines   = array( '🛍️ طلب جديد #' . $order->get_order_number() . ' — MAVE', '' );
	$lines[] = '👤 ' . $order->get_billing_first_name();
	$lines[] = '📞 ' . $order->get_billing_phone();
	$area    = mave_order_area( $order );
	$lines[] = '📍 ' . implode( '، ', array_filter( array( $area, $order->get_billing_city(), $order->get_billing_address_1() ) ) );
	$lines[] = '';
	foreach ( $order->get_items() as $item ) {
		$meta = array();
		foreach ( $item->get_formatted_meta_data() as $m ) {
			$meta[] = wp_strip_all_tags( $m->display_value );
		}
		$lines[] = '• ' . $item->get_name() . ( $meta ? ' (' . implode( '، ', $meta ) . ')' : '' ) . ' × ' . $item->get_quantity();
	}
	$lines[] = '';
	$lines[] = '🚚 ' . wp_strip_all_tags( $order->get_shipping_method() ) . ': ' . html_entity_decode( wp_strip_all_tags( wc_price( $order->get_shipping_total() ) ) );
	$lines[] = '💰 المجموع: ' . html_entity_decode( wp_strip_all_tags( wc_price( $order->get_total() ) ) ) . ' (عند الاستلام)';
	if ( $order->get_customer_note() ) {
		$lines[] = '📝 ' . $order->get_customer_note();
	}
	$lines[] = '';
	$lines[] = $order->get_edit_order_url();
	return implode( "\n", $lines );
}

// Send once per order, when it's placed (classic checkout, and the block checkout just in case)
add_action( 'woocommerce_checkout_order_processed', 'mave_notify_new_order', 20 );
add_action( 'woocommerce_store_api_checkout_order_processed', 'mave_notify_new_order', 20 );
function mave_notify_new_order( $order ) {
	$s     = mave_notify_settings();
	$order = $order instanceof WC_Order ? $order : wc_get_order( $order );
	if ( ! $s['enabled'] || ! $order || $order->get_meta( '_mave_notified' ) ) {
		return;
	}
	$result = mave_notify_send( mave_notify_order_text( $order ) );
	$order->update_meta_data( '_mave_notified', true === $result ? 'yes' : 'failed' );
	$order->save_meta_data();
	if ( true !== $result ) {
		$order->add_order_note( 'ما وصل إشعار الواتساب: ' . $result );
	}
}

/* Settings: phone panel ← إشعارات الطلبات (inc/manager-extra.php). */
