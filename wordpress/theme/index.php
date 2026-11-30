<?php
/**
 * Post lists. The Insights page (posts page) shows the designed page from src/pages/insights.html, whose
 * cards are the posts; category / tag / date archives and search results use the same cards.
 */
get_header();

if ( is_home() ) {
	require get_template_directory() . '/pages/insights.php';
	get_footer();
	return;
}

$gm_cats    = get_categories( array( 'hide_empty' => true ) );
$gm_current = is_category() ? get_queried_object_id() : 0;
?>
<main id="main">
  <div class="page-body">
    <section class="container plain-hero reveal">
      <?php if ( is_search() ) : ?>
        <p class="eyebrow-s">Search results</p>
        <h1><?php echo esc_html( get_search_query() ); ?></h1>
      <?php else : ?>
        <p class="eyebrow-s">Insights</p>
        <h1><?php echo esc_html( is_category() || is_tag() ? single_term_title( '', false ) : wp_strip_all_tags( get_the_archive_title() ) ); ?></h1>
        <?php if ( ( is_category() || is_tag() ) && term_description() ) : ?>
          <?php echo wp_kses_post( term_description() ); ?>
        <?php endif; ?>
      <?php endif; ?>
    </section>

    <?php if ( count( $gm_cats ) > 1 ) : ?>
    <nav class="container post-filters" aria-label="Insight topics">
      <a href="<?php echo esc_url( gm_url( 'insights' ) ); ?>">All</a>
      <?php foreach ( $gm_cats as $gm_cat ) : ?>
        <a href="<?php echo esc_url( get_category_link( $gm_cat ) ); ?>"<?php echo $gm_current === $gm_cat->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $gm_cat->name ); ?></a>
      <?php endforeach; ?>
    </nav>
    <?php endif; ?>

    <section class="container insight-list" aria-label="Articles">
      <?php get_template_part( 'template-parts/insight-cards' ); ?>
    </section>
    <div class="article-end"><div class="dome"></div></div>
  </div>
</main>
<?php
get_footer();
