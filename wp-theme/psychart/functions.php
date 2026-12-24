<?php
/**
 * PSYCHART.CO theme bootstrap.
 */
defined( 'ABSPATH' ) || exit;

define( 'PSYCHART_VERSION', '1.12.0' );
define( 'PSYCHART_DIR', get_template_directory() );
define( 'PSYCHART_URI', get_template_directory_uri() );

require_once PSYCHART_DIR . '/inc/setup.php';
require_once PSYCHART_DIR . '/inc/assets.php';
require_once PSYCHART_DIR . '/inc/cart.php';
require_once PSYCHART_DIR . '/inc/search.php';
require_once PSYCHART_DIR . '/inc/newsletter.php';
require_once PSYCHART_DIR . '/inc/auth.php';
require_once PSYCHART_DIR . '/inc/google.php';
require_once PSYCHART_DIR . '/inc/home.php';
require_once PSYCHART_DIR . '/inc/featured.php';
require_once PSYCHART_DIR . '/inc/customizer.php';
require_once PSYCHART_DIR . '/inc/shop.php';
require_once PSYCHART_DIR . '/inc/product.php';
require_once PSYCHART_DIR . '/inc/reviews.php';
require_once PSYCHART_DIR . '/inc/media.php';
require_once PSYCHART_DIR . '/inc/pages.php';
require_once PSYCHART_DIR . '/inc/performance.php';
require_once PSYCHART_DIR . '/inc/updater.php';
require_once PSYCHART_DIR . '/inc/demo-import.php';
