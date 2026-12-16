<?php
/**
 * Plugin Name: UI-KIT — Лендинг под ключ
 * Description: Добавляет страницу услуги и пункт меню в установленную тему UI-KIT.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', static function () {
    $file = __DIR__ . '/ui-kit-service/inc/setup.php';
    if ( is_readable( $file ) ) {
        $setup = require $file;
        $setup( plugins_url( 'ui-kit-service/assets/', __FILE__ ) );
    }
} );
