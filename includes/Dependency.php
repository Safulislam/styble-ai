<?php
/**
 * Styble Pro soft dependency.
 *
 * @package ShapedPlugin\StybleAI
 */

namespace ShapedPlugin\StybleAI;

defined( 'ABSPATH' ) || exit;

/**
 * Dependency class.
 */
class Dependency {

	/**
	 * Whether Styble Pro is available.
	 *
	 * @return bool
	 */
	public static function styble_pro_active() {
		return defined( 'SP_STYBLE_VERSION' )
			|| class_exists( '\ShapedPlugin\StyblePro\Block_Init' );
	}

	/**
	 * Styble Pro version string or empty.
	 *
	 * @return string
	 */
	public static function styble_pro_version() {
		return defined( 'SP_STYBLE_VERSION' ) ? (string) SP_STYBLE_VERSION : '';
	}

	/**
	 * Admin notice when Pro is missing.
	 *
	 * @return void
	 */
	public static function missing_pro_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>';
		echo esc_html__(
			'Styble AI requires Styble Pro to be installed and active. Activate Styble Pro to use AI features in the block editor.',
			'styble-ai'
		);
		echo '</p></div>';
	}
}
