<?php
/**
 * Sanitize AI text fields.
 *
 * @package ShapedPlugin\StybleAI
 */

namespace ShapedPlugin\StybleAI;

defined( 'ABSPATH' ) || exit;

/**
 * Sanitize class.
 */
class Sanitize {

	const ALLOWED_CONTENT_KEYS = array( 'heading', 'subHeading', 'title', 'description', 'cta', 'badge' );

	/**
	 * Strip fences and decode JSON object.
	 *
	 * @param string $raw Raw model output.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function decode_json_object( $raw ) {
		$raw = trim( (string) $raw );
		if ( preg_match( '/^```(?:json)?\s*(.+?)\s*```$/s', $raw, $m ) ) {
			$raw = trim( $m[1] );
		}
		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) ) {
			return new \WP_Error( 'styble_ai_bad_json', __( 'Model did not return valid JSON.', 'styble-ai' ) );
		}
		return $data;
	}

	/**
	 * Sanitize content payload; keep only allowlisted keys.
	 *
	 * @param array<string, mixed> $data   Decoded JSON.
	 * @param array<int, string>   $fields Requested fields.
	 * @return array<string, string>
	 */
	public static function content_fields( array $data, array $fields ) {
		$out = array();
		foreach ( $fields as $field ) {
			$field = (string) $field;
			if ( ! in_array( $field, self::ALLOWED_CONTENT_KEYS, true ) ) {
				continue;
			}
			if ( ! array_key_exists( $field, $data ) ) {
				continue;
			}
			$value = $data[ $field ];
			if ( ! is_scalar( $value ) ) {
				continue;
			}
			$out[ $field ] = wp_kses_post( (string) $value );
		}
		return $out;
	}

	/**
	 * Truncate string.
	 *
	 * @param string $text Text.
	 * @param int    $max  Max length.
	 * @return string
	 */
	public static function truncate( $text, $max = 2000 ) {
		$text = (string) $text;
		if ( strlen( $text ) <= $max ) {
			return $text;
		}
		return substr( $text, 0, $max );
	}
}
