<?php
/**
 * Plugin Name: UI KIT — Лендинг под ключ
 * Description: Страница услуги UI KIT с адаптивной вёрсткой, портфолио и отправкой заявок. Шорткод для отдельной страницы: [ui_kit_landing].
 * Version: 1.2.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: UI KIT
 * Author URI: https://ui-kit.ru/
 */

namespace UIKit\Landing;

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( __NAMESPACE__ . '\uikit_landing_register' ) ) {
	define( __NAMESPACE__ . '\BASE_URL', plugin_dir_url( __FILE__ ) );
	require_once __DIR__ . '/bootstrap.php';
	uikit_landing_register();
}
