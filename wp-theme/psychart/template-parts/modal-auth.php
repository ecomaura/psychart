<?php
defined( 'ABSPATH' ) || exit;
$psy_lost = function_exists( 'wc_lostpassword_url' ) ? wc_lostpassword_url() : wp_lostpassword_url();
?>
<div class="psy-modal" id="psy-auth" role="dialog" aria-modal="true" aria-labelledby="psy-auth-title" hidden>
	<div class="psy-modal__backdrop" data-psy-auth-close></div>
	<div class="psy-modal__card">
		<button type="button" class="psy-iconbtn psy-modal__close" data-psy-auth-close aria-label="<?php esc_attr_e( 'Close', 'psychart' ); ?>"><?php echo psychart_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		<h2 class="psy-display psy-modal__title" id="psy-auth-title"><?php esc_html_e( 'Your account', 'psychart' ); ?></h2>

		<div class="psy-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Account', 'psychart' ); ?>">
			<button type="button" class="psy-tabs__tab is-active" role="tab" id="psy-tab-signin" aria-selected="true" aria-controls="psy-pane-signin" data-psy-auth-tab="signin"><?php esc_html_e( 'Sign in', 'psychart' ); ?></button>
			<button type="button" class="psy-tabs__tab" role="tab" id="psy-tab-signup" aria-selected="false" aria-controls="psy-pane-signup" tabindex="-1" data-psy-auth-tab="signup"><?php esc_html_e( 'Sign up', 'psychart' ); ?></button>
		</div>

		<?php psychart_google_button(); ?>

		<form class="psy-modal__pane" id="psy-pane-signin" role="tabpanel" aria-labelledby="psy-tab-signin" data-psy-auth-form="login" novalidate>
			<p class="psy-field">
				<label class="psy-label" for="psy-login-user"><?php esc_html_e( 'Email or username', 'psychart' ); ?></label>
				<input class="psy-input" type="text" id="psy-login-user" name="username" autocomplete="username" required>
			</p>
			<p class="psy-field">
				<label class="psy-label" for="psy-login-pass"><?php esc_html_e( 'Password', 'psychart' ); ?></label>
				<input class="psy-input" type="password" id="psy-login-pass" name="password" autocomplete="current-password" required>
			</p>
			<p class="psy-check"><label><input type="checkbox" name="remember" value="1"> <span><?php esc_html_e( 'Remember me', 'psychart' ); ?></span></label></p>
			<p class="psy-modal__msg" role="alert" data-psy-auth-msg></p>
			<button type="submit" class="psy-btn psy-btn--solid psy-btn--block"><?php esc_html_e( 'Sign in', 'psychart' ); ?></button>
			<p class="psy-auth__lost"><a class="psy-link-underline" href="<?php echo esc_url( $psy_lost ); ?>"><?php esc_html_e( 'Forgot password?', 'psychart' ); ?></a></p>
		</form>

		<form class="psy-modal__pane" id="psy-pane-signup" role="tabpanel" aria-labelledby="psy-tab-signup" data-psy-auth-form="register" novalidate hidden>
			<p class="psy-field">
				<label class="psy-label" for="psy-reg-email"><?php esc_html_e( 'Email', 'psychart' ); ?></label>
				<input class="psy-input" type="email" id="psy-reg-email" name="email" autocomplete="email" required>
			</p>
			<p class="psy-field">
				<label class="psy-label" for="psy-reg-pass"><?php esc_html_e( 'Password', 'psychart' ); ?></label>
				<input class="psy-input" type="password" id="psy-reg-pass" name="password" autocomplete="new-password" minlength="8" required>
				<small class="psy-modal__hint"><?php esc_html_e( 'At least 8 characters.', 'psychart' ); ?></small>
			</p>
			<p class="psy-modal__hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
			<p class="psy-modal__msg" role="alert" data-psy-auth-msg></p>
			<button type="submit" class="psy-btn psy-btn--solid psy-btn--block"><?php esc_html_e( 'Create account', 'psychart' ); ?></button>
		</form>

		<div class="psy-modal__foot">
			<a class="psy-modal__link" href="<?php echo esc_url( psychart_rate_url() ); ?>"><?php echo psychart_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Rate Your Experience', 'psychart' ); ?></span></a>
			<div class="psy-modal__link">
				<?php echo psychart_icon( 'contrast' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span id="psy-theme-label-modal"><?php esc_html_e( 'Dark Colour Theme', 'psychart' ); ?></span>
				<button type="button" class="psy-switch" role="switch" aria-checked="false" aria-labelledby="psy-theme-label-modal" data-psy-theme-toggle><span class="psy-switch__knob"></span></button>
			</div>
			<div class="psy-modal__link" data-psy-music-row hidden>
				<?php echo psychart_icon( 'music' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span id="psy-music-label-modal"><?php esc_html_e( 'Pause Music', 'psychart' ); ?></span>
				<button type="button" class="psy-switch" role="switch" aria-checked="false" aria-labelledby="psy-music-label-modal" data-psy-music-toggle><span class="psy-switch__knob"></span></button>
			</div>
		</div>
	</div>
</div>
