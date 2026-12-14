<?php
/**
 * "More like this" under an Insights article: other posts from the same category first, then the latest others.
 * Same markup as relatedSection() in tools/insights.mjs (static site).
 */

$gm_current = get_the_ID();
$gm_max     = 6;
$gm_cats    = wp_get_post_categories( $gm_current );
$gm_ids     = array();

if ( $gm_cats ) {
	$gm_ids = get_posts(
		array(
			'fields'              => 'ids',
			'category__in'        => $gm_cats,
			'post__not_in'        => array( $gm_current ),
			'posts_per_page'      => $gm_max,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
}
if ( count( $gm_ids ) < $gm_max ) {
	$gm_ids = array_merge(
		$gm_ids,
		get_posts(
			array(
				'fields'              => 'ids',
				'post__not_in'        => array_merge( array( $gm_current ), $gm_ids ),
				'posts_per_page'      => $gm_max - count( $gm_ids ),
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		)
	);
}
if ( ! $gm_ids ) {
	return;
}
?>
    <section class="container related" aria-labelledby="related-title" data-rail>
      <div class="related-head">
        <h2 class="related-title" id="related-title">More like this</h2>
        <div class="related-nav">
          <button class="related-btn" type="button" data-rail-prev aria-label="Previous articles"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M10 2.5 4.5 8l5.5 5.5"/></svg></button>
          <button class="related-btn" type="button" data-rail-next aria-label="Next articles"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M6 2.5 11.5 8 6 13.5"/></svg></button>
        </div>
      </div>
      <ul class="related-track" data-rail-track>
<?php foreach ( $gm_ids as $gm_id ) : ?>
        <li class="related-item">
          <article class="related-card">
            <?php if ( has_post_thumbnail( $gm_id ) ) : ?>
            <div class="related-card-media"><?php echo get_the_post_thumbnail( $gm_id, 'large', array( 'alt' => '', 'sizes' => '(min-width: 1100px) 30vw, (min-width: 721px) 45vw, 80vw' ) ); ?></div>
            <?php endif; ?>
            <div class="related-card-body">
              <?php if ( gm_post_kicker( $gm_id ) ) : ?>
              <p class="kicker"><?php echo esc_html( gm_post_kicker( $gm_id ) ); ?></p>
              <?php endif; ?>
              <h3 class="related-card-title"><a href="<?php echo esc_url( get_permalink( $gm_id ) ); ?>"><?php echo esc_html( get_the_title( $gm_id ) ); ?></a></h3>
              <p class="insight-card-more" aria-hidden="true"><span>Read insight</span><svg class="insight-card-plus" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 2v12M2 8h12"/></svg></p>
            </div>
          </article>
        </li>
<?php endforeach; ?>
      </ul>
    </section>
