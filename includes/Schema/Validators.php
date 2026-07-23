<?php
/**
 * Validate AI JSON against allowlists.
 *
 * @package ShapedPlugin\StybleAI\Schema
 */

namespace ShapedPlugin\StybleAI\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Validators class.
 */
class Validators {

	/**
	 * Validate layout payload; returns cleaned array or WP_Error.
	 *
	 * @param array<string, mixed> $data Raw layout JSON.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function layout( array $data ) {
		$layout_id = isset( $data['layoutId'] ) ? sanitize_key( (string) $data['layoutId'] ) : '';
		if ( ! in_array( $layout_id, Allowlist::layout_ids(), true ) ) {
			$layout_id = 'l-2-equal';
		}

		$columns_in = isset( $data['columns'] ) && is_array( $data['columns'] ) ? $data['columns'] : array();
		$rows       = Allowlist::layout_rows();
		$expected   = isset( $rows[ $layout_id ] ) ? self::flatten( $rows[ $layout_id ] ) : array( 100 );
		$col_count  = min( Allowlist::MAX_COLUMNS, max( 1, count( $expected ) ) );

		// Pad / trim columns to match layout.
		while ( count( $columns_in ) < $col_count ) {
			$columns_in[] = array( 'blocks' => array() );
		}
		$columns_in = array_slice( $columns_in, 0, $col_count );

		$type_map = Allowlist::type_map();
		$out_cols = array();

		foreach ( $columns_in as $col ) {
			$blocks_in = isset( $col['blocks'] ) && is_array( $col['blocks'] ) ? $col['blocks'] : array();
			$blocks_in = array_slice( $blocks_in, 0, Allowlist::MAX_BLOCKS_PER_COL );
			$blocks    = array();

			foreach ( $blocks_in as $block ) {
				if ( ! is_array( $block ) ) {
					continue;
				}
				$type = isset( $block['type'] ) ? sanitize_key( (string) $block['type'] ) : '';
				if ( ! isset( $type_map[ $type ] ) ) {
					continue;
				}
				// Section CTAs always normalize to Advanced Buttons.
				if ( in_array( $type, array( 'advanced-button', 'button' ), true ) ) {
					$type = 'advanced-buttons';
				}
				$clean         = self::clean_block( $type, $block );
				$clean['type'] = $type;
				$blocks[]      = $clean;
			}

			$out_cols[] = array( 'blocks' => $blocks );
		}

		$out = array(
			'layoutId' => $layout_id,
			'columns'  => $out_cols,
		);
		if ( ! empty( $data['label'] ) ) {
			$out['label'] = sanitize_text_field( (string) $data['label'] );
		}
		return $out;
	}

	/**
	 * Validate page outline; returns cleaned array or WP_Error.
	 *
	 * @param array<string, mixed> $data Raw page JSON.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function page( array $data ) {
		$title    = isset( $data['title'] ) ? sanitize_text_field( (string) $data['title'] ) : '';
		$template = isset( $data['template'] ) ? sanitize_key( (string) $data['template'] ) : '';
		$raw      = isset( $data['sections'] ) && is_array( $data['sections'] ) ? $data['sections'] : array();
		$raw      = array_slice( $raw, 0, Allowlist::MAX_SECTIONS );

		$sections = array();
		$seen     = array();
		$i        = 0;

		foreach ( $raw as $section ) {
			if ( ! is_array( $section ) ) {
				continue;
			}
			++$i;
			$id = isset( $section['id'] ) ? sanitize_key( (string) $section['id'] ) : '';
			if ( '' === $id || isset( $seen[ $id ] ) ) {
				$id = 'section-' . $i;
			}
			$seen[ $id ] = true;

			$layout_in = array();
			if ( ! empty( $section['layout'] ) && is_array( $section['layout'] ) ) {
				$layout_in = $section['layout'];
			} elseif ( ! empty( $section['layoutId'] ) ) {
				// Flat section shape fallback.
				$layout_in = $section;
			}

			$layout = self::layout( $layout_in );
			if ( is_wp_error( $layout ) ) {
				continue;
			}

			$item = array(
				'id'     => $id,
				'label'  => isset( $section['label'] ) ? sanitize_text_field( (string) $section['label'] ) : $id,
				'layout' => $layout,
			);

			if ( ! empty( $section['style'] ) && is_array( $section['style'] ) ) {
				$style = \ShapedPlugin\StybleAI\Services\Style_Service::sanitize_style( $section['style'] );
				$item['style'] = array(
					'sectionPatches'   => $style['sectionPatches'],
					'childTextPatches' => $style['childTextPatches'],
					'blockPatches'     => $style['blockPatches'],
				);
			}

			$sections[] = $item;
		}

		if ( empty( $sections ) ) {
			return new \WP_Error(
				'styble_ai_empty_page',
				__( 'Page outline has no valid sections.', 'styble-ai' ),
				array( 'status' => 400 )
			);
		}

		$out = array(
			'title'    => $title ? $title : __( 'AI Page', 'styble-ai' ),
			'sections' => $sections,
		);
		if ( $template ) {
			$out['template'] = $template;
		}
		return $out;
	}

	/**
	 * Flatten layout rows.
	 *
	 * @param array<int, array<int, float>> $rows Rows.
	 * @return array<int, float>
	 */
	private static function flatten( array $rows ) {
		$flat = array();
		foreach ( $rows as $row ) {
			foreach ( $row as $w ) {
				$flat[] = $w;
			}
		}
		return $flat;
	}

	/**
	 * Clean one block attrs by type.
	 *
	 * @param string               $type  Short type.
	 * @param array<string, mixed> $block Raw block.
	 * @return array<string, mixed>
	 */
	private static function clean_block( $type, array $block ) {
		$out = array();
		switch ( $type ) {
			case 'advanced-text':
				$text = null;
				if ( isset( $block['advancedTextContent'] ) ) {
					$text = (string) $block['advancedTextContent'];
				} elseif ( isset( $block['headingContent'] ) ) {
					// Legacy key from older Styble AI / model output.
					$text = (string) $block['headingContent'];
				}
				if ( null !== $text ) {
					$out['advancedTextContent'] = wp_kses_post( $text );
				}
				if ( isset( $block['subHeadingContent'] ) ) {
					$out['subHeadingContent'] = wp_kses_post( (string) $block['subHeadingContent'] );
				}
				if ( isset( $block['subHeading'] ) ) {
					$out['subHeading'] = (bool) $block['subHeading'];
				}
				if ( ! empty( $out['subHeading'] ) ) {
					$pos = isset( $block['subHeadingPosition'] ) ? sanitize_key( (string) $block['subHeadingPosition'] ) : 'top';
					$out['subHeadingPosition'] = in_array( $pos, array( 'top', 'bottom' ), true ) ? $pos : 'top';
					$sub_tag = 'h4';
					if ( isset( $block['subHeadingHTMLTag'] ) ) {
						$candidate_sub = sanitize_key( (string) $block['subHeadingHTMLTag'] );
						if ( in_array( $candidate_sub, array( 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ) {
							$sub_tag = $candidate_sub;
						}
					}
					$out['subHeadingHTMLTag'] = $sub_tag;
				}
				$tag = 'p';
				if ( isset( $block['textHTMLTag'] ) ) {
					$candidate = sanitize_key( (string) $block['textHTMLTag'] );
					if ( in_array( $candidate, array( 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ) {
						$tag = $candidate;
					}
				}
				$out['textHTMLTag'] = $tag;
				break;
			case 'advanced-button':
			case 'advanced-buttons':
			case 'button':
				if ( isset( $block['labelText'] ) ) {
					$out['labelText'] = sanitize_text_field( (string) $block['labelText'] );
				}
				break;
			case 'advanced-image':
				$out['placeholder'] = ! empty( $block['placeholder'] );
				break;
			case 'separator':
				break;
			case 'info-box':
				if ( isset( $block['layoutType'] ) ) {
					$lt = sanitize_key( (string) $block['layoutType'] );
					if ( in_array( $lt, array( 'layout1', 'layout2', 'layout3', 'layout4' ), true ) ) {
						$out['layoutType'] = $lt;
					}
				}
				break;
			default:
				break;
		}
		return $out;
	}
}
