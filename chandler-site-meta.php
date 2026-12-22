<?php
/**
 * Plugin Name: Chandler Site Metadata
 * Plugin URI: https://github.com/crweiner/chandler-site-meta
 * Update URI: https://github.com/crweiner/chandler-site-meta
 * GitHub Plugin URI: https://github.com/crweiner/chandler-site-meta
 * Primary Branch: main
 * Release Asset: true
 * Description: Descriptions, sharing previews and personal-site structured data for ChandlerWeiner.com.
 * Version: 1.0.1
 * Requires PHP: 7.4
 * Author: Chandler Weiner
 * Author URI: https://chandlerweiner.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

namespace Chandler\SiteMetadata;

defined( 'ABSPATH' ) || exit;

function plain_text( $text ) {
	$text = html_entity_decode( wp_strip_all_tags( strip_shortcodes( $text ) ), ENT_QUOTES, 'UTF-8' );
	return trim( preg_replace( '/\s+/u', ' ', $text ) );
}

/** Core supplies singular canonicals; archives need their own permalink. */
function canonical_url() {
	if ( is_singular() ) {
		return wp_get_canonical_url( get_queried_object_id() );
	}
	if ( is_front_page() || is_home() ) {
		$page_for_posts = (int) get_option( 'page_for_posts' );
		$url = is_home() && $page_for_posts ? get_permalink( $page_for_posts ) : home_url( '/' );
	} elseif ( is_category() || is_tag() ) {
		$url = get_term_link( get_queried_object() );
	} elseif ( is_author() ) {
		$url = get_author_posts_url( get_queried_object_id() );
	} elseif ( is_day() ) {
		$url = get_day_link( get_query_var( 'year' ), get_query_var( 'monthnum' ), get_query_var( 'day' ) );
	} elseif ( is_month() ) {
		$url = get_month_link( get_query_var( 'year' ), get_query_var( 'monthnum' ) );
	} else {
		$url = get_year_link( get_query_var( 'year' ) );
	}

	if ( is_wp_error( $url ) ) {
		return '';
	}
	if ( is_paged() ) {
		global $wp_rewrite;
		$page = max( 1, (int) get_query_var( 'paged' ) );
		$url = $wp_rewrite->using_permalinks()
			? user_trailingslashit( trailingslashit( $url ) . $wp_rewrite->pagination_base . '/' . $page, 'paged' )
			: add_query_arg( 'paged', $page, $url );
	}
	return $url;
}

function description() {
	if ( is_front_page() || is_home() ) {
		return 'Chandler Weiner’s notes on WordPress, open source, and personal projects. Biologist by training, WordPress nerd at Automattic, and nerdy dad.';
	}
	if ( is_page( 'about' ) ) {
		return 'Meet Chandler Weiner, a biologist by training, WordPress nerd at Automattic, and nerdy dad behind the Hacktoberfest Swag List.';
	}
	if ( is_singular( array( 'post', 'page' ) ) ) {
		$post = get_queried_object();
		$editorial = array(
			'hello-world' => 'A December 2018 note from Chandler Weiner about relaunching his personal website and sharing his projects.',
			'hacktoberfest-2019' => 'Chandler Weiner introduces Hacktoberfest 2019 and the Hacktoberfest Swag List, a community list of open-source projects offering rewards.',
			'goals-for-hacktoberfest-2019' => 'A look at Chandler Weiner’s third Hacktoberfest, the coding skills it inspired, and his Hacktoberfest Swag List project.',
			'wordpress-orlando-october-meetup' => 'Slides and video from Chandler Weiner’s October 2019 WordPress Orlando talk on Git, GitHub, WordPress, and getting involved in Hacktoberfest.',
			'wp-coffee-talk' => 'Chandler Weiner joins Michelle Frechette’s WP Coffee Talk to discuss his WordPress journey, ObsessiveWP, and life outside WordPress.',
		);
		if ( isset( $editorial[ $post->post_name ] ) ) {
			return $editorial[ $post->post_name ];
		}
		return wp_trim_words( plain_text( $post->post_excerpt ?: $post->post_content ), 28, '…' );
	}
	if ( is_author() ) {
		return 'Browse Chandler Weiner’s writing on WordPress, open source, Hacktoberfest, and his projects and community talks.';
	}
	return sprintf(
		'Explore %s in Chandler Weiner’s archive of personal writing, open-source projects, and experiences in the WordPress community.',
		plain_text( get_the_archive_title() )
	);
}

/** Use full-size existing media; small legacy thumbnails share the site portrait. */
function share_image() {
	$image_id = is_singular( 'post' ) ? get_post_thumbnail_id( get_queried_object_id() ) : 0;
	$image = $image_id ? wp_get_attachment_image_src( $image_id, 'full' ) : false;
	if ( ! $image || $image[1] < 600 || $image[2] < 315 ) {
		$image_id = 49;
		$image = wp_get_attachment_image_src( $image_id, 'full' );
	}
	if ( ! $image ) {
		return false;
	}
	$alt = get_post_meta( $image_id, '_wp_attachment_image_alt', true );
	return array(
		'url' => $image[0],
		'width' => (int) $image[1],
		'height' => (int) $image[2],
		'alt' => plain_text( $alt ?: get_the_title( $image_id ) ),
	);
}

/** Emit once on public editorial pages, leaving core titles and singular canonicals intact. */
function render_metadata() {
	if ( is_preview() || ! ( is_front_page() || is_home() || is_singular( array( 'post', 'page' ) ) || is_category() || is_tag() || is_author() || is_date() ) ) {
		return;
	}
	if ( is_singular() && post_password_required() ) {
		return;
	}
	$url = canonical_url();
	if ( ! $url ) {
		return;
	}
	$title = plain_text( wp_get_document_title() );
	$description = description();
	$image = share_image();
	$home = home_url( '/' );
	$person_id = $home . '#person';
	$website_id = $home . '#website';
	$is_article = is_singular( 'post' );
	$meta = array(
		'og:site_name' => plain_text( get_bloginfo( 'name' ) ),
		'og:title' => $title,
		'og:description' => $description,
		'og:url' => $url,
		'og:type' => $is_article ? 'article' : 'website',
		'og:locale' => get_locale(),
	);
	$twitter = array(
		'twitter:card' => 'summary',
		'twitter:title' => $title,
		'twitter:description' => $description,
	);
	if ( $image ) {
		$meta += array(
			'og:image' => $image['url'],
			'og:image:width' => $image['width'],
			'og:image:height' => $image['height'],
			'og:image:alt' => $image['alt'],
		);
		$twitter['twitter:image'] = $image['url'];
		$twitter['twitter:image:alt'] = $image['alt'];
	}
	$graph = array(
		array(
			'@type' => 'Person',
			'@id' => $person_id,
			'name' => 'Chandler Weiner',
			'url' => home_url( '/about/' ),
			'description' => 'Biologist by training, WordPress nerd at Automattic, and nerdy dad.',
		),
		array(
			'@type' => 'WebSite',
			'@id' => $website_id,
			'url' => $home,
			'name' => plain_text( get_bloginfo( 'name' ) ),
			'inLanguage' => get_bloginfo( 'language' ),
			'author' => array( '@id' => $person_id ),
		),
	);
	if ( $is_article ) {
		$post = get_queried_object();
		$article = array(
			'@type' => 'BlogPosting',
			'@id' => $url . '#article',
			'url' => $url,
			'mainEntityOfPage' => array( '@id' => $url ),
			'headline' => plain_text( get_the_title( $post ) ),
			'description' => $description,
			'datePublished' => get_post_time( 'c', true, $post ),
			'dateModified' => get_post_modified_time( 'c', true, $post ),
			'author' => array( '@id' => $person_id ),
			'isPartOf' => array( '@id' => $website_id ),
			'inLanguage' => get_bloginfo( 'language' ),
		);
		if ( $image ) {
			$article['image'] = $image['url'];
		}
		$graph[] = $article;
	}

	if ( ! is_singular() ) {
		printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( $url ) );
	}
	printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $description ) );
	foreach ( $meta as $property => $content ) {
		printf( '<meta property="%s" content="%s" />' . "\n", esc_attr( $property ), esc_attr( $content ) );
	}
	foreach ( $twitter as $name => $content ) {
		printf( '<meta name="%s" content="%s" />' . "\n", esc_attr( $name ), esc_attr( $content ) );
	}
	printf(
		'<script type="application/ld+json">%s</script>' . "\n",
		wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES )
	);
}
add_action( 'wp_head', __NAMESPACE__ . '\\render_metadata', 15 );

/** This plugin is the sole description and social-tag emitter, so silence Jetpack's versions. */
add_filter( 'jetpack_enable_open_graph', '__return_false', 99 );
add_filter( 'jetpack_seo_meta_tags_enabled', '__return_false', 99 );
