<?php
/**
 * Phase 5: content pages (About, FAQ, Shipping & Returns, Contact), 404, cart/checkout/account support.
 */
defined( 'ABSPATH' ) || exit;

/** Page header used by every content template. */
function psychart_page_head( $label, $title, $intro = '' ) {
	?>
	<header class="psy-pagehead">
		<?php if ( $label ) : ?><p class="psy-label"><?php echo esc_html( $label ); ?></p><?php endif; ?>
		<h1 class="psy-display psy-pagehead__title"><?php echo esc_html( $title ); ?></h1>
		<?php if ( $intro ) : ?><p class="psy-pagehead__intro"><?php echo esc_html( $intro ); ?></p><?php endif; ?>
	</header>
	<?php
}

/** True when the current page has editor content the owner wrote. */
function psychart_has_editor_content() {
	return '' !== trim( wp_strip_all_tags( (string) get_post_field( 'post_content', get_queried_object_id() ) ) );
}

/* ---------------------------------------------------------------- About */

function psychart_about_defaults() {
	return array(
		'intro'        => __( "PSΨCHART.CO is an independent, design-driven premium streetwear label, founded in 2026, mixing street, punk, biker, skate and vintage influences into pieces that stand out from the usual everyday shit. We're all about original designs, carefully picked fabrics and garments with a little extra character.", 'psychart' ),
		'phil_title'   => __( 'Philosophy', 'psychart' ),
		'phil_text'    => __( "We design fewer pieces and make them better. Every cut is drawn to sit quietly on the body and say more than a logo ever could. Clothes are a way to edit yourself, not announce yourself.", 'psychart' ),
		'sust_title'   => __( 'Sustainability', 'psychart' ),
		'sust_text'    => __( "Small runs, considered fabrics and no seasonal dumping. We make what we can stand behind and keep it in circulation for as long as possible.", 'psychart' ),
		'stat1_value'  => '100%',
		'stat1_label'  => __( 'Original designs', 'psychart' ),
		'stat3_value'  => __( '14-day', 'psychart' ),
		'stat3_label'  => __( 'Returns', 'psychart' ),
	);
}

function psychart_about( $key ) {
	$d = psychart_about_defaults();
	return get_theme_mod( 'psychart_about_' . $key, isset( $d[ $key ] ) ? $d[ $key ] : '' );
}

add_action( 'customize_register', function ( WP_Customize_Manager $wp_customize ) {
	$wp_customize->add_section( 'psychart_about', array(
		'title'    => __( 'About page', 'psychart' ),
		'priority' => 31,
	) );
	$labels = array(
		'intro'       => array( __( 'Intro', 'psychart' ), 'textarea' ),
		'phil_title'  => array( __( 'Philosophy title', 'psychart' ), 'text' ),
		'phil_text'   => array( __( 'Philosophy text', 'psychart' ), 'textarea' ),
		'sust_title'  => array( __( 'Sustainability title', 'psychart' ), 'text' ),
		'sust_text'   => array( __( 'Sustainability text', 'psychart' ), 'textarea' ),
		'stat1_value' => array( __( 'Stat 1 value', 'psychart' ), 'text' ),
		'stat1_label' => array( __( 'Stat 1 label', 'psychart' ), 'text' ),
		'stat3_value' => array( __( 'Stat 3 value', 'psychart' ), 'text' ),
		'stat3_label' => array( __( 'Stat 3 label', 'psychart' ), 'text' ),
	);
	$defaults = psychart_about_defaults();
	foreach ( $labels as $key => $def ) {
		$id = 'psychart_about_' . $key;
		$wp_customize->add_setting( $id, array(
			'default'           => $defaults[ $key ],
			'sanitize_callback' => 'textarea' === $def[1] ? 'sanitize_textarea_field' : 'sanitize_text_field',
		) );
		$wp_customize->add_control( $id, array( 'label' => $def[0], 'section' => 'psychart_about', 'type' => $def[1] ) );
	}

	$wp_customize->add_setting( 'psychart_contact_email', array(
		'default'           => '',
		'sanitize_callback' => 'sanitize_email',
	) );
	$wp_customize->add_control( 'psychart_contact_email', array(
		'label'       => __( 'Contact form recipient', 'psychart' ),
		'description' => __( 'Where Contact page messages are sent. Empty = the site admin email.', 'psychart' ),
		'section'     => 'psychart_about',
		'type'        => 'email',
	) );
} );

/* ----------------------------------------------------------------- FAQ */

function psychart_faq_items() {
	$items = array(
		array( __( 'How does sizing work?', 'psychart' ), __( 'Use “Find my size” on any product page. It takes your measurements, body shape and preferred fit and recommends a size. Every product also has its own size chart.', 'psychart' ) ),
		array( __( 'When will my order ship?', 'psychart' ), __( 'Orders are packed within a few business days. You will get an email with tracking as soon as your parcel leaves us.', 'psychart' ) ),
		array( __( 'Can I return or exchange something?', 'psychart' ), __( 'Yes. You have 14 days from delivery to return unworn items with their tags attached. See Shipping & Returns for the steps.', 'psychart' ) ),
		array( __( 'How do I care for my pieces?', 'psychart' ), __( 'Care instructions are listed on each product page under Materials & care. In general: wash cold, inside out, and hang dry.', 'psychart' ) ),
		array( __( 'I have a problem with my order.', 'psychart' ), __( 'Write to us through the Contact page with your order number and we will sort it out.', 'psychart' ) ),
	);
	return apply_filters( 'psychart_faq_items', $items );
}

/* ------------------------------------------------------------- Contact */

add_action( 'admin_post_nopriv_psychart_contact', 'psychart_contact_submit' );
add_action( 'admin_post_psychart_contact', 'psychart_contact_submit' );

function psychart_contact_redirect( $args ) {
	$back = wp_get_referer();
	$back = $back ? $back : home_url( '/contact/' );
	$back = remove_query_arg( array( 'sent', 'err' ), $back );
	wp_safe_redirect( add_query_arg( $args, $back ) . '#contact-form' );
	exit;
}

function psychart_contact_submit() {
	// PHP empties the whole request when it is larger than the server allows.
	if ( empty( $_POST ) && ! empty( $_SERVER['CONTENT_LENGTH'] ) ) { // phpcs:ignore WordPress.Security
		psychart_contact_redirect( array( 'err' => 'files' ) );
	}
	$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'psychart_contact' ) ) {
		psychart_contact_redirect( array( 'err' => 'expired' ) );
	}
	if ( ! empty( $_POST['website'] ) ) { // Honeypot: pretend success.
		psychart_contact_redirect( array( 'sent' => 1 ) );
	}

	$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$phone   = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
	$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';

	// Phone is required: digits, spaces, + - ( ) . only, and 7 to 15 digits.
	$digits = preg_replace( '/\D+/', '', $phone );
	$phone_ok = '' !== $phone && preg_match( '/^[0-9+\-\s().]+$/', $phone ) && strlen( $digits ) >= 7 && strlen( $digits ) <= 15;

	if ( '' === $name || ! is_email( $email ) || ! $phone_ok || strlen( $message ) < 5 ) {
		psychart_contact_redirect( array( 'err' => 'invalid' ) );
	}

	$files = psychart_media_files();
	if ( $files && ! psychart_media_valid( $files, 'contact' ) ) {
		psychart_contact_redirect( array( 'err' => 'files' ) );
	}

	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'psy_contact_' . md5( $ip );
	if ( get_transient( $key ) ) {
		psychart_contact_redirect( array( 'err' => 'wait' ) );
	}
	set_transient( $key, 1, MINUTE_IN_SECONDS );

	$to = sanitize_email( get_theme_mod( 'psychart_contact_email', '' ) );
	$to = $to ? $to : get_option( 'admin_email' );

	/* translators: %s: sender name */
	$subject = sprintf( __( '[%1$s] Message from %2$s', 'psychart' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $name );
	$body    = $message . "\n\n— " . $name . ' <' . $email . ">\nPhone: " . $phone;
	$saved = psychart_media_save( $files, 'contact' );
	if ( count( $saved ) !== count( $files ) ) {
		foreach ( $saved as $s ) {
			wp_delete_file( $s['file'] );
		}
		delete_transient( $key );
		psychart_contact_redirect( array( 'err' => 'files' ) );
	}
	if ( $saved ) {
		$body .= "\n\n" . __( 'Attached photos / videos:', 'psychart' ) . "\n" . implode( "\n", wp_list_pluck( $saved, 'url' ) );
	}
	$headers = array( 'Reply-To: ' . $name . ' <' . $email . '>' );

	$ok = wp_mail( $to, $subject, $body, $headers );
	do_action( 'psychart_contact_sent', $name, $email, $message, $ok, $phone );

	psychart_contact_redirect( $ok ? array( 'sent' => 1 ) : array( 'err' => 'mail' ) );
}

/* -------------------------------------------------- Create default pages */

/** On first activation, create the pages the footer links already point to. */
add_action( 'after_switch_theme', function () {
	if ( get_option( 'psychart_pages_created' ) ) {
		return;
	}
	$pages = array(
		'about'            => __( 'About', 'psychart' ),
		'faq'              => __( 'FAQ', 'psychart' ),
		'shipping-returns' => __( 'Shipping & Returns', 'psychart' ),
		'contact'          => __( 'Contact', 'psychart' ),
	);
	foreach ( $pages as $slug => $title ) {
		if ( get_page_by_path( $slug ) ) {
			continue;
		}
		wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_name'    => $slug,
			'post_title'   => $title,
			'post_content' => '',
		) );
	}
	update_option( 'psychart_pages_created', 1 );
} );

/* ------------------------------------------------- Brand story content */

/** Copy for the extra About-page sections. Filterable so it can be changed without editing templates. */
function psychart_brand_content() {
	$c = array(
		'founder'  => array(
			'label'  => __( "The founder's note", 'psychart' ),
			'title'  => __( "This is my world. You're invited.", 'psychart' ),
			'text'   => array(
				__( 'I started PSΨCHART.CO because I wanted to create clothes I\'d genuinely want to keep in my own wardrobe.', 'psychart' ),
				__( "I wasn't interested in making another clothing label just to sell more clothes. I wanted to build a creative world, give garments a soul and bring together people whose taste and personalities resonate with mine.", 'psychart' ),
				__( "And honestly, I don't expect everyone to understand it.", 'psychart' ),
				__( 'Your first order is your entry ticket. Step into the world your alter ego desires.', 'psychart' ),
			),
			'sign'   => __( 'Devanithi Nepheg', 'psychart' ),
			'role'   => __( 'Founder, PSΨCHART.CO', 'psychart' ),
		),
		'beliefs'  => array(
			'label' => __( 'What we believe in', 'psychart' ),
			'items' => array(
				array( __( 'Be your own damn self', 'psychart' ), __( "Your style, your identity. Don't dress like everybody else just because it's trending.", 'psychart' ) ),
				array( __( 'Handmade, not cookie-cutter', 'psychart' ), __( 'Distressing, fading, studs and random creative interventions. We like getting our hands dirty.', 'psychart' ) ),
				array( __( 'No two pieces are exactly alike', 'psychart' ), __( 'Same collection, different character. Handmade treatments mean each piece ≠ every other piece.', 'psychart' ) ),
				array( __( 'Quality matters. Period.', 'psychart' ), __( 'Good fabrics, proper construction and details that actually make a difference. No shortcuts.', 'psychart' ) ),
				array( __( "Premium doesn't have to cost a fortune", 'psychart' ), __( "We're here to make original, design-driven streetwear attainable without killing your wallet.", 'psychart' ) ),
			),
		),
		'process'  => array(
			'label'  => __( 'The process behind the piece', 'psychart' ),
			'title'  => __( "We don't just make it. We get our hands on it.", 'psychart' ),
			'text'   => __( "From fabric hunting and garment development to distressing, fading, stud placement and all the little experiments in between \xe2\x80\x94 there's a whole lot goin' on before a piece makes it to your wardrobe.", 'psychart' ),
			'teaser' => __( 'Wanna see how the magic happens?', 'psychart' ),
			'follow' => __( 'Follow the madness on Instagram. Get a behind-the-scenes look at our experiments, creative process, occasional fails and everything that goes into every drop.', 'psychart' ),
			'ig'     => array(
				array( '@psychart_fam', 'https://www.instagram.com/psychart_fam/', __( 'Instagram', 'psychart' ) ),
				array( '@psychart.co', 'https://www.instagram.com/psychart.co/', __( 'Official page', 'psychart' ) ),
			),
		),
		'confidence' => array(
			'label' => __( 'Shop with confidence', 'psychart' ),
			'title' => __( 'No unnecessary drama.', 'psychart' ),
			'text'  => __( 'Just shop, enjoy and wear your shit.', 'psychart' ),
			'items' => array(
				array( __( '14-day returns', 'psychart' ), __( 'No questions asked.', 'psychart' ) ),
				array( __( 'Secure payments', 'psychart' ), __( 'Your checkout is safe with us.', 'psychart' ) ),
				array( __( 'Quality checked', 'psychart' ), __( 'Every order gets checked before dispatch.', 'psychart' ) ),
				array( __( 'Limited-batch drops', 'psychart' ), __( 'Small batches, distinctive pieces.', 'psychart' ) ),
				array( __( "We've got your back", 'psychart' ), __( "Need help? We're just an email away.", 'psychart' ) ),
			),
			'email' => psychart_support_email(),
		),
	);
	return apply_filters( 'psychart_brand_content', $c );
}

/** Contact email shown in the footer. */
function psychart_support_email() {
	return apply_filters( 'psychart_support_email', 'connect@psychart.co' );
}

/**
 * Footer default links to a page, but only once that page exists and is published,
 * so a fresh install never shows a link that 404s.
 */
function psychart_published_page_url( $slug ) {
	$page = get_page_by_path( $slug );
	return ( $page && 'publish' === $page->post_status ) ? get_permalink( $page ) : '';
}

/**
 * One-time upgrade (v1.3.0): create the policy pages the new footer refers to as DRAFTS,
 * so the owner can add the policy text and publish. Existing pages are never touched.
 */
add_action( 'admin_init', function () {
	if ( get_option( 'psychart_pages_v130' ) ) {
		return;
	}
	$pages = array(
		'refund-policy'    => __( 'Refund Policy', 'psychart' ),
		'shipping-policy'  => __( 'Shipping Policy', 'psychart' ),
		'terms-conditions' => __( 'Terms & Conditions', 'psychart' ),
		'size-guide'       => __( 'Size Guide', 'psychart' ),
	);
	foreach ( $pages as $slug => $title ) {
		if ( get_page_by_path( $slug ) ) {
			continue;
		}
		wp_insert_post( array(
			'post_type'   => 'page',
			'post_status' => 'draft',
			'post_name'   => $slug,
			'post_title'  => $title,
		) );
	}
	update_option( 'psychart_pages_v130', 1 );
} );

/* ------------------------------------------------------ WooCommerce bits */

// Cross-sells use the product loop; the theme keeps the cart focused instead.
add_action( 'init', function () {
	remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );
} );

// Body class so CSS can target wide commerce pages.
add_filter( 'body_class', function ( $classes ) {
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		$classes[] = 'psy-commerce';
	}
	return $classes;
} );
