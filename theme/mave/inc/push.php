<?php
/**
 * New order → notification on the manager's phone (Web Push), like any app.
 * One tap in the panel (المزيد ← إشعارات الطلبات ← فعّلي). Free, no account, no extra app.
 *
 * Plain PHP: VAPID keys (RFC 8292) are made on the server once and kept in the database,
 * and each message is encrypted for the phone that receives it (RFC 8291, aes128gcm).
 */

defined( 'ABSPATH' ) || exit;

const MAVE_PUSH_KEYS = 'mave_push_keys';
const MAVE_PUSH_SUBS = 'mave_push_subs';

function mave_b64u( $s ) {
	return rtrim( strtr( base64_encode( $s ), '+/', '-_' ), '=' );
}
function mave_b64u_dec( $s ) {
	return (string) base64_decode( strtr( (string) $s, '-_', '+/' ) );
}

function mave_push_new_key() {
	$args = array( 'curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC );
	$key  = @openssl_pkey_new( $args );
	if ( ! $key ) { // some servers have no openssl.cnf
		$conf = wp_tempnam( 'openssl' );
		file_put_contents( $conf, "[req]\ndistinguished_name=dn\n[dn]\n" );
		$key = @openssl_pkey_new( $args + array( 'config' => $conf ) );
		@unlink( $conf );
	}
	if ( ! $key ) {
		return null;
	}
	$d = openssl_pkey_get_details( $key )['ec'];
	return array( $key, "\x04" . str_pad( $d['x'], 32, "\0", STR_PAD_LEFT ) . str_pad( $d['y'], 32, "\0", STR_PAD_LEFT ), str_pad( $d['d'], 32, "\0", STR_PAD_LEFT ) );
}

/** PEM of a private key from its raw parts (SEC1), so no openssl.cnf is needed to store it. */
function mave_push_pem( $d, $point ) {
	$der = "\x30\x77\x02\x01\x01\x04\x20" . $d . "\xA0\x0A\x06\x08\x2A\x86\x48\xCE\x3D\x03\x01\x07\xA1\x44\x03\x42\x00" . $point;
	return "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split( base64_encode( $der ), 64, "\n" ) . "-----END EC PRIVATE KEY-----\n";
}

/** The store's own key pair: array( public b64url, private PEM ). */
function mave_push_keys() {
	$k = get_option( MAVE_PUSH_KEYS );
	if ( empty( $k['pub'] ) ) {
		$new = function_exists( 'openssl_pkey_derive' ) ? mave_push_new_key() : null;
		if ( ! $new ) {
			return null;
		}
		$k = array( 'pub' => mave_b64u( $new[1] ), 'pem' => mave_push_pem( $new[2], $new[1] ) );
		update_option( MAVE_PUSH_KEYS, $k, false );
	}
	return $k;
}

function mave_push_subs() {
	$s = get_option( MAVE_PUSH_SUBS, array() );
	return is_array( $s ) ? $s : array();
}

/** Only the browsers' own notification services (nothing else may be called from here). */
function mave_push_valid_endpoint( $url ) {
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	return 'https' === wp_parse_url( $url, PHP_URL_SCHEME ) && (bool) preg_match( '/^(fcm\.googleapis\.com|([a-z0-9-]+\.)*push\.services\.mozilla\.com|([a-z0-9-]+\.)*push\.apple\.com|([a-z0-9-]+\.)*notify\.windows\.com)$/', $host );
}

/** Encrypt a message for one phone. */
function mave_push_encrypt( $payload, $p256dh, $auth, $mine = null, $salt = null ) { // key and salt: only given in tests
	$ua = mave_b64u_dec( $p256dh );
	if ( 65 !== strlen( $ua ) ) {
		return null;
	}
	$mine = $mine ?: mave_push_new_key();
	if ( ! $mine ) {
		return null;
	}
	$peer   = "-----BEGIN PUBLIC KEY-----\n" . chunk_split( base64_encode( hex2bin( '3059301306072a8648ce3d020106082a8648ce3d030107034200' ) . $ua ), 64, "\n" ) . "-----END PUBLIC KEY-----\n";
	$secret = openssl_pkey_derive( $peer, $mine[0], 32 );
	if ( ! $secret ) {
		return null;
	}
	$salt  = $salt ?: random_bytes( 16 );
	$ikm   = hash_hkdf( 'sha256', $secret, 32, "WebPush: info\0" . $ua . $mine[1], mave_b64u_dec( $auth ) );
	$cek   = hash_hkdf( 'sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt );
	$nonce = hash_hkdf( 'sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt );
	$tag   = '';
	$enc   = openssl_encrypt( $payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag );
	return $salt . pack( 'N', 4096 ) . chr( 65 ) . $mine[1] . $enc . $tag;
}

/** Signed proof that the message comes from this store. */
function mave_push_auth( $endpoint, $keys ) {
	$u   = wp_parse_url( $endpoint );
	$jwt = mave_b64u( '{"typ":"JWT","alg":"ES256"}' ) . '.' . mave_b64u( wp_json_encode( array( 'aud' => $u['scheme'] . '://' . $u['host'], 'exp' => time() + 12 * HOUR_IN_SECONDS, 'sub' => home_url( '/', 'https' ) ), JSON_UNESCAPED_SLASHES ) );
	if ( ! openssl_sign( $jwt, $der, $keys['pem'], OPENSSL_ALGO_SHA256 ) ) {
		return null;
	}
	// DER signature → 64 raw bytes
	$rl  = ord( $der[3] );
	$r   = substr( $der, 4, $rl );
	$s   = substr( $der, 6 + $rl, ord( $der[5 + $rl] ) );
	$raw = str_pad( ltrim( $r, "\0" ), 32, "\0", STR_PAD_LEFT ) . str_pad( ltrim( $s, "\0" ), 32, "\0", STR_PAD_LEFT );
	return 'vapid t=' . $jwt . '.' . mave_b64u( $raw ) . ', k=' . $keys['pub'];
}

/** Send to every phone that turned notifications on. Returns array( sent, last error ). */
function mave_push_send( $title, $body, $url, $tag = 'mave' ) {
	$keys  = mave_push_keys();
	$subs  = mave_push_subs();
	$sent  = 0;
	$error = '';
	$gone  = array();
	if ( ! $keys || ! $subs ) {
		return array( 0, 'ما في جوال مفعّل' );
	}
	$payload = wp_json_encode( compact( 'title', 'body', 'url', 'tag' ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	foreach ( $subs as $id => $s ) {
		$data = mave_push_valid_endpoint( $s['endpoint'] ) ? mave_push_encrypt( $payload, $s['p256dh'], $s['auth'] ) : null;
		$auth = $data ? mave_push_auth( $s['endpoint'], $keys ) : null;
		if ( ! $auth ) {
			$gone[] = $id;
			continue;
		}
		$res  = wp_remote_post( $s['endpoint'], array(
			'timeout' => 8,
			'headers' => array( 'Authorization' => $auth, 'Content-Encoding' => 'aes128gcm', 'Content-Type' => 'application/octet-stream', 'TTL' => '86400', 'Urgency' => 'high' ),
			'body'    => $data,
		) );
		$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
		if ( $code >= 200 && $code < 300 ) {
			$sent++;
		} elseif ( in_array( $code, array( 404, 410 ), true ) ) {
			$gone[] = $id; // turned off on that phone
		} else {
			$error = is_wp_error( $res ) ? $res->get_error_message() : 'رمز ' . $code;
		}
	}
	if ( $gone ) {
		update_option( MAVE_PUSH_SUBS, array_diff_key( mave_push_subs(), array_flip( $gone ) ), false );
	}
	return array( $sent, $error );
}

/* ---------- New order ---------- */
add_action( 'woocommerce_checkout_order_processed', 'mave_push_new_order', 30 );
add_action( 'woocommerce_store_api_checkout_order_processed', 'mave_push_new_order', 30 );
function mave_push_new_order( $order ) {
	$order = $order instanceof WC_Order ? $order : wc_get_order( $order );
	if ( ! $order || $order->get_meta( '_mave_pushed' ) || ! mave_push_subs() ) {
		return;
	}
	$items = array();
	foreach ( $order->get_items() as $i ) {
		$items[] = wp_strip_all_tags( $i->get_name() ) . ( $i->get_quantity() > 1 ? ' ×' . $i->get_quantity() : '' );
	}
	$total = html_entity_decode( wp_strip_all_tags( wc_price( $order->get_total() ) ), ENT_QUOTES, 'UTF-8' );
	[ $sent, $error ] = mave_push_send(
		'طلب جديد من ' . $order->get_billing_first_name() . ' 🛍️',
		$total . ' · ' . $order->get_billing_city() . "\n" . wp_html_excerpt( implode( '، ', $items ), 120, '…' ),
		mave_manage_url( 'order', array( 'id' => $order->get_id() ) ),
		'order-' . $order->get_id()
	);
	$order->update_meta_data( '_mave_pushed', $sent ? 'yes' : 'failed' );
	$order->save_meta_data();
	if ( ! $sent && $error ) {
		$order->add_order_note( 'ما وصل إشعار الجوال: ' . $error );
	}
}

/* ---------- Turn on / off / test, called by the panel (manage.js) ---------- */
function mave_push_handle( $do ) {
	$endpoint = esc_url_raw( wp_unslash( $_POST['endpoint'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- checked by the router
	$subs     = mave_push_subs();
	$id       = md5( $endpoint );
	if ( 'push_on' === $do ) {
		$p = sanitize_text_field( wp_unslash( $_POST['p256dh'] ?? '' ) ); // phpcs:ignore
		$a = sanitize_text_field( wp_unslash( $_POST['auth'] ?? '' ) ); // phpcs:ignore
		if ( ! mave_push_valid_endpoint( $endpoint ) || 65 !== strlen( mave_b64u_dec( $p ) ) || 16 !== strlen( mave_b64u_dec( $a ) ) ) {
			wp_send_json( array( 'ok' => false, 'msg' => 'هاد المتصفح ما بيدعم الإشعارات.' ) );
		}
		$subs[ $id ] = array( 'endpoint' => $endpoint, 'p256dh' => $p, 'auth' => $a, 'since' => time() );
		update_option( MAVE_PUSH_SUBS, array_slice( $subs, -10, null, true ), false );
		wp_send_json( array( 'ok' => true ) );
	}
	if ( 'push_off' === $do ) {
		unset( $subs[ $id ] );
		update_option( MAVE_PUSH_SUBS, $subs, false );
		wp_send_json( array( 'ok' => true ) );
	}
	[ $sent, $error ] = mave_push_send( 'MAVE', 'تمام! هيك رح توصلك الطلبات الجديدة 🤍', mave_manage_url(), 'test' );
	wp_send_json( array( 'ok' => $sent > 0, 'msg' => $sent ? 'انبعت إشعار تجربة ✓' : 'ما انبعت: ' . $error ) );
}

/** The small helper the phone keeps, so notifications arrive while the panel is closed. */
function mave_push_worker() {
	header( 'Content-Type: text/javascript; charset=utf-8' );
	header( 'Cache-Control: no-cache' );
	?>
self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (e) { e.waitUntil(self.clients.claim()); });
self.addEventListener('push', function (e) {
	var d = {};
	try { d = e.data.json(); } catch (x) {}
	e.waitUntil(self.registration.showNotification(d.title || 'MAVE', {
		body: d.body || '', icon: <?php echo wp_json_encode( mave_img( 'mave-app-192.png' ) ); ?>, badge: <?php echo wp_json_encode( mave_img( 'mave-app-192.png' ) ); ?>,
		tag: d.tag || 'mave', renotify: true, dir: 'rtl', lang: 'ar', data: { url: d.url }
	}));
});
self.addEventListener('notificationclick', function (e) {
	e.notification.close();
	var url = (e.notification.data && e.notification.data.url) || <?php echo wp_json_encode( mave_manage_url() ); ?>;
	e.waitUntil(self.clients.matchAll({ type: 'window' }).then(function (all) {
		for (var i = 0; i < all.length; i++) {
			if (all[i].url.indexOf('/manage') > -1 && 'navigate' in all[i]) { return all[i].focus().then(function (c) { return c.navigate(url); }); }
		}
		return self.clients.openWindow(url);
	}));
});
	<?php
}
