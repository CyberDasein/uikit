<?php
defined( 'ABSPATH' ) || exit;

if ( is_readable( __DIR__ . '/service-seo.php' ) ) {
    require_once __DIR__ . '/service-seo.php';
}

if ( ! shortcode_exists( 'ui_kit_landing' ) ) {
    add_shortcode( 'ui_kit_landing', '__return_empty_string' );
}

function uikit_service_page_has_shortcode( $page ) {
    if ( ! ( $page instanceof WP_Post ) || 'page' !== $page->post_type ) {
        return false;
    }
    // Учитываем обёртки блока шорткода и классического редактора.
    $content = preg_replace( '/<!--.*?-->/s', '', $page->post_content );
    $content = preg_replace( '~<p>\s*(?:<br\s*/?>\s*)?</p>~i', '', $content );
    return '[ui_kit_landing]' === trim( $content );
}

function uikit_is_service_page() {
    return is_page() && ! is_feed() && ! is_embed()
        && uikit_service_page_has_shortcode( get_queried_object() )
        && ! post_password_required( get_queried_object() );
}

// Одна разметка для меню в шапке, подвале и локальном предпросмотре.
function uikit_service_navigation() {
    static $menu;
    if ( null === $menu ) {
        $file = __DIR__ . '/navigation.html';
        $menu = is_readable( $file ) ? file_get_contents( $file ) : '';
        $menu = str_replace( 'href="/', 'href="' . esc_url( home_url( '/' ) ), $menu );
    }
    return $menu;
}

add_filter( 'template_include', function ( $template ) {
    return uikit_is_service_page() ? dirname( __DIR__ ) . '/landing.php' : $template;
}, 100 );

// При обновлении сайта отдельный плагин страницы может ещё быть активен.
add_action( 'wp_enqueue_scripts', function () {
    if ( uikit_is_service_page() ) {
        wp_dequeue_style( 'uikit-landing-page' );
        wp_dequeue_style( 'uikit-landing-fonts' );
        wp_dequeue_script( 'uikit-landing-page' );
    }
}, 110 );

function uikit_service_page_by_slug() {
    return get_page_by_path( 'landing-pod-klyuch', OBJECT, array( 'page' ) );
}

function uikit_service_page_install() {
    if ( ! current_user_can( 'publish_pages' ) || ! add_option( 'uikit_service_page_id', 0 ) ) {
        return;
    }

    $page = uikit_service_page_by_slug();
    $id = $page ? $page->ID : wp_insert_post( array(
        'post_title'   => 'Лендинг под ключ',
        'post_name'    => 'landing-pod-klyuch',
        'post_type'    => 'page',
        'post_status'  => 'publish',
        'post_content' => "<!-- wp:shortcode -->\n[ui_kit_landing]\n<!-- /wp:shortcode -->",
    ), true );

    if ( is_wp_error( $id ) || ! $id ) {
        delete_option( 'uikit_service_page_id' );
        return;
    }
    update_option( 'uikit_service_page_id', $id );
}
add_action( 'admin_init', 'uikit_service_page_install' );

function uikit_service_page_url() {
    $id = (int) get_option( 'uikit_service_page_id' );
    $page = ( $id ? get_post( $id ) : null ) ?: uikit_service_page_by_slug();
    if ( ! uikit_service_page_has_shortcode( $page ) || 'publish' !== $page->post_status || '' !== $page->post_password ) {
        return '';
    }
    return get_permalink( $page );
}

function uikit_service_page_link() {
    $url = uikit_service_page_url();
    if ( $url ) {
        $current = uikit_is_service_page() ? ' aria-current="page"' : '';
        echo '<a href="' . esc_url( $url ) . '"' . $current . '>Лендинг под ключ</a>';
    }
}
