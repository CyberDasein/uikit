<?php
defined( 'ABSPATH' ) || exit;

function uikit_request_assets() {
    $config = array( 'ajaxUrl' => admin_url( 'admin-ajax.php' ) );
    if ( defined( 'UIKIT_LANDING_METRIKA_ID' ) ) {
        $config['landingCounter'] = absint( UIKIT_LANDING_METRIKA_ID );
    }
    wp_add_inline_script(
        'uikit-landing-0',
        'window.uikitRequest = ' . wp_json_encode( $config ) . ';',
        'before'
    );
}
add_action( 'wp_enqueue_scripts', 'uikit_request_assets', 20 );

// Получаем свежий nonce перед отправкой, чтобы кэш страницы не делал форму нерабочей.
function uikit_request_token() {
    nocache_headers();
    wp_send_json_success( array( 'nonce' => wp_create_nonce( 'uikit_submit_request' ) ) );
}
add_action( 'wp_ajax_uikit_request_token', 'uikit_request_token' );
add_action( 'wp_ajax_nopriv_uikit_request_token', 'uikit_request_token' );

require_once __DIR__ . '/request-handler.php';
add_action( 'wp_ajax_uikit_submit_request', 'UiKit\\Request\\submit' );
add_action( 'wp_ajax_nopriv_uikit_submit_request', 'UiKit\\Request\\submit' );
