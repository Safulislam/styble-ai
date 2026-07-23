<?php
/**
 * AI provider contract.
 *
 * @package ShapedPlugin\StybleAI\Provider
 */

namespace ShapedPlugin\StybleAI\Provider;

defined( 'ABSPATH' ) || exit;

/**
 * Provider_Interface interface.
 */
interface Provider_Interface {

	/**
	 * Provider id.
	 *
	 * @return string
	 */
	public function get_id();

	/**
	 * Whether JSON response format is supported.
	 *
	 * @return bool
	 */
	public function supports_json_mode();

	/**
	 * Complete a chat request.
	 *
	 * @param array<int, array<string, string>> $messages OpenAI-style messages.
	 * @param array<string, mixed>              $options  model, max_tokens, temperature, json_mode.
	 * @return string|\WP_Error Raw assistant content or error.
	 */
	public function complete( array $messages, array $options = array() );
}
