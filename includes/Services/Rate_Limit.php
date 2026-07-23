<?php
/**
 * Per-user rate limiting via transients.
 *
 * @package ShapedPlugin\StybleAI\Services
 */

namespace ShapedPlugin\StybleAI\Services;

defined( 'ABSPATH' ) || exit;

/**
 * Rate_Limit class.
 */
class Rate_Limit {

	const WINDOW = 60;
	const MAX    = 30;

	/**
	 * Whether the current user may call AI.
	 *
	 * @param string $bucket Bucket key (content|layout).
	 * @return true|\WP_Error
	 */
	public static function check( $bucket = 'content' ) {
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) {
			return new \WP_Error( 'styble_ai_auth', __( 'Authentication required.', 'styble-ai' ), array( 'status' => 401 ) );
		}

		$key   = 'styble_ai_rl_' . sanitize_key( $bucket ) . '_' . $user_id;
		$count = (int) get_transient( $key );
		if ( $count >= self::MAX ) {
			return new \WP_Error(
				'styble_ai_rate_limit',
				__( 'Too many AI requests. Please wait a minute and try again.', 'styble-ai' ),
				array( 'status' => 429 )
			);
		}

		set_transient( $key, $count + 1, self::WINDOW );
		return true;
	}
}
