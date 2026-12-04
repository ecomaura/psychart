<?php
/**
 * Sign in / Sign up popup (opened from the header account button for visitors who are logged out).
 * Uses WordPress / WooCommerce's own login and customer creation, so security plugins and
 * WooCommerce emails keep working. Both handlers answer with JSON; the page reloads on success.
 */
defined( 'ABSPATH' ) || exit;

function psychart_auth_error( $err ) {
	$msg = __( 'Something went wrong. Please try again.', 'psychart' );
	if ( is_wp_error( $err ) && $err->get_error_message() ) {
		$msg = wp_strip_all_tags( $err->get_error_message() );
	}
	wp_send_json_error( array( 'message' => $msg ) );
}

function psychart_ajax_login() {
	check_ajax_referer( 'psychart', 'nonce' );

	$login = isset( $_POST['username'] ) ? sanitize_text_field( wp_unslash( $_POST['username'] ) ) : '';
	$pass  = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( '' === $login || '' === $pass ) {
		wp_send_json_error( array( 'message' => __( 'Enter your email and password.', 'psychart' ) ) );
	}

	$user = wp_signon( array(
		'user_login'    => $login,
		'user_password' => $pass,
		'remember'      => ! empty( $_POST['remember'] ),
	), is_ssl() );

	if ( is_wp_error( $user ) ) {
		// Keep the message generic so it does not reveal which accounts exist.
		wp_send_json_error( array( 'message' => __( 'Email or password is not correct.', 'psychart' ) ) );
	}
	wp_send_json_success();
}
add_action( 'wp_ajax_nopriv_psychart_login', 'psychart_ajax_login' );

function psychart_ajax_register() {
	check_ajax_referer( 'psychart', 'nonce' );

	if ( ! empty( $_POST['website'] ) ) { // Honeypot.
		wp_send_json_success();
	}
	if ( ! function_exists( 'wc_create_new_customer' ) ) {
		wp_send_json_error( array( 'message' => __( 'Sign up is not available right now.', 'psychart' ) ) );
	}

	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$pass  = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( ! is_email( $email ) ) {
		wp_send_json_error( array( 'message' => __( 'Enter a valid email address.', 'psychart' ) ) );
	}
	if ( strlen( $pass ) < 8 ) {
		wp_send_json_error( array( 'message' => __( 'Use a password with at least 8 characters.', 'psychart' ) ) );
	}

	$id = wc_create_new_customer( $email, '', $pass );
	if ( is_wp_error( $id ) ) {
		psychart_auth_error( $id );
	}
	wc_set_customer_auth_cookie( $id );
	wp_send_json_success();
}
add_action( 'wp_ajax_nopriv_psychart_register', 'psychart_ajax_register' );

/** Print the popup once, for logged-out visitors only. */
add_action( 'wp_footer', function () {
	if ( ! is_user_logged_in() ) {
		get_template_part( 'template-parts/modal-auth' );
	}
}, 5 );
