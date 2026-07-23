<?php
/**
 * Plugin Name:       Styble AI
 * Plugin URI:        https://wpstyble.com/
 * Description:       AI Copilot for Styble Pro — prompt-first content, layout, style, and page generation using Styble blocks (BYOK).
 * Version:           0.2.1
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            ShapedPlugin LLC
 * Author URI:        https://shapedplugin.com/
 * Text Domain:       styble-ai
 * Domain Path:       /languages/
 * Requires Plugins:  styble-pro
 *
 * @package ShapedPlugin\StybleAI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'STYBLE_AI_VERSION', '0.2.1' );
define( 'STYBLE_AI_FILE', __FILE__ );
define( 'STYBLE_AI_PATH', plugin_dir_path( __FILE__ ) );
define( 'STYBLE_AI_URL', plugin_dir_url( __FILE__ ) );
define( 'STYBLE_AI_BASENAME', plugin_basename( __FILE__ ) );

require_once STYBLE_AI_PATH . 'includes/Autoloader.php';
ShapedPlugin\StybleAI\Autoloader::register();

/**
 * Boot Styble AI after plugins load (needs Styble Pro constants).
 *
 * @return void
 */
function styble_ai_boot() {
	$plugin = ShapedPlugin\StybleAI\Plugin::instance();
	$plugin->init();
}
add_action( 'plugins_loaded', 'styble_ai_boot', 20 );
