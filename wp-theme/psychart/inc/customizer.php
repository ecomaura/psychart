<?php
defined( 'ABSPATH' ) || exit;

add_action( 'customize_register', function ( WP_Customize_Manager $wp_customize ) {
	$wp_customize->add_panel( 'psychart_home', array(
		'title'    => __( 'Home page', 'psychart' ),
		'priority' => 30,
	) );

	// Product choices for the story cards (first 200 published products).
	$products = array( 0 => __( '— None (links to Shop) —', 'psychart' ) );
	if ( function_exists( 'wc_get_products' ) ) {
		foreach ( wc_get_products( array( 'status' => 'publish', 'limit' => 200, 'orderby' => 'title', 'order' => 'ASC', 'return' => 'objects' ) ) as $p ) {
			$products[ $p->get_id() ] = $p->get_name();
		}
	}

	foreach ( psychart_home_fields() as $section_id => $section ) {
		$wp_customize->add_section( $section_id, array(
			'title' => $section['title'],
			'panel' => 'psychart_home',
		) );

		foreach ( $section['fields'] as $key => $def ) {
			list( $type, $label, $default ) = $def;
			$id = 'psychart_' . $key;

			$sanitize = array(
				'text'     => 'sanitize_text_field',
				'textarea' => 'sanitize_textarea_field',
				'url'      => 'esc_url_raw',
				'media'    => 'absint',
				'product'  => 'absint',
			);

			$wp_customize->add_setting( $id, array(
				'default'           => $default,
				'sanitize_callback' => $sanitize[ $type ],
			) );

			if ( 'media' === $type ) {
				$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, $id, array(
					'label'     => $label,
					'section'   => $section_id,
					'mime_type' => 'image',
				) ) );
			} elseif ( 'product' === $type ) {
				$wp_customize->add_control( $id, array(
					'label'   => $label,
					'section' => $section_id,
					'type'    => 'select',
					'choices' => $products,
				) );
			} else {
				$wp_customize->add_control( $id, array(
					'label'   => $label,
					'section' => $section_id,
					'type'    => $type,
				) );
			}
		}
	}

	$wp_customize->add_setting( 'psychart_footer_tagline', array(
		'default'           => __( 'For The Emotionally Chaotic & Creatively Awake', 'psychart' ),
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'psychart_footer_tagline', array(
		'label'   => __( 'Footer tagline', 'psychart' ),
		'section' => 'title_tagline',
		'type'    => 'text',
	) );

	$wp_customize->add_setting( 'psychart_rate_url', array(
		'default'           => '',
		'sanitize_callback' => 'esc_url_raw',
	) );
	$wp_customize->add_control( 'psychart_rate_url', array(
		'label'       => __( 'Rate Your Experience link (account menu)', 'psychart' ),
		'description' => __( 'e.g. your Google review or Trustpilot page. Empty = Contact page.', 'psychart' ),
		'section'     => 'title_tagline',
		'type'        => 'url',
	) );

	$wp_customize->add_section( 'psychart_bag', array( 'title' => __( 'Bag announcements', 'psychart' ), 'priority' => 32 ) );
	$wp_customize->add_setting( 'psychart_bag_messages', array(
		'default'           => "Enjoy free shipping above ₹1,499 | ₹60 extra on COD orders\n14-day returns | No questions asked\nLimited-batch drops | Small batches, distinctive pieces",
		'sanitize_callback' => 'sanitize_textarea_field',
	) );
	$wp_customize->add_control( 'psychart_bag_messages', array(
		'label'       => __( 'Rotating messages above the subtotal', 'psychart' ),
		'description' => __( 'One message per line. Empty = the default messages.', 'psychart' ),
		'section'     => 'psychart_bag',
		'type'        => 'textarea',
	) );
} );
