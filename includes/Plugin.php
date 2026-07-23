<?php
/**
 * Main plugin bootstrap.
 *
 * @package ShapedPlugin\StybleAI
 */

namespace ShapedPlugin\StybleAI;

use ShapedPlugin\StybleAI\Admin\Settings_Page;
use ShapedPlugin\StybleAI\REST\AI_REST;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin class.
 */
class Plugin {

	/**
	 * Singleton.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Init features.
	 *
	 * @return void
	 */
	public function init() {
		Settings_Page::init();
		AI_REST::init();

		if ( ! Dependency::styble_pro_active() ) {
			add_action( 'admin_notices', array( Dependency::class, 'missing_pro_notice' ) );
			return;
		}

		Assets::init();
	}
}
