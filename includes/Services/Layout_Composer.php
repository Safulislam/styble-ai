<?php
/**
 * Dynamic layout composer — builds Styble section JSON from user intent.
 *
 * No fixed “always FAQ / always hero” assumption. Analyzes the prompt for
 * column count, placement (left/right/top), and Styble block kinds, then
 * assembles an allowlisted layout. Used for Mock mode and as LLM fallback.
 *
 * @package ShapedPlugin\StybleAI\Services
 */

namespace ShapedPlugin\StybleAI\Services;

defined( 'ABSPATH' ) || exit;

/**
 * Layout_Composer class.
 */
class Layout_Composer {

	/**
	 * Compose a layout payload from a free-form prompt.
	 *
	 * @param string $prompt User prompt.
	 * @return array<string, mixed>
	 */
	public static function compose( $prompt ) {
		$plan = self::analyze( $prompt );
		return self::build( $plan );
	}

	/**
	 * Analyze prompt into a structural plan (not copy).
	 *
	 * @param string $prompt Prompt.
	 * @return array<string, mixed>
	 */
	public static function analyze( $prompt ) {
		$p = strtolower( (string) $prompt );

		$wants_faq  = (bool) preg_match( '/\b(faq|accordion|questions?)\b/i', $p );
		$wants_tabs = (bool) preg_match( '/\b(tabs?|tabbed)\b/i', $p ) && ! $wants_faq;
		// "list 5 …", "icon list", "checklist" — not style phrases like "list text will be white".
		$wants_icon_list = (bool) preg_match( '/\b(icon\s*list|checklist|bullet\s*list)\b/i', $p )
			|| (bool) preg_match( '/\blist\s+(\d+|one|two|three|four|five|six|seven|eight|nine|ten)\b/i', $p )
			|| ( preg_match( '/\bbenefits?\b/i', $p ) && preg_match( '/\b(list|icons?)\b/i', $p ) && ! $wants_faq );
		$wants_cards     = (bool) preg_match( '/\b(info\s*box(?:es)?|feature\s+cards?|card\s+grid)\b/i', $p );
		$wants_image     = (bool) preg_match( '/\b(image|img|photo|picture|visual|media)\b/i', $p );
		$wants_buttons   = (bool) preg_match( '/\b((advanced\s+)?buttons?|cta|call.?to.?action)\b/i', $p );
		$wants_text      = (bool) preg_match( '/\b(text|heading|headline|title|copy|paragraph|sentences?|write|essay|article|describe|explain)\b/i', $p )
			|| $wants_faq || $wants_tabs || $wants_buttons || ( ! $wants_cards && ! $wants_icon_list );
		$wants_separator = (bool) preg_match( '/\bseparator|divider\b/i', $p );

		$image_side = Layout_Service::image_side_from_prompt( $prompt );

		// Explicit “X on the left / right” for non-image content.
		$content_left  = (bool) preg_match( '/\b(accordion|faq|tabs?|icon\s*list|list|text|heading|content|buttons?)\b.{0,48}\bon the left\b|\bon the left\b.{0,48}\b(accordion|faq|tabs?|list|text|heading|content)\b/i', $p );
		$content_right = (bool) preg_match( '/\b(accordion|faq|tabs?|icon\s*list|list|text|heading|content|buttons?)\b.{0,48}\bon the right\b|\bon the right\b.{0,48}\b(accordion|faq|tabs?|list|text|heading|content)\b/i', $p );
		$content_top   = (bool) preg_match( '/\b(image|photo|picture)\b.{0,24}\bon the top\b|\b(text|heading|content)\s+(below|under)\b/i', $p );

		$col_count = self::column_count_from_prompt( $prompt, $image_side, $wants_cards, $wants_image );

		// Feature-card grid is its own equal-column recipe.
		if ( $wants_cards && ! $wants_faq && ! $wants_tabs && ! $wants_icon_list ) {
			$n = preg_match( '/\b(two|2)\b/i', $p ) ? 2 : 3;
			return array(
				'label'    => 'Feature cards',
				'mode'     => 'info-box-grid',
				'cols'     => $n,
				'layoutId' => 2 === $n ? 'l-2-equal' : 'l-3-equal',
			);
		}

		$faq_count  = $wants_faq ? Layout_Service::count_from_prompt( $prompt, 'questions?|faqs?|items?|accordions?|benefits?', 4 ) : 4;
		$list_count = $wants_icon_list ? Layout_Service::count_from_prompt( $prompt, 'items?|benefits?|points?|sites?|facts?', 4 ) : 4;
		if ( $wants_icon_list && preg_match( '/\blist\s+(\d+|one|two|three|four|five|six|seven|eight|nine|ten)\b/i', $p, $lm ) ) {
			$list_count = max( 2, min( 8, Content_Service::number_word_to_int_public( $lm[1] ) ) );
		}
		$tab_count = $wants_tabs ? Layout_Service::count_from_prompt( $prompt, 'tabs?', 3 ) : 3;

		$tab_labels = $wants_tabs ? Layout_Service::tab_labels_from_prompt( $prompt ) : null;
		if ( $wants_tabs && null === $tab_labels ) {
			$tab_labels = array_slice( array( 'Overview', 'Features', 'Details', 'Pricing', 'FAQ', 'Support' ), 0, $tab_count );
		}

		// Stack widgets from the prompt (text + list + buttons can coexist).
		$primary = array();
		if ( $wants_faq ) {
			$primary[] = array( 'kind' => 'heading' );
			$primary[] = array(
				'kind'  => 'accordion',
				'count' => $faq_count,
			);
		} elseif ( $wants_tabs ) {
			$primary[] = array( 'kind' => 'heading' );
			$primary[] = array(
				'kind'   => 'tabs',
				'labels' => $tab_labels,
			);
		} else {
			if ( $wants_text || ( $wants_buttons && ! $wants_icon_list ) || ( $wants_image && ! $wants_icon_list ) || $wants_icon_list ) {
				// Always lead with text/heading when any content column is built.
				$primary[] = array( 'kind' => 'text' );
			}
			if ( $wants_icon_list ) {
				$primary[] = array(
					'kind'  => 'icon-list',
					'count' => $list_count,
				);
			}
		}
		if ( $wants_buttons && ! $wants_faq ) {
			$primary[] = array( 'kind' => 'buttons' );
		}
		if ( $wants_separator && ! empty( $primary ) ) {
			array_splice( $primary, min( 1, count( $primary ) ), 0, array( array( 'kind' => 'separator' ) ) );
		}

		$image_block = array( array( 'kind' => 'image' ) );

		$columns   = array();
		$layout_id = 'l-1';
		$label     = 'Section';

		if ( $wants_faq ) {
			$label = 'FAQ';
		} elseif ( $wants_tabs ) {
			$label = 'Tabs';
		} elseif ( preg_match( '/\bhero\b/i', $p ) || ( $wants_image && ( $wants_text || $wants_buttons || $wants_icon_list ) ) ) {
			$label = 'Hero';
		} elseif ( $wants_icon_list ) {
			$label = 'Icon list';
		} elseif ( $wants_buttons ) {
			$label = 'CTA';
		} elseif ( $wants_image ) {
			$label = 'Hero';
		}

		if ( 1 === $col_count ) {
			$blocks = $primary;
			if ( 'top' === $image_side || $content_top ) {
				$blocks = array_merge( $image_block, $primary );
			} elseif ( $wants_image && '' === $image_side ) {
				// Image mentioned without side → stack below content.
				$blocks = array_merge( $primary, $image_block );
			}
			$columns   = array( array( 'blocks' => $blocks ) );
			$layout_id = 'l-1';
		} elseif ( 2 === $col_count ) {
			// Column widths: honor explicit ratios; otherwise equal (50/50).
			$layout_id = self::two_column_layout_id( $prompt, $image_side );

			// Image side wins over ambiguous "on the left/right" phrasing.
			if ( 'right' === $image_side ) {
				$columns = array(
					array( 'blocks' => $primary ),
					array( 'blocks' => $image_block ),
				);
			} elseif ( 'left' === $image_side ) {
				$columns = array(
					array( 'blocks' => $image_block ),
					array( 'blocks' => $primary ),
				);
			} elseif ( $content_left && $wants_image ) {
				$columns = array(
					array( 'blocks' => $primary ),
					array( 'blocks' => $image_block ),
				);
			} elseif ( $content_right && $wants_buttons && ! $wants_image ) {
				// Text left, buttons right.
				$text_only = array_values(
					array_filter(
						$primary,
						static function ( $b ) {
							return isset( $b['kind'] ) && 'buttons' !== $b['kind'];
						}
					)
				);
				$columns   = array(
					array( 'blocks' => $text_only ? $text_only : array( array( 'kind' => 'text' ) ) ),
					array( 'blocks' => array( array( 'kind' => 'buttons' ) ) ),
				);
			} else {
				// Generic two columns — split primary widgets if possible.
				$columns = self::split_primary_across_two( $primary, $wants_image );
			}
		} else {
			// 3+ equal feature text columns.
			$n       = min( 6, max( 3, $col_count ) );
			$columns = array();
			for ( $i = 0; $i < $n; $i++ ) {
				$columns[] = array(
					'blocks' => array( array( 'kind' => 'text' ) ),
				);
			}
			$layout_id = 3 === $n ? 'l-3-equal' : ( 4 === $n ? 'l-4-equal' : 'l-3-equal' );
			$label     = 'Features';
		}

		return array(
			'label'    => $label,
			'mode'     => 'columns',
			'layoutId' => $layout_id,
			'columns'  => $columns,
		);
	}

	/**
	 * Pick 2-column layoutId from prompt ratios. Default: equal (50/50).
	 *
	 * Understands: equal, 50/50, 60/40, 40/60, 70/30, 30/70,
	 * "wider left", "narrow sidebar", "content wider", etc.
	 *
	 * @param string $prompt     Prompt.
	 * @param string $image_side ''|left|right (affects qualitative "wider content").
	 * @return string
	 */
	public static function two_column_layout_id( $prompt, $image_side = '' ) {
		$p = strtolower( (string) $prompt );

		// Explicit numeric ratios (left / right).
		if ( preg_match( '/\b(50|60|40|70|30)\s*[\/:|\-]\s*(50|60|40|70|30)\b/', $p, $m ) ) {
			$left  = (int) $m[1];
			$right = (int) $m[2];
			$map   = array(
				'50-50' => 'l-2-equal',
				'60-40' => 'l-2-60-40',
				'40-60' => 'l-2-40-60',
				'70-30' => 'l-2-70-30',
				'30-70' => 'l-2-30-70',
			);
			$key   = $left . '-' . $right;
			if ( isset( $map[ $key ] ) ) {
				return $map[ $key ];
			}
		}

		// Percent wording: "60% left", "left 70 percent".
		if ( preg_match( '/\b(50|60|40|70|30)\s*%\s*(left|first|content)\b|\b(left|first|content)\s*(?:column\s*)?(?:at\s*|of\s*)?(50|60|40|70|30)\s*%/i', $p, $m ) ) {
			$pct = isset( $m[1] ) && is_numeric( $m[1] ) ? (int) $m[1] : ( isset( $m[4] ) ? (int) $m[4] : 50 );
			if ( 70 === $pct ) {
				return 'l-2-70-30';
			}
			if ( 60 === $pct ) {
				return 'l-2-60-40';
			}
			if ( 40 === $pct ) {
				return 'l-2-40-60';
			}
			if ( 30 === $pct ) {
				return 'l-2-30-70';
			}
			return 'l-2-equal';
		}

		// Qualitative — only when user asks for uneven columns.
		$wider_left  = (bool) preg_match( '/\b(wider|larger|bigger|main)\s+(left|content|text|first)\b|\bleft\s+(wider|larger|bigger)\b|\bcontent\s+wider\b|\bnarrow\s+(right|image|sidebar)\b/i', $p );
		$wider_right = (bool) preg_match( '/\b(wider|larger|bigger|main)\s+(right|image|second)\b|\bright\s+(wider|larger|bigger)\b|\bimage\s+wider\b|\bnarrow\s+(left|content|sidebar)\b/i', $p );
		$asymmetric  = (bool) preg_match( '/\b(asymmetric|uneven|unequal|sidebar|split\s+60|hero\s+split)\b/i', $p );

		if ( $wider_left || ( $asymmetric && 'right' === $image_side ) ) {
			return preg_match( '/\b(much|very|narrow\s+sidebar|70)\b/i', $p ) ? 'l-2-70-30' : 'l-2-60-40';
		}
		if ( $wider_right || ( $asymmetric && 'left' === $image_side ) ) {
			return preg_match( '/\b(much|very|70)\b/i', $p ) ? 'l-2-30-70' : 'l-2-40-60';
		}

		// Default when size not described: equal columns.
		return 'l-2-equal';
	}

	/**
	 * Infer column count from prompt cues.
	 *
	 * @param string $prompt     Prompt.
	 * @param string $image_side Image side.
	 * @param bool   $cards      Feature cards.
	 * @param bool   $wants_image Image mentioned.
	 * @return int
	 */
	private static function column_count_from_prompt( $prompt, $image_side, $cards, $wants_image ) {
		$p = strtolower( (string) $prompt );
		if ( preg_match( '/\b(six|6)\s*(equal\s*)?(columns?|col)\b|\b6[-\s]?col/i', $p ) ) {
			return 6;
		}
		if ( preg_match( '/\b(four|4)\s*(equal\s*)?(columns?|col)\b|\b4[-\s]?col/i', $p ) ) {
			return 4;
		}
		if ( preg_match( '/\b(three|3)\s*(equal\s*)?(columns?|col|feature)|feature.{0,20}\b(three|3)\b|\b3[-\s]?col/i', $p ) ) {
			return 3;
		}
		if ( preg_match( '/\b(two|2)[-\s]?(column|col)|two\s+columns?|\b2[-\s]?col/i', $p ) ) {
			return 2;
		}
		if ( $cards ) {
			return preg_match( '/\b(two|2)\b/i', $p ) ? 2 : 3;
		}
		if ( in_array( $image_side, array( 'left', 'right' ), true ) ) {
			return 2;
		}
		if ( $wants_image && preg_match( '/\bon the (left|right)\b/i', $p ) ) {
			return 2;
		}
		if ( preg_match( '/\b(buttons?|cta)\b.{0,40}\bon the right\b/i', $p ) ) {
			return 2;
		}
		return 1;
	}

	/**
	 * Split primary widgets into two columns when user asked for two columns without image.
	 *
	 * @param array<int, array<string, mixed>> $primary Primary widgets.
	 * @param bool                             $wants_image Has image.
	 * @return array<int, array<string, mixed>>
	 */
	private static function split_primary_across_two( array $primary, $wants_image ) {
		if ( $wants_image ) {
			return array(
				array( 'blocks' => $primary ),
				array( 'blocks' => array( array( 'kind' => 'image' ) ) ),
			);
		}
		if ( count( $primary ) >= 2 ) {
			$mid = (int) ceil( count( $primary ) / 2 );
			return array(
				array( 'blocks' => array_slice( $primary, 0, $mid ) ),
				array( 'blocks' => array_slice( $primary, $mid ) ),
			);
		}
		return array(
			array( 'blocks' => $primary ? $primary : array( array( 'kind' => 'text' ) ) ),
			array( 'blocks' => array( array( 'kind' => 'text' ) ) ),
		);
	}

	/**
	 * Build allowlisted layout JSON from a plan.
	 *
	 * @param array<string, mixed> $plan Plan.
	 * @return array<string, mixed>
	 */
	public static function build( array $plan ) {
		if ( isset( $plan['mode'] ) && 'info-box-grid' === $plan['mode'] ) {
			return Layout_Service::info_box_grid_fixture( isset( $plan['cols'] ) ? (int) $plan['cols'] : 3 );
		}

		$layout_id = isset( $plan['layoutId'] ) ? (string) $plan['layoutId'] : 'l-1';
		$label     = isset( $plan['label'] ) ? (string) $plan['label'] : 'Section';
		$cols_in   = isset( $plan['columns'] ) && is_array( $plan['columns'] ) ? $plan['columns'] : array();
		$columns   = array();

		foreach ( $cols_in as $col ) {
			$kinds  = isset( $col['blocks'] ) && is_array( $col['blocks'] ) ? $col['blocks'] : array();
			$blocks = array();
			foreach ( $kinds as $spec ) {
				$built = self::block_from_kind( is_array( $spec ) ? $spec : array( 'kind' => 'text' ) );
				if ( $built ) {
					if ( isset( $built[0] ) && is_array( $built[0] ) && isset( $built[0]['type'] ) ) {
						foreach ( $built as $b ) {
							$blocks[] = $b;
						}
					} else {
						$blocks[] = $built;
					}
				}
			}
			if ( empty( $blocks ) ) {
				$blocks[] = self::block_from_kind( array( 'kind' => 'text' ) );
			}
			$columns[] = array( 'blocks' => $blocks );
		}

		if ( empty( $columns ) ) {
			$columns[] = array(
				'blocks' => array( self::block_from_kind( array( 'kind' => 'text' ) ) ),
			);
		}

		return array(
			'layoutId' => $layout_id,
			'label'    => $label,
			'columns'  => $columns,
		);
	}

	/**
	 * Map a kind spec to a layout block (or list of blocks).
	 *
	 * @param array<string, mixed> $spec Kind spec.
	 * @return array<string, mixed>|array<int, array<string, mixed>>
	 */
	private static function block_from_kind( array $spec ) {
		$kind = isset( $spec['kind'] ) ? sanitize_key( (string) $spec['kind'] ) : 'text';
		switch ( $kind ) {
			case 'heading':
			case 'text':
				return array(
					'type'                => 'advanced-text',
					'advancedTextContent' => 'Section title',
					'textHTMLTag'         => 'p',
					'subHeading'          => false,
				);
			case 'buttons':
				return array(
					'type'      => 'advanced-buttons',
					'labelText' => 'Learn more',
				);
			case 'image':
				return array(
					'type'        => 'advanced-image',
					'placeholder' => true,
				);
			case 'separator':
				return array( 'type' => 'separator' );
			case 'icon-list':
				$count = isset( $spec['count'] ) ? max( 2, min( 8, (int) $spec['count'] ) ) : 4;
				$items = array();
				for ( $i = 1; $i <= $count; $i++ ) {
					$items[] = array( 'listText' => 'Benefit ' . $i );
				}
				return array(
					'type'       => 'icon-list',
					'layoutType' => 'style-one',
					'items'      => $items,
				);
			case 'accordion':
				$count = isset( $spec['count'] ) ? max( 2, min( 8, (int) $spec['count'] ) ) : 4;
				$items = array();
				for ( $i = 1; $i <= $count; $i++ ) {
					$items[] = array(
						'title'   => 'Question ' . $i,
						'content' => 'Answer ' . $i,
					);
				}
				return array(
					'type'  => 'accordion',
					'items' => $items,
				);
			case 'tabs':
				$labels = isset( $spec['labels'] ) && is_array( $spec['labels'] ) ? $spec['labels'] : array( 'Overview', 'Details' );
				$panes  = array();
				foreach ( $labels as $label ) {
					$panes[] = array(
						'blocks' => array(
							array(
								'type'                => 'advanced-text',
								'advancedTextContent' => (string) $label,
								'textHTMLTag'         => 'p',
								'subHeading'          => false,
							),
						),
					);
				}
				return array(
					'type'      => 'advanced-tabs',
					'tabLabels' => array_values( $labels ),
					'panes'     => $panes,
				);
			case 'info-box':
				return array(
					'type'        => 'info-box',
					'layoutType'  => 'layout1',
					'title'       => 'Feature',
					'description' => 'Short description.',
					'cta'         => 'Learn more',
				);
			default:
				return array(
					'type'                => 'advanced-text',
					'advancedTextContent' => 'Content',
					'textHTMLTag'         => 'p',
					'subHeading'          => false,
				);
		}
	}

	/**
	 * System prompt for live LLM layout generation.
	 *
	 * @return string
	 */
	public static function llm_system_prompt() {
		$layouts = implode( ', ', \ShapedPlugin\StybleAI\Schema\Allowlist::layout_ids() );
		$types   = implode(
			', ',
			array(
				'advanced-text',
				'advanced-buttons',
				'advanced-image',
				'separator',
				'info-box',
				'icon-list',
				'accordion',
				'advanced-tabs',
			)
		);

		return 'You are Styble AI Layout. Return JSON ONLY for one Styble Container section: '
			. '{"layoutId":"...","label":"...","columns":[{"blocks":[...]}]}. '
			. 'layoutId MUST be one of: ' . $layouts . '. '
			. 'Block type MUST be one of: ' . $types . '. '
			. 'Match the user prompt exactly for column count, placement (left/right/top), and which blocks to use. '
			. 'Never force a default two-column or FAQ layout unless the user asked for it. '
			. 'Rules: '
			. '(1) "image on the right" → 2 columns, content left, advanced-image right. '
			. 'Column widths: use equal layoutId l-2-equal unless the user specifies a ratio (60/40, 70/30, wider left, etc.). '
			. 'Map ratios to l-2-60-40, l-2-40-60, l-2-70-30, l-2-30-70, or l-2-equal. '
			. '(2) "image on the left" → image first column; same width rules. '
			. '(3) FAQ/accordion → type accordion with items:[{title,content}] (2–8 items). '
			. '(4) Tabs → type advanced-tabs with tabLabels and panes:[{blocks:[...]}]. '
			. '(5) Icon list → type icon-list with items:[{listText}]. '
			. '(6) Info boxes / feature cards → one info-box per column (title,description,cta) or nested. '
			. '(7) Buttons → type advanced-buttons with labelText. '
			. '(8) Text → advanced-text with advancedTextContent (and optional subHeading/subHeadingContent). '
			. '(9) Max 6 columns, max 8 blocks per column. Default to equal column widths when the user does not specify sizes. '
			. '(10) All copy MUST be about the user topic — never placeholder “Styble” marketing filler. '
			. '(11) Follow UI/UX: clear hierarchy (heading then interactive block), accessible labels, mobile-friendly single section. '
			. 'No markdown. No commentary.';
	}
}
