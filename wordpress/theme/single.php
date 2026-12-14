<?php
/**
 * A single Insights article. Same markup as articlePage() in tools/insights.mjs (static site).
 * The closing line comes from the post's "cta_text" custom field and links to the contact form.
 */
get_header();

while ( have_posts() ) :
	the_post();
	$gm_kicker = gm_post_kicker();
	$gm_cta    = trim( (string) get_post_meta( get_the_ID(), 'cta_text', true ) );
	if ( '' === $gm_cta ) {
		$gm_cta = 'Discuss your plans with GrainzMedia';
	}
	$gm_type = in_array( $gm_kicker, array( 'Retail Media', 'Performance Marketing' ), true ) ? '?type=' . rawurlencode( $gm_kicker ) : '';
	?>
<main id="main">
  <div class="page-body">
    <article <?php post_class( 'article' ); ?>>
      <header class="container article-head reveal">
        <?php if ( $gm_kicker ) : ?>
        <p class="kicker"><a href="<?php echo esc_url( gm_url( 'insights' ) ); ?>" data-insights-back><?php echo esc_html( $gm_kicker ); ?></a></p>
        <?php endif; ?>
        <h1 class="article-title"><?php the_title(); ?></h1>
      </header>
      <?php if ( has_post_thumbnail() ) : ?>
      <div class="container article-media"><?php the_post_thumbnail( 'gm-feature', array( 'class' => 'article-img', 'sizes' => '(min-width: 1440px) 1376px, 92vw', 'loading' => 'eager', 'fetchpriority' => 'high' ) ); ?></div>
      <?php endif; ?>
      <div class="container article-body reveal">
        <div class="article-text entry-content">
          <?php
          the_content();
          wp_link_pages( array( 'before' => '<p class="post-pages">Pages: ', 'after' => '</p>' ) );
          ?>
        </div>
        <p class="article-cta"><a href="<?php echo esc_url( gm_url( 'contact', $gm_type ) ); ?>"><?php echo esc_html( $gm_cta ); ?><svg class="arrow-icon" viewBox="0 0 28 16" aria-hidden="true"><path d="M0 8h25M18 1.5 25.5 8 18 14.5"/></svg></a></p>
      </div>
    </article>
    <nav class="container article-back" aria-label="Insights"><a class="underline" href="<?php echo esc_url( gm_url( 'insights' ) ); ?>" data-insights-back>All insights</a></nav>
    <?php get_template_part( 'template-parts/related' ); ?>
    <div class="article-end"><div class="dome"></div></div>
  </div>
</main>
	<?php
endwhile;

get_footer();
