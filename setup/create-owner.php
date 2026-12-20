<?php
/**
 * Create the store owner's account (full control: administrator).
 *
 *   wp eval-file wp-content/create-owner.php
 *
 * No password is set or shown here: the script prints a one-time link where the owner
 * chooses her own password. Run it again to get a new link (e.g. if the old one expired).
 * The e-mail is a placeholder until the store's real e-mail is known: change it from
 * the dashboard (Users ← Profile) so "forgot password" works.
 */

$login = 'mave';
$email = 'owner@mavestore.invalid'; // placeholder

$user = get_user_by( 'login', $login );
if ( ! $user ) {
	$id = wp_insert_user( array(
		'user_login'   => $login,
		'user_email'   => $email,
		'user_pass'    => wp_generate_password( 32, true, true ), // never shown; the owner sets her own
		'display_name' => 'MAVE',
		'first_name'   => 'MAVE',
		'role'         => 'administrator',
		'locale'       => 'ar',
	) );
	if ( is_wp_error( $id ) ) {
		echo 'error: ', $id->get_error_message(), "\n";
		return;
	}
	$user = get_user_by( 'id', $id );
	echo "created user '$login' (administrator)\n";
} else {
	$user->set_role( 'administrator' );
	echo "user '$login' exists (administrator)\n";
}
update_user_meta( $user->ID, 'admin_color', 'light' );
update_user_meta( $user->ID, 'show_welcome_panel', 0 );

$key = get_password_reset_key( $user );
if ( is_wp_error( $key ) ) {
	echo 'error: ', $key->get_error_message(), "\n";
	return;
}
echo "set-password link:\n", network_site_url( 'wp-login.php?action=rp&key=' . $key . '&login=' . rawurlencode( $login ), 'login' ), "\n";
