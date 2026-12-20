<?php
/**
 * New order → WhatsApp message to the store manager's phone.
 *
 * Uses CallMeBot (free, for messages to your own WhatsApp number). One-time setup by the manager:
 * get a personal key from callmebot.com (WhatsApp section), then enter the number and key in
 * Dashboard ← WooCommerce ← إشعارات الطلبات. The key is stored in the site's database, never in code.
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
	$area    = WC()->countries->get_countries()[ $order->get_billing_country() ] ?? $order->get_billing_country();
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

/* ---------- Settings page: WooCommerce ← إشعارات الطلبات ---------- */
add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', 'إشعار واتساب', 'إشعار واتساب', 'manage_woocommerce', 'mave-notify', 'mave_notify_page' );
}, 60 );

add_action( 'admin_post_mave_notify_save', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'ما عندك صلاحية' );
	}
	check_admin_referer( 'mave_notify' );
	$s = array(
		'enabled' => empty( $_POST['enabled'] ) ? 0 : 1,
		'phone'   => sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ),
		'apikey'  => sanitize_text_field( wp_unslash( $_POST['apikey'] ?? '' ) ),
	);
	update_option( MAVE_NOTIFY_OPTION, $s, false );
	$msg = 'saved';
	if ( ! empty( $_POST['test'] ) ) {
		$r   = mave_notify_send( "✅ تجربة من متجر MAVE: إشعارات الطلبات شغّالة." );
		$msg = true === $r ? 'test-ok' : 'test-fail';
		if ( true !== $r ) {
			set_transient( 'mave_notify_error', $r, 120 );
		}
	}
	wp_safe_redirect( admin_url( 'admin.php?page=mave-notify&msg=' . $msg ) );
	exit;
} );

function mave_notify_page() {
	$s   = mave_notify_settings();
	$msg = isset( $_GET['msg'] ) ? sanitize_key( $_GET['msg'] ) : '';
	?>
	<div class="wrap">
		<h1>إشعار واتساب للطلبات (اختياري)</h1>
		<?php if ( 'saved' === $msg ) : ?><div class="notice notice-success"><p>انحفظ.</p></div><?php endif; ?>
		<?php if ( 'test-ok' === $msg ) : ?><div class="notice notice-success"><p>انبعتت رسالة تجربة، شوفي الواتساب.</p></div><?php endif; ?>
		<?php if ( 'test-fail' === $msg ) : ?><div class="notice notice-error"><p>ما انبعتت: <?php echo esc_html( get_transient( 'mave_notify_error' ) ); ?></p></div><?php endif; ?>
		<p><strong>إشعارات الطلبات شغّالة لحالها</strong>: مع كل طلب بيوصلك إيميل، وإذا نزّلتي تطبيق <strong>WooCommerce</strong> عالجوال بيوصلك إشعار عالشاشة.</p>
		<p>هاي الصفحة <strong>إضافة اختيارية</strong>: إذا بدك كمان رسالة واتساب فيها اسم الزبونة ورقمها وعنوانها والمنتجات والمجموع.</p>
		<ol>
			<li>من موقع <strong>callmebot.com</strong> (قسم WhatsApp) اتبعي الخطوات: بتبعتي رسالة من جوالك لرقمهم، وبيردّوا عليك بـ <strong>مفتاح (API key)</strong>.</li>
			<li>اكتبي رقم جوالك والمفتاح هون، وعلّمي «تشغيل»، وكبسي «حفظ وإرسال تجربة».</li>
		</ol>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="mave_notify_save">
			<?php wp_nonce_field( 'mave_notify' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row">تشغيل</th><td><label><input type="checkbox" name="enabled" value="1" <?php checked( $s['enabled'] ); ?>> ابعتيلي رسالة مع كل طلب جديد</label></td></tr>
				<tr><th scope="row"><label for="mave-phone">رقم الجوال</label></th><td><input id="mave-phone" name="phone" type="text" class="regular-text" dir="ltr" value="<?php echo esc_attr( $s['phone'] ); ?>"><p class="description">بالصيغة الدولية، مثلاً ‎+972591234567</p></td></tr>
				<tr><th scope="row"><label for="mave-key">المفتاح (API key)</label></th><td><input id="mave-key" name="apikey" type="password" class="regular-text" dir="ltr" autocomplete="off" value="<?php echo esc_attr( $s['apikey'] ); ?>"></td></tr>
			</table>
			<p>
				<button class="button button-primary" name="test" value="1">حفظ وإرسال تجربة</button>
				<button class="button">حفظ</button>
			</p>
		</form>
	</div>
	<?php
}
