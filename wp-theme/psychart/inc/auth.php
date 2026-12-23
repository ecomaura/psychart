<?php
/**
 * Google is the only way for customers to sign in and sign up (see inc/google.php).
 * Staff (authors, shop managers, admins) keep password sign-in at wp-login.php, so the site
 * can't lock out its owners.
 */
defined( 'ABSPATH' ) || exit;

function psychart_is_staff( $user ) {
	return user_can( $user, 'edit_posts' ) || user_can( $user, 'manage_woocommerce' ) || user_can( $user, 'manage_options' );
}

function psychart_google_only_error() {
	return new WP_Error( 'psychart_google_only', __( 'Please use Continue with Google.', 'psychart' ) );
}

/** Refuse customer passwords everywhere: wp-login.php, WooCommerce forms, XML-RPC. */
add_filter( 'authenticate', function ( $user, $username, $password ) {
	if ( '' !== (string) $password && $user instanceof WP_User && ! psychart_is_staff( $user ) ) {
		return psychart_google_only_error();
	}
	return $user;
}, 99, 3 );

add_filter( 'wp_is_application_password_available_for_user', function ( $ok, $user ) {
	return $ok && psychart_is_staff( $user );
}, 10, 2 );

/** No password resets for customers. */
add_filter( 'allow_password_reset', function ( $ok, $user_id ) {
	return $ok && psychart_is_staff( $user_id );
}, 10, 2 );
add_action( 'validate_password_reset', function ( $errors, $user ) {
	if ( $user instanceof WP_User && ! psychart_is_staff( $user ) ) {
		$errors->add( 'psychart_google_only', __( 'Please use Continue with Google.', 'psychart' ) );
	}
}, 10, 2 );

/** No sign up by form, at checkout or through WordPress itself. */
add_filter( 'woocommerce_process_registration_errors', 'psychart_google_only_error' );
add_filter( 'woocommerce_checkout_registration_enabled', '__return_false' );
foreach ( array(
	'woocommerce_enable_myaccount_registration',
	'woocommerce_enable_signup_and_login_from_checkout',
	'woocommerce_enable_checkout_login_reminder',
	'woocommerce_enable_delayed_account_creation',
) as $psy_option ) {
	add_filter( 'pre_option_' . $psy_option, function () {
		return 'no';
	} );
}
add_filter( 'pre_option_users_can_register', '__return_zero' );

/** Signed-out shoppers can still sign in from the checkout page. */
add_action( 'woocommerce_before_checkout_form', function () {
	if ( ! is_user_logged_in() ) {
		psychart_google_button();
	}
}, 5 );

/** Print the popup once, for logged-out visitors only. */
add_action( 'wp_footer', function () {
	if ( ! is_user_logged_in() ) {
		get_template_part( 'template-parts/modal-auth' );
	}
}, 5 );
