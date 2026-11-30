<?php
/**
 * Insights cards for the current post query: every third card (1st, 4th, 7th…) is the wide card with the
 * featured image, the others are text cards in pairs. Same markup as tools/insights.mjs (static site).
 * Used on the Insights page (pages/insights.php) and on category, tag, date and search archives.
 */

if ( ! have_posts() ) :
	?>
    <p class="insight-empty">New insights are on their way. <a class="underline" href="<?php echo esc_url( gm_url( 'contact' ) ); ?>">Talk to GrainzMedia</a> in the meantime.</p>
	<?php
	return;
endif;

$gm_i = 0;
while ( have_posts() ) :
	the_post();
	$gm_feature = 0 === $gm_i % 3;
	++$gm_i;
	?>
<article <?php post_class( 'insight-card reveal' . ( $gm_feature ? ' insight-card--feature' : '' ) ); ?>>
	<?php if ( $gm_feature && has_post_thumbnail() ) : ?>
  <div class="insight-card-media"><?php the_post_thumbnail( 'large', array( 'alt' => '', 'sizes' => '(min-width: 721px) 40vw, 92vw' ) ); ?></div>
	<?php endif; ?>
  <div class="insight-card-body">
	<?php if ( gm_post_kicker() ) : ?>
    <p class="kicker"><?php echo esc_html( gm_post_kicker() ); ?></p>
	<?php endif; ?>
    <h2 class="insight-card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
    <p class="insight-card-excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p>
    <p class="insight-card-more" aria-hidden="true"><span>Read insight</span><svg class="insight-card-plus" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 2v12M2 8h12"/></svg></p>
  </div>
</article>
	<?php
endwhile;

$gm_pagination = get_the_posts_pagination(
	array(
		'mid_size'  => 1,
		'prev_text' => '<span aria-hidden="true">←</span><span class="sr-only">Newer articles</span>',
		'next_text' => '<span class="sr-only">Older articles</span><span aria-hidden="true">→</span>',
	)
);
if ( $gm_pagination ) {
	echo '<div class="post-pagination">' . $gm_pagination . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
}
