<?php
/**
 * "Continue with Google" for sign in and sign up (OAuth 2.0 authorization code flow).
 * Keys: Customize > Google sign-in, or the PSYCHART_GOOGLE_ID / PSYCHART_GOOGLE_SECRET constants in wp-config.php.
 */
defined( 'ABSPATH' ) || exit;

const PSYCHART_GOOGLE_COOKIE = 'psychart_google_state';

function psychart_google_key( $which ) {
	$const = 'PSYCHART_GOOGLE_' . strtoupper( $which );
	return defined( $const ) ? trim( constant( $const ) ) : trim( (string) get_theme_mod( 'psychart_google_' . $which, '' ) );
}

function psychart_google_ready() {
	return psychart_google_key( 'id' ) && psychart_google_key( 'secret' ) && function_exists( 'wc_create_new_customer' );
}

function psychart_google_callback_url() {
	return admin_url( 'admin-post.php?action=psychart_google_callback' );
}

function psychart_google_account_url() {
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' );
}

/** The button, or a short notice until both keys are set. */
function psychart_google_button() {
	if ( ! psychart_google_ready() ) {
		echo '<p class="psy-google">' . esc_html__( 'Sign-in is temporarily unavailable.', 'psychart' ) . '</p>';
		return;
	}
	echo '<p class="psy-google"><a class="psy-btn psy-btn--solid psy-btn--block" rel="nofollow" href="' . esc_url( admin_url( 'admin-post.php?action=psychart_google_start' ) ) . '">' . esc_html__( 'Continue with Google', 'psychart' ) . '</a></p>';
}

function psychart_google_fail( $code ) {
	wp_safe_redirect( add_query_arg( 'psy_google', $code, psychart_google_account_url() ) );
	exit;
}

function psychart_google_cookie( $value, $expires ) {
	setcookie( PSYCHART_GOOGLE_COOKIE, $value, array( 'expires' => $expires, 'path' => COOKIEPATH ? COOKIEPATH . '' : '/', 'domain' => COOKIE_DOMAIN, 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
}

/** Send the visitor to Google. */
function psychart_google_start() {
	nocache_headers();
	if ( is_user_logged_in() || ! psychart_google_ready() ) {
		wp_safe_redirect( psychart_google_account_url() );
		exit;
	}
	$state = wp_generate_password( 40, false );
	$nonce = wp_generate_password( 40, false );
	$back  = wp_validate_redirect( (string) wp_get_referer(), psychart_google_account_url() );
	set_transient( 'psy_g_' . md5( $state ), array( 'nonce' => $nonce, 'back' => remove_query_arg( 'psy_google', $back ) ), 10 * MINUTE_IN_SECONDS );
	psychart_google_cookie( $state, time() + 10 * MINUTE_IN_SECONDS ); // Ties the reply to this browser.

	wp_redirect( 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query( array( // phpcs:ignore WordPress.Security.SafeRedirect
		'client_id'     => psychart_google_key( 'id' ),
		'redirect_uri'  => psychart_google_callback_url(),
		'response_type' => 'code',
		'scope'         => 'openid email profile',
		'state'         => $state,
		'nonce'         => $nonce,
		'prompt'        => 'select_account',
	) ) );
	exit;
}
add_action( 'admin_post_nopriv_psychart_google_start', 'psychart_google_start' );
add_action( 'admin_post_psychart_google_start', 'psychart_google_start' );

/** Google sends the visitor back here. */
function psychart_google_finish() {
	// phpcs:disable WordPress.Security.NonceVerification -- protected by the OAuth state check.
	nocache_headers();
	$state  = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
	$cookie = isset( $_COOKIE[ PSYCHART_GOOGLE_COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ PSYCHART_GOOGLE_COOKIE ] ) ) : '';
	$saved  = $state ? get_transient( 'psy_g_' . md5( $state ) ) : false;
	if ( ! psychart_google_ready() || ! $saved || ! hash_equals( $state, $cookie ) ) {
		psychart_google_fail( 'failed' );
	}
	delete_transient( 'psy_g_' . md5( $state ) );
	psychart_google_cookie( '', time() - HOUR_IN_SECONDS );
	if ( empty( $_GET['code'] ) ) {
		psychart_google_fail( 'cancelled' );
	}

	$res  = wp_remote_post( 'https://oauth2.googleapis.com/token', array( 'timeout' => 15, 'body' => array(
		'code'          => sanitize_text_field( wp_unslash( $_GET['code'] ) ),
		'client_id'     => psychart_google_key( 'id' ),
		'client_secret' => psychart_google_key( 'secret' ),
		'redirect_uri'  => psychart_google_callback_url(),
		'grant_type'    => 'authorization_code',
	) ) );
	$body = is_wp_error( $res ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
	// The ID token comes straight from Google over HTTPS, so its claims are checked rather than its signature.
	$part   = explode( '.', isset( $body['id_token'] ) ? $body['id_token'] : '' );
	$claims = 3 === count( $part ) ? json_decode( base64_decode( strtr( $part[1], '-_', '+/' ) ), true ) : null;
	if ( ! $claims
		|| psychart_google_key( 'id' ) !== ( $claims['aud'] ?? '' )
		|| ! in_array( $claims['iss'] ?? '', array( 'accounts.google.com', 'https://accounts.google.com' ), true )
		|| ( $claims['exp'] ?? 0 ) < time()
		|| $saved['nonce'] !== ( $claims['nonce'] ?? '' )
		|| true !== filter_var( $claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN )
		|| empty( $claims['sub'] ) || ! is_email( $claims['email'] ?? '' ) ) {
		psychart_google_fail( 'failed' );
	}

	$id = psychart_google_user( $claims );
	wp_set_current_user( $id );
	wp_set_auth_cookie( $id, false, is_ssl() );
	$user = get_userdata( $id );
	do_action( 'wp_login', $user->user_login, $user );
	wp_safe_redirect( $saved['back'] );
	exit;
}
add_action( 'admin_post_nopriv_psychart_google_callback', 'psychart_google_finish' );
add_action( 'admin_post_psychart_google_callback', 'psychart_google_finish' );

/** Find, link or create the customer for these Google details. */
function psychart_google_user( array $claims ) {
	$sub   = sanitize_text_field( $claims['sub'] );
	$email = sanitize_email( $claims['email'] );
	$found = get_users( array( 'meta_key' => 'psychart_google_sub', 'meta_value' => $sub, 'number' => 1 ) );
	$user  = $found ? $found[0] : get_user_by( 'email', $email );

	// Staff accounts always use their password (and any two-factor plugin).
	if ( $user && psychart_is_staff( $user ) ) {
		psychart_google_fail( 'staff' );
	}

	if ( $user && ! $found ) {
		// Link by email only when Google itself runs the mailbox.
		if ( '@gmail.com' !== strtolower( substr( $email, -10 ) ) && empty( $claims['hd'] ) ) {
			psychart_google_fail( 'link' );
		}
		// Older password sign ups were not verified, so someone else may have set this password. Replace it and end old sessions.
		wp_set_password( wp_generate_password( 32 ), $user->ID );
		WP_Session_Tokens::get_instance( $user->ID )->destroy_all();
		update_user_meta( $user->ID, 'psychart_google_sub', $sub );
	}
	if ( $user ) {
		return $user->ID;
	}

	$id = wc_create_new_customer( $email, '', wp_generate_password( 32 ), array(
		'first_name' => sanitize_text_field( $claims['given_name'] ?? '' ),
		'last_name'  => sanitize_text_field( $claims['family_name'] ?? '' ),
	) );
	if ( is_wp_error( $id ) ) {
		psychart_google_fail( 'failed' );
	}
	update_user_meta( $id, 'psychart_google_sub', $sub );
	return $id;
}

add_action( 'woocommerce_before_customer_login_form', function () {
	$msg  = array(
		'failed'    => __( 'Google sign-in did not work. Please try again.', 'psychart' ),
		'cancelled' => __( 'Google sign-in was cancelled.', 'psychart' ),
		'staff'     => __( 'Staff accounts sign in from the WordPress admin login.', 'psychart' ),
		'link'      => __( 'We could not connect this Google account to your existing account. Please contact us.', 'psychart' ),
	);
	$code = isset( $_GET['psy_google'] ) ? sanitize_key( wp_unslash( $_GET['psy_google'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $msg[ $code ] ) ) {
		echo '<p class="psy-notice psy-notice--err" role="alert">' . esc_html( $msg[ $code ] ) . '</p>';
	}
} );

add_action( 'customize_register', function ( $c ) {
	$c->add_section( 'psychart_google', array(
		'title'       => __( 'Google sign-in', 'psychart' ),
		/* translators: %s: redirect URL */
		'description' => sprintf( __( 'Create a "Web application" OAuth client in Google Cloud Console and add this Authorised redirect URI: %s', 'psychart' ), '<br><code>' . esc_html( psychart_google_callback_url() ) . '</code>' ),
	) );
	foreach ( array( 'id' => __( 'Client ID', 'psychart' ), 'secret' => __( 'Client secret', 'psychart' ) ) as $k => $label ) {
		$c->add_setting( 'psychart_google_' . $k, array( 'sanitize_callback' => 'sanitize_text_field' ) );
		$c->add_control( 'psychart_google_' . $k, array( 'section' => 'psychart_google', 'label' => $label, 'type' => 'secret' === $k ? 'password' : 'text' ) );
	}
} );
