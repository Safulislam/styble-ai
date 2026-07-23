<?php
/**
 * Curated providers / models for admin + REST.
 *
 * @package ShapedPlugin\StybleAI
 */

namespace ShapedPlugin\StybleAI;

defined( 'ABSPATH' ) || exit;

/**
 * Providers class.
 */
class Providers {

	/**
	 * Provider catalog.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function catalog() {
		return array(
			array(
				'id'      => 'gemini',
				'label'   => 'Google Gemini',
				'models'  => array(
					'gemini-2.0-flash',
					'gemini-2.5-flash',
				),
				'default' => 'gemini-2.0-flash',
			),
			array(
				'id'      => 'groq',
				'label'   => 'Groq',
				'models'  => array(
					'llama-3.1-8b-instant',
					'llama-3.3-70b-versatile',
				),
				'default' => 'llama-3.1-8b-instant',
			),
			array(
				'id'      => 'openrouter',
				'label'   => 'OpenRouter',
				'models'  => array(
					'google/gemini-2.0-flash-001',
					'openai/gpt-4o-mini',
					'anthropic/claude-3.5-sonnet',
					'meta-llama/llama-3.1-8b-instruct',
				),
				'default' => 'google/gemini-2.0-flash-001',
			),
			array(
				'id'      => 'openai',
				'label'   => 'OpenAI',
				'models'  => array(
					'gpt-4o-mini',
					'gpt-4o',
				),
				'default' => 'gpt-4o-mini',
			),
		);
	}

	/**
	 * Models for a provider id.
	 *
	 * @param string $provider Provider slug.
	 * @return array<int, string>
	 */
	public static function models_for( $provider ) {
		foreach ( self::catalog() as $row ) {
			if ( $row['id'] === $provider ) {
				return $row['models'];
			}
		}
		return array();
	}
}
