<?php
/**
 * Sign in / Sign up with Google. Overrides woocommerce/myaccount/form-login.php
 *
 * @version 9.9.0
 */
defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_customer_login_form' ); ?>

<div class="psy-auth">
	<section class="psy-auth__panel">
		<h2 class="psy-display psy-auth__title"><?php esc_html_e( 'Your account', 'psychart' ); ?></h2>
		<p class="psy-auth__note"><?php esc_html_e( 'Sign in or sign up with your Google account.', 'psychart' ); ?></p>
		<?php psychart_google_button(); ?>
	</section>
</div>

<?php do_action( 'woocommerce_after_customer_login_form' ); ?>
