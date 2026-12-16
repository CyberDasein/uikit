<?php
defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', static function () {
    $file = __DIR__ . '/inc/setup.php';
    if ( is_readable( $file ) ) {
        $setup = require $file;
        $setup( trailingslashit( get_theme_file_uri( '/landing-pod-klyuch/assets' ) ) );
    }
}, 5 );
