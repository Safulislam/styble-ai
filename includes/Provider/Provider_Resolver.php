<?php
/**
 * Resolve provider from settings.
 *
 * @package ShapedPlugin\StybleAI\Provider
 */

namespace ShapedPlugin\StybleAI\Provider;

use ShapedPlugin\StybleAI\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Provider_Resolver class.
 */
class Provider_Resolver {

	/**
	 * Resolve active provider.
	 *
	 * @return Provider_Interface|\WP_Error
	 */
	public static function resolve() {
		$s    = Settings::get();
		$mode = (string) $s['mode'];

		if ( 'mock' === $mode || empty( $s['enabled'] ) ) {
			return new Mock_Provider();
		}

		if ( 'managed' === $mode ) {
			return new \WP_Error(
				'styble_ai_managed_unavailable',
				__( 'Styble Managed AI is not available yet. Use Mock or BYOK.', 'styble-ai' )
			);
		}

		// byok
		$provider = (string) $s['provider'];
		$key      = (string) $s['api_key'];
		if ( '' === $key ) {
			return new \WP_Error(
				'styble_ai_no_key',
				__( 'Add an API key in Styble AI settings, or switch mode to Mock.', 'styble-ai' )
			);
		}

		if ( 'anthropic' === $provider ) {
			return new \WP_Error(
				'styble_ai_anthropic_later',
				__( 'Direct Anthropic support comes later — use OpenRouter for Claude in v1.', 'styble-ai' )
			);
		}

		$extra = array();
		if ( 'openrouter' === $provider ) {
			if ( ! empty( $s['openrouter_site_url'] ) ) {
				$extra['HTTP-Referer'] = (string) $s['openrouter_site_url'];
			}
			if ( ! empty( $s['openrouter_app_name'] ) ) {
				$extra['X-Title'] = (string) $s['openrouter_app_name'];
			}
		}

		$endpoint = OpenAI_Compatible::endpoint_for( $provider, (string) $s['base_url'] );
		return new OpenAI_Compatible( $provider, $key, $endpoint, $extra );
	}
}
