<?php
/**
 * Mock provider — fixture JSON for local/CI.
 *
 * @package ShapedPlugin\StybleAI\Provider
 */

namespace ShapedPlugin\StybleAI\Provider;

defined( 'ABSPATH' ) || exit;

/**
 * Mock_Provider class.
 */
class Mock_Provider implements Provider_Interface {

	/**
	 * {@inheritdoc}
	 */
	public function get_id() {
		return 'mock';
	}

	/**
	 * {@inheritdoc}
	 */
	public function supports_json_mode() {
		return true;
	}

	/**
	 * {@inheritdoc}
	 */
	public function complete( array $messages, array $options = array() ) {
		$task = isset( $options['task'] ) ? (string) $options['task'] : 'content';
		if ( 'layout' === $task ) {
			$prompt = '';
			$last   = end( $messages );
			if ( is_array( $last ) && ! empty( $last['content'] ) ) {
				$decoded = json_decode( (string) $last['content'], true );
				if ( is_array( $decoded ) && ! empty( $decoded['prompt'] ) ) {
					$prompt = (string) $decoded['prompt'];
				} else {
					$prompt = (string) $last['content'];
				}
			}
			return wp_json_encode( \ShapedPlugin\StybleAI\Services\Layout_Composer::compose( $prompt ) );
		}
		if ( 'style' === $task ) {
			return wp_json_encode( \ShapedPlugin\StybleAI\Services\Style_Service::preset_for_prompt( 'soft' ) );
		}
		if ( 'page' === $task ) {
			return wp_json_encode( \ShapedPlugin\StybleAI\Services\Page_Service::landing_fixture() );
		}
		if ( 'content' === $task ) {
			// Prefer Content_Service::from_prompt via Content_Service::generate (mock path).
			// Fallback if complete() is called directly: derive from last user message JSON.
			$prompt  = '';
			$action  = 'generate';
			$tone    = 'professional';
			$fields  = array( 'heading', 'subHeading', 'title', 'description', 'cta', 'badge' );
			$current = array();
			$last    = end( $messages );
			if ( is_array( $last ) && ! empty( $last['content'] ) ) {
				$decoded = json_decode( (string) $last['content'], true );
				if ( is_array( $decoded ) ) {
					$prompt  = isset( $decoded['prompt'] ) ? (string) $decoded['prompt'] : '';
					$action  = isset( $decoded['action'] ) ? (string) $decoded['action'] : 'generate';
					$tone    = isset( $decoded['tone'] ) ? (string) $decoded['tone'] : 'professional';
					$fields  = ! empty( $decoded['fields'] ) && is_array( $decoded['fields'] ) ? $decoded['fields'] : $fields;
					$current = ! empty( $decoded['current'] ) && is_array( $decoded['current'] ) ? $decoded['current'] : array();
				} else {
					$prompt = (string) $last['content'];
				}
			}
			return wp_json_encode(
				\ShapedPlugin\StybleAI\Services\Content_Service::from_prompt( $prompt, $action, $tone, $fields, $current )
			);
		}
		return wp_json_encode(
			array(
				'ok'   => true,
				'task' => $task,
			)
		);
	}
}
