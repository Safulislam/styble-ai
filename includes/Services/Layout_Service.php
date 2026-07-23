<?php
/**
 * Layout generation — fixtures + provider.
 *
 * @package ShapedPlugin\StybleAI\Services
 */

namespace ShapedPlugin\StybleAI\Services;

use ShapedPlugin\StybleAI\Sanitize;
use ShapedPlugin\StybleAI\Schema\Validators;

defined( 'ABSPATH' ) || exit;

/**
 * Layout_Service class.
 */
class Layout_Service {

	/**
	 * Hero: Text then Advanced Buttons below. Optional image column on the right.
	 *
	 * @param bool $image_on_right When true, use 60/40 with image on the right.
	 * @return array<string, mixed>
	 */
	public static function hero_fixture( $image_on_right = true ) {
		$text_col = array(
			'blocks' => array(
				array(
					'type'           => 'advanced-text',
					'advancedTextContent' => 'Build faster with Styble',
					'subHeading'     => false,
					'textHTMLTag'    => 'p',
				),
				array(
					'type'      => 'advanced-buttons',
					'labelText' => 'Get started',
				),
			),
		);

		if ( ! $image_on_right ) {
			return array(
				'layoutId' => 'l-1',
				'label'    => 'Hero',
				'columns'  => array( $text_col ),
			);
		}

		return array(
			'layoutId' => 'l-2-60-40',
			'label'    => 'Hero',
			'columns'  => array(
				$text_col,
				array(
					'blocks' => array(
						array(
							'type'        => 'advanced-image',
							'placeholder' => true,
						),
					),
				),
			),
		);
	}

	/**
	 * Text left, Advanced Buttons on the right (only when prompt asks for buttons on the right).
	 *
	 * @return array<string, mixed>
	 */
	public static function text_button_split_fixture() {
		return array(
			'layoutId' => 'l-2-60-40',
			'label'    => 'Text + buttons',
			'columns'  => array(
				array(
					'blocks' => array(
						array(
							'type'           => 'advanced-text',
							'advancedTextContent' => 'Build faster with Styble',
							'subHeading'     => false,
							'textHTMLTag'    => 'p',
						),
					),
				),
				array(
					'blocks' => array(
						array(
							'type'      => 'advanced-buttons',
							'labelText' => 'Get started',
						),
					),
				),
			),
		);
	}

	/**
	 * Feature columns (2 or 3 equal). One Text block per column by default.
	 *
	 * @param int $cols 2 or 3.
	 * @return array<string, mixed>
	 */
	public static function features_fixture( $cols = 3 ) {
		$cols = 2 === (int) $cols ? 2 : 3;
		$labels = array( 'Column one', 'Column two', 'Column three' );
		$columns = array();
		for ( $i = 0; $i < $cols; $i++ ) {
			$columns[] = array(
				'blocks' => array(
					array(
						'type'           => 'advanced-text',
						'advancedTextContent' => $labels[ $i ],
						'textHTMLTag'    => 'p',
						'subHeading'     => false,
					),
				),
			);
		}

		return array(
			'layoutId' => 2 === $cols ? 'l-2-equal' : 'l-3-equal',
			'label'    => 'Features',
			'columns'  => $columns,
		);
	}

	/**
	 * Full-width CTA band fixture.
	 *
	 * @return array<string, mixed>
	 */
	public static function cta_fixture() {
		return array(
			'layoutId' => 'l-1',
			'label'    => 'CTA band',
			'columns'  => array(
				array(
					'blocks' => array(
						array(
							'type'           => 'advanced-text',
							'advancedTextContent' => 'Ready to build your next page?',
							'subHeading'     => false,
							'textHTMLTag'    => 'p',
						),
						array(
							'type'      => 'advanced-buttons',
							'labelText' => 'Start free',
						),
					),
				),
			),
		);
	}

	/**
	 * Hero with image on top, then Text (+ optional Subheading), then Advanced Buttons.
	 *
	 * @return array<string, mixed>
	 */
	public static function hero_image_top_fixture() {
		return array(
			'layoutId' => 'l-1',
			'label'    => 'Hero',
			'columns'  => array(
				array(
					'blocks' => array(
						array(
							'type'        => 'advanced-image',
							'placeholder' => true,
						),
						array(
							'type'               => 'advanced-text',
							'advancedTextContent'     => 'Build faster with Styble',
							'subHeading'         => false,
							'subHeadingPosition' => 'top',
							'textHTMLTag'        => 'p',
						),
						array(
							'type'      => 'advanced-buttons',
							'labelText' => 'Get started',
						),
					),
				),
			),
		);
	}

	/**
	 * Pick fixture from prompt keywords (mock / fallback).
	 *
	 * @param string $prompt User prompt.
	 * @return array<string, mixed>
	 */
	public static function fixture_for_prompt( $prompt ) {
		$p = strtolower( (string) $prompt );
		if ( '' === trim( $p ) ) {
			return self::hero_fixture( false );
		}
		if ( preg_match( '/\b(two|2)\b.{0,20}(equal|column|feature)|feature.{0,20}\b(two|2)\b|\b2[-\s]?col/i', $p ) ) {
			return self::features_fixture( 2 );
		}
		if ( preg_match( '/\b(three|3)\b.{0,20}(equal|column|feature)|feature.{0,20}\b(three|3)\b|\b3[-\s]?col|equal\s+feature|feature\s+columns?/i', $p ) ) {
			return self::features_fixture( 3 );
		}
		if ( preg_match( '/benefit|grid|cards?/i', $p ) ) {
			return self::features_fixture( 3 );
		}
		if ( preg_match( '/\bcta\b|call.?to.?action|closing|banner|subscribe/i', $p ) && ! preg_match( '/hero/i', $p ) ) {
			return self::cta_fixture();
		}

		$button_on_right = (bool) preg_match(
			'/\b((advanced\s+)?buttons?|cta)\b.{0,40}\bon the right\b|\bon the right\b.{0,40}\b((advanced\s+)?buttons?|cta)\b/i',
			$p
		);
		// "image on the right" / "right image" / "image right" — NOT "image on the top".
		$image_on_right = (bool) preg_match(
			'/\b(image|img|photo|picture)\b[\s,.:;-]{0,24}(on\s+the\s+)?right\b|\bright([\s-]+side)?[\s,.:;-]{0,24}\b(image|img|photo|picture)\b|\bimage\s*:\s*right\b/i',
			$p
		);
		$image_on_top = (bool) preg_match(
			'/\b(image|img|photo|picture)\b[\s,.:;-]{0,24}(on\s+the\s+)?top\b|\bon the top\b.{0,40}\b(image|img|photo|picture)\b|\bimage\s+above\b|\bimage\s*:\s*top\b/i',
			$p
		);

		// Prefer explicit side placement over "top".
		if ( $image_on_right ) {
			return self::hero_fixture( true );
		}

		if ( $image_on_top ) {
			return self::hero_image_top_fixture();
		}

		if ( $button_on_right ) {
			return self::text_button_split_fixture();
		}

		if ( preg_match( '/hero|landing|header|above.?fold|60.?40/i', $p ) ) {
			return self::hero_fixture( false );
		}

		return self::hero_fixture( false );
	}

	/**
	 * Example prompts for UI.
	 *
	 * @return array<int, array<string, string>>
	 */
	public static function example_prompts() {
		return \ShapedPlugin\StybleAI\Services\Prompt_Examples::layout();
	}

	/**
	 * Generate or return validated layout JSON.
	 *
	 * Structure always comes from prompt fixtures (image on the right = 60/40, etc.).
	 * Copy is enriched from the topic. Optional section style is attached when the
	 * prompt mentions background / color / border or a Look suffix.
	 *
	 * @param array<string, mixed> $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function generate( array $request ) {
		$prompt = Sanitize::truncate( Content_Service::clean_prompt( (string) ( $request['prompt'] ?? '' ) ), 2000 );
		$tone   = isset( $request['tone'] ) ? sanitize_key( (string) $request['tone'] ) : 'professional';
		if ( '' === $prompt ) {
			$prompt = 'Hero: Text, Advanced Buttons — about your topic with 2 sentences';
		}

		// Deterministic structure — never trust the model to place image vs text columns.
		$layout = Validators::layout( self::fixture_for_prompt( $prompt ) );
		if ( is_wp_error( $layout ) ) {
			return $layout;
		}

		$layout = Content_Service::enrich_layout_copy( $layout, $prompt, $tone );
		$layout = Validators::layout( $layout );
		if ( is_wp_error( $layout ) ) {
			return $layout;
		}

		$style = Style_Service::style_for_prompt( $prompt );
		if ( is_array( $style ) && (
			! empty( $style['sectionPatches'] ) ||
			! empty( $style['childTextPatches'] ) ||
			! empty( $style['blockPatches'] ) ||
			! empty( $style['blockTypePatches'] ) ||
			! empty( $style['intent'] )
		) ) {
			$layout['style'] = $style;
		}

		return $layout;
	}
}
