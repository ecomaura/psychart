<?php
defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'psychart', PSYCHART_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'custom-logo', array(
		'height'      => 60,
		'width'       => 240,
		'flex-height' => true,
		'flex-width'  => true,
	) );

	// WooCommerce. Gallery lightbox/zoom/slider are off: the product page (Phase 4) ships its own.
	add_theme_support( 'woocommerce', array(
		'thumbnail_image_width' => 640,
		'single_image_width'    => 1000,
	) );

	register_nav_menus( array(
		'primary'        => __( 'Menu drawer', 'psychart' ),
		'footer_shop'    => __( 'Footer: Shop', 'psychart' ),
		'footer_help'    => __( 'Footer: Help', 'psychart' ),
		'footer_company' => __( 'Footer: Company', 'psychart' ),
	) );
} );

/**
 * Default links used until menus are assigned in Appearance > Menus.
 * Each item: label => url, with 'search' as a special value that opens the search overlay.
 */
function psychart_default_links( $location ) {
	$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	$acct = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );

	// Accessories links to the product category with that slug; falls back to the shop until it exists.
	$accessories = $shop;
	if ( taxonomy_exists( 'product_cat' ) ) {
		$acc_term = get_term_by( 'slug', 'accessories', 'product_cat' );
		if ( $acc_term && ! is_wp_error( $acc_term ) ) {
			$acc_link = get_term_link( $acc_term );
			$accessories = is_wp_error( $acc_link ) ? $shop : $acc_link;
		}
	}

	$defaults = array(
		'primary'        => array_merge(
			array(
				__( 'Shop All', 'psychart' )     => $shop,
				__( 'New Arrivals', 'psychart' ) => add_query_arg( 'orderby', 'date', $shop ),
			),
			function_exists( 'psychart_category_links' ) ? psychart_category_links( 10 ) : array()
		),
		'footer_shop'    => array(
			__( 'All Products', 'psychart' ) => $shop,
			__( 'New Arrivals', 'psychart' ) => add_query_arg( 'orderby', 'date', $shop ),
			__( 'Accessories', 'psychart' )  => $accessories,
		),
		'footer_help'    => array_filter( array(
			__( 'Track Your Order', 'psychart' )      => function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'orders' ) : $acct,
			__( 'Shipping & Delivery', 'psychart' )   => home_url( '/shipping-returns/' ),
			__( 'Returns & Exchanges', 'psychart' )   => home_url( '/shipping-returns/#returns' ),
			__( 'Size & Fit Guide', 'psychart' )      => function_exists( 'psychart_published_page_url' ) ? psychart_published_page_url( 'size-guide' ) : '',
			__( 'Query? (Email Us - connect@psychart.co)', 'psychart' ) => 'mailto:connect@psychart.co',
		) ),
		'footer_company' => array_filter( array(
			__( 'About Us', 'psychart' )          => home_url( '/about/' ),
			__( 'FAQs', 'psychart' )              => home_url( '/faq/' ),
			__( 'Our Story', 'psychart' )         => home_url( '/about/#story' ),
			__( 'Privacy Policy', 'psychart' )    => function_exists( 'get_privacy_policy_url' ) ? get_privacy_policy_url() : '',
			__( 'Refund Policy', 'psychart' )     => function_exists( 'psychart_published_page_url' ) ? psychart_published_page_url( 'refund-policy' ) : '',
			__( 'Shipping Policy', 'psychart' )   => function_exists( 'psychart_published_page_url' ) ? psychart_published_page_url( 'shipping-policy' ) : '',
			__( 'Terms & Conditions', 'psychart' ) => function_exists( 'psychart_published_page_url' ) ? psychart_published_page_url( 'terms-conditions' ) : '',
		) ),
	);
	return isset( $defaults[ $location ] ) ? $defaults[ $location ] : array();
}

/**
 * Print a link list for a menu location: the assigned WP menu if any, otherwise the defaults.
 */
function psychart_render_links( $location, $class = '' ) {
	if ( has_nav_menu( $location ) ) {
		wp_nav_menu( array(
			'theme_location' => $location,
			'container'      => false,
			'menu_class'     => $class,
			'depth'          => 1,
			'fallback_cb'    => false,
		) );
		return;
	}
	echo '<ul class="' . esc_attr( $class ) . '">';
	foreach ( psychart_default_links( $location ) as $label => $url ) {
		if ( 'search' === $url ) {
			echo '<li><button type="button" class="psy-link-btn" data-psy-open="search">' . esc_html( $label ) . '</button></li>';
		} else {
			echo '<li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
		}
	}
	echo '</ul>';
}

/** Inline SVG icons (stroke style, 1.5px) used across the shell. */
function psychart_icon( $name ) {
	$p = array(
		'menu'   => '<path d="M3 7h18M3 12h18M3 17h18"/>',
		'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/>',
		'bag'    => '<path d="M5 8h14l-1 12H6L5 8Z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/>',
		'close'  => '<path d="M6 6l12 12M18 6 6 18"/>',
		'arrow'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'filter' => '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
		'box'    => '<path d="M12 3 4 7v10l8 4 8-4V7l-8-4Z"/><path d="M4 7l8 4 8-4M12 11v10"/>',
		'arrow-ne' => '<path d="M7 17 17 7M8 7h9v9"/>',
		'plus'   => '<path d="M12 5v14M5 12h14"/>',
		'minus'  => '<path d="M5 12h14"/>',
		'sun'    => '<circle cx="12" cy="12" r="4"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6 7 7M17 17l1.4 1.4M5.6 18.4 7 17M17 7l1.4-1.4"/>',
		'moon'   => '<path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5Z"/>',
		'truck'  => '<path d="M2.5 6.5h11v9h-11z"/><path d="M13.5 9.5h4l3 3v3h-7"/><circle cx="7" cy="17" r="1.8"/><circle cx="17" cy="17" r="1.8"/>',
		'chevron' => '<path d="m9 5 7 7-7 7"/>',
		'user'   => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="10" r="3"/><path d="M6.2 18.2c1.2-2.2 3.2-3.2 5.8-3.2s4.6 1 5.8 3.2"/>',
		'star'   => '<path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.8-5.2 2.8 1-5.8-4.3-4.1 5.9-.9L12 3.5Z"/>',
		'home'   => '<path d="M4 11 12 4l8 7"/><path d="M6 9.5V20h12V9.5M10 20v-5h4v5"/>',
		'music'    => '<path d="M9 18V6l10-2v12"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="16.5" cy="16" r="2.5"/>',
		'contrast' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 3.5v17a8.5 8.5 0 0 0 0-17Z" fill="currentColor"/>',
	);
	if ( ! isset( $p[ $name ] ) ) {
		return '';
	}
	return '<svg class="psy-icon psy-icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square" aria-hidden="true" focusable="false">' . $p[ $name ] . '</svg>';
}

/** Brand emblem <img> pair (light + dark variants; CSS shows the one for the active theme). */
function psychart_brandmark() {
	$base = PSYCHART_URI . '/assets/img/brand/';
	return '<img class="psy-brandmark psy-brandmark--light" src="' . esc_url( $base . 'emblem-light.png' ) . '" width="40" height="40" alt="" decoding="async">'
		. '<img class="psy-brandmark psy-brandmark--dark" src="' . esc_url( $base . 'emblem-dark.png' ) . '" width="40" height="40" alt="" decoding="async">';
}

/** Two-letter initials for the account avatar. */
function psychart_initials( $name ) {
	$parts = preg_split( '/\s+/', trim( (string) $name ) );
	$out   = '';
	foreach ( array_slice( array_filter( $parts ), 0, 2 ) as $w ) {
		$out .= function_exists( 'mb_substr' ) ? mb_substr( $w, 0, 1 ) : substr( $w, 0, 1 );
	}
	return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $out ) : strtoupper( $out );
}

/** Where "Rate Your Experience" goes: Customizer > Site Identity > Rate Your Experience link, else the Contact page. */
function psychart_rate_url() {
	$u = get_theme_mod( 'psychart_rate_url', '' );
	return $u ? $u : home_url( '/contact/' );
}

/** Wordmark logo <img> pair (black for light theme, white for dark theme; CSS shows the active one). */
function psychart_wordmark_img( $class = '' ) {
	$base = PSYCHART_URI . '/assets/img/brand/';
	$alt  = esc_attr( get_bloginfo( 'name' ) . ' - ' . __( 'Your Alter Ego', 'psychart' ) );
	return '<img class="psy-wm psy-wm--light ' . esc_attr( $class ) . '" src="' . esc_url( $base . 'wordmark-light.png' ) . '" width="900" height="163" alt="' . $alt . '" decoding="async">'
		. '<img class="psy-wm psy-wm--dark ' . esc_attr( $class ) . '" src="' . esc_url( $base . 'wordmark-dark.png' ) . '" width="900" height="188" alt="" aria-hidden="true" decoding="async">';
}

/**
 * Side-menu items, fixed to the brand design (not tied to Appearance > Menus or the category list).
 * Label => [ category slug or '' , fallback URL ]. Filter: psychart_menu_items.
 */
function psychart_menu_items() {
	$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	$cats = array(
		__( 'One of One', 'psychart' )  => 'one-of-one',
		__( 'T-Shirts', 'psychart' )    => 't-shirts',
		__( 'Shirts', 'psychart' )      => 'shirts',
		__( 'Bottoms', 'psychart' )     => 'bottoms',
		__( 'Outerwear', 'psychart' )   => 'outerwear',
		__( 'Accessories', 'psychart' ) => 'accessories',
		__( 'Sets', 'psychart' )        => 'sets',
	);
	$items = array(
		__( 'Shop All', 'psychart' )     => $shop,
		__( 'New Arrivals', 'psychart' ) => add_query_arg( 'orderby', 'date', $shop ),
	);
	foreach ( $cats as $label => $slug ) {
		$url  = '';
		$term = taxonomy_exists( 'product_cat' ) ? get_term_by( 'slug', $slug, 'product_cat' ) : false;
		if ( $term ) {
			$link = get_term_link( $term );
			$url  = is_wp_error( $link ) ? '' : $link;
		}
		$items[ $label ] = $url ? $url : home_url( '/product-category/' . $slug . '/' );
	}
	return apply_filters( 'psychart_menu_items', $items );
}
