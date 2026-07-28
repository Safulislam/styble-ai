<?php
/**
 * Curated Styble-block example prompts — short, cheap, user-friendly.
 *
 * @package ShapedPlugin\StybleAI\Services
 */

namespace ShapedPlugin\StybleAI\Services;

defined( 'ABSPATH' ) || exit;

/**
 * Prompt_Examples class.
 */
class Prompt_Examples {

	/**
	 * Example chips for the Copilot (grouped by intent).
	 * Keep prompts short → lower tokens + clearer mock/live results.
	 *
	 * @return array<int, array<string, string>>
	 */
	public static function all() {
		return array_merge(
			self::content(),
			self::layout(),
			self::style(),
			self::page()
		);
	}

	/**
	 * Text / Advanced Text / Info Box examples.
	 *
	 * @return array<int, array<string, string>>
	 */
	public static function content() {
		return array(
			array(
				'id'     => 'text-plain',
				'intent' => 'content',
				'label'  => 'Text',
				'block'  => 'advanced-text',
				'prompt' => 'One short sentence about FIFA World Cup 2026',
				'tip'    => 'Fills Advanced Text → Text only',
			),
			array(
				'id'     => 'text-word-limit',
				'intent' => 'content',
				'label'  => 'Paragraph · words',
				'block'  => 'advanced-text',
				'prompt' => 'Write a paragraph about Bangladesh independence within fifty words',
				'tip'    => 'Honors word / sentence / paragraph limits',
			),
			array(
				'id'     => 'text-heading',
				'intent' => 'content',
				'label'  => 'Text + sub',
				'block'  => 'advanced-text',
				'prompt' => 'Text and subheading for a yoga studio downtown',
				'tip'    => 'Text field · Subheading on',
			),
			array(
				'id'     => 'text-infobox',
				'intent' => 'content',
				'label'  => 'Info Box',
				'block'  => 'info-box',
				'prompt' => 'Text, subheading, and CTA button for a free trial',
				'tip'    => 'Inserts Info Box (title + text + button)',
			),
			array(
				'id'     => 'text-cta-line',
				'intent' => 'content',
				'label'  => 'Product line',
				'block'  => 'advanced-text',
				'prompt' => 'Eco coffee for busy parents',
				'tip'    => 'Short topic → Text field only',
			),
		);
	}

	/**
	 * Section / Container layout examples (Styble Container + columns).
	 *
	 * @return array<int, array<string, string>>
	 */
	public static function layout() {
		return array(
			array(
				'id'     => 'layout-hero',
				'intent' => 'layout',
				'label'  => 'Hero',
				'block'  => 'container',
				'prompt' => 'Hero: Text about World War II with 3 sentences, Advanced Buttons, image on the right. Background will be blue and text will be white',
				'tip'    => '60/40 · text+buttons left · image right · style in prompt',
			),
			array(
				'id'     => 'layout-buttons-right',
				'intent' => 'layout',
				'label'  => 'Buttons right',
				'block'  => 'container',
				'prompt' => 'Text and Advanced Buttons on the right — about weekend meal kits with 2 sentences',
				'tip'    => 'Only says “on the right” for buttons → split columns',
			),
			array(
				'id'     => 'layout-features',
				'intent' => 'layout',
				'label'  => 'Features',
				'block'  => 'container',
				'prompt' => 'three equal feature columns with text about World War II with 10 sentences in first column and second and third column will be 5 sentence',
				'tip'    => 'Per-column counts: first 10 · second & third 5 · different copy each time',
			),
			array(
				'id'     => 'layout-cta',
				'intent' => 'layout',
				'label'  => 'CTA band',
				'block'  => 'container',
				'prompt' => 'Full-width CTA with heading and Advanced Buttons',
				'tip'    => 'Container l-1 · text + Advanced Buttons',
			),
			array(
				'id'     => 'layout-split',
				'intent' => 'layout',
				'label'  => 'Image left',
				'block'  => 'container',
				'prompt' => 'Two columns: image left, heading and Advanced Buttons right',
				'tip'    => 'Container l-2-40-60 style split',
			),
			array(
				'id'     => 'layout-faq',
				'intent' => 'layout',
				'label'  => 'FAQ',
				'block'  => 'container',
				'prompt' => 'Create a responsive two-column FAQ section. Display 4 benefits about meal kits FAQs in an accordion on the left and a relevant image on the right. Keep the design clean, modern, and mobile-friendly.',
				'tip'    => 'Equal columns · Accordion left · image right (or say 60/40)',
			),
			array(
				'id'     => 'layout-tabs',
				'intent' => 'layout',
				'label'  => 'Tabs',
				'block'  => 'container',
				'prompt' => 'Tabs: Overview, Features, Pricing — about a yoga studio',
				'tip'    => 'Advanced Tabs · labeled panes',
			),
			array(
				'id'     => 'layout-icon-list',
				'intent' => 'layout',
				'label'  => 'Icon list',
				'block'  => 'container',
				'prompt' => 'Icon list of 4 benefits about meal kits with Advanced Buttons',
				'tip'    => 'Heading + Icon List + buttons',
			),
			array(
				'id'     => 'layout-cards',
				'intent' => 'layout',
				'label'  => 'Feature cards',
				'block'  => 'container',
				'prompt' => 'Feature cards: 3 Info Boxes about World War II',
				'tip'    => '3 equal columns · Info Box each',
			),
		);
	}

	/**
	 * Style presets (allowlisted gaps/colors).
	 *
	 * @return array<int, array<string, string>>
	 */
	public static function style() {
		return array(
			array(
				'id'     => 'style-soft',
				'intent' => 'style',
				'label'  => 'Soft',
				'block'  => 'container',
				'prompt' => 'Soft look with light background and subtle border',
				'tip'    => 'Uses Global Settings tokens',
			),
			array(
				'id'     => 'style-bold',
				'intent' => 'style',
				'label'  => 'Bold',
				'block'  => 'container',
				'prompt' => 'Bold look with wider padding and strong border',
				'tip'    => 'Uses Global Settings tokens',
			),
			array(
				'id'     => 'style-minimal',
				'intent' => 'style',
				'label'  => 'Minimal',
				'block'  => 'container',
				'prompt' => 'Minimal tight spacing, no border',
				'tip'    => 'Transparent background',
			),
			array(
				'id'     => 'style-brand',
				'intent' => 'style',
				'label'  => 'Brand',
				'block'  => 'container',
				'prompt' => 'Brand look with primary color and light background',
				'tip'    => 'var(--styble-primary)',
			),
			array(
				'id'     => 'style-bg-border',
				'intent' => 'style',
				'label'  => 'BG + border',
				'block'  => 'container',
				'prompt' => 'Light background, primary border, rounded corners',
				'tip'    => 'Prompt overrides Look',
			),
			array(
				'id'     => 'style-spacing',
				'intent' => 'style',
				'label'  => 'Spacing',
				'block'  => 'container',
				'prompt' => 'Background yellow, text white, padding 40, margin 20, border 2px, rounded',
				'tip'    => 'Padding, margin, border like colors',
			),
		);
	}

	/**
	 * Full page outlines (reuses section layouts).
	 *
	 * @return array<int, array<string, string>>
	 */
	public static function page() {
		return array(
			array(
				'id'     => 'page-landing',
				'intent' => 'page',
				'label'  => 'Landing',
				'block'  => 'page',
				'prompt' => 'Landing: hero, features, social proof, CTA',
				'tip'    => '4 Styble Containers',
			),
			array(
				'id'     => 'page-about',
				'intent' => 'page',
				'label'  => 'About',
				'block'  => 'page',
				'prompt' => 'About: intro, story, team, CTA',
				'tip'    => 'About template',
			),
			array(
				'id'     => 'page-pricing',
				'intent' => 'page',
				'label'  => 'Pricing',
				'block'  => 'page',
				'prompt' => 'Pricing: intro, 3 plans, tips, CTA',
				'tip'    => 'Pricing template',
			),
		);
	}

	/**
	 * Short help lines for the Copilot.
	 *
	 * @return array<string, string>
	 */
	public static function tips() {
		return array(
			'general' => 'Short prompts work best. Name the Styble block pieces you want.',
			'content' => 'Text = main body (advancedTextContent). Subheading = one short line only when you say subheading.',
			'layout'  => 'Describe columns, placement (left/right/top), and blocks (FAQ, Tabs, Icon list, image, buttons). Layout adapts to your prompt — not a fixed template.',
			'style'   => 'Background, text color, padding, margin, and border via prompt. Color also updates Advanced Text / Icon List.',
			'page'    => 'Landing, About, or Pricing — inserts several Containers.',
		);
	}

	/**
	 * Compact design chips (short suffixes = fewer tokens).
	 *
	 * @return array<int, array<string, string>>
	 */
	public static function design_styles() {
		return array(
			array(
				'id'     => 'default',
				'label'  => 'Default',
				'suffix' => '',
			),
			array(
				'id'     => 'soft',
				'label'  => 'Soft',
				'suffix' => ' Style: soft.',
			),
			array(
				'id'     => 'bold',
				'label'  => 'Bold',
				'suffix' => ' Style: bold.',
			),
			array(
				'id'     => 'brand',
				'label'  => 'Brand',
				'suffix' => ' Style: brand primary.',
			),
			array(
				'id'     => 'minimal',
				'label'  => 'Minimal',
				'suffix' => ' Style: minimal.',
			),
		);
	}
}
