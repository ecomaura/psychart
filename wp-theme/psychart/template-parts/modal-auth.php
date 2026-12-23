<?php
defined( 'ABSPATH' ) || exit;
?>
<div class="psy-modal" id="psy-auth" role="dialog" aria-modal="true" aria-labelledby="psy-auth-title" hidden>
	<div class="psy-modal__backdrop" data-psy-auth-close></div>
	<div class="psy-modal__card">
		<button type="button" class="psy-iconbtn psy-modal__close" data-psy-auth-close aria-label="<?php esc_attr_e( 'Close', 'psychart' ); ?>"><?php echo psychart_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		<h2 class="psy-display psy-modal__title" id="psy-auth-title"><?php esc_html_e( 'Your account', 'psychart' ); ?></h2>

		<p class="psy-modal__intro"><?php esc_html_e( 'Sign in or sign up with your Google account.', 'psychart' ); ?></p>
		<?php psychart_google_button(); ?>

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
