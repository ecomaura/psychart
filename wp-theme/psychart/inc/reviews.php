<?php
/**
 * Product page reviews: summary, rating bars, sortable list, write-a-review form.
 *
 * Uses WooCommerce's own reviews (comments of type "review" with a "rating" meta), so moderation,
 * the average rating, "verified owner" rules and the product schema keep working. Switch reviews
 * on or off under WooCommerce > Settings > Products, and per product in its Discussion box.
 * One extra field, the review title, is stored as comment meta "psychart_review_title".
 */
defined( 'ABSPATH' ) || exit;

const PSYCHART_REVIEWS_PER_PAGE = 5;

/** Whether the reviews section should be printed at all. */
function psychart_reviews_enabled() {
	return 'yes' === get_option( 'woocommerce_enable_reviews', 'yes' );
}

/** Star strip. $rating 0-5, decimals allowed; the fill is drawn by CSS from --r. */
function psychart_review_stars( $rating, $label = true ) {
	$rating = max( 0, min( 5, (float) $rating ) );
	/* translators: %s: rating out of 5 */
	$aria = $label ? ' role="img" aria-label="' . esc_attr( sprintf( __( 'Rated %s out of 5', 'psychart' ), rtrim( rtrim( number_format( $rating, 2 ), '0' ), '.' ) ) ) . '"' : ' aria-hidden="true"';
	return '<span class="rv-stars" style="--r:' . esc_attr( $rating ) . '"' . $aria . '>★★★★★</span>';
}

/** Current sort + page from the query string. */
function psychart_reviews_request() {
	$sort = isset( $_GET['rsort'] ) ? sanitize_key( wp_unslash( $_GET['rsort'] ) ) : 'recent'; // phpcs:ignore WordPress.Security.NonceVerification
	$sort = in_array( $sort, array( 'recent', 'high', 'low' ), true ) ? $sort : 'recent';
	$page = isset( $_GET['rpage'] ) ? max( 1, absint( $_GET['rpage'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
	return array( $sort, $page );
}

/** Reviews for one page of the list plus the total. */
function psychart_reviews_query( $product_id, $sort, $page ) {
	$base = array(
		'post_id' => $product_id,
		'status'  => 'approve',
		'type'    => 'review',
		'parent'  => 0,
	);
	$args = $base + array(
		'number' => PSYCHART_REVIEWS_PER_PAGE,
		'offset' => ( $page - 1 ) * PSYCHART_REVIEWS_PER_PAGE,
	);
	if ( 'high' === $sort || 'low' === $sort ) {
		$args['meta_key'] = 'rating'; // phpcs:ignore WordPress.DB.SlowDBQuery
		$args['orderby']  = array( 'meta_value_num' => 'high' === $sort ? 'DESC' : 'ASC', 'comment_date_gmt' => 'DESC' );
	} else {
		$args['orderby'] = 'comment_date_gmt';
		$args['order']   = 'DESC';
	}
	return array( get_comments( $args ), (int) get_comments( $base + array( 'count' => true ) ) );
}

function psychart_reviews_url( $product_id, $sort, $page ) {
	$args = array();
	if ( 'recent' !== $sort ) {
		$args['rsort'] = $sort;
	}
	if ( $page > 1 ) {
		$args['rpage'] = $page;
	}
	return esc_url( add_query_arg( $args, get_permalink( $product_id ) ) . '#reviews' );
}

/** Print the whole section. */
function psychart_pdp_reviews( WC_Product $product ) {
	if ( ! psychart_reviews_enabled() ) {
		return;
	}
	$id                   = $product->get_id();
	list( $sort, $page )  = psychart_reviews_request();
	list( $reviews, $total ) = psychart_reviews_query( $id, $sort, $page );
	$pages  = max( 1, (int) ceil( $total / PSYCHART_REVIEWS_PER_PAGE ) );
	$count  = (int) $product->get_review_count();
	$avg    = (float) $product->get_average_rating();
	$counts = $product->get_rating_counts();
	$pending = isset( $_GET['unapproved'] ); // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<section class="rv" id="reviews" aria-labelledby="rv-title">
		<h2 class="rv__title" id="rv-title"><?php esc_html_e( 'Customer reviews', 'psychart' ); ?></h2>

		<?php if ( $count > 0 ) : ?>
		<div class="rv__summary">
			<p class="rv__avg">
				<?php echo psychart_review_stars( $avg, false ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php /* translators: %s: average rating */ ?>
				<a href="#rv-list"><?php echo esc_html( sprintf( __( '%s out of 5', 'psychart' ), number_format_i18n( $avg, 2 ) ) ); ?></a>
			</p>
			<?php /* translators: %s: number of reviews */ ?>
			<p class="rv__based"><?php echo esc_html( sprintf( _n( 'Based on %s review', 'Based on %s reviews', $count, 'psychart' ), number_format_i18n( $count ) ) ); ?></p>
			<ul class="rv__bars">
				<?php
				for ( $star = 5; $star >= 1; $star-- ) :
					$n   = isset( $counts[ $star ] ) ? (int) $counts[ $star ] : 0;
					$pct = $count ? round( $n / $count * 100 ) : 0;
					?>
					<li>
						<?php /* translators: %d: star rating */ ?>
						<span class="rv__bar-l"><?php echo psychart_review_stars( $star, false ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="sr"><?php echo esc_html( sprintf( _n( '%d star', '%d stars', $star, 'psychart' ), $star ) ); ?></span></span>
						<span class="rv__bar" aria-hidden="true"><i style="width:<?php echo esc_attr( $pct ); ?>%"></i></span>
						<span class="rv__bar-n"><?php echo esc_html( $n ); ?></span>
					</li>
				<?php endfor; ?>
			</ul>
		</div>
		<?php else : ?>
		<p class="rv__empty"><?php esc_html_e( 'No reviews yet. Be the first to share your experience.', 'psychart' ); ?></p>
		<?php endif; ?>

		<?php if ( $pending ) : ?>
		<p class="rv__notice" role="status"><?php esc_html_e( 'Thank you. Your review is awaiting approval and will appear once it has been checked.', 'psychart' ); ?></p>
		<?php endif; ?>

		<?php psychart_pdp_review_form( $product ); ?>

		<?php if ( $total > 0 ) : ?>
		<form class="rv__sort" method="get" action="<?php echo esc_url( get_permalink( $id ) . '#reviews' ); ?>">
			<label for="rv-sort" class="sr"><?php esc_html_e( 'Sort reviews', 'psychart' ); ?></label>
			<select id="rv-sort" name="rsort" data-rv-sort>
				<option value="recent" <?php selected( $sort, 'recent' ); ?>><?php esc_html_e( 'Most recent', 'psychart' ); ?></option>
				<option value="high" <?php selected( $sort, 'high' ); ?>><?php esc_html_e( 'Highest rating', 'psychart' ); ?></option>
				<option value="low" <?php selected( $sort, 'low' ); ?>><?php esc_html_e( 'Lowest rating', 'psychart' ); ?></option>
			</select>
			<noscript><button type="submit" class="rv__go"><?php esc_html_e( 'Sort', 'psychart' ); ?></button></noscript>
		</form>

		<ol class="rv__list" id="rv-list">
			<?php
			foreach ( $reviews as $c ) :
				$rating = (float) get_comment_meta( $c->comment_ID, 'rating', true );
				$title  = (string) get_comment_meta( $c->comment_ID, 'psychart_review_title', true );
				$name   = $c->comment_author ? $c->comment_author : __( 'Anonymous', 'psychart' );
				$init   = function_exists( 'psychart_initials' ) ? psychart_initials( $name ) : '';
				?>
				<li class="rv__item" id="comment-<?php echo esc_attr( $c->comment_ID ); ?>">
					<div class="rv__top">
						<?php echo $rating ? psychart_review_stars( $rating ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<time datetime="<?php echo esc_attr( get_comment_date( 'c', $c ) ); ?>"><?php echo esc_html( get_comment_date( 'd/m/Y', $c ) ); ?></time>
					</div>
					<p class="rv__who"><span class="rv__avatar" aria-hidden="true"><?php echo esc_html( $init ); ?></span><span class="rv__name"><?php echo esc_html( $name ); ?></span></p>
					<?php if ( '' !== $title ) : ?><h3 class="rv__h"><?php echo esc_html( $title ); ?></h3><?php endif; ?>
					<p class="rv__text"><?php echo nl2br( esc_html( $c->comment_content ) ); ?></p>
					<?php echo psychart_review_photos( $c->comment_ID ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</li>
			<?php endforeach; ?>
		</ol>

		<?php if ( $pages > 1 ) : ?>
		<nav class="rv__pages" aria-label="<?php esc_attr_e( 'Review pages', 'psychart' ); ?>">
			<?php
			for ( $i = 1; $i <= $pages; $i++ ) {
				if ( $i === $page ) {
					echo '<span class="is-current" aria-current="page">' . esc_html( $i ) . '</span>';
				} else {
					echo '<a href="' . psychart_reviews_url( $id, $sort, $i ) . '">' . esc_html( $i ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in psychart_reviews_url()
				}
			}
			if ( $page < $pages ) {
				echo '<a href="' . psychart_reviews_url( $id, $sort, $page + 1 ) . '" aria-label="' . esc_attr__( 'Next page', 'psychart' ) . '">›</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<a href="' . psychart_reviews_url( $id, $sort, $pages ) . '" aria-label="' . esc_attr__( 'Last page', 'psychart' ) . '">»</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
		</nav>
		<?php endif; ?>
		<?php endif; ?>
	</section>
	<?php
}

/** "Write a review" button + form (hidden until the button is pressed). */
function psychart_pdp_review_form( WC_Product $product ) {
	if ( ! $product->get_reviews_allowed() ) {
		return;
	}
	$id = $product->get_id();

	if ( get_option( 'comment_registration' ) && ! is_user_logged_in() ) {
		$msg = __( 'You must be signed in to write a review.', 'psychart' );
	} elseif ( 'yes' === get_option( 'woocommerce_review_rating_verification_required' ) && function_exists( 'wc_customer_bought_product' ) && ! wc_customer_bought_product( '', get_current_user_id(), $id ) ) {
		$msg = __( 'Only customers who have bought this product can review it.', 'psychart' );
	} else {
		$msg = '';
	}
	?>
	<button type="button" class="rv__write" data-rv-write aria-expanded="false" aria-controls="rv-form"><?php esc_html_e( 'Write a review', 'psychart' ); ?></button>
	<div class="rv__form" id="rv-form" hidden>
		<?php
		if ( $msg ) {
			echo '<p class="rv__notice">' . esc_html( $msg ) . '</p>';
		} else {
			$required = function_exists( 'wc_review_ratings_required' ) ? wc_review_ratings_required() : true;
			$stars    = '';
			for ( $i = 5; $i >= 1; $i-- ) { // reversed in markup so CSS can highlight "this and lower" stars
				/* translators: %d: star rating */
				$stars .= '<input type="radio" name="rating" id="rv-r' . $i . '" value="' . $i . '"' . ( $required ? ' required' : '' ) . '><label for="rv-r' . $i . '" title="' . esc_attr( sprintf( _n( '%d star', '%d stars', $i, 'psychart' ), $i ) ) . '"><span class="sr">' . esc_html( sprintf( _n( '%d star', '%d stars', $i, 'psychart' ), $i ) ) . '</span>★</label>';
			}
			$field  = '<fieldset class="rv__rate"><legend>' . esc_html__( 'Your rating', 'psychart' ) . ( $required ? ' <span aria-hidden="true">*</span>' : '' ) . '</legend><div class="rv__rate-in">' . $stars . '</div></fieldset>';
			$field .= '<p class="rv__f"><label for="rv-title-in">' . esc_html__( 'Review title', 'psychart' ) . '</label><input type="text" id="rv-title-in" name="psychart_review_title" maxlength="80"></p>';
			$field .= '<p class="rv__f"><label for="comment">' . esc_html__( 'Your review', 'psychart' ) . ' <span aria-hidden="true">*</span></label><textarea id="comment" name="comment" rows="5" maxlength="65525" required></textarea></p>';
			$field .= psychart_media_field( 'review', __( 'Add photos of you in the garment', 'psychart' ) );

			$commenter = wp_get_current_commenter();
			ob_start();
			comment_form(
				array(
					'title_reply'          => '',
					'title_reply_to'       => '',
					'title_reply_before'   => '',
					'title_reply_after'    => '',
					'cancel_reply_link'    => '',
					'comment_notes_before' => '',
					'comment_notes_after'  => '',
					'logged_in_as'         => '',
					'class_form'           => 'rv__formel',
					'class_submit'         => 'rv__submit',
					'label_submit'         => __( 'Submit review', 'psychart' ),
					'submit_field'         => '<p class="form-submit">%1$s %2$s</p>',
					'comment_field'        => $field,
					'fields'               => array(
						'author' => '<p class="rv__f"><label for="author">' . esc_html__( 'Name', 'psychart' ) . ' <span aria-hidden="true">*</span></label><input id="author" name="author" type="text" value="' . esc_attr( $commenter['comment_author'] ) . '" autocomplete="name" required></p>',
						'email'  => '<p class="rv__f"><label for="email">' . esc_html__( 'Email (not published)', 'psychart' ) . ' <span aria-hidden="true">*</span></label><input id="email" name="email" type="email" value="' . esc_attr( $commenter['comment_author_email'] ) . '" autocomplete="email" required></p>',
					),
				),
				$id
			);
			// comment_form() has no option for file uploads, so add the encoding to its form tag.
			echo str_replace( '<form ', '<form enctype="multipart/form-data" ', ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		?>
	</div>
	<?php
}

/** Save the review title. Runs for every new comment, so it only acts on product reviews. */
add_action( 'comment_post', function ( $comment_id ) {
	$comment = get_comment( $comment_id );
	if ( ! $comment || 'product' !== get_post_type( $comment->comment_post_ID ) ) {
		return;
	}
	if ( isset( $_POST['psychart_review_title'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- core comment flow handles spam / flood checks
		$title = sanitize_text_field( wp_unslash( $_POST['psychart_review_title'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' !== $title ) {
			update_comment_meta( $comment_id, 'psychart_review_title', function_exists( 'mb_substr' ) ? mb_substr( $title, 0, 80 ) : substr( $title, 0, 80 ) );
		}
	}
} );
