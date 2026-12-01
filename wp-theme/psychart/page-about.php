<?php
/** About page (slug: about). Text and stats are editable in Customize > About page. */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
?>
<div class="psy-page psy-about">
	<div class="psy-container">
		<?php psychart_page_head( __( 'The label', 'psychart' ), get_the_title(), psychart_about( 'intro' ) ); ?>

		<div class="psy-about__grid">
			<section class="psy-about__block">
				<span class="psy-values__n">01</span>
				<h2 class="psy-display psy-about__h"><?php echo esc_html( psychart_about( 'phil_title' ) ); ?></h2>
				<p><?php echo esc_html( psychart_about( 'phil_text' ) ); ?></p>
			</section>
			<section class="psy-about__block">
				<span class="psy-values__n">02</span>
				<h2 class="psy-display psy-about__h"><?php echo esc_html( psychart_about( 'sust_title' ) ); ?></h2>
				<p><?php echo esc_html( psychart_about( 'sust_text' ) ); ?></p>
			</section>
		</div>

		<ul class="psy-stats">
			<?php foreach ( array( 1, 2, 3 ) as $i ) : ?>
				<li>
					<span class="psy-display psy-stats__v"><?php echo esc_html( psychart_about( "stat{$i}_value" ) ); ?></span>
					<span class="psy-label"><?php echo esc_html( psychart_about( "stat{$i}_label" ) ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>

		<?php $b = psychart_brand_content(); ?>

		<section class="psy-story" id="story" aria-labelledby="psy-story-title">
			<p class="psy-label"><?php echo esc_html( $b['founder']['label'] ); ?></p>
			<h2 class="psy-display psy-about__h" id="psy-story-title"><?php echo esc_html( $b['founder']['title'] ); ?></h2>
			<div class="psy-story__text">
				<?php foreach ( $b['founder']['text'] as $para ) : ?>
					<p><?php echo esc_html( $para ); ?></p>
				<?php endforeach; ?>
				<p class="psy-story__sign"><span>&mdash; <?php echo esc_html( $b['founder']['sign'] ); ?></span><span class="psy-label"><?php echo esc_html( $b['founder']['role'] ); ?></span></p>
			</div>
		</section>

		<section class="psy-beliefs" aria-labelledby="psy-beliefs-title">
			<h2 class="psy-label psy-label--strong" id="psy-beliefs-title"><?php echo esc_html( $b['beliefs']['label'] ); ?></h2>
			<ol class="psy-beliefs__list">
				<?php foreach ( $b['beliefs']['items'] as $i => $item ) : ?>
					<li>
						<span class="psy-values__n"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
						<h3 class="psy-display psy-beliefs__h"><?php echo esc_html( $item[0] ); ?></h3>
						<p><?php echo esc_html( $item[1] ); ?></p>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>

		<section class="psy-process" aria-labelledby="psy-process-title">
			<p class="psy-label"><?php echo esc_html( $b['process']['label'] ); ?></p>
			<h2 class="psy-display psy-about__h" id="psy-process-title"><?php echo esc_html( $b['process']['title'] ); ?></h2>
			<p><?php echo esc_html( $b['process']['text'] ); ?></p>
			<p class="psy-process__teaser"><strong><?php echo esc_html( $b['process']['teaser'] ); ?></strong></p>
			<p><?php echo esc_html( $b['process']['follow'] ); ?></p>
			<ul class="psy-process__ig">
				<?php foreach ( $b['process']['ig'] as $ig ) : ?>
					<li><span class="psy-label"><?php echo esc_html( $ig[2] ); ?></span> <a href="<?php echo esc_url( $ig[1] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $ig[0] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</section>

		<section class="psy-confidence" aria-labelledby="psy-conf-title">
			<p class="psy-label"><?php echo esc_html( $b['confidence']['label'] ); ?></p>
			<h2 class="psy-display psy-about__h" id="psy-conf-title"><?php echo esc_html( $b['confidence']['title'] ); ?></h2>
			<p><?php echo esc_html( $b['confidence']['text'] ); ?></p>
			<ul class="psy-confidence__list">
				<?php foreach ( $b['confidence']['items'] as $item ) : ?>
					<li><strong class="psy-label psy-label--strong"><?php echo esc_html( $item[0] ); ?></strong><span><?php echo esc_html( $item[1] ); ?></span></li>
				<?php endforeach; ?>
			</ul>
			<p class="psy-confidence__mail"><?php esc_html_e( 'Support:', 'psychart' ); ?> <a href="mailto:<?php echo esc_attr( $b['confidence']['email'] ); ?>"><?php echo esc_html( $b['confidence']['email'] ); ?></a></p>
		</section>

		<?php if ( psychart_has_editor_content() ) : ?>
			<div class="psy-prose psy-richtext psy-about__extra"><?php the_content(); ?></div>
		<?php endif; ?>

		<p class="psy-about__cta"><a class="psy-btn psy-btn--solid" href="<?php echo esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ); ?>"><?php esc_html_e( 'Shop All', 'psychart' ); ?> <?php echo psychart_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a></p>
	</div>
</div>
<?php get_footer(); ?>
