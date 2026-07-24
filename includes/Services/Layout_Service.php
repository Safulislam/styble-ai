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
					'type'                => 'advanced-text',
					'advancedTextContent' => 'Build faster with Styble',
					'subHeading'          => false,
					'textHTMLTag'         => 'p',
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
							'type'                => 'advanced-text',
							'advancedTextContent' => 'Build faster with Styble',
							'subHeading'          => false,
							'textHTMLTag'         => 'p',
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
		$cols    = 2 === (int) $cols ? 2 : 3;
		$labels  = array( 'Column one', 'Column two', 'Column three' );
		$columns = array();
		for ( $i = 0; $i < $cols; $i++ ) {
			$columns[] = array(
				'blocks' => array(
					array(
						'type'                => 'advanced-text',
						'advancedTextContent' => $labels[ $i ],
						'textHTMLTag'         => 'p',
						'subHeading'          => false,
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
							'type'                => 'advanced-text',
							'advancedTextContent' => 'Ready to build your next page?',
							'subHeading'          => false,
							'textHTMLTag'         => 'p',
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
							'type'                => 'advanced-text',
							'advancedTextContent' => 'Build faster with Styble',
							'subHeading'          => false,
							'subHeadingPosition'  => 'top',
							'textHTMLTag'         => 'p',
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
	 * FAQ accordion section (heading + accordion). Optional image column.
	 *
	 * @param int    $count      Number of FAQ items (2–8).
	 * @param string $image_side ''|right|left — place Advanced Image in other column.
	 * @return array<string, mixed>
	 */
	public static function faq_fixture( $count = 5, $image_side = '' ) {
		$count = max( 2, min( 8, (int) $count ) );
		$items = array();
		for ( $i = 1; $i <= $count; $i++ ) {
			$items[] = array(
				'title'   => 'Question ' . $i,
				'content' => 'Answer ' . $i,
			);
		}

		$content_col = array(
			'blocks' => array(
				array(
					'type'                => 'advanced-text',
					'advancedTextContent' => 'Frequently asked questions',
					'textHTMLTag'         => 'p',
					'subHeading'          => false,
				),
				array(
					'type'  => 'accordion',
					'items' => $items,
				),
			),
		);
		$image_col   = array(
			'blocks' => array(
				array(
					'type'        => 'advanced-image',
					'placeholder' => true,
				),
			),
		);

		$image_side = strtolower( (string) $image_side );
		if ( 'right' === $image_side ) {
			return array(
				'layoutId' => 'l-2-equal',
				'label'    => 'FAQ',
				'columns'  => array( $content_col, $image_col ),
			);
		}
		if ( 'left' === $image_side ) {
			return array(
				'layoutId' => 'l-2-equal',
				'label'    => 'FAQ',
				'columns'  => array( $image_col, $content_col ),
			);
		}

		return array(
			'layoutId' => 'l-1',
			'label'    => 'FAQ',
			'columns'  => array( $content_col ),
		);
	}

	/**
	 * Advanced Tabs section. Optional image column.
	 *
	 * @param array<int, string>|null $labels     Tab labels.
	 * @param string                  $image_side ''|right|left.
	 * @return array<string, mixed>
	 */
	public static function tabs_fixture( $labels = null, $image_side = '' ) {
		if ( ! is_array( $labels ) || empty( $labels ) ) {
			$labels = array( 'Overview', 'Features', 'Details' );
		}
		$labels = array_values( array_slice( $labels, 0, 8 ) );
		$panes  = array();
		foreach ( $labels as $label ) {
			$panes[] = array(
				'blocks' => array(
					array(
						'type'                => 'advanced-text',
						'advancedTextContent' => $label,
						'textHTMLTag'         => 'p',
						'subHeading'          => false,
					),
				),
			);
		}

		$content_col = array(
			'blocks' => array(
				array(
					'type'                => 'advanced-text',
					'advancedTextContent' => 'Explore the topics',
					'textHTMLTag'         => 'p',
					'subHeading'          => false,
				),
				array(
					'type'      => 'advanced-tabs',
					'tabLabels' => $labels,
					'panes'     => $panes,
				),
			),
		);

		return self::maybe_split_with_image( $content_col, $image_side, 'Tabs' );
	}

	/**
	 * Heading + Icon List (+ optional Advanced Buttons). Optional image column.
	 *
	 * @param int    $count      List items.
	 * @param bool   $buttons    Include CTA buttons.
	 * @param string $image_side ''|right|left.
	 * @return array<string, mixed>
	 */
	public static function icon_list_fixture( $count = 4, $buttons = true, $image_side = '' ) {
		$count = max( 2, min( 8, (int) $count ) );
		$items = array();
		for ( $i = 1; $i <= $count; $i++ ) {
			$items[] = array( 'listText' => 'Benefit ' . $i );
		}

		$blocks = array(
			array(
				'type'                => 'advanced-text',
				'advancedTextContent' => 'Why choose us',
				'textHTMLTag'         => 'p',
				'subHeading'          => false,
			),
			array(
				'type'       => 'icon-list',
				'layoutType' => 'style-one',
				'items'      => $items,
			),
		);
		if ( $buttons ) {
			$blocks[] = array(
				'type'      => 'advanced-buttons',
				'labelText' => 'Learn more',
			);
		}

		$content_col = array( 'blocks' => $blocks );
		return self::maybe_split_with_image( $content_col, $image_side, 'Icon list' );
	}

	/**
	 * Wrap a content column with an image on left/right when requested.
	 *
	 * @param array<string, mixed> $content_col Content column.
	 * @param string               $image_side  ''|right|left.
	 * @param string               $label       Layout label.
	 * @return array<string, mixed>
	 */
	public static function maybe_split_with_image( array $content_col, $image_side, $label ) {
		$image_side = strtolower( (string) $image_side );
		$image_col  = array(
			'blocks' => array(
				array(
					'type'        => 'advanced-image',
					'placeholder' => true,
				),
			),
		);
		if ( 'right' === $image_side ) {
			return array(
				'layoutId' => 'l-2-equal',
				'label'    => $label,
				'columns'  => array( $content_col, $image_col ),
			);
		}
		if ( 'left' === $image_side ) {
			return array(
				'layoutId' => 'l-2-equal',
				'label'    => $label,
				'columns'  => array( $image_col, $content_col ),
			);
		}
		return array(
			'layoutId' => 'l-1',
			'label'    => $label,
			'columns'  => array( $content_col ),
		);
	}

	/**
	 * Detect image column placement from prompt.
	 *
	 * @param string $prompt Prompt.
	 * @return string ''|right|left|top
	 */
	public static function image_side_from_prompt( $prompt ) {
		$p = strtolower( (string) $prompt );
		// Prefer side placement over "top".
		if ( preg_match(
			'/\b(image|img|photo|picture|visual|media)\b[\s,.:;-]{0,40}(on\s+the\s+)?right\b|\bright([\s-]+side)?[\s,.:;-]{0,40}\b(image|img|photo|picture|visual|media)\b|\bimage\s*:\s*right\b|\bwith\s+(an?\s+)?(image|photo|picture)\s+on\s+the\s+right\b/i',
			$p
		) ) {
			return 'right';
		}
		if ( preg_match(
			'/\b(image|img|photo|picture|visual|media)\b[\s,.:;-]{0,40}(on\s+the\s+)?left\b|\bleft([\s-]+side)?[\s,.:;-]{0,40}\b(image|img|photo|picture|visual|media)\b|\bimage\s*:\s*left\b/i',
			$p
		) ) {
			return 'left';
		}
		if ( preg_match(
			'/\b(image|img|photo|picture)\b[\s,.:;-]{0,24}(on\s+the\s+)?top\b|\bon the top\b.{0,40}\b(image|img|photo|picture)\b|\bimage\s+above\b|\bimage\s*:\s*top\b/i',
			$p
		) ) {
			return 'top';
		}
		// Two-column + image mentioned without side → default image on the right.
		if ( preg_match( '/\b(two[-\s]?column|2[-\s]?col|two\s+columns?)\b/i', $p )
			&& preg_match( '/\b(image|img|photo|picture|visual)\b/i', $p ) ) {
			return 'right';
		}
		return '';
	}

	/**
	 * Count named items from prompt (questions, tabs, benefits…).
	 *
	 * @param string $prompt  Prompt.
	 * @param string $kinds_rx Regex alternatives without outer group, e.g. questions?|faqs?.
	 * @param int    $default Default.
	 * @return int
	 */
	public static function count_from_prompt( $prompt, $kinds_rx, $default = 4 ) {
		$p = strtolower( (string) $prompt );
		$n = 0;
		if ( preg_match( '/\b(\d+|one|two|three|four|five|six|seven|eight|nine|ten)\s+(?:' . $kinds_rx . ')\b/i', $p, $m ) ) {
			$n = Content_Service::number_word_to_int_public( $m[1] );
		} elseif ( preg_match( '/\b(?:' . $kinds_rx . ')\s*(?:of|with|:)?\s*(\d+|one|two|three|four|five|six|seven|eight|nine|ten)\b/i', $p, $m ) ) {
			$n = Content_Service::number_word_to_int_public( $m[1] );
		} elseif ( preg_match( '/\b(?:display|show|with|include)\s+(\d+|one|two|three|four|five|six|seven|eight|nine|ten)\s+(?:' . $kinds_rx . ')\b/i', $p, $m ) ) {
			$n = Content_Service::number_word_to_int_public( $m[1] );
		}
		if ( $n < 1 ) {
			return max( 2, min( 8, (int) $default ) );
		}
		return max( 2, min( 8, $n ) );
	}

	/**
	 * Parse explicit tab labels: "Tabs: Overview, Features, Pricing".
	 *
	 * @param string $prompt Prompt.
	 * @return array<int, string>|null
	 */
	public static function tab_labels_from_prompt( $prompt ) {
		if ( ! preg_match( '/\btabs?\s*:\s*([^\n.]+)/i', (string) $prompt, $m ) ) {
			return null;
		}
		$chunk = (string) $m[1];
		// Stop at "— about …" / "- about …" topic markers.
		$chunk  = preg_replace( '/\s*[—–-]\s*(?:about\s+)?.+$/iu', '', $chunk );
		$chunk  = preg_replace( '/\babout\b.+$/iu', '', $chunk );
		$parts  = preg_split( '/\s*,\s*|\s+\/\s+|\s+and\s+/i', (string) $chunk );
		$labels = array();
		foreach ( (array) $parts as $part ) {
			$part = sanitize_text_field( trim( (string) $part, " \t.,;:—–-" ) );
			$part = preg_replace( '/^(with|about)\s+/iu', '', $part );
			if ( '' !== $part && strlen( $part ) < 48 ) {
				$labels[] = $part;
			}
		}
		$labels = array_values( array_unique( $labels ) );
		return count( $labels ) >= 2 ? array_slice( $labels, 0, 8 ) : null;
	}

	/**
	 * Compose layout dynamically from the user prompt (no fixed template assumption).
	 *
	 * @param string $prompt User prompt.
	 * @return array<string, mixed>
	 */
	public static function fixture_for_prompt( $prompt ) {
		return Layout_Composer::compose( $prompt );
	}

	/**
	 * Equal columns of Info Boxes (feature cards).
	 *
	 * @param int $cols 2 or 3.
	 * @return array<string, mixed>
	 */
	public static function info_box_grid_fixture( $cols = 3 ) {
		$cols    = 2 === (int) $cols ? 2 : 3;
		$titles  = array( 'Feature one', 'Feature two', 'Feature three' );
		$columns = array();
		for ( $i = 0; $i < $cols; $i++ ) {
			$columns[] = array(
				'blocks' => array(
					array(
						'type'        => 'info-box',
						'layoutType'  => 'layout1',
						'title'       => $titles[ $i ],
						'description' => 'Short description for this feature.',
						'cta'         => 'Learn more',
					),
				),
			);
		}

		return array(
			'layoutId' => 2 === $cols ? 'l-2-equal' : 'l-3-equal',
			'label'    => 'Feature cards',
			'columns'  => $columns,
		);
	}

	/**
	 * Text + buttons left, Icon List right.
	 *
	 * @param int $count List items.
	 * @return array<string, mixed>
	 */
	public static function split_icon_list_fixture( $count = 4 ) {
		$count = max( 2, min( 8, (int) $count ) );
		$items = array();
		for ( $i = 1; $i <= $count; $i++ ) {
			$items[] = array( 'listText' => 'Benefit ' . $i );
		}

		return array(
			'layoutId' => 'l-2-60-40',
			'label'    => 'Split + list',
			'columns'  => array(
				array(
					'blocks' => array(
						array(
							'type'                => 'advanced-text',
							'advancedTextContent' => 'Build faster with Styble',
							'textHTMLTag'         => 'p',
							'subHeading'          => false,
						),
						array(
							'type'      => 'advanced-buttons',
							'labelText' => 'Get started',
						),
					),
				),
				array(
					'blocks' => array(
						array(
							'type'       => 'icon-list',
							'layoutType' => 'style-one',
							'items'      => $items,
						),
					),
				),
			),
		);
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
	 * Generate layout JSON from the user prompt.
	 *
	 * Live (BYOK): LLM proposes structure + copy within allowlists, then validated.
	 * Mock / failure: Layout_Composer builds dynamically from prompt intent.
	 * Optional section style is attached when the prompt has style cues.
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

		$fallback = static function () use ( $prompt, $tone ) {
			$layout = Validators::layout( Layout_Composer::compose( $prompt ) );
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
		};

		$settings = \ShapedPlugin\StybleAI\Settings::get();
		$mode     = (string) ( $settings['mode'] ?? 'mock' );

		if ( 'mock' === $mode ) {
			return $fallback();
		}

		$provider = \ShapedPlugin\StybleAI\Provider\Provider_Resolver::resolve();
		if ( is_wp_error( $provider ) ) {
			return $fallback();
		}

		if ( $provider instanceof \ShapedPlugin\StybleAI\Provider\Mock_Provider ) {
			return $fallback();
		}

		$raw = $provider->complete(
			array(
				array(
					'role'    => 'system',
					'content' => Layout_Composer::llm_system_prompt(),
				),
				array(
					'role'    => 'user',
					'content' => (string) wp_json_encode(
						array(
							'prompt' => $prompt,
							'tone'   => $tone,
							'goal'   => 'Build one Styble Container section that matches this prompt. Adapt columns, placement, and blocks to user intent — never assume a fixed template.',
						)
					),
				),
			),
			array(
				'task'        => 'layout',
				'model'       => (string) ( $settings['model'] ?? '' ),
				'max_tokens'  => 1400,
				'temperature' => 0.35,
				'json_mode'   => true,
			)
		);

		if ( is_wp_error( $raw ) ) {
			return $fallback();
		}

		$decoded = Sanitize::decode_json_object( $raw );
		if ( is_wp_error( $decoded ) || empty( $decoded['columns'] ) || ! is_array( $decoded['columns'] ) ) {
			return $fallback();
		}

		$validated = Validators::layout( $decoded );
		if ( is_wp_error( $validated ) || empty( $validated['columns'] ) ) {
			return $fallback();
		}

		// Prefer model copy; enrich only empty / placeholder fields.
		$validated = Content_Service::enrich_layout_copy( $validated, $prompt, $tone, true );
		$validated = Validators::layout( $validated );
		if ( is_wp_error( $validated ) ) {
			return $fallback();
		}

		$style = Style_Service::style_for_prompt( $prompt );
		if ( is_array( $style ) && (
			! empty( $style['sectionPatches'] ) ||
			! empty( $style['childTextPatches'] ) ||
			! empty( $style['blockPatches'] ) ||
			! empty( $style['blockTypePatches'] ) ||
			! empty( $style['intent'] )
		) ) {
			$validated['style'] = $style;
		}

		return $validated;
	}
}
