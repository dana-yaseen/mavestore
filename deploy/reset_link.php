<?php
/**
 * One-time door for "I forgot the store password", for a host that can't send e-mail.
 * update_site.py uploads it under a random name. Opening it once: it deletes itself,
 * then WordPress's own "choose a new password" page opens. Nobody else sees the password.
 */
$until = __UNTIL__;
$login = '__LOGIN__';
@unlink( __FILE__ );
if ( time() > $until ) {
	http_response_code( 410 );
	exit( 'expired' );
}
require __DIR__ . '/wp-load.php';
nocache_headers();
header( 'Referrer-Policy: no-referrer' );
$user = get_user_by( 'login', $login );
$key  = $user ? get_password_reset_key( $user ) : null;
if ( ! $key || is_wp_error( $key ) ) {
	exit( 'user not found' );
}
wp_safe_redirect( add_query_arg( array( 'action' => 'rp', 'key' => $key, 'login' => rawurlencode( $user->user_login ) ), wp_login_url() ) );
