<?php
namespace UIKit\Landing;

defined( 'ABSPATH' ) || exit;

const UIKIT_LANDING_VERSION = '1.2.0';
const UIKIT_LANDING_PRICE = 15999;
const UIKIT_LANDING_REGULAR_PRICE = 20000;

function uikit_landing_amount( $rubles ) {
	return number_format( $rubles, 0, ',', ' ' );
}

function uikit_landing_has_content( $content ) {
	// Gutenberg wraps a Shortcode block in comments and may leave an empty paragraph.
	$content = preg_replace( '/<!--.*?-->/s', '', $content );
	$content = preg_replace( '~<p>\s*(?:<br\s*/?>\s*)?</p>~i', '', $content );
	return trim( $content ) === '[ui_kit_landing]';
}

function uikit_landing_is_page() {
	if ( ! is_page() || is_feed() || is_embed() ) {
		return false;
	}

	$page = get_queried_object();
	return $page instanceof \WP_Post
		&& ! post_password_required( $page )
		&& uikit_landing_has_content( $page->post_content );
}

function uikit_landing_asset_url( $filename ) {
	return BASE_URL . 'assets/' . $filename;
}

function uikit_landing_register() {
	add_shortcode( 'ui_kit_landing', '__return_empty_string' );

	add_filter( 'template_include', function ( $template ) {
		return uikit_landing_is_page() ? __DIR__ . '/templates/landing.php' : $template;
	}, 99 );

	add_action( 'wp_enqueue_scripts', function () {
		if ( ! uikit_landing_is_page() ) {
			return;
		}
		wp_enqueue_style( 'uikit-landing-fonts', uikit_landing_asset_url( 'fonts.css' ), array(), UIKIT_LANDING_VERSION );
		wp_enqueue_style( 'uikit-landing-page', BASE_URL . 'style.css', array( 'uikit-landing-fonts' ), UIKIT_LANDING_VERSION );
		wp_enqueue_script( 'uikit-landing-page', BASE_URL . 'page.js', array(), UIKIT_LANDING_VERSION, true );
	}, 100 );

	require_once __DIR__ . '/lead.php';
}
