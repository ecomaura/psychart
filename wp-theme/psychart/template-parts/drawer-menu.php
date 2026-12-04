<?php defined( 'ABSPATH' ) || exit; ?>
<aside class="psy-drawer psy-drawer--left" id="psy-menu" role="dialog" aria-modal="true" aria-labelledby="psy-menu-title" aria-hidden="true" hidden>
	<div class="psy-drawer__head">
		<h2 class="psy-drawer__title" id="psy-menu-title"><?php esc_html_e( 'Menu', 'psychart' ); ?></h2>
		<button type="button" class="psy-iconbtn" data-psy-close aria-label="<?php esc_attr_e( 'Close menu', 'psychart' ); ?>"><?php echo psychart_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</div>
	<nav class="psy-drawer__body" aria-label="<?php esc_attr_e( 'Menu', 'psychart' ); ?>">
		<ul class="psy-menu-list">
			<?php foreach ( psychart_menu_items() as $label => $url ) : ?>
				<li><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a></li>
			<?php endforeach; ?>
		</ul>
		<button type="button" class="psy-menu-search" data-psy-open="search" aria-label="<?php esc_attr_e( 'Search', 'psychart' ); ?>"><?php echo psychart_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</nav>
</aside>
