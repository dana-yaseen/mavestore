<?php
/**
 * Store e-mails (password reset, new order) through the owner's own Gmail.
 * The free host can't send e-mail by itself. The owner makes an "app password" in her Google account
 * and types it in the panel (المزيد ← إيميل المتجر). It is kept encrypted in the database, never shown again.
 */

defined( 'ABSPATH' ) || exit;

const MAVE_MAIL_OPTION = 'mave_mail';

function mave_mail_crypt( $s, $open = false ) {
	$key = hash( 'sha256', wp_salt( 'secure_auth' ), true );
	if ( $open ) {
		$raw = base64_decode( (string) $s );
		return strlen( $raw ) > 28 ? (string) openssl_decrypt( substr( $raw, 28 ), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ) ) : '';
	}
	$iv  = random_bytes( 12 );
	$tag = '';
	$enc = openssl_encrypt( $s, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag );
	return base64_encode( $iv . $tag . $enc );
}

function mave_mail_settings() {
	return wp_parse_args( get_option( MAVE_MAIL_OPTION, array() ), array( 'user' => '', 'pass' => '' ) );
}
function mave_mail_ready() {
	$s = mave_mail_settings();
	return $s['user'] && $s['pass'] && '' !== mave_mail_crypt( $s['pass'], true );
}

add_action( 'phpmailer_init', function ( $m ) {
	if ( ! mave_mail_ready() ) {
		return;
	}
	$s = mave_mail_settings();
	$m->isSMTP();
	$m->Host       = 'smtp.gmail.com';
	$m->Port       = 587;
	$m->SMTPSecure = 'tls';
	$m->SMTPAuth   = true;
	$m->Username   = $s['user'];
	$m->Password   = mave_mail_crypt( $s['pass'], true );
	$m->Timeout    = 12;
	$m->setFrom( $s['user'], 'MAVE', false );
} );

function mave_mail_save() {
	$s    = mave_mail_settings();
	$user = sanitize_email( wp_unslash( $_POST['gmail'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- checked by the router
	$pass = preg_replace( '/\s+/', '', (string) wp_unslash( $_POST['app_pass'] ?? '' ) ); // phpcs:ignore
	if ( ! empty( $_POST['mail_off'] ) ) { // phpcs:ignore
		delete_option( MAVE_MAIL_OPTION );
		mave_manage_done( 'mail', array(), 'انلغى ربط الإيميل.' );
	}
	if ( ! is_email( $user ) ) {
		mave_manage_done( 'mail', array(), 'اكتبي إيميل Gmail صحيح.', true );
	}
	if ( '' === $pass && ( ! $s['pass'] || $user !== $s['user'] ) ) {
		mave_manage_done( 'mail', array(), 'اكتبي كلمة مرور التطبيق.', true );
	}
	update_option( MAVE_MAIL_OPTION, array( 'user' => $user, 'pass' => '' !== $pass ? mave_mail_crypt( $pass ) : $s['pass'] ), false );
	$error = '';
	add_action( 'wp_mail_failed', function ( $e ) use ( &$error ) {
		$error = $e->get_error_message();
	} );
	$to = wp_get_current_user()->user_email;
	if ( wp_mail( $to, 'تجربة من متجر MAVE', 'تمام! إيميلات المتجر شغّالة: استرجاع كلمة السر والطلبات الجديدة رح توصلك هون.' ) ) {
		mave_manage_done( 'mail', array(), 'تمام! انبعت إيميل تجربة، شوفي بريدك ✓' );
	}
	$bad = stripos( $error, 'authenticate' ) !== false;
	mave_manage_done( 'mail', array(), $bad ? 'Gmail ما قبل كلمة المرور. تأكدي إنها «كلمة مرور التطبيق» (16 حرف).' : 'ما انبعت الإيميل: ' . $error, true );
}
