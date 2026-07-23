<?php
/**
 * Page generation — multi-section outlines + templates.
 *
 * @package ShapedPlugin\StybleAI\Services
 */

namespace ShapedPlugin\StybleAI\Services;

use ShapedPlugin\StybleAI\Provider\Mock_Provider;
use ShapedPlugin\StybleAI\Provider\Provider_Resolver;
use ShapedPlugin\StybleAI\Sanitize;
use ShapedPlugin\StybleAI\Schema\Allowlist;
use ShapedPlugin\StybleAI\Schema\Validators;
use ShapedPlugin\StybleAI\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Page_Service class.
 */
class Page_Service {

	/**
	 * Template catalog for UI.
	 *
	 * @return array<int, array<string, string>>
	 */
	public static function templates() {
		$pages = Prompt_Examples::page();
		$out   = array();
		foreach ( $pages as $row ) {
			$out[] = array(
				'id'     => str_replace( 'page-', '', $row['id'] ),
				'label'  => $row['label'],
				'prompt' => $row['prompt'],
			);
		}
		return $out;
	}

	/**
	 * Landing page fixture (4 sections).
	 *
	 * @return array<string, mixed>
	 */
	public static function landing_fixture() {
		$hero     = Layout_Service::hero_fixture();
		$features = Layout_Service::features_fixture();
		$cta      = Layout_Service::cta_fixture();

		return array(
			'title'    => 'Product Landing',
			'template' => 'landing',
			'sections' => array(
				array(
					'id'     => 'hero',
					'label'  => 'Hero',
					'layout' => $hero,
					'style'  => array(
						'sectionPatches' => array(
							'verticalGap' => self::gap( 20 ),
						),
					),
				),
				array(
					'id'     => 'features',
					'label'  => 'Features',
					'layout' => $features,
				),
				array(
					'id'     => 'social',
					'label'  => 'Social proof',
					'layout' => array(
						'layoutId' => 'l-1',
						'label'    => 'Social proof',
						'columns'  => array(
							array(
								'blocks' => array(
									array(
										'type'           => 'advanced-text',
										'advancedTextContent' => 'Trusted by growing teams',
										'subHeadingContent' => 'Join thousands of marketers shipping polished pages with Styble.',
										'subHeading'     => true,
										'textHTMLTag'    => 'p',
									),
								),
							),
						),
					),
				),
				array(
					'id'     => 'cta',
					'label'  => 'Closing CTA',
					'layout' => $cta,
				),
			),
		);
	}

	/**
	 * About page fixture.
	 *
	 * @return array<string, mixed>
	 */
	public static function about_fixture() {
		return array(
			'title'    => 'About Us',
			'template' => 'about',
			'sections' => array(
				array(
					'id'     => 'hero',
					'label'  => 'Intro',
					'layout' => array(
						'layoutId' => 'l-2-60-40',
						'columns'  => array(
							array(
								'blocks' => array(
									array(
										'type'           => 'advanced-text',
										'advancedTextContent' => 'We build tools for modern creators',
										'subHeadingContent' => 'Our mission is to make beautiful Gutenberg sites simple.',
										'subHeading'     => true,
										'textHTMLTag'    => 'p',
									),
								),
							),
							array(
								'blocks' => array(
									array(
										'type'        => 'advanced-image',
										'placeholder' => true,
									),
								),
							),
						),
					),
				),
				array(
					'id'     => 'story',
					'label'  => 'Our story',
					'layout' => array(
						'layoutId' => 'l-1',
						'columns'  => array(
							array(
								'blocks' => array(
									array(
										'type'           => 'advanced-text',
										'advancedTextContent' => 'Our story',
										'subHeadingContent' => 'Started as a small studio, Styble grew into a full design system for WordPress blocks—so teams ship faster without sacrificing craft.',
										'subHeading'     => true,
										'textHTMLTag'    => 'p',
									),
								),
							),
						),
					),
				),
				array(
					'id'     => 'team',
					'label'  => 'Team',
					'layout' => array(
						'layoutId' => 'l-3-equal',
						'columns'  => array(
							self::person_col( 'Alex Rivera', 'Product' ),
							self::person_col( 'Jordan Lee', 'Design' ),
							self::person_col( 'Sam Patel', 'Engineering' ),
						),
					),
				),
				array(
					'id'     => 'cta',
					'label'  => 'Closing CTA',
					'layout' => Layout_Service::cta_fixture(),
				),
			),
		);
	}

	/**
	 * Pricing page fixture.
	 *
	 * @return array<string, mixed>
	 */
	public static function pricing_fixture() {
		return array(
			'title'    => 'Pricing',
			'template' => 'pricing',
			'sections' => array(
				array(
					'id'     => 'hero',
					'label'  => 'Plans intro',
					'layout' => array(
						'layoutId' => 'l-1',
						'columns'  => array(
							array(
								'blocks' => array(
									array(
										'type'           => 'advanced-text',
										'advancedTextContent' => 'Simple pricing that scales',
										'subHeadingContent' => 'Start free. Upgrade when your team needs more power.',
										'subHeading'     => true,
										'textHTMLTag'    => 'p',
									),
								),
							),
						),
					),
				),
				array(
					'id'     => 'plans',
					'label'  => 'Plans',
					'layout' => array(
						'layoutId' => 'l-3-equal',
						'columns'  => array(
							self::plan_col( 'Starter', '$0', 'For individuals exploring Styble.' ),
							self::plan_col( 'Pro', '$29', 'For growing teams shipping weekly.' ),
							self::plan_col( 'Agency', '$79', 'For agencies managing many sites.' ),
						),
					),
				),
				array(
					'id'     => 'faq',
					'label'  => 'FAQ tips',
					'layout' => Layout_Service::features_fixture(),
				),
				array(
					'id'     => 'cta',
					'label'  => 'Closing CTA',
					'layout' => Layout_Service::cta_fixture(),
				),
			),
		);
	}

	/**
	 * Person column helper.
	 *
	 * @param string $name Name.
	 * @param string $role Role.
	 * @return array<string, mixed>
	 */
	private static function person_col( $name, $role ) {
		return array(
			'blocks' => array(
				array(
					'type'           => 'advanced-text',
					'advancedTextContent' => $name,
					'textHTMLTag'    => 'p',
				),
				array(
					'type'           => 'advanced-text',
					'advancedTextContent' => $role,
					'textHTMLTag'    => 'p',
				),
			),
		);
	}

	/**
	 * Pricing plan column helper.
	 *
	 * @param string $name  Plan name.
	 * @param string $price Price label.
	 * @param string $desc  Description.
	 * @return array<string, mixed>
	 */
	private static function plan_col( $name, $price, $desc ) {
		return array(
			'blocks' => array(
				array(
					'type'           => 'advanced-text',
					'advancedTextContent' => $name,
					'textHTMLTag'    => 'p',
				),
				array(
					'type'           => 'advanced-text',
					'advancedTextContent' => $price,
					'textHTMLTag'    => 'p',
				),
				array(
					'type'           => 'advanced-text',
					'advancedTextContent' => $desc,
					'textHTMLTag'    => 'p',
				),
				array(
					'type'      => 'advanced-buttons',
					'labelText' => 'Choose ' . $name,
				),
			),
		);
	}

	/**
	 * Gap helper (matches Style_Service shape).
	 *
	 * @param int $px Desktop px.
	 * @return array<string, mixed>
	 */
	private static function gap( $px ) {
		$px = (int) $px;
		return array(
			'device' => array(
				'Desktop' => $px,
				'Tablet'  => $px,
				'Mobile'  => max( 8, (int) round( $px * 0.75 ) ),
			),
			'unit'   => array(
				'Desktop' => 'px',
				'Tablet'  => 'px',
				'Mobile'  => 'px',
			),
		);
	}

	/**
	 * Pick fixture from template id or prompt.
	 *
	 * @param string $template Template id.
	 * @param string $prompt   Prompt.
	 * @return array<string, mixed>
	 */
	public static function fixture_for( $template, $prompt = '' ) {
		$template = sanitize_key( (string) $template );
		if ( 'about' === $template ) {
			return self::about_fixture();
		}
		if ( 'pricing' === $template ) {
			return self::pricing_fixture();
		}
		if ( 'landing' === $template ) {
			return self::landing_fixture();
		}

		$p = strtolower( (string) $prompt );
		if ( preg_match( '/about|team|story|company/i', $p ) ) {
			return self::about_fixture();
		}
		if ( preg_match( '/pric(e|ing)|plan|tier|billing/i', $p ) ) {
			return self::pricing_fixture();
		}
		return self::landing_fixture();
	}

	/**
	 * Generate page JSON.
	 *
	 * @param array<string, mixed> $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function generate( array $request ) {
		$settings = Settings::get();
		$mode     = (string) $settings['mode'];
		$prompt   = Sanitize::truncate( Content_Service::clean_prompt( (string) ( $request['prompt'] ?? '' ) ), Allowlist::MAX_PROMPT_LEN );
		$template = isset( $request['template'] ) ? sanitize_key( (string) $request['template'] ) : '';
		$tone     = isset( $request['tone'] ) ? sanitize_key( (string) $request['tone'] ) : 'professional';
		if ( '' === $prompt ) {
			$prompt = 'SaaS product landing page with hero, features, and CTA';
		}

		$finish = function ( $page ) use ( $prompt, $tone ) {
			$page = Validators::page( $page );
			if ( is_wp_error( $page ) ) {
				return $page;
			}
			$sections = array();
			foreach ( $page['sections'] as $section ) {
				$section_prompt = $prompt;
				if ( ! empty( $section['label'] ) ) {
					$section_prompt = $prompt . ' — ' . $section['label'] . ' section';
				}
				if ( ! empty( $section['layout'] ) && is_array( $section['layout'] ) ) {
					$section['layout'] = Content_Service::enrich_layout_copy( $section['layout'], $section_prompt, $tone );
					$layout            = Validators::layout( $section['layout'] );
					if ( ! is_wp_error( $layout ) ) {
						$section['layout'] = $layout;
					}
				}
				$sections[] = $section;
			}
			$page['sections'] = $sections;
			return $page;
		};

		if ( 'mock' === $mode ) {
			return $finish( self::fixture_for( $template, $prompt ) );
		}

		$provider = Provider_Resolver::resolve();
		if ( is_wp_error( $provider ) ) {
			return $provider;
		}

		if ( $provider instanceof Mock_Provider ) {
			return $finish( self::fixture_for( $template, $prompt ) );
		}

		$system = 'Return JSON only: {title, sections:[{id,label,layout:{layoutId,columns:[{blocks:[{type,advancedTextContent,subHeadingContent,labelText}]}]}}]}. 3–6 sections max. '
			. 'Allowed types: advanced-text, advanced-buttons, advanced-image, separator, info-box. '
			. 'For CTAs use type "advanced-buttons" with labelText. '
			. 'CRITICAL: Every text string must be about the user prompt topic. No Styble placeholder copy.';
		$raw    = $provider->complete(
			array(
				array(
					'role'    => 'system',
					'content' => $system,
				),
				array(
					'role'    => 'user',
					'content' => ( $template ? 'Template: ' . $template . '. ' : '' ) . $prompt,
				),
			),
			array(
				'task'        => 'page',
				'model'       => (string) $settings['model'],
				'max_tokens'  => 1200,
				'temperature' => 0.3,
				'json_mode'   => true,
			)
		);

		if ( is_wp_error( $raw ) ) {
			return $raw;
		}

		$decoded = Sanitize::decode_json_object( $raw );
		if ( is_wp_error( $decoded ) ) {
			return $finish( self::fixture_for( $template, $prompt ) );
		}

		return $finish( $decoded );
	}
}
