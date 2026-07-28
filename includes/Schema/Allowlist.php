<?php
/**
 * Allowlists for AI layout / content output.
 *
 * @package ShapedPlugin\StybleAI\Schema
 */

namespace ShapedPlugin\StybleAI\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Allowlist class.
 */
class Allowlist {

	const MAX_COLUMNS        = 6;
	const MAX_BLOCKS_PER_COL = 8;
	const MAX_NESTED_ITEMS   = 8;
	const MAX_SECTIONS       = 8;
	const MAX_PROMPT_LEN     = 2000;

	/**
	 * Allowed Styble block names (full).
	 *
	 * @return array<int, string>
	 */
	public static function block_names() {
		return array(
			'styble/container',
			'styble/column',
			'styble/advanced-text',
			'styble/advanced-button',
			'styble/advanced-buttons',
			'styble/advanced-image',
			'styble/info-box',
			'styble/icon-list',
			'styble/icon-list-item',
			'styble/separator',
			'styble/accordion',
			'styble/accordion-item',
			'styble/advanced-tabs',
			'styble/advanced-tab-pane',
		);
	}

	/**
	 * Short AI type → block name (v1 leaf types inside columns).
	 *
	 * @return array<string, string>
	 */
	public static function type_map() {
		return array(
			'advanced-text'    => 'styble/advanced-text',
			'advanced-button'  => 'styble/advanced-button',
			'advanced-buttons' => 'styble/advanced-buttons',
			'button'           => 'styble/advanced-buttons',
			'advanced-image'   => 'styble/advanced-image',
			'info-box'         => 'styble/info-box',
			'separator'        => 'styble/separator',
			'icon-list'        => 'styble/icon-list',
			'accordion'        => 'styble/accordion',
			'advanced-tabs'    => 'styble/advanced-tabs',
		);
	}

	/**
	 * Container layout IDs (mirror Styble Pro layouts.js).
	 *
	 * @return array<int, string>
	 */
	public static function layout_ids() {
		return array(
			'l-1',
			'l-2-equal',
			'l-2-60-40',
			'l-2-40-60',
			'l-2-70-30',
			'l-2-30-70',
			'l-3-equal',
			'l-3-50-25-25',
			'l-3-25-25-50',
			'l-3-25-50-25',
			'l-3-60-20-20',
			'l-3-20-20-60',
			'l-3-20-60-20',
			'l-3-40-30-30',
			'l-4-equal',
			'l-4-40-20-20-20',
			'l-4-20-20-20-40',
			'l-5-equal',
			'l-6-equal',
			'l-mr-3x2',
			'l-mr-50-50-100',
			'l-mr-50-50x2',
			'l-mr-70-30x2',
		);
	}

	/**
	 * Content field keys.
	 *
	 * @return array<int, string>
	 */
	public static function content_fields() {
		return array( 'heading', 'subHeading', 'title', 'description', 'cta', 'badge' );
	}

	/**
	 * Safe style attr paths (v1 — conservative).
	 *
	 * @return array<int, string>
	 */
	public static function style_attr_paths() {
		return array_values(
			array_unique(
				array_merge( self::style_block_attrs(), self::style_section_attrs() )
			)
		);
	}

	/**
	 * Block-level style attrs (Advanced Text + shared leaf colors).
	 *
	 * @return array<int, string>
	 */
	public static function style_block_attrs() {
		return array(
			'advancedTextColor',
			'textFillBg',
			'subHeadingBg',
			'advancedTextBg',
			'showBg',
			'textPadding',
			'advancedTextMargin',
			'btnTextColor',
			'btnIconColor',
			'btnBg',
			'btnBorder',
			'btnBorderWidth',
			'btnBorderRadius',
			'btnPadding',
			'btnMargin',
			'listTextColor',
			'listTextColorHover',
			// Styble Pro parent Icon List text color (note: Textcolor casing).
			'iconListTextcolor',
			'iconListTextcolorHover',
			'iconListIconColor',
			'iconListIconColorHover',
			'iconListBg',
			'iconListBorder',
			'iconListBorderWidth',
			'iconListBorderRadius',
			'iconListPadding',
			'imgBorder',
			'imgBorderWidth',
			'imgBorderRadius',
			'imgMargin',
			'itemBg',
			'titleBorder',
			'titleBorderWidth',
			'titleBorderRadius',
			'titlePadding',
			'contentPadding',
			'tabContentBg',
			'tabContentBorder',
			'tabContentBorderWidth',
			'tabContentBorderRadius',
			'tabContentPadding',
			// Info Box reuses section* attr names on the leaf block.
			'sectionBg',
			'sectionBorder',
			'sectionBorderWidth',
			'sectionBorderRadius',
			'sectionPadding',
			'sectionMargin',
			'iconColor',
			'separatorLabelColor',
			'captionColor',
		);
	}

	/**
	 * Section-level style attrs (Container).
	 *
	 * @return array<int, string>
	 */
	public static function style_section_attrs() {
		return array(
			'horizontalGap',
			'verticalGap',
			'sectionBg',
			'sectionBorder',
			'sectionBorderWidth',
			'sectionBorderRadius',
			'sectionPadding',
			'sectionMargin',
		);
	}

	/**
	 * Layout row widths by id (for validation / PHP expand).
	 *
	 * @return array<string, array<int, array<int, float>>>
	 */
	public static function layout_rows() {
		return array(
			'l-1'             => array( array( 100 ) ),
			'l-2-equal'       => array( array( 50, 50 ) ),
			'l-2-60-40'       => array( array( 60, 40 ) ),
			'l-2-40-60'       => array( array( 40, 60 ) ),
			'l-2-70-30'       => array( array( 70, 30 ) ),
			'l-2-30-70'       => array( array( 30, 70 ) ),
			'l-3-equal'       => array( array( 33.33, 33.33, 33.34 ) ),
			'l-3-50-25-25'    => array( array( 50, 25, 25 ) ),
			'l-3-25-25-50'    => array( array( 25, 25, 50 ) ),
			'l-3-25-50-25'    => array( array( 25, 50, 25 ) ),
			'l-3-60-20-20'    => array( array( 60, 20, 20 ) ),
			'l-3-20-20-60'    => array( array( 20, 20, 60 ) ),
			'l-3-20-60-20'    => array( array( 20, 60, 20 ) ),
			'l-3-40-30-30'    => array( array( 40, 30, 30 ) ),
			'l-4-equal'       => array( array( 25, 25, 25, 25 ) ),
			'l-4-40-20-20-20' => array( array( 40, 20, 20, 20 ) ),
			'l-4-20-20-20-40' => array( array( 20, 20, 20, 40 ) ),
			'l-5-equal'       => array( array( 20, 20, 20, 20, 20 ) ),
			'l-6-equal'       => array( array( 16.67, 16.67, 16.66, 16.67, 16.67, 16.66 ) ),
			'l-mr-3x2'        => array( array( 33.33, 33.33, 33.34 ), array( 33.33, 33.33, 33.34 ) ),
			'l-mr-50-50-100'  => array( array( 50, 50 ), array( 100 ) ),
			'l-mr-50-50x2'    => array( array( 50, 50 ), array( 50, 50 ) ),
			'l-mr-70-30x2'    => array( array( 70, 30 ), array( 70, 30 ) ),
		);
	}
}
