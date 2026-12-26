<?php
/**
 * One-time page: shows the store's orders and customer accounts, and deletes the ticked ones.
 * clean_orders.py uploads it under a random name. It deletes itself after use or when it expires.
 * Never touches products, pages, settings or the manager's account.
 */
$until = __UNTIL__;
if ( time() > $until ) {
	@unlink( __FILE__ );
	http_response_code( 410 );
	exit( 'expired' );
}
require __DIR__ . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/user.php';
nocache_headers();
header( 'Referrer-Policy: no-referrer' );
header( 'X-Robots-Tag: noindex' );
header( 'Content-Type: text/html; charset=utf-8' );

$names    = wc_get_order_statuses() + array( 'wc-checkout-draft' => 'طلب ما اكتمل', 'trash' => 'محذوف' );
$orders   = wc_get_orders( array( 'limit' => -1, 'type' => 'shop_order', 'status' => array_keys( $names ) ) );
$accounts = array_filter( get_users( array( 'role' => 'customer' ) ), function ( $u ) {
	return ! user_can( $u, 'manage_woocommerce' ) && ! user_can( $u, 'edit_posts' );
} );
$done = null;

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['go'] ) ) {
	global $wpdb;
	$pick_o = array_map( 'absint', (array) ( $_POST['o'] ?? array() ) );
	$pick_u = array_map( 'absint', (array) ( $_POST['u'] ?? array() ) );
	$done   = 0;
	foreach ( $orders as $o ) {
		if ( ! in_array( $o->get_id(), $pick_o, true ) ) {
			continue;
		}
		if ( $o->get_data_store()->get_stock_reduced( $o->get_id() ) ) {
			wc_increase_stock_levels( $o ); // the pieces go back to stock
		}
		$o->delete( true );
		$done++;
	}
	foreach ( $accounts as $u ) {
		if ( in_array( $u->ID, $pick_u, true ) ) {
			wp_delete_user( $u->ID );
		}
	}
	if ( count( $orders ) === $done ) { // nothing real left: also the reports' customer names and old carts
		foreach ( array( 'wc_customer_lookup', 'wc_order_stats', 'wc_order_product_lookup', 'woocommerce_sessions' ) as $t ) {
			$wpdb->query( "DELETE FROM {$wpdb->prefix}$t" ); // phpcs:ignore
		}
	}
	wc_delete_shop_order_transients();
	WC_Cache_Helper::invalidate_cache_group( 'orders' );
	if ( function_exists( 'mave_cache_clear' ) ) {
		mave_cache_clear();
	}
	@unlink( __FILE__ );
}
?>
<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>حذف الطلبات التجريبية</title>
<style>body{font:16px/1.7 Tajawal,Tahoma,sans-serif;background:#f8f4ee;color:#5a4637;margin:0;padding:1.5rem}main{max-width:32rem;margin:auto}label{display:flex;gap:.8rem;align-items:center;background:#fff;border:1px solid #e6dccf;border-radius:12px;padding:.8rem 1rem;margin:.5rem 0}label span{flex:1}small{color:#8b7a6b;display:block}input{width:1.3rem;height:1.3rem}button{width:100%;padding:1rem;border:0;border-radius:12px;background:#a2463c;color:#fff;font:inherit;font-weight:700;margin-top:1rem}</style></head><body><main>
<?php if ( null !== $done ) : ?>
	<h1>تم ✓</h1><p>انحذف <?php echo (int) $done; ?> طلب، ورجعت القطع للمخزون. هاي الصفحة خلصت وانحذفت كمان.</p>
<?php elseif ( ! $orders && ! $accounts ) : @unlink( __FILE__ ); ?>
	<h1>ما في طلبات</h1><p>ما في بيانات زباين للحذف.</p>
<?php else : ?>
	<h1>حذف الطلبات التجريبية</h1><p>شيلي الإشارة عن أي طلب حقيقي بدك تخليه. الحذف نهائي وما بيرجع. المنتجات والصور ما بتتأثر.</p>
	<form method="post" onsubmit="return confirm('حذف نهائي للمختار؟')">
	<?php foreach ( $orders as $o ) : $d = $o->get_date_created(); ?>
		<label><input type="checkbox" name="o[]" value="<?php echo (int) $o->get_id(); ?>" checked><span><?php echo esc_html( trim( $o->get_formatted_billing_full_name() ) ?: 'بدون اسم' ); ?> #<?php echo (int) $o->get_id(); ?><small><?php echo esc_html( ( $d ? $d->date( 'd/m/Y H:i' ) : '' ) . ' · ' . $o->get_billing_phone() . ' · ' . ( $names[ 'wc-' . $o->get_status() ] ?? $names[ $o->get_status() ] ?? $o->get_status() ) ); ?></small></span><b><?php echo esc_html( $o->get_total() ); ?> ₪</b></label>
	<?php endforeach; foreach ( $accounts as $u ) : ?>
		<label><input type="checkbox" name="u[]" value="<?php echo (int) $u->ID; ?>" checked><span>حساب زبونة: <?php echo esc_html( $u->display_name ); ?></span></label>
	<?php endforeach; ?>
	<button name="go" value="1">حذف المختار نهائياً</button></form>
<?php endif; ?>
</main></body></html>
