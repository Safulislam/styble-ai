<?php
/**
 * Styble AI settings (option: styble_ai_settings).
 *
 * @package ShapedPlugin\StybleAI
 */

namespace ShapedPlugin\StybleAI;

defined( 'ABSPATH' ) || exit;

/**
 * Settings class.
 */
class Settings {

	const OPTION = 'styble_ai_settings';

	const SCHEMA_VERSION = '0.1.0';

	/**
	 * Defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'enabled'            => true,
			'mode'               => 'mock',
			'provider'           => 'gemini',
			'model'              => 'gemini-2.0-flash',
			'api_key'            => '',
			'base_url'           => '',
			'openrouter_site_url'=> '',
			'openrouter_app_name'=> 'Styble AI',
			'managed'            => array(
				'enabled'    => false,
				'endpoint'   => '',
				'site_token' => '',
			),
		);
	}

	/**
	 * Merged settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_replace_recursive( self::defaults(), $saved );
	}

	/**
	 * Sanitize and save.
	 *
	 * @param array<string, mixed> $incoming Incoming settings.
	 * @return array<string, mixed>
	 */
	public static function sanitize_and_save( array $incoming ) {
		$current = self::get();
		$modes   = array( 'mock', 'byok', 'managed' );
		$providers = array( 'gemini', 'groq', 'openrouter', 'openai', 'anthropic', 'managed' );

		if ( isset( $incoming['enabled'] ) ) {
			$current['enabled'] = (bool) $incoming['enabled'];
		}
		if ( isset( $incoming['mode'] ) && in_array( $incoming['mode'], $modes, true ) ) {
			$current['mode'] = $incoming['mode'];
		}
		if ( isset( $incoming['provider'] ) && in_array( $incoming['provider'], $providers, true ) ) {
			$current['provider'] = $incoming['provider'];
		}
		if ( isset( $incoming['model'] ) ) {
			$current['model'] = sanitize_text_field( (string) $incoming['model'] );
		}
		if ( array_key_exists( 'api_key', $incoming ) ) {
			$key = (string) $incoming['api_key'];
			// Empty string clears; otherwise replace. Never accept masked placeholder as new key.
			if ( '' === $key || false === strpos( $key, '•' ) ) {
				$current['api_key'] = sanitize_text_field( $key );
			}
		}
		if ( isset( $incoming['base_url'] ) ) {
			$current['base_url'] = esc_url_raw( (string) $incoming['base_url'] );
		}
		if ( isset( $incoming['openrouter_site_url'] ) ) {
			$current['openrouter_site_url'] = esc_url_raw( (string) $incoming['openrouter_site_url'] );
		}
		if ( isset( $incoming['openrouter_app_name'] ) ) {
			$current['openrouter_app_name'] = sanitize_text_field( (string) $incoming['openrouter_app_name'] );
		}
		if ( isset( $incoming['managed'] ) && is_array( $incoming['managed'] ) ) {
			$m = $incoming['managed'];
			$current['managed']['enabled']  = ! empty( $m['enabled'] );
			$current['managed']['endpoint'] = isset( $m['endpoint'] ) ? esc_url_raw( (string) $m['endpoint'] ) : $current['managed']['endpoint'];
			if ( array_key_exists( 'site_token', $m ) ) {
				$token = (string) $m['site_token'];
				if ( '' === $token || false === strpos( $token, '•' ) ) {
					$current['managed']['site_token'] = sanitize_text_field( $token );
				}
			}
		}

		update_option( self::OPTION, $current, false );
		return $current;
	}

	/**
	 * Public status for editor (no secrets).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_status_for_js() {
		$s       = self::get();
		$has_key = '' !== (string) $s['api_key'];
		$mode    = (string) $s['mode'];
		$ready   = ! empty( $s['enabled'] ) && (
			'mock' === $mode
			|| ( 'byok' === $mode && $has_key )
			|| ( 'managed' === $mode && ! empty( $s['managed']['enabled'] ) && '' !== (string) $s['managed']['site_token'] )
		);

		return array(
			'enabled'       => (bool) $s['enabled'],
			'mode'          => $mode,
			'provider'      => (string) $s['provider'],
			'model'         => (string) $s['model'],
			'configured'    => $ready,
			'hasApiKey'     => $has_key,
			'mock'          => 'mock' === $mode,
			'canManage'     => current_user_can( 'manage_options' ),
			'schemaVersion' => self::SCHEMA_VERSION,
			'styblePro'     => Dependency::styble_pro_version(),
			'settingsUrl'   => admin_url( 'options-general.php?page=styble-ai' ),
		);
	}

	/**
	 * Settings for admin UI (masked key).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_for_admin() {
		$s      = self::get();
		$key    = (string) $s['api_key'];
		$token  = (string) $s['managed']['site_token'];
		$s['api_key']                = '';
		$s['has_api_key']            = '' !== $key;
		$s['api_key_preview']        = self::mask( $key );
		$s['managed']['site_token']  = '';
		$s['managed']['has_token']   = '' !== $token;
		$s['managed']['token_preview'] = self::mask( $token );
		return $s;
	}

	/**
	 * Mask secret for display.
	 *
	 * @param string $value Raw secret.
	 * @return string
	 */
	public static function mask( $value ) {
		$value = (string) $value;
		$len   = strlen( $value );
		if ( 0 === $len ) {
			return '';
		}
		if ( $len <= 8 ) {
			return str_repeat( '•', $len );
		}
		return substr( $value, 0, 4 ) . str_repeat( '•', max( 4, $len - 8 ) ) . substr( $value, -4 );
	}
}
