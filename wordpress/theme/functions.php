<?php
defined( 'ABSPATH' ) || exit;

require_once get_theme_file_path( '/inc/request-form.php' );
require_once get_theme_file_path( '/inc/service-page.php' );

function uikit_landing_setup() {
    add_theme_support( 'title-tag' );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
}
add_action( 'after_setup_theme', 'uikit_landing_setup' );

function uikit_landing_assets() {
    $assets = require get_theme_file_path( '/assets.php' );
    foreach ( $assets['styles'] as $index => $asset ) {
        wp_enqueue_style( 'uikit-landing-' . $index, get_theme_file_uri( '/' . $asset['path'] ), array(), $asset['version'] );
    }
    foreach ( $assets['scripts'] as $index => $asset ) {
        wp_enqueue_script( 'uikit-landing-' . $index, get_theme_file_uri( '/' . $asset['path'] ), array(), $asset['version'], true );
    }
}
add_action( 'wp_enqueue_scripts', 'uikit_landing_assets' );

function uikit_landing_module_tag( $tag, $handle ) {
    if ( ! preg_match( '/^uikit-landing-\d+$/D', $handle ) ) {
        return $tag;
    }
    $tag = preg_replace( '/\s+type=([\'"])[^\'"]*\1/i', '', $tag );
    return str_replace( '<script ', '<script type="module" ', $tag );
}
add_filter( 'script_loader_tag', 'uikit_landing_module_tag', 10, 2 );

function uikit_landing_has_metadata() {
    $enabled = ! defined( 'WPSEO_VERSION' ) && ! defined( 'RANK_MATH_VERSION' ) && ! defined( 'AIOSEO_VERSION' );
    return is_front_page() && apply_filters( 'uikit_landing_output_metadata', $enabled );
}

function uikit_landing_prepare_metadata() {
    if ( uikit_landing_has_metadata() ) {
        remove_action( 'wp_head', 'rel_canonical' );
    }
}
add_action( 'wp', 'uikit_landing_prepare_metadata' );

function uikit_landing_title( $title ) {
    if ( ! is_front_page() ) {
        return $title;
    }
    return require get_theme_file_path( '/landing-title.php' );
}
add_filter( 'pre_get_document_title', 'uikit_landing_title', 20 );
add_filter( 'wpseo_title', 'uikit_landing_title', 20 );
add_filter( 'rank_math/frontend/title', 'uikit_landing_title', 20 );
add_filter( 'aioseo_title', 'uikit_landing_title', 20 );

function uikit_landing_description( $description ) {
    if ( ! is_front_page() ) {
        return $description;
    }
    return require get_theme_file_path( '/landing-description.php' );
}
add_filter( 'wpseo_metadesc', 'uikit_landing_description', 20 );

function uikit_landing_schema() {
    $schema = json_decode( file_get_contents( get_theme_file_path( '/schema.json' ) ), true );
    if ( ! is_array( $schema ) ) {
        return;
    }
    array_walk_recursive( $schema, function ( &$value ) {
        if ( ! is_string( $value ) || strpos( $value, 'https://ui-kit.ru/' ) !== 0 ) {
            return;
        }
        $path = substr( $value, strlen( 'https://ui-kit.ru/' ) );
        $value = $path === 'apple-touch-icon.png'
            ? get_theme_file_uri( '/assets/apple-touch-icon.png' )
            : home_url( '/' . $path );
    } );
    echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
}
