<?php
/**
 * Creates the launch Insights articles (inc/insights-data.php, generated from src/insights) as published posts,
 * with their featured images, categories, excerpts and closing line ("cta_text" custom field).
 *
 * Runs once per article, ever: an article is remembered in the "gm_seeded_insights" option as soon as it has
 * been created, so editing, unpublishing or deleting it in WordPress is never undone by the theme. A post that
 * already has the same slug is left alone. New articles added to src/insights are created on the next admin visit.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function gm_seed_insights() {
	$file = get_template_directory() . '/inc/insights-data.php';
	if ( ! file_exists( $file ) || ! current_user_can( 'publish_posts' ) ) {
		return;
	}
	$articles = require $file;
	$seeded   = (array) get_option( 'gm_seeded_insights', array() );
	$todo     = array_filter(
		$articles,
		function ( $a ) use ( $seeded ) {
			return ! in_array( $a['slug'], $seeded, true );
		}
	);
	if ( ! $todo ) {
		return;
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$categories = array(
		'retail'      => 'Retail Media Insights',
		'performance' => 'Performance Insights',
	);

	// The first article in the list is the newest, so the Insights page shows them in the planned order.
	$now = time();
	foreach ( array_values( $articles ) as $i => $a ) {
		if ( in_array( $a['slug'], $seeded, true ) ) {
			continue;
		}
		$seeded[] = $a['slug'];
		update_option( 'gm_seeded_insights', $seeded, false );

		$existing = get_posts(
			array(
				'name'        => $a['slug'],
				'post_type'   => 'post',
				'post_status' => 'any',
				'numberposts' => 1,
				'fields'      => 'ids',
			)
		);
		if ( $existing ) {
			continue;
		}

		$cat = get_category_by_slug( $a['category'] );
		if ( ! $cat && isset( $categories[ $a['category'] ] ) ) {
			$term = wp_insert_term( $categories[ $a['category'] ], 'category', array( 'slug' => $a['category'] ) );
			$cat  = is_wp_error( $term ) ? null : get_term( $term['term_id'], 'category' );
		}

		$date    = gmdate( 'Y-m-d H:i:s', $now - $i * MINUTE_IN_SECONDS );
		$post_id = wp_insert_post(
			array(
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_name'     => $a['slug'],
				'post_title'    => $a['title'],
				'post_excerpt'  => $a['excerpt'],
				'post_content'  => $a['content'],
				'post_date_gmt' => $date,
				'post_date'     => get_date_from_gmt( $date ),
				'post_category' => $cat ? array( $cat->term_id ) : array(),
				'meta_input'    => array( 'cta_text' => $a['cta'] ),
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			continue;
		}

		$src = get_template_directory() . '/' . $a['image'];
		if ( file_exists( $src ) ) {
			$tmp = wp_tempnam( basename( $src ) );
			if ( $tmp && copy( $src, $tmp ) ) {
				$name     = preg_replace( '/-\d+\.jpg$/', '.jpg', basename( $src ) );
				$image_id = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), $post_id, $a['title'] );
				if ( is_wp_error( $image_id ) ) {
					wp_delete_file( $tmp );
				} else {
					update_post_meta( $image_id, '_wp_attachment_image_alt', $a['alt'] );
					set_post_thumbnail( $post_id, $image_id );
				}
			}
		}
	}

	// WordPress's sample post would sit among the articles: move it to the trash if nobody has touched it.
	$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
	if ( $hello && 'publish' === $hello->post_status && $hello->post_modified_gmt === $hello->post_date_gmt ) {
		wp_trash_post( $hello->ID );
	}
}
add_action( 'admin_init', 'gm_seed_insights' );
