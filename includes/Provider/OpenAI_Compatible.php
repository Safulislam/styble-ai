<?php
/**
 * OpenAI-compatible chat completions (Groq, OpenAI, OpenRouter, Gemini gateways).
 *
 * @package ShapedPlugin\StybleAI\Provider
 */

namespace ShapedPlugin\StybleAI\Provider;

defined( 'ABSPATH' ) || exit;

/**
 * OpenAI_Compatible class.
 */
class OpenAI_Compatible implements Provider_Interface {

	/**
	 * Provider id.
	 *
	 * @var string
	 */
	private $id;

	/**
	 * API key.
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * Chat completions URL.
	 *
	 * @var string
	 */
	private $endpoint;

	/**
	 * Extra headers (OpenRouter).
	 *
	 * @var array<string, string>
	 */
	private $extra_headers;

	/**
	 * Constructor.
	 *
	 * @param string                $id            Provider id.
	 * @param string                $api_key       API key.
	 * @param string                $endpoint      Full chat/completions URL.
	 * @param array<string, string> $extra_headers Extra HTTP headers.
	 */
	public function __construct( $id, $api_key, $endpoint, array $extra_headers = array() ) {
		$this->id            = (string) $id;
		$this->api_key       = (string) $api_key;
		$this->endpoint      = (string) $endpoint;
		$this->extra_headers = $extra_headers;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_id() {
		return $this->id;
	}

	/**
	 * {@inheritdoc}
	 */
	public function supports_json_mode() {
		return true;
	}

	/**
	 * Default base URLs by provider.
	 *
	 * @param string $provider Provider slug.
	 * @param string $base_url Optional override base (no path).
	 * @return string
	 */
	public static function endpoint_for( $provider, $base_url = '' ) {
		$base_url = untrailingslashit( (string) $base_url );
		if ( '' !== $base_url ) {
			return $base_url . '/chat/completions';
		}
		$map = array(
			'openai'     => 'https://api.openai.com/v1/chat/completions',
			'groq'       => 'https://api.groq.com/openai/v1/chat/completions',
			'openrouter' => 'https://openrouter.ai/api/v1/chat/completions',
			'gemini'     => 'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions',
		);
		return isset( $map[ $provider ] ) ? $map[ $provider ] : $map['openai'];
	}

	/**
	 * {@inheritdoc}
	 */
	public function complete( array $messages, array $options = array() ) {
		if ( '' === $this->api_key ) {
			return new \WP_Error( 'styble_ai_no_key', __( 'API key is missing.', 'styble-ai' ) );
		}

		$model       = isset( $options['model'] ) ? (string) $options['model'] : 'gpt-4o-mini';
		$max_tokens  = isset( $options['max_tokens'] ) ? (int) $options['max_tokens'] : 300;
		$temperature = isset( $options['temperature'] ) ? (float) $options['temperature'] : 0.6;
		$json_mode   = ! empty( $options['json_mode'] );

		$body = array(
			'model'       => $model,
			'messages'    => $messages,
			'max_tokens'  => max( 32, min( 2000, $max_tokens ) ),
			'temperature' => max( 0, min( 1.5, $temperature ) ),
		);
		if ( $json_mode && $this->supports_json_mode() ) {
			$body['response_format'] = array( 'type' => 'json_object' );
		}

		$headers = array_merge(
			array(
				'Authorization' => 'Bearer ' . $this->api_key,
				'Content-Type'  => 'application/json',
			),
			$this->extra_headers
		);

		$response = wp_remote_post(
			$this->endpoint,
			array(
				'timeout' => 45,
				'headers' => $headers,
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = (string) wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		if ( $code < 200 || $code >= 300 ) {
			$message = isset( $data['error']['message'] ) ? (string) $data['error']['message'] : $raw;
			return new \WP_Error(
				'styble_ai_provider_http',
				sprintf(
					/* translators: 1: HTTP status, 2: error body */
					__( 'Provider error (%1$d): %2$s', 'styble-ai' ),
					$code,
					wp_strip_all_tags( $message )
				)
			);
		}

		$content = isset( $data['choices'][0]['message']['content'] )
			? (string) $data['choices'][0]['message']['content']
			: '';

		if ( '' === trim( $content ) ) {
			return new \WP_Error( 'styble_ai_empty', __( 'Provider returned empty content.', 'styble-ai' ) );
		}

		return $content;
	}
}
