<?php defined( 'ABSPATH' ) || exit; ?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="psy-skip" href="#main"><?php esc_html_e( 'Skip to content', 'psychart' ); ?></a>

<header class="psy-header" id="psy-header">
	<div class="psy-header__inner">
		<button type="button" class="psy-iconbtn psy-header__menu" data-psy-open="menu" aria-label="<?php esc_attr_e( 'Open menu', 'psychart' ); ?>" aria-controls="psy-menu" aria-expanded="false">
			<?php echo psychart_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</button>

		<a class="psy-wordmark" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
			<?php
			if ( has_custom_logo() ) {
				echo wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'full', false, array( 'class' => 'psy-wordmark__img' ) );
			} else {
				echo psychart_wordmark_img( 'psy-wm--header' ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
		</a>

		<div class="psy-header__actions">
			<button type="button" class="psy-iconbtn" data-psy-open="search" aria-label="<?php esc_attr_e( 'Search', 'psychart' ); ?>" aria-controls="psy-search" aria-expanded="false">
				<?php echo psychart_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</button>
			<button type="button" class="psy-iconbtn psy-header__bag" data-psy-open="bag" aria-label="<?php esc_attr_e( 'Open bag', 'psychart' ); ?>" aria-controls="psy-bag" aria-expanded="false">
				<?php echo psychart_icon( 'bag' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span class="psy-bag-count" data-count="<?php echo esc_attr( psychart_cart_count() ); ?>"><?php echo esc_html( psychart_cart_count() ); ?></span>
			</button>

			<?php
			$psy_user = is_user_logged_in() ? wp_get_current_user() : null;
			$psy_acct = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
			?>
			<div class="psy-acct" data-psy-acct>
				<button type="button" class="psy-iconbtn psy-acct__btn" data-psy-acct-btn<?php echo $psy_user ? '' : ' data-psy-auth-open'; ?> aria-haspopup="<?php echo $psy_user ? 'true' : 'dialog'; ?>" aria-expanded="false" aria-controls="<?php echo $psy_user ? 'psy-acct-menu' : 'psy-auth'; ?>" aria-label="<?php esc_attr_e( 'Account menu', 'psychart' ); ?>">
					<?php echo psychart_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</button>
				<div class="psy-acct__menu" id="psy-acct-menu" hidden>
					<?php if ( $psy_user ) : ?>
					<a class="psy-acct__who" href="<?php echo esc_url( $psy_acct ); ?>">
						<span class="psy-acct__avatar" aria-hidden="true"><?php echo esc_html( psychart_initials( $psy_user->display_name ) ); ?></span>
						<span class="psy-acct__id"><strong><?php echo esc_html( $psy_user->display_name ); ?></strong><small><?php echo esc_html( $psy_user->user_email ); ?></small></span>
					</a>
					<?php else : ?>
					<a class="psy-acct__who" href="<?php echo esc_url( $psy_acct ); ?>">
						<span class="psy-acct__avatar" aria-hidden="true"><?php echo psychart_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<span class="psy-acct__id"><strong><?php esc_html_e( 'Welcome', 'psychart' ); ?></strong><small><?php esc_html_e( 'Sign in or create an account', 'psychart' ); ?></small></span>
					</a>
					<?php endif; ?>
					<ul class="psy-acct__list">
						<li><a class="psy-acct__item" href="<?php echo esc_url( psychart_rate_url() ); ?>"><?php echo psychart_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Rate Your Experience', 'psychart' ); ?></span></a></li>
						<li>
							<div class="psy-acct__item psy-acct__item--row">
								<?php echo psychart_icon( 'contrast' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<span id="psy-theme-label"><?php esc_html_e( 'Dark Colour Theme', 'psychart' ); ?></span>
								<button type="button" class="psy-switch" role="switch" aria-checked="false" aria-labelledby="psy-theme-label" data-psy-theme-toggle><span class="psy-switch__knob"></span></button>
							</div>
						</li>
						<li data-psy-music-row hidden>
							<div class="psy-acct__item psy-acct__item--row">
								<?php echo psychart_icon( 'music' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<span id="psy-music-label"><?php esc_html_e( 'Pause Music', 'psychart' ); ?></span>
								<button type="button" class="psy-switch" role="switch" aria-checked="false" aria-labelledby="psy-music-label" data-psy-music-toggle><span class="psy-switch__knob"></span></button>
							</div>
						</li>
						<li><a class="psy-acct__item" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo psychart_icon( 'home' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Home Page', 'psychart' ); ?></span></a></li>
					</ul>
				</div>
			</div>
		</div>
	</div>
</header>

<?php get_template_part( 'template-parts/drawer-menu' ); ?>
<?php get_template_part( 'template-parts/overlay-search' ); ?>
<?php get_template_part( 'template-parts/drawer-bag' ); ?>
<div class="psy-scrim" data-psy-close hidden></div>

<main id="main" class="psy-main" tabindex="-1">
