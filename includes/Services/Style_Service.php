<?php

/**
 * Style generation — Global Settings tokens + section bg/color/border.
 *
 * @package ShapedPlugin\StybleAI\Services
 */

namespace ShapedPlugin\StybleAI\Services;

use ShapedPlugin\StybleAI\Provider\Mock_Provider;
use ShapedPlugin\StybleAI\Provider\Provider_Resolver;
use ShapedPlugin\StybleAI\Sanitize;
use ShapedPlugin\StybleAI\Schema\Allowlist;
use ShapedPlugin\StybleAI\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Style_Service class.
 */
class Style_Service {


	/**
	 * Named style presets — section look via Styble Global CSS vars.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function presets() {
		$text    = 'var(--styble-text-color)';
		$heading = 'var(--styble-heading-color)';
		$primary = 'var(--styble-primary)';
		$light   = 'var(--styble-light-neutral)';
		$white   = 'var(--styble-white)';
		$border  = 'var(--styble-border-color)';
		$dark    = 'var(--styble-dark-neutral)';

		return array(
			'default' => array(
				'id'               => 'default',
				'label'            => 'Default',
				'target'           => 'section',
				'blockPatches'     => array(
					'advancedTextColor' => $text,
				),
				'sectionPatches'   => array(
					'horizontalGap'       => self::gap( 16 ),
					'verticalGap'         => self::gap( 16 ),
					'sectionBg'           => self::transparent_bg(),
					'sectionBorder'       => self::border( 'none', $border ),
					'sectionBorderWidth'  => self::spacing_box( 0 ),
					'sectionBorderRadius' => self::spacing_box( 0 ),
					'sectionPadding'      => self::padding( 0 ),
				),
				'childTextPatches' => array(
					'advancedTextColor' => $text,
				),
				'globalPreset'     => null,
			),
			'soft'    => array(
				'id'               => 'soft',
				'label'            => 'Soft',
				'target'           => 'section',
				'blockPatches'     => array(
					'advancedTextColor' => $text,
				),
				'sectionPatches'   => array(
					'horizontalGap'       => self::gap( 20 ),
					'verticalGap'         => self::gap( 16 ),
					'sectionBg'           => self::solid_bg( $light ),
					'sectionBorder'       => self::border( 'solid', $border ),
					'sectionBorderWidth'  => self::spacing_box( 1 ),
					'sectionBorderRadius' => self::spacing_box( 12 ),
					'sectionPadding'      => self::padding( 28, 32 ),
				),
				'childTextPatches' => array(
					'advancedTextColor' => $text,
				),
				'globalPreset'     => null,
			),
			'bold'    => array(
				'id'               => 'bold',
				'label'            => 'Bold',
				'target'           => 'section',
				'blockPatches'     => array(
					'advancedTextColor' => $heading,
				),
				'sectionPatches'   => array(
					'horizontalGap'       => self::gap( 28 ),
					'verticalGap'         => self::gap( 24 ),
					'sectionBg'           => self::solid_bg( $white ),
					'sectionBorder'       => self::border( 'solid', $dark ),
					'sectionBorderWidth'  => self::spacing_box( 2 ),
					'sectionBorderRadius' => self::spacing_box( 8 ),
					'sectionPadding'      => self::padding( 40, 40 ),
				),
				'childTextPatches' => array(
					'advancedTextColor' => $heading,
				),
				'globalPreset'     => null,
			),
			'brand'   => array(
				'id'               => 'brand',
				'label'            => 'Brand',
				'target'           => 'section',
				'blockPatches'     => array(
					'advancedTextColor' => $primary,
				),
				'sectionPatches'   => array(
					'horizontalGap'       => self::gap( 24 ),
					'verticalGap'         => self::gap( 20 ),
					'sectionBg'           => self::solid_bg( $light ),
					'sectionBorder'       => self::border( 'solid', $primary ),
					'sectionBorderWidth'  => self::spacing_box( 1 ),
					'sectionBorderRadius' => self::spacing_box( 12 ),
					'sectionPadding'      => self::padding( 32, 36 ),
				),
				'childTextPatches' => array(
					'advancedTextColor' => $primary,
				),
				'globalPreset'     => null,
			),
			'minimal' => array(
				'id'               => 'minimal',
				'label'            => 'Minimal',
				'target'           => 'section',
				'blockPatches'     => array(
					'advancedTextColor' => $text,
				),
				'sectionPatches'   => array(
					'horizontalGap'       => self::gap( 12 ),
					'verticalGap'         => self::gap( 12 ),
					'sectionBg'           => self::transparent_bg(),
					'sectionBorder'       => self::border( 'none', $border ),
					'sectionBorderWidth'  => self::spacing_box( 0 ),
					'sectionBorderRadius' => self::spacing_box( 0 ),
					'sectionPadding'      => self::padding( 8, 0 ),
				),
				'childTextPatches' => array(
					'advancedTextColor' => $text,
				),
				'globalPreset'     => null,
			),
		);
	}

	/**
	 * Solid background attr (Container / Advanced Text Section Preferences sectionBg).
	 *
	 * @param string $color Hex or CSS var.
	 * @return array<string, mixed>
	 */
	public static function solid_bg( $color ) {
		$color = self::sanitize_color( (string) $color );
		if ( '' === $color ) {
			$color = 'var(--styble-light-neutral)';
		}
		return array(
			'color' => array(
				'style'       => 'bgColor',
				'transparent' => '',
				'solidColor'  => $color,
				'gradient'    => 'linear-gradient(135deg,rgba(179,50,95,0.44) 0%,rgba(227,86,43,0.45) 100%)',
			),
			'hover' => array(
				'style'       => 'bgColor',
				'transparent' => '',
				'solidColor'  => '',
				'gradient'    => 'linear-gradient(135deg,rgba(179,50,95,0.44) 0%,rgba(227,86,43,0.45) 100%)',
			),
		);
	}

	/**
	 * Transparent background.
	 *
	 * @return array<string, mixed>
	 */
	public static function transparent_bg() {
		return array(
			'color' => array(
				'style'       => 'transparent',
				'transparent' => '',
				'solidColor'  => '',
				'gradient'    => 'linear-gradient(135deg,rgba(179,50,95,0.44) 0%,rgba(227,86,43,0.45) 100%)',
			),
			'hover' => array(
				'style'       => 'bgColor',
				'transparent' => '',
				'solidColor'  => '',
				'gradient'    => 'linear-gradient(135deg,rgba(179,50,95,0.44) 0%,rgba(227,86,43,0.45) 100%)',
			),
		);
	}

	/**
	 * Border attr.
	 *
	 * @param string $style none|solid|dashed|dotted.
	 * @param string $color Color.
	 * @return array<string, string>
	 */
	public static function border( $style, $color ) {
		$style = in_array( $style, array( 'none', 'solid', 'dashed', 'dotted', 'double' ), true ) ? $style : 'none';
		$color = self::sanitize_color( (string) $color );
		if ( '' === $color ) {
			$color = 'var(--styble-border-color)';
		}
		return array(
			'style' => $style,
			'color' => $color,
		);
	}

	/**
	 * Non-responsive spacing box (border width / radius).
	 *
	 * @param int|float $px Value.
	 * @return array<string, mixed>
	 */
	public static function spacing_box( $px ) {
		$px = max( 0, min( 80, (float) $px ) );
		return array(
			'value'     => array(
				'top'    => $px,
				'right'  => $px,
				'bottom' => $px,
				'left'   => $px,
			),
			'unit'      => 'px',
			'allChange' => true,
		);
	}

	/**
	 * Responsive section padding.
	 *
	 * @param int $y Vertical.
	 * @param int $x Horizontal (defaults to $y).
	 * @return array<string, mixed>
	 */
	public static function padding( $y, $x = null ) {
		$y   = max( 0, min( 120, (int) $y ) );
		$x   = null === $x ? $y : max( 0, min( 120, (int) $x ) );
		$ty  = max( 0, (int) round( $y * 0.75 ) );
		$tx  = max( 0, (int) round( $x * 0.75 ) );
		$my  = max( 0, (int) round( $y * 0.5 ) );
		$mx  = max( 0, (int) round( $x * 0.5 ) );
		$box = static function ( $vv, $hh ) {
			return array(
				'top'    => $vv,
				'right'  => $hh,
				'bottom' => $vv,
				'left'   => $hh,
			);
		};
		return array(
			'device'    => array(
				'Desktop' => $box( $y, $x ),
				'Tablet'  => $box( $ty, $tx ),
				'Mobile'  => $box( $my, $mx ),
			),
			'unit'      => array(
				'Desktop' => 'px',
				'Tablet'  => 'px',
				'Mobile'  => 'px',
			),
			'allChange' => true,
		);
	}

	/**
	 * Responsive gap helper.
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
	 * Pick preset from prompt / look id.
	 *
	 * @param string $prompt Prompt.
	 * @return array<string, mixed>
	 */
	public static function preset_for_prompt( $prompt ) {
		$presets = self::presets();
		$p       = strtolower( (string) $prompt );
		if ( preg_match( '/\bdefault\b|reset\b|clear\s+style/i', $p ) ) {
			return $presets['default'];
		}
		if ( preg_match( '/bold|strong|dark|high.?contrast/i', $p ) ) {
			return $presets['bold'];
		}
		if ( preg_match( '/brand|primary|accent/i', $p ) ) {
			return $presets['brand'];
		}
		if ( preg_match( '/minimal|clean|simple|tight|modern|mobile[-\s]?friendly/i', $p ) ) {
			return $presets['minimal'];
		}
		if ( preg_match( '/soft|gentle|muted|calm|responsive/i', $p ) ) {
			return $presets['soft'];
		}
		return $presets['soft'];
	}

	/**
	 * Whether the prompt asks for background / text color / border changes.
	 *
	 * @param string $prompt Prompt.
	 * @return bool
	 */
	public static function prompt_has_style_hints( $prompt ) {
		$p = strtolower( (string) $prompt );
		if ( preg_match( '/\bStyle:\s*(soft|bold|brand|minimal|default)\b/i', (string) $prompt ) ) {
			return true;
		}
		if ( preg_match( '/\b(clean|modern|mobile[-\s]?friendly|responsive)\b/i', $p ) ) {
			return true;
		}
		if ( preg_match( '/\b(background|bg|border|rounded|padding|margin|spacing)\b/i', $p ) ) {
			return true;
		}
		if ( preg_match( '/\b(text|heading)\s+(will\s+be|should\s+be|color|to|:|=)/i', $p ) ) {
			return true;
		}
		if ( preg_match( '/\b(blue|red|green|white|black|navy|gray|grey|orange|purple|pink|yellow|teal)\s+(background|bg|text|color|border)\b/i', $p ) ) {
			return true;
		}
		if ( preg_match( '/(?:background|bg|text|heading|border|padding|margin).{0,24}(#[a-f0-9]{3,8}|blue|red|green|white|black|navy|\d{1,3}\s*px)/i', $p ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Build a sanitized style payload from a layout/content prompt (Look + overrides).
	 *
	 * @param string $prompt Prompt.
	 * @return array<string, mixed>|null
	 */
	public static function style_for_prompt( $prompt ) {
		$prompt = (string) $prompt;
		if ( ! self::prompt_has_style_hints( $prompt ) ) {
			return null;
		}

		$base = self::presets()['default'];
		if ( preg_match( '/\bStyle:\s*(soft|bold|brand|minimal|default)\b/i', $prompt, $m ) ) {
			$id      = strtolower( $m[1] );
			$presets = self::presets();
			if ( isset( $presets[ $id ] ) ) {
				$base = $presets[ $id ];
			}
		} elseif ( preg_match( '/\b(soft|bold|brand|minimal|clean|modern)\b/i', $prompt ) ) {
			$base = self::preset_for_prompt( $prompt );
		}

		return self::sanitize_style( self::apply_prompt_overrides( $base, $prompt ) );
	}

	/**
	 * Map a color name to hex / CSS var.
	 *
	 * @param string $name Name.
	 * @return string Empty if unknown.
	 */
	public static function named_color( $name ) {
		$name = strtolower( trim( (string) $name ) );
		$map  = array(
			'blue'    => '#2563EB',
			'sky'     => '#0EA5E9',
			'navy'    => '#1E3A8A',
			'red'     => '#DC2626',
			'green'   => '#16A34A',
			'teal'    => '#0D9488',
			'orange'  => 'var(--styble-secondary)',
			'purple'  => '#7C3AED',
			'pink'    => '#DB2777',
			'yellow'  => '#EAB308',
			'black'   => '#0F172A',
			'white'   => '#FFFFFF',
			'gray'    => '#64748B',
			'grey'    => '#64748B',
			'primary' => 'var(--styble-primary)',
			'brand'   => 'var(--styble-primary)',
			'accent'  => 'var(--styble-accent)',
		);
		return isset( $map[ $name ] ) ? $map[ $name ] : '';
	}

	/**
	 * Resolve a color token from prompt capture (hex, var, or name).
	 *
	 * @param string $raw Raw capture.
	 * @return string
	 */
	public static function resolve_color_token( $raw ) {
		$raw = trim( (string) $raw );
		$san = self::sanitize_color( $raw );
		if ( '' !== $san ) {
			return $san;
		}
		return self::named_color( $raw );
	}

	/**
	 * Overlay prompt-driven bg / color / border on a base style.
	 *
	 * @param array<string, mixed> $style  Base style.
	 * @param string               $prompt Prompt.
	 * @return array<string, mixed>
	 */
	public static function apply_prompt_overrides( array $style, $prompt ) {
		$prompt = (string) $prompt;
		if ( '' === trim( $prompt ) ) {
			return $style;
		}
		$p = strtolower( $prompt );

		if ( ! isset( $style['sectionPatches'] ) || ! is_array( $style['sectionPatches'] ) ) {
			$style['sectionPatches'] = array();
		}
		if ( ! isset( $style['childTextPatches'] ) || ! is_array( $style['childTextPatches'] ) ) {
			$style['childTextPatches'] = array();
		}
		if ( ! isset( $style['blockPatches'] ) || ! is_array( $style['blockPatches'] ) ) {
			$style['blockPatches'] = array();
		}

		$color_token = '(#[a-f0-9]{3,8}|rgba?\([^)]+\)|var\(--styble-[a-z0-9-]+\)|blue|sky|navy|red|green|teal|orange|purple|pink|yellow|black|white|gray|grey|primary|brand|accent)';

		// Background: "background will be blue", "bg #2563EB", "blue background".
		// Leaf-prefixed phrases ("text background blue") are handled by box targets — skip those matches only.
		$bg             = null;
		$leaf_bg_prefix = '(?:(?:advanced\s*)?text|heading|(?:icon\s*)?list|(?:advanced\s*)?(?:buttons?|btn|cta)|(?:advanced\s*)?image|img|photo|accordion|faq|tabs?|info\s*box|infobox)';
		$bg_patterns    = array(
			'/(?:background|bg)(?:\s+color)?\s*(?:will\s+be|should\s+be|to|:|=|be)?\s*' . $color_token . '/i',
			'/\b' . $color_token . '\s+(?:background|bg)\b/i',
		);
		foreach ( $bg_patterns as $bg_re ) {
			if ( ! preg_match_all( $bg_re, $prompt, $all, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
				continue;
			}
			foreach ( $all as $hit ) {
				$full   = $hit[0][0];
				$pos    = (int) $hit[0][1];
				$before = substr( $prompt, max( 0, $pos - 48 ), min( 48, $pos ) );
				if ( preg_match( '/\b' . $leaf_bg_prefix . '\s*$/i', $before ) ) {
					continue;
				}
				// "blue background" where color is first — still skip if "text blue background".
				if ( preg_match( '/\b' . $leaf_bg_prefix . '\s+' . preg_quote( $full, '/' ) . '/i', $prompt ) ) {
					continue;
				}
				$bg = self::resolve_color_token( $hit[1][0] );
				break 2;
			}
		}
		if ( ! $bg && preg_match( '/\b(no|transparent|clear)\s+(?:background|bg)\b/i', $p ) ) {
			if ( ! preg_match( '/\b' . $leaf_bg_prefix . '\s+(?:no|transparent|clear)\s+(?:background|bg)\b/i', $p ) ) {
				$style['sectionPatches']['sectionBg'] = self::transparent_bg();
			}
		} elseif ( ! $bg && preg_match( '/\b(light|soft|muted|neutral)\s+(?:background|bg)\b/i', $p ) ) {
			if ( ! preg_match( '/\b' . $leaf_bg_prefix . '\s+(?:light|soft|muted|neutral)\s+(?:background|bg)\b/i', $p ) ) {
				$bg = 'var(--styble-light-neutral)';
			}
		} elseif ( ! $bg && preg_match( '/\b(dark|charcoal)\s+(?:background|bg)\b/i', $p ) ) {
			if ( ! preg_match( '/\b' . $leaf_bg_prefix . '\s+(?:dark|charcoal)\s+(?:background|bg)\b/i', $p ) ) {
				$bg = 'var(--styble-dark-neutral)';
			}
		}
		if ( $bg ) {
			$style['sectionPatches']['sectionBg'] = self::solid_bg( $bg );
			$style['intent']                      = isset( $style['intent'] ) && is_array( $style['intent'] ) ? $style['intent'] : array();
			$style['intent']['background']        = $bg;
		}

		// Text color: "text will be white", "white text", "text color #fff".
		$text_color = null;
		if ( preg_match( '/(?:text|heading)(?:\s+color)?\s*(?:will\s+be|should\s+be|to|:|=|be|color)?\s*' . $color_token . '/i', $prompt, $m ) ) {
			$text_color = self::resolve_color_token( $m[1] );
		} elseif ( preg_match( '/\b' . $color_token . '\s+(?:text|color)\b/i', $prompt, $m ) ) {
			$text_color = self::resolve_color_token( $m[1] );
		} elseif ( preg_match( '/\b(primary|brand)\s+(?:text|color)\b/i', $p ) ) {
			$text_color = 'var(--styble-primary)';
		} elseif ( preg_match( '/\b(dark|heading)\s+(?:text|color)\b/i', $p ) ) {
			$text_color = 'var(--styble-heading-color)';
		} elseif ( preg_match( '/\b(muted|soft)\s+(?:text|color)\b/i', $p ) ) {
			$text_color = 'var(--styble-text-color)';
		}
		if ( $text_color ) {
			$style['blockPatches']['advancedTextColor']     = $text_color;
			$style['childTextPatches']['advancedTextColor'] = $text_color;
			$style['intent']                                = isset( $style['intent'] ) && is_array( $style['intent'] ) ? $style['intent'] : array();
			$style['intent']['color']                       = $text_color;
		}

		// Explicit Icon List text / icon color: "list text will be white", "icon list color #fff".
		if ( preg_match( '/\b(?:icon\s*)?list(?:\s+text)?(?:\s+color)?\s*(?:will\s+be|should\s+be|to|:|=|be|color)?\s*' . $color_token . '/i', $prompt, $m ) ) {
			$style['intent']              = isset( $style['intent'] ) && is_array( $style['intent'] ) ? $style['intent'] : array();
			$style['intent']['listColor'] = self::resolve_color_token( $m[1] );
		} elseif ( preg_match( '/\b' . $color_token . '\s+(?:icon\s*)?list(?:\s+text)?(?:\s+color)?\b/i', $prompt, $m ) ) {
			$style['intent']              = isset( $style['intent'] ) && is_array( $style['intent'] ) ? $style['intent'] : array();
			$style['intent']['listColor'] = self::resolve_color_token( $m[1] );
		}

		// Explicit button / CTA color only (never from generic background).
		if ( preg_match( '/\b(?:button|btn|cta)(?:\s+text)?(?:\s+color)?\s*(?:will\s+be|should\s+be|to|:|=|be)?\s*' . $color_token . '/i', $prompt, $m ) ) {
			$style['intent']                = isset( $style['intent'] ) && is_array( $style['intent'] ) ? $style['intent'] : array();
			$style['intent']['buttonColor'] = self::resolve_color_token( $m[1] );
		}
		if ( preg_match( '/\b(?:button|btn|cta)\s+(?:background|bg)(?:\s+color)?\s*(?:will\s+be|should\s+be|to|:|=|be)?\s*' . $color_token . '/i', $prompt, $m ) ) {
			$style['intent']                     = isset( $style['intent'] ) && is_array( $style['intent'] ) ? $style['intent'] : array();
			$style['intent']['buttonBackground'] = self::resolve_color_token( $m[1] );
		}

		// Box chrome (padding / margin / border / radius / bg) — prompt-targeted per block.
		// Bare "padding 40" / "border 2px" / "rounded" → Container only.
		$style = self::apply_box_intents_from_prompt( $style, $prompt, $color_token );

		return self::attach_block_type_patches( $style );
	}

	/**
	 * Style targets: container (default) + named leaf blocks.
	 * Bare padding/border/radius/bg apply to container; "list padding 20" only to that block.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function box_targets() {
		return array(
			'container' => array(
				'prefix'         => '(?:container|section|wrapper)',
				'block'          => null,
				'is_default'     => true,
				'padding_attr'   => 'sectionPadding',
				'margin_attr'    => 'sectionMargin',
				'border_attr'    => 'sectionBorder',
				'border_w_attr'  => 'sectionBorderWidth',
				'radius_attr'    => 'sectionBorderRadius',
				'bg_attr'        => 'sectionBg',
				'padding_shape'  => 'responsive',
				'margin_shape'   => 'responsive',
				'border_w_shape' => 'box',
				'radius_shape'   => 'box',
				'bg_shape'       => 'section',
			),
			// Advanced Text chrome → Section Preferences (shared section* attrs + CommonDynamicCss).
			'text'      => array(
				'prefix'         => '(?:advanced\s*)?text|heading',
				'block'          => 'styble/advanced-text',
				'padding_attr'   => 'sectionPadding',
				'margin_attr'    => 'sectionMargin',
				'border_attr'    => 'sectionBorder',
				'border_w_attr'  => 'sectionBorderWidth',
				'radius_attr'    => 'sectionBorderRadius',
				'bg_attr'        => 'sectionBg',
				'padding_shape'  => 'responsive',
				'margin_shape'   => 'responsive',
				'border_w_shape' => 'box',
				'radius_shape'   => 'box',
				'bg_shape'       => 'section',
			),
			'list'      => array(
				'prefix'         => '(?:icon\s*)?list',
				'block'          => 'styble/icon-list',
				'padding_attr'   => 'iconListPadding',
				'border_attr'    => 'iconListBorder',
				'border_w_attr'  => 'iconListBorderWidth',
				'radius_attr'    => 'iconListBorderRadius',
				'bg_attr'        => 'iconListBg',
				'padding_shape'  => 'box',
				'border_w_shape' => 'box',
				'radius_shape'   => 'box',
				'bg_shape'       => 'simple',
			),
			'button'    => array(
				'prefix'         => '(?:advanced\s*)?(?:buttons?|btn|cta)',
				'block'          => 'styble/advanced-button',
				'padding_attr'   => 'btnPadding',
				'margin_attr'    => 'btnMargin',
				'border_attr'    => 'btnBorder',
				'border_w_attr'  => 'btnBorderWidth',
				'radius_attr'    => 'btnBorderRadius',
				'bg_attr'        => 'btnBg',
				'padding_shape'  => 'responsive',
				'margin_shape'   => 'responsive',
				'border_w_shape' => 'box',
				'radius_shape'   => 'box',
				'bg_shape'       => 'simple',
			),
			'image'     => array(
				'prefix'         => '(?:advanced\s*)?image|img|photo',
				'block'          => 'styble/advanced-image',
				'margin_attr'    => 'imgMargin',
				'border_attr'    => 'imgBorder',
				'border_w_attr'  => 'imgBorderWidth',
				'radius_attr'    => 'imgBorderRadius',
				'margin_shape'   => 'responsive',
				'border_w_shape' => 'box',
				'radius_shape'   => 'box',
			),
			'accordion' => array(
				'prefix'         => 'accordion|faq',
				'block'          => 'styble/accordion',
				'padding_attr'   => 'titlePadding',
				'border_attr'    => 'titleBorder',
				'border_w_attr'  => 'titleBorderWidth',
				'radius_attr'    => 'titleBorderRadius',
				'bg_attr'        => 'itemBg',
				'padding_shape'  => 'responsive',
				'border_w_shape' => 'box',
				'radius_shape'   => 'box',
				'bg_shape'       => 'simple',
			),
			'tabs'      => array(
				'prefix'         => 'tabs?',
				'block'          => 'styble/advanced-tabs',
				'padding_attr'   => 'tabContentPadding',
				'border_attr'    => 'tabContentBorder',
				'border_w_attr'  => 'tabContentBorderWidth',
				'radius_attr'    => 'tabContentBorderRadius',
				'bg_attr'        => 'tabContentBg',
				'padding_shape'  => 'responsive',
				'border_w_shape' => 'box',
				'radius_shape'   => 'box',
				'bg_shape'       => 'simple',
			),
			'infobox'   => array(
				'prefix'         => 'info\s*box|infobox|feature\s*box',
				'block'          => 'styble/info-box',
				'padding_attr'   => 'sectionPadding',
				'margin_attr'    => 'sectionMargin',
				'border_attr'    => 'sectionBorder',
				'border_w_attr'  => 'sectionBorderWidth',
				'radius_attr'    => 'sectionBorderRadius',
				'bg_attr'        => 'sectionBg',
				'padding_shape'  => 'responsive',
				'margin_shape'   => 'responsive',
				'border_w_shape' => 'box',
				'radius_shape'   => 'box',
				'bg_shape'       => 'section',
			),
		);
	}

	/**
	 * Parse prompt box intents per target (container default; named blocks only when prefixed).
	 *
	 * @param array<string, mixed> $style       Style.
	 * @param string               $prompt      Prompt.
	 * @param string               $color_token Color regex.
	 * @return array<string, mixed>
	 */
	private static function apply_box_intents_from_prompt( array $style, $prompt, $color_token ) {
		$p      = strtolower( (string) $prompt );
		$intent = isset( $style['intent'] ) && is_array( $style['intent'] ) ? $style['intent'] : array();
		$box    = isset( $intent['box'] ) && is_array( $intent['box'] ) ? $intent['box'] : array();

		foreach ( self::box_targets() as $id => $def ) {
			if ( ! empty( $def['is_default'] ) ) {
				continue;
			}
			$prefix = $def['prefix'];
			$entry  = isset( $box[ $id ] ) && is_array( $box[ $id ] ) ? $box[ $id ] : array();

			$pad = self::parse_targeted_spacing_intent( $prompt, 'padding', $id );
			if ( null !== $pad && ! empty( $def['padding_attr'] ) ) {
				$entry['padding'] = $pad;
			}
			$mar = self::parse_targeted_spacing_intent( $prompt, 'margin', $id );
			if ( null !== $mar && ! empty( $def['margin_attr'] ) ) {
				$entry['margin'] = $mar;
			}

			if ( preg_match( '/\b(?:' . $prefix . ')\s+no\s+border\b/i', $p ) ) {
				$entry['border'] = 'none';
			} elseif ( preg_match( '/\b(?:' . $prefix . ')\s+border\s*(?:width)?\s*(?:will\s+be|to|:|=|be)?\s*(\d{1,2})(?:\s*px)?\b/i', $prompt, $m ) ) {
				$entry['borderWidth'] = max( 1, min( 20, (int) $m[1] ) );
			} elseif ( preg_match( '/\b(?:' . $prefix . ')\s+border\s*(?:color)?\s*(?:will\s+be|to|:|=|be)?\s*' . $color_token . '/i', $prompt, $m ) ) {
				$entry['border'] = self::resolve_color_token( $m[1] );
			} elseif ( preg_match( '/\b(?:' . $prefix . ')\s+(?:with\s+)?border\b/i', $p ) && ! preg_match( '/\b(?:' . $prefix . ')\s+border\s*radius\b/i', $p ) ) {
				$entry['borderWidth'] = 1;
			}

			if ( preg_match( '/\b(?:' . $prefix . ')\s+border\s*radius\s*(?:to|:|=)?\s*(\d{1,2})/i', $prompt, $m ) ) {
				$entry['borderRadius'] = max( 0, min( 80, (int) $m[1] ) );
			} elseif ( preg_match( '/\b(?:' . $prefix . ')\s+(?:rounded|soft\s+corners)\b/i', $p ) ) {
				$entry['borderRadius'] = 12;
			}

			// Targeted background (not Container section). Skip button — handled via buttonBackground.
			if ( 'button' !== $id && ! empty( $def['bg_attr'] ) ) {
				if ( preg_match( '/\b(?:' . $prefix . ')\s+(?:background|bg)(?:\s+color)?\s*(?:will\s+be|should\s+be|to|:|=|be)?\s*' . $color_token . '/i', $prompt, $m ) ) {
					$entry['background'] = self::resolve_color_token( $m[1] );
					// Default padding so Advanced Text Section Preferences fill is visible.
					if ( 'text' === $id && empty( $entry['padding'] ) ) {
						$entry['padding'] = array(
							'y' => 12,
							'x' => 16,
						);
					}
				}
			}

			if ( $entry ) {
				$box[ $id ] = $entry;
			}
		}

		// Container / bare defaults.
		$c_entry = isset( $box['container'] ) && is_array( $box['container'] ) ? $box['container'] : array();

		$container_pad = self::parse_targeted_spacing_intent( $prompt, 'padding', 'container' );
		$pad           = self::parse_spacing_intent( $prompt, 'padding' );
		$leaf_has_pad  = false;
		foreach ( $box as $bid => $bentry ) {
			if ( 'container' !== $bid && ! empty( $bentry['padding'] ) ) {
				$leaf_has_pad = true;
				break;
			}
		}
		if ( null !== $container_pad ) {
			$c_entry['padding'] = $container_pad;
		} elseif ( null !== $pad && ! $leaf_has_pad ) {
			$c_entry['padding'] = $pad;
		}

		$container_mar = self::parse_targeted_spacing_intent( $prompt, 'margin', 'container' );
		$mar           = self::parse_spacing_intent( $prompt, 'margin' );
		$leaf_has_mar  = false;
		foreach ( $box as $bid => $bentry ) {
			if ( 'container' !== $bid && ! empty( $bentry['margin'] ) ) {
				$leaf_has_mar = true;
				break;
			}
		}
		if ( null !== $container_mar ) {
			$c_entry['margin'] = $container_mar;
		} elseif ( null !== $mar && ! $leaf_has_mar ) {
			$c_entry['margin'] = $mar;
		}

		// Border / radius defaults → container when not leaf-prefixed.
		$any_leaf_border = false;
		foreach ( $box as $bid => $bentry ) {
			if ( 'container' === $bid ) {
				continue;
			}
			if ( isset( $bentry['border'] ) || isset( $bentry['borderWidth'] ) || isset( $bentry['borderRadius'] ) ) {
				$any_leaf_border = true;
			}
		}

		$leaf_border_prefix = '(?:icon\s*list|list|button|buttons|btn|cta|image|img|photo|accordion|faq|tabs?|info\s*box|infobox|text|heading)';

		if ( ! $any_leaf_border ) {
			if ( preg_match( '/\bno\s+border\b|\bborderless\b/i', $p ) ) {
				$c_entry['border'] = 'none';
			} elseif ( preg_match( '/\bborder\s*(?:width)?\s*(?:will\s+be|to|:|=|be)?\s*(\d{1,2})(?:\s*px)?\b/i', $prompt, $m ) ) {
				if ( ! preg_match( '/\b' . $leaf_border_prefix . '\s+border\s*(?:width)?\s*(?:will\s+be|to|:|=|be)?\s*' . preg_quote( $m[1], '/' ) . '/i', $prompt ) ) {
					$c_entry['borderWidth'] = max( 1, min( 20, (int) $m[1] ) );
				}
			} elseif ( preg_match( '/\b(\d{1,2})(?:\s*px)?\s+border\b/i', $prompt, $m ) ) {
				$c_entry['borderWidth'] = max( 1, min( 20, (int) $m[1] ) );
			} elseif ( preg_match( '/\bborder\s*(?:color)?\s*(?:will\s+be|to|:|=|be)?\s*' . $color_token . '/i', $prompt, $m ) ) {
				$c_entry['border'] = self::resolve_color_token( $m[1] );
			} elseif ( preg_match( '/\b(primary|brand)\s+border\b/i', $p ) ) {
				$c_entry['border'] = 'var(--styble-primary)';
			} elseif ( preg_match( '/\b(thick|bold|strong)\s+border\b/i', $p ) ) {
				$c_entry['borderWidth'] = 2;
			} elseif ( preg_match( '/\b(soft|subtle|thin)\s+border\b|\bwith\s+border\b/i', $p ) && ! preg_match( '/border\s*radius/i', $p ) ) {
				$c_entry['borderWidth'] = 1;
			}

			if ( preg_match( '/border\s*radius\s*(?:to|:|=)?\s*(\d{1,2})/i', $prompt, $m ) ) {
				if ( ! preg_match( '/\b' . $leaf_border_prefix . '\s+border\s*radius/i', $prompt ) ) {
					$c_entry['borderRadius'] = max( 0, min( 80, (int) $m[1] ) );
				}
			} elseif ( preg_match( '/\brounded\b|\bsoft\s+corners\b/i', $p ) ) {
				if ( ! preg_match( '/\b' . $leaf_border_prefix . '\s+(?:rounded|soft\s+corners)\b/i', $p ) ) {
					$c_entry['borderRadius'] = 12;
				}
			} elseif ( preg_match( '/\b(square|sharp)\s+corners\b|\bno\s+radius\b/i', $p ) ) {
				$c_entry['borderRadius'] = 0;
			}
		} elseif ( preg_match( '/\b(?:container|section|wrapper)\s+/i', $p ) ) {
			// Explicit container border/radius alongside leaf chrome.
			if ( preg_match( '/\b(?:container|section|wrapper)\s+border\s*(?:width)?\s*(?:will\s+be|to|:|=|be)?\s*(\d{1,2})(?:\s*px)?\b/i', $prompt, $m ) ) {
				$c_entry['borderWidth'] = max( 1, min( 20, (int) $m[1] ) );
			}
			if ( preg_match( '/\b(?:container|section|wrapper)\s+(?:rounded|soft\s+corners)\b/i', $p ) ) {
				$c_entry['borderRadius'] = 12;
			} elseif ( preg_match( '/\b(?:container|section|wrapper)\s+border\s*radius\s*(?:to|:|=)?\s*(\d{1,2})/i', $prompt, $m ) ) {
				$c_entry['borderRadius'] = max( 0, min( 80, (int) $m[1] ) );
			}
		}

		if ( $c_entry ) {
			$box['container'] = $c_entry;
			// Mirror onto sectionPatches + legacy intent keys for container.
			if ( ! empty( $c_entry['padding'] ) ) {
				$style['sectionPatches']['sectionPadding'] = self::padding( $c_entry['padding']['y'], $c_entry['padding']['x'] );
				$intent['padding']                         = $c_entry['padding'];
			}
			if ( ! empty( $c_entry['margin'] ) ) {
				$style['sectionPatches']['sectionMargin'] = self::padding( $c_entry['margin']['y'], $c_entry['margin']['x'] );
				$intent['margin']                         = $c_entry['margin'];
			}
			if ( ! empty( $c_entry['border'] ) && 'none' === $c_entry['border'] ) {
				$style['sectionPatches']['sectionBorder']      = self::border( 'none', 'var(--styble-border-color)' );
				$style['sectionPatches']['sectionBorderWidth'] = self::spacing_box( 0 );
				$intent['border']                              = 'none';
			} elseif ( ! empty( $c_entry['borderWidth'] ) || ( ! empty( $c_entry['border'] ) && 'none' !== $c_entry['border'] ) ) {
				$bc                                       = ! empty( $c_entry['border'] ) && 'none' !== $c_entry['border']
					? self::sanitize_color( (string) $c_entry['border'] )
					: 'var(--styble-border-color)';
				$bw                                       = ! empty( $c_entry['borderWidth'] ) ? (int) $c_entry['borderWidth'] : 1;
				$style['sectionPatches']['sectionBorder'] = self::border( 'solid', $bc ? $bc : 'var(--styble-border-color)' );
				$style['sectionPatches']['sectionBorderWidth'] = self::spacing_box( $bw );
				$intent['borderWidth']                         = $bw;
				if ( $bc ) {
					$intent['border'] = $bc;
				}
			}
			if ( isset( $c_entry['borderRadius'] ) && is_numeric( $c_entry['borderRadius'] ) ) {
				$style['sectionPatches']['sectionBorderRadius'] = self::spacing_box( (int) $c_entry['borderRadius'] );
				$intent['borderRadius']                         = (int) $c_entry['borderRadius'];
			}
		}

		// Legacy aliases for list/text (sanitize + older attach paths).
		if ( ! empty( $box['list']['padding'] ) ) {
			$intent['listPadding'] = $box['list']['padding'];
		}
		if ( ! empty( $box['list']['border'] ) ) {
			$intent['listBorder'] = $box['list']['border'];
		}
		if ( ! empty( $box['list']['borderWidth'] ) ) {
			$intent['listBorderWidth'] = $box['list']['borderWidth'];
		}
		if ( isset( $box['list']['borderRadius'] ) ) {
			$intent['listBorderRadius'] = $box['list']['borderRadius'];
		}
		if ( ! empty( $box['text']['padding'] ) ) {
			$intent['textPadding'] = $box['text']['padding'];
		}
		if ( ! empty( $box['text']['margin'] ) ) {
			$intent['textMargin'] = $box['text']['margin'];
		}

		$intent['box']   = $box;
		$style['intent'] = $intent;
		return $style;
	}

	/**
	 * Parse padding/margin intent from prompt.
	 *
	 * @param string $prompt Prompt.
	 * @param string $kind   padding|margin.
	 * @return array{y:int,x:int}|null
	 */
	public static function parse_spacing_intent( $prompt, $kind ) {
		$kind = 'margin' === $kind ? 'margin' : 'padding';
		$p    = strtolower( (string) $prompt );

		if ( preg_match( '/\bno\s+' . $kind . '\b|\b' . $kind . 'less\b|\bzero\s+' . $kind . '\b/i', $p ) ) {
			return array(
				'y' => 0,
				'x' => 0,
			);
		}

		// "padding 40 24" / "padding: 32px" / "padding will be 40px".
		// Note: use (?:px)? not px? — px? means literal "p" + optional "x" and breaks "padding 40,".
		if ( preg_match( '/\b' . $kind . '\s*(?:will\s+be|should\s+be|of|to|:|=|be)?\s*(\d{1,3})(?:\s*px)?(?:\s*[x\/,]\s*|\s+)(\d{1,3})(?:\s*px)?\b/i', $prompt, $m ) ) {
			return array(
				'y' => max( 0, min( 160, (int) $m[1] ) ),
				'x' => max( 0, min( 160, (int) $m[2] ) ),
			);
		}
		if ( preg_match( '/\b' . $kind . '\s*(?:will\s+be|should\s+be|of|to|:|=|be)?\s*(\d{1,3})(?:\s*px)?\b/i', $prompt, $m ) ) {
			$n = max( 0, min( 160, (int) $m[1] ) );
			return array(
				'y' => $n,
				'x' => $n,
			);
		}

		// Qualitative.
		if ( 'padding' === $kind ) {
			if ( preg_match( '/\b(spacious|large|big|extra|more|comfortable|roomy)\s+padding\b|\bpadding\s+(spacious|large|big|extra|more|comfortable)\b/i', $p ) ) {
				return array(
					'y' => 48,
					'x' => 48,
				);
			}
			if ( preg_match( '/\b(tight|small|compact|less|minimal)\s+padding\b|\bpadding\s+(tight|small|compact|less|minimal)\b/i', $p ) ) {
				return array(
					'y' => 12,
					'x' => 12,
				);
			}
			if ( preg_match( '/\b(medium|normal|default)\s+padding\b/i', $p ) ) {
				return array(
					'y' => 24,
					'x' => 24,
				);
			}
		} else {
			if ( preg_match( '/\b(spacious|large|big|extra|more)\s+margin\b|\bmargin\s+(spacious|large|big|extra|more)\b/i', $p ) ) {
				return array(
					'y' => 40,
					'x' => 0,
				);
			}
			if ( preg_match( '/\b(tight|small|compact|less|minimal)\s+margin\b|\bmargin\s+(tight|small|compact|less|minimal)\b/i', $p ) ) {
				return array(
					'y' => 8,
					'x' => 0,
				);
			}
		}

		return null;
	}

	/**
	 * Parse spacing scoped to a style target id from box_targets().
	 * e.g. "container padding 40", "list padding 16", "button margin 8".
	 *
	 * @param string $prompt Prompt.
	 * @param string $kind   padding|margin.
	 * @param string $target Target id.
	 * @return array{y:int,x:int}|null
	 */
	public static function parse_targeted_spacing_intent( $prompt, $kind, $target ) {
		$kind    = 'margin' === $kind ? 'margin' : 'padding';
		$targets = self::box_targets();
		$target  = sanitize_key( (string) $target );
		if ( empty( $targets[ $target ]['prefix'] ) ) {
			return null;
		}
		$prefix = $targets[ $target ]['prefix'];

		if ( preg_match( '/\b(?:' . $prefix . ')\s+' . $kind . '\s*(?:will\s+be|should\s+be|of|to|:|=|be)?\s*(\d{1,3})(?:\s*px)?(?:\s*[x\/,]\s*|\s+)(\d{1,3})(?:\s*px)?\b/i', $prompt, $m ) ) {
			return array(
				'y' => max( 0, min( 160, (int) $m[1] ) ),
				'x' => max( 0, min( 160, (int) $m[2] ) ),
			);
		}
		if ( preg_match( '/\b(?:' . $prefix . ')\s+' . $kind . '\s*(?:will\s+be|should\s+be|of|to|:|=|be)?\s*(\d{1,3})(?:\s*px)?\b/i', $prompt, $m ) ) {
			$n = max( 0, min( 160, (int) $m[1] ) );
			return array(
				'y' => $n,
				'x' => $n,
			);
		}
		return null;
	}

	/**
	 * Simple bg object used by Advanced Button / Icon List (Att_Utils::bg).
	 *
	 * @param string $color Color.
	 * @return array<string, string>
	 */
	public static function solid_simple_bg( $color ) {
		$color = self::sanitize_color( (string) $color );
		if ( '' === $color ) {
			$color = 'var(--styble-primary)';
		}
		return array(
			'style'    => 'bgColor',
			'solid'    => $color,
			'gradient' => '',
		);
	}

	/**
	 * Expand intent background/color onto every Styble leaf type.
	 *
	 * @param array<string, mixed> $style Style.
	 * @return array<string, mixed>
	 */
	public static function attach_block_type_patches( array $style ) {
		$intent = isset( $style['intent'] ) && is_array( $style['intent'] ) ? $style['intent'] : array();

		// Infer intent from existing patches when Look presets set colors without explicit intent.
		if ( empty( $intent['color'] ) && ! empty( $style['childTextPatches']['advancedTextColor'] ) ) {
			$intent['color'] = $style['childTextPatches']['advancedTextColor'];
		}
		if ( empty( $intent['color'] ) && ! empty( $style['blockPatches']['advancedTextColor'] ) ) {
			$intent['color'] = $style['blockPatches']['advancedTextColor'];
		}
		if ( empty( $intent['background'] ) && ! empty( $style['sectionPatches']['sectionBg']['color']['solidColor'] ) ) {
			$bg_style = $style['sectionPatches']['sectionBg']['color']['style'] ?? '';
			if ( 'transparent' !== $bg_style ) {
				$intent['background'] = $style['sectionPatches']['sectionBg']['color']['solidColor'];
			}
		}

		$color      = isset( $intent['color'] ) ? self::sanitize_color( (string) $intent['color'] ) : '';
		$bg         = isset( $intent['background'] ) ? self::sanitize_color( (string) $intent['background'] ) : '';
		$list_color = '';
		if ( ! empty( $intent['listColor'] ) ) {
			$list_color = self::sanitize_color( (string) $intent['listColor'] );
		} elseif ( $color ) {
			$list_color = $color;
		}

		$by_type = isset( $style['blockTypePatches'] ) && is_array( $style['blockTypePatches'] )
			? $style['blockTypePatches']
			: array();

		if ( $color ) {
			$text_fill                        = self::solid_bg( $color );
			$by_type['styble/advanced-text']  = array_merge(
				isset( $by_type['styble/advanced-text'] ) && is_array( $by_type['styble/advanced-text'] ) ? $by_type['styble/advanced-text'] : array(),
				array(
					// Real visible text color in Styble Pro (background-clip: text).
					'textFillBg'        => $text_fill,
					'subHeadingBg'      => $text_fill,
					'advancedTextColor' => $color,
				)
			);
			$by_type['styble/separator']      = array_merge(
				isset( $by_type['styble/separator'] ) && is_array( $by_type['styble/separator'] ) ? $by_type['styble/separator'] : array(),
				array( 'separatorLabelColor' => $color )
			);
			$by_type['styble/advanced-image'] = array_merge(
				isset( $by_type['styble/advanced-image'] ) && is_array( $by_type['styble/advanced-image'] ) ? $by_type['styble/advanced-image'] : array(),
				array( 'captionColor' => $color )
			);
		}

		if ( $list_color ) {
			$by_type['styble/icon-list-item'] = array_merge(
				isset( $by_type['styble/icon-list-item'] ) && is_array( $by_type['styble/icon-list-item'] ) ? $by_type['styble/icon-list-item'] : array(),
				array(
					'listTextColor'      => $list_color,
					'listTextColorHover' => $list_color,
				)
			);
			// Parent attr iconListTextcolor syncs into items (Styble Pro hook) — required for color to stick.
			$by_type['styble/icon-list']   = array_merge(
				isset( $by_type['styble/icon-list'] ) && is_array( $by_type['styble/icon-list'] ) ? $by_type['styble/icon-list'] : array(),
				array(
					'iconListTextcolor'      => $list_color,
					'iconListTextcolorHover' => $list_color,
					'iconListIconColor'      => $list_color,
					'iconListIconColorHover' => $list_color,
				)
			);
			$by_type['styble/icon-picker'] = array_merge(
				isset( $by_type['styble/icon-picker'] ) && is_array( $by_type['styble/icon-picker'] ) ? $by_type['styble/icon-picker'] : array(),
				array( 'iconColor' => $list_color )
			);
		} elseif ( $color ) {
			$by_type['styble/icon-picker'] = array_merge(
				isset( $by_type['styble/icon-picker'] ) && is_array( $by_type['styble/icon-picker'] ) ? $by_type['styble/icon-picker'] : array(),
				array( 'iconColor' => $color )
			);
		}

		// Never derive Advanced Button colors from section background / generic text color.
		// Buttons only change when the prompt explicitly mentions button/CTA color (intent.button*).
		if ( ! empty( $intent['buttonColor'] ) || ! empty( $intent['buttonBackground'] ) ) {
			$btn = array();
			if ( ! empty( $intent['buttonColor'] ) ) {
				$bc = self::sanitize_color( (string) $intent['buttonColor'] );
				if ( $bc ) {
					$btn['btnTextColor'] = $bc;
					$btn['btnIconColor'] = $bc;
				}
			}
			if ( ! empty( $intent['buttonBackground'] ) ) {
				$bb = self::sanitize_color( (string) $intent['buttonBackground'] );
				if ( $bb ) {
					$btn['btnBg'] = self::solid_simple_bg( $bb );
				}
			}
			if ( $btn ) {
				$by_type['styble/advanced-button'] = array_merge(
					isset( $by_type['styble/advanced-button'] ) && is_array( $by_type['styble/advanced-button'] ) ? $by_type['styble/advanced-button'] : array(),
					$btn
				);
			}
		} else {
			unset( $by_type['styble/advanced-button'] );
		}

		// Never cascade container background onto leaves — only when prompt names the block.
		// (buttonBackground already handled above.)

		// Prompt-targeted box chrome per block (padding / border / radius / bg).
		$by_type = self::attach_targeted_box_styles( $by_type, $intent );

		if ( $color ) {
			$text_fill                                      = self::solid_bg( $color );
			$style['blockPatches']['advancedTextColor']     = $color;
			$style['blockPatches']['textFillBg']            = $text_fill;
			$style['childTextPatches']['advancedTextColor'] = $color;
			$style['childTextPatches']['textFillBg']        = $text_fill;
		}

		$style['intent']           = $intent;
		$style['blockTypePatches'] = $by_type;
		return $style;
	}

	/**
	 * Apply intent.box chrome onto leaf blockTypePatches (never cascade container → all blocks).
	 *
	 * @param array<string, mixed> $by_type By-type patches.
	 * @param array<string, mixed> $intent  Intent.
	 * @return array<string, mixed>
	 */
	private static function attach_targeted_box_styles( array $by_type, array $intent ) {
		$box = isset( $intent['box'] ) && is_array( $intent['box'] ) ? $intent['box'] : array();
		// Legacy list/text keys → box entries.
		if ( empty( $box['list'] ) && ( ! empty( $intent['listPadding'] ) || ! empty( $intent['listBorder'] ) || ! empty( $intent['listBorderWidth'] ) || isset( $intent['listBorderRadius'] ) ) ) {
			$box['list'] = array_filter(
				array(
					'padding'      => $intent['listPadding'] ?? null,
					'border'       => $intent['listBorder'] ?? null,
					'borderWidth'  => $intent['listBorderWidth'] ?? null,
					'borderRadius' => $intent['listBorderRadius'] ?? null,
				),
				static function ( $v ) {
					return null !== $v && '' !== $v;
				}
			);
		}
		if ( empty( $box['text'] ) && ( ! empty( $intent['textPadding'] ) || ! empty( $intent['textMargin'] ) ) ) {
			$box['text'] = array_filter(
				array(
					'padding' => $intent['textPadding'] ?? null,
					'margin'  => $intent['textMargin'] ?? null,
				),
				static function ( $v ) {
					return null !== $v && '' !== $v;
				}
			);
		}

		foreach ( self::box_targets() as $id => $def ) {
			if ( empty( $def['block'] ) || empty( $box[ $id ] ) || ! is_array( $box[ $id ] ) ) {
				continue;
			}
			$entry   = $box[ $id ];
			$block   = $def['block'];
			$patches = isset( $by_type[ $block ] ) && is_array( $by_type[ $block ] ) ? $by_type[ $block ] : array();
			$changed = false;

			if ( ! empty( $entry['padding'] ) && is_array( $entry['padding'] ) && ! empty( $def['padding_attr'] ) ) {
				$py = isset( $entry['padding']['y'] ) ? (int) $entry['padding']['y'] : 0;
				$px = isset( $entry['padding']['x'] ) ? (int) $entry['padding']['x'] : $py;
				if ( 'responsive' === ( $def['padding_shape'] ?? '' ) ) {
					$patches[ $def['padding_attr'] ] = self::padding( $py, $px );
				} else {
					$patches[ $def['padding_attr'] ] = self::spacing_box( max( $py, $px ) > 0 ? (int) round( ( $py + $px ) / 2 ) : 0 );
				}
				$changed = true;
			}
			if ( ! empty( $entry['margin'] ) && is_array( $entry['margin'] ) && ! empty( $def['margin_attr'] ) ) {
				$my = isset( $entry['margin']['y'] ) ? (int) $entry['margin']['y'] : 0;
				$mx = isset( $entry['margin']['x'] ) ? (int) $entry['margin']['x'] : $my;
				if ( 'responsive' === ( $def['margin_shape'] ?? '' ) ) {
					$patches[ $def['margin_attr'] ] = self::padding( $my, $mx );
				} else {
					$patches[ $def['margin_attr'] ] = self::spacing_box( max( $my, $mx ) > 0 ? (int) round( ( $my + $mx ) / 2 ) : 0 );
				}
				$changed = true;
			}

			if ( ! empty( $def['border_attr'] ) || ! empty( $def['border_w_attr'] ) ) {
				if ( ! empty( $entry['border'] ) && 'none' === $entry['border'] ) {
					if ( ! empty( $def['border_attr'] ) ) {
						$patches[ $def['border_attr'] ] = self::border( 'none', 'var(--styble-border-color)' );
					}
					if ( ! empty( $def['border_w_attr'] ) ) {
						$patches[ $def['border_w_attr'] ] = self::spacing_box( 0 );
					}
					$changed = true;
				} elseif ( ! empty( $entry['borderWidth'] ) || ( ! empty( $entry['border'] ) && 'none' !== $entry['border'] ) ) {
					$bc = ! empty( $entry['border'] ) && 'none' !== $entry['border']
						? self::sanitize_color( (string) $entry['border'] )
						: 'var(--styble-border-color)';
					$bw = ! empty( $entry['borderWidth'] ) ? (int) $entry['borderWidth'] : 1;
					if ( ! empty( $def['border_attr'] ) ) {
						$patches[ $def['border_attr'] ] = self::border( 'solid', $bc ? $bc : 'var(--styble-border-color)' );
					}
					if ( ! empty( $def['border_w_attr'] ) ) {
						$patches[ $def['border_w_attr'] ] = self::spacing_box( $bw );
					}
					$changed = true;
				}
			}

			if ( isset( $entry['borderRadius'] ) && is_numeric( $entry['borderRadius'] ) && ! empty( $def['radius_attr'] ) ) {
				$patches[ $def['radius_attr'] ] = self::spacing_box( (int) $entry['borderRadius'] );
				$changed                        = true;
			}

			if ( ! empty( $entry['background'] ) && ! empty( $def['bg_attr'] ) ) {
				$bgc = self::sanitize_color( (string) $entry['background'] );
				if ( $bgc ) {
					if ( 'simple' === ( $def['bg_shape'] ?? '' ) ) {
						$patches[ $def['bg_attr'] ] = self::solid_simple_bg( $bgc );
					} else {
						$patches[ $def['bg_attr'] ] = self::solid_bg( $bgc );
						if ( ! empty( $def['show_bg_key'] ) ) {
							$patches[ $def['show_bg_key'] ] = true;
						}
					}
					$changed = true;
				}
			}

			if ( $changed ) {
				$by_type[ $block ] = $patches;
			}
		}

		return $by_type;
	}

	/**
	 * Sanitize style payload against allowlists.
	 *
	 * @param array<string, mixed> $data Raw.
	 * @return array<string, mixed>
	 */
	public static function sanitize_style( array $data ) {
		$out = array(
			'target'           => 'section',
			'preset'           => isset( $data['id'] ) ? sanitize_key( (string) $data['id'] ) : ( isset( $data['preset'] ) ? sanitize_key( (string) $data['preset'] ) : '' ),
			'blockPatches'     => array(),
			'sectionPatches'   => array(),
			'childTextPatches' => array(),
			'blockTypePatches' => array(),
			'intent'           => array(),
			'globalPreset'     => null,
		);

		$target = isset( $data['target'] ) ? sanitize_key( (string) $data['target'] ) : 'section';
		if ( in_array( $target, array( 'block', 'section', 'global-preset' ), true ) ) {
			$out['target'] = $target;
		}

		$block_keys   = Allowlist::style_block_attrs();
		$section_keys = Allowlist::style_section_attrs();

		$block_raw = isset( $data['blockPatches'] ) && is_array( $data['blockPatches'] ) ? $data['blockPatches'] : array();
		// Legacy AI key → Advanced Text attr.
		if ( isset( $block_raw['headingColor'] ) && ! isset( $block_raw['advancedTextColor'] ) ) {
			$block_raw['advancedTextColor'] = $block_raw['headingColor'];
		}
		$out['blockPatches'] = self::filter_patches( $block_raw, $block_keys );

		if ( ! empty( $data['sectionPatches'] ) && is_array( $data['sectionPatches'] ) ) {
			$out['sectionPatches'] = self::filter_patches( $data['sectionPatches'], $section_keys );
		}

		$child_raw = isset( $data['childTextPatches'] ) && is_array( $data['childTextPatches'] ) ? $data['childTextPatches'] : array();
		if ( isset( $child_raw['headingColor'] ) && ! isset( $child_raw['advancedTextColor'] ) ) {
			$child_raw['advancedTextColor'] = $child_raw['headingColor'];
		}
		$out['childTextPatches'] = self::filter_patches( $child_raw, $block_keys );

		if ( ! empty( $data['intent'] ) && is_array( $data['intent'] ) ) {
			foreach ( array( 'background', 'color', 'border', 'listColor', 'listBorder', 'buttonColor', 'buttonBackground' ) as $ik ) {
				if ( empty( $data['intent'][ $ik ] ) ) {
					continue;
				}
				if ( in_array( $ik, array( 'border', 'listBorder' ), true ) && 'none' === $data['intent'][ $ik ] ) {
					$out['intent'][ $ik ] = 'none';
					continue;
				}
				$san = self::sanitize_color( (string) $data['intent'][ $ik ] );
				if ( '' !== $san ) {
					$out['intent'][ $ik ] = $san;
				}
			}
			if ( ! empty( $data['intent']['borderWidth'] ) && is_numeric( $data['intent']['borderWidth'] ) ) {
				$out['intent']['borderWidth'] = max( 0, min( 20, (int) $data['intent']['borderWidth'] ) );
			}
			if ( ! empty( $data['intent']['listBorderWidth'] ) && is_numeric( $data['intent']['listBorderWidth'] ) ) {
				$out['intent']['listBorderWidth'] = max( 0, min( 20, (int) $data['intent']['listBorderWidth'] ) );
			}
			if ( isset( $data['intent']['borderRadius'] ) && is_numeric( $data['intent']['borderRadius'] ) ) {
				$out['intent']['borderRadius'] = max( 0, min( 80, (int) $data['intent']['borderRadius'] ) );
			}
			if ( isset( $data['intent']['listBorderRadius'] ) && is_numeric( $data['intent']['listBorderRadius'] ) ) {
				$out['intent']['listBorderRadius'] = max( 0, min( 80, (int) $data['intent']['listBorderRadius'] ) );
			}
			foreach ( array( 'padding', 'margin', 'listPadding', 'listMargin', 'textPadding', 'textMargin' ) as $sk ) {
				if ( empty( $data['intent'][ $sk ] ) || ! is_array( $data['intent'][ $sk ] ) ) {
					continue;
				}
				$y                    = isset( $data['intent'][ $sk ]['y'] ) ? (int) $data['intent'][ $sk ]['y'] : 0;
				$x                    = isset( $data['intent'][ $sk ]['x'] ) ? (int) $data['intent'][ $sk ]['x'] : $y;
				$out['intent'][ $sk ] = array(
					'y' => max( 0, min( 160, $y ) ),
					'x' => max( 0, min( 160, $x ) ),
				);
			}
			if ( ! empty( $data['intent']['box'] ) && is_array( $data['intent']['box'] ) ) {
				$out['intent']['box'] = self::sanitize_box_intent( $data['intent']['box'] );
			}
		}

		if ( ! empty( $data['blockTypePatches'] ) && is_array( $data['blockTypePatches'] ) ) {
			foreach ( $data['blockTypePatches'] as $type => $patches ) {
				$type = strtolower( preg_replace( '/[^a-z0-9_\-\/]/', '', (string) $type ) );
				if ( '' === $type ) {
					continue;
				}
				if ( 0 !== strpos( $type, 'styble/' ) ) {
					$type = 'styble/' . ltrim( $type, '/' );
				}
				if ( ! is_array( $patches ) ) {
					continue;
				}
				$clean = self::filter_patches( $patches, $block_keys );
				if ( ! empty( $clean ) ) {
					$out['blockTypePatches'][ $type ] = $clean;
				}
			}
		}

		if ( ! empty( $data['globalPreset'] ) && is_array( $data['globalPreset'] ) ) {
			$gp     = $data['globalPreset'];
			$colors = array();
			if ( ! empty( $gp['colors'] ) && is_array( $gp['colors'] ) ) {
				$map = array(
					'primary'       => 'primary',
					'text'          => 'text-color',
					'text-color'    => 'text-color',
					'heading'       => 'heading-color',
					'heading-color' => 'heading-color',
					'secondary'     => 'secondary',
					'border'        => 'border-color',
					'border-color'  => 'border-color',
					'light-neutral' => 'light-neutral',
					'dark-neutral'  => 'dark-neutral',
				);
				foreach ( $gp['colors'] as $ck => $cv ) {
					$ck = (string) $ck;
					if ( ! isset( $map[ $ck ] ) ) {
						continue;
					}
					$san = self::sanitize_color( is_scalar( $cv ) ? (string) $cv : '' );
					if ( '' !== $san && 0 !== strpos( $san, 'var(' ) ) {
						$colors[ $map[ $ck ] ] = $san;
					}
				}
			}
			if ( ! empty( $colors ) ) {
				$out['globalPreset'] = array(
					'name'   => isset( $gp['name'] ) ? sanitize_text_field( (string) $gp['name'] ) : 'AI Preset',
					'colors' => $colors,
				);
			}
		}

		// Ensure every leaf type gets background/color from intent / text patches.
		$out                     = self::attach_block_type_patches( $out );
		$out['blockTypePatches'] = isset( $out['blockTypePatches'] ) && is_array( $out['blockTypePatches'] )
			? $out['blockTypePatches']
			: array();
		foreach ( $out['blockTypePatches'] as $type => $patches ) {
			$out['blockTypePatches'][ $type ] = self::filter_patches( is_array( $patches ) ? $patches : array(), $block_keys );
			if ( empty( $out['blockTypePatches'][ $type ] ) ) {
				unset( $out['blockTypePatches'][ $type ] );
			}
		}

		return $out;
	}

	/**
	 * Filter patches to allowlisted keys + safe values.
	 *
	 * @param array<string, mixed> $patches Patches.
	 * @param array<int, string>   $allowed Keys.
	 * @return array<string, mixed>
	 */
	private static function filter_patches( array $patches, array $allowed ) {
		$out = array();
		foreach ( $patches as $key => $value ) {
			$key = (string) $key;
			if ( ! in_array( $key, $allowed, true ) ) {
				continue;
			}
			if ( in_array(
				$key,
				array(
					'advancedTextColor',
					'btnTextColor',
					'btnIconColor',
					'listTextColor',
					'listTextColorHover',
					'iconListTextcolor',
					'iconListTextcolorHover',
					'iconListIconColor',
					'iconListIconColorHover',
					'iconColor',
					'separatorLabelColor',
					'captionColor',
				),
				true
			) ) {
				$out[ $key ] = self::sanitize_color( is_scalar( $value ) ? (string) $value : '' );
				continue;
			}
			if ( 'showBg' === $key ) {
				$out[ $key ] = (bool) $value;
				continue;
			}
			if ( in_array( $key, array( 'advancedTextBg', 'textFillBg', 'subHeadingBg', 'sectionBg' ), true ) && is_array( $value ) ) {
				$out[ $key ] = self::sanitize_background( $value );
				continue;
			}
			if ( in_array( $key, array( 'btnBg', 'iconListBg', 'itemBg', 'tabContentBg' ), true ) && is_array( $value ) ) {
				$out[ $key ] = self::sanitize_simple_bg( $value );
				continue;
			}
			if ( in_array( $key, array( 'horizontalGap', 'verticalGap' ), true ) && is_array( $value ) ) {
				$out[ $key ] = self::sanitize_responsive_number( $value );
				continue;
			}
			if ( in_array(
				$key,
				array(
					'sectionBorder',
					'iconListBorder',
					'btnBorder',
					'imgBorder',
					'titleBorder',
					'tabContentBorder',
				),
				true
			) && is_array( $value ) ) {
				$out[ $key ] = self::sanitize_border( $value );
				continue;
			}
			if ( in_array(
				$key,
				array(
					'sectionBorderWidth',
					'sectionBorderRadius',
					'iconListBorderWidth',
					'iconListBorderRadius',
					'iconListPadding',
					'btnBorderWidth',
					'btnBorderRadius',
					'imgBorderWidth',
					'imgBorderRadius',
					'titleBorderWidth',
					'titleBorderRadius',
					'tabContentBorderWidth',
					'tabContentBorderRadius',
				),
				true
			) && is_array( $value ) ) {
				$out[ $key ] = self::sanitize_spacing_box( $value );
				continue;
			}
			if ( in_array(
				$key,
				array(
					'sectionPadding',
					'sectionMargin',
					'textPadding',
					'advancedTextMargin',
					'btnPadding',
					'btnMargin',
					'imgMargin',
					'titlePadding',
					'contentPadding',
					'tabContentPadding',
				),
				true
			) && is_array( $value ) ) {
				$out[ $key ] = self::sanitize_responsive_padding( $value );
			}
		}
		return array_filter(
			$out,
			static function ( $v ) {
				return null !== $v && '' !== $v && array() !== $v;
			}
		);
	}

	/**
	 * Sanitize intent.box map (per-target padding/border/radius/bg).
	 *
	 * @param array<string, mixed> $box Raw box intent.
	 * @return array<string, array<string, mixed>>
	 */
	private static function sanitize_box_intent( array $box ) {
		$allowed = array_keys( self::box_targets() );
		$out     = array();
		foreach ( $box as $id => $entry ) {
			$id = sanitize_key( (string) $id );
			if ( ! in_array( $id, $allowed, true ) || ! is_array( $entry ) ) {
				continue;
			}
			$clean = array();
			foreach ( array( 'padding', 'margin' ) as $sk ) {
				if ( empty( $entry[ $sk ] ) || ! is_array( $entry[ $sk ] ) ) {
					continue;
				}
				$y            = isset( $entry[ $sk ]['y'] ) ? (int) $entry[ $sk ]['y'] : 0;
				$x            = isset( $entry[ $sk ]['x'] ) ? (int) $entry[ $sk ]['x'] : $y;
				$clean[ $sk ] = array(
					'y' => max( 0, min( 160, $y ) ),
					'x' => max( 0, min( 160, $x ) ),
				);
			}
			if ( ! empty( $entry['border'] ) && 'none' === $entry['border'] ) {
				$clean['border'] = 'none';
			} elseif ( ! empty( $entry['border'] ) ) {
				$san = self::sanitize_color( (string) $entry['border'] );
				if ( '' !== $san ) {
					$clean['border'] = $san;
				}
			}
			if ( ! empty( $entry['borderWidth'] ) && is_numeric( $entry['borderWidth'] ) ) {
				$clean['borderWidth'] = max( 0, min( 20, (int) $entry['borderWidth'] ) );
			}
			if ( isset( $entry['borderRadius'] ) && is_numeric( $entry['borderRadius'] ) ) {
				$clean['borderRadius'] = max( 0, min( 80, (int) $entry['borderRadius'] ) );
			}
			if ( ! empty( $entry['background'] ) ) {
				$san = self::sanitize_color( (string) $entry['background'] );
				if ( '' !== $san ) {
					$clean['background'] = $san;
				}
			}
			if ( $clean ) {
				$out[ $id ] = $clean;
			}
		}
		return $out;
	}

	/**
	 * Sanitize Att_Utils::bg-shaped object.
	 *
	 * @param array<string, mixed> $value Value.
	 * @return array<string, string>
	 */
	private static function sanitize_simple_bg( array $value ) {
		$solid = '';
		if ( isset( $value['solid'] ) ) {
			$solid = self::sanitize_color( (string) $value['solid'] );
		} elseif ( isset( $value['solidColor'] ) ) {
			$solid = self::sanitize_color( (string) $value['solidColor'] );
		} elseif ( isset( $value['color']['solidColor'] ) ) {
			// Accidentally nested section-style bg → flatten.
			$solid = self::sanitize_color( (string) $value['color']['solidColor'] );
		}
		if ( '' === $solid ) {
			return array();
		}
		return self::solid_simple_bg( $solid );
	}

	/**
	 * Sanitize color / CSS var.
	 *
	 * @param string $color Color.
	 * @return string
	 */
	public static function sanitize_color( $color ) {
		$color = trim( (string) $color );
		if ( preg_match( '/^var\(--styble-[a-z0-9-]+\)$/i', $color ) ) {
			return $color;
		}
		if ( preg_match( '/^#([a-f0-9]{3}|[a-f0-9]{6}|[a-f0-9]{8})$/i', $color ) ) {
			return $color;
		}
		if ( preg_match( '/^rgba?\([\d\s.,%]+\)$/i', $color ) ) {
			return sanitize_text_field( $color );
		}
		return '';
	}

	/**
	 * Sanitize background object.
	 *
	 * @param array<string, mixed> $value Value.
	 * @return array<string, mixed>
	 */
	private static function sanitize_background( array $value ) {
		$color = isset( $value['color'] ) && is_array( $value['color'] ) ? $value['color'] : array();
		$style = isset( $color['style'] ) ? sanitize_key( (string) $color['style'] ) : 'bgColor';
		if ( ! in_array( $style, array( 'transparent', 'bgColor', 'gradient' ), true ) ) {
			$style = 'bgColor';
		}
		if ( 'transparent' === $style ) {
			return self::transparent_bg();
		}
		$solid = self::sanitize_color( isset( $color['solidColor'] ) ? (string) $color['solidColor'] : '' );
		if ( '' === $solid ) {
			return array();
		}
		return self::solid_bg( $solid );
	}

	/**
	 * Sanitize border object.
	 *
	 * @param array<string, mixed> $value Value.
	 * @return array<string, string>
	 */
	private static function sanitize_border( array $value ) {
		$style = isset( $value['style'] ) ? sanitize_key( (string) $value['style'] ) : 'none';
		$color = self::sanitize_color( isset( $value['color'] ) ? (string) $value['color'] : '' );
		return self::border( $style, $color ? $color : 'var(--styble-border-color)' );
	}

	/**
	 * Sanitize spacing box.
	 *
	 * @param array<string, mixed> $value Value.
	 * @return array<string, mixed>
	 */
	private static function sanitize_spacing_box( array $value ) {
		$vals = isset( $value['value'] ) && is_array( $value['value'] ) ? $value['value'] : array();
		$n    = 0;
		foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
			if ( isset( $vals[ $side ] ) && is_numeric( $vals[ $side ] ) ) {
				$n = max( $n, (float) $vals[ $side ] );
			}
		}
		if ( ! $vals && isset( $value['top'] ) && is_numeric( $value['top'] ) ) {
			$n = (float) $value['top'];
		}
		return self::spacing_box( $n );
	}

	/**
	 * Sanitize responsive padding.
	 *
	 * @param array<string, mixed> $value Value.
	 * @return array<string, mixed>
	 */
	private static function sanitize_responsive_padding( array $value ) {
		$device = isset( $value['device'] ) && is_array( $value['device'] ) ? $value['device'] : array();
		$out_d  = array();
		$out_u  = array();
		foreach ( array( 'Desktop', 'Tablet', 'Mobile' ) as $bp ) {
			$box      = isset( $device[ $bp ] ) && is_array( $device[ $bp ] ) ? $device[ $bp ] : array();
			$side_out = array();
			foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
				if ( isset( $box[ $side ] ) && is_numeric( $box[ $side ] ) ) {
					$side_out[ $side ] = max( 0, min( 160, (float) $box[ $side ] ) );
				} else {
					$side_out[ $side ] = 0;
				}
			}
			$out_d[ $bp ] = $side_out;
			$out_u[ $bp ] = 'px';
		}
		return array(
			'device'    => $out_d,
			'unit'      => $out_u,
			'allChange' => true,
		);
	}

	/**
	 * Sanitize responsive number attr.
	 *
	 * @param array<string, mixed> $value Value.
	 * @return array<string, mixed>
	 */
	private static function sanitize_responsive_number( array $value ) {
		$device = isset( $value['device'] ) && is_array( $value['device'] ) ? $value['device'] : array();
		$unit   = isset( $value['unit'] ) && is_array( $value['unit'] ) ? $value['unit'] : array();
		$out_d  = array();
		$out_u  = array();
		foreach ( array( 'Desktop', 'Tablet', 'Mobile' ) as $bp ) {
			if ( isset( $device[ $bp ] ) && is_numeric( $device[ $bp ] ) ) {
				$out_d[ $bp ] = max( 0, min( 200, (float) $device[ $bp ] ) );
			}
			if ( isset( $unit[ $bp ] ) && in_array( (string) $unit[ $bp ], array( 'px', '%', 'em', 'rem' ), true ) ) {
				$out_u[ $bp ] = (string) $unit[ $bp ];
			} else {
				$out_u[ $bp ] = 'px';
			}
		}
		if ( empty( $out_d ) ) {
			return array();
		}
		return array(
			'device' => $out_d,
			'unit'   => $out_u,
		);
	}

	/**
	 * Generate style JSON.
	 *
	 * @param array<string, mixed> $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function generate( array $request ) {
		$settings = Settings::get();
		$mode     = (string) $settings['mode'];
		$prompt   = Sanitize::truncate( sanitize_text_field( (string) ( $request['prompt'] ?? '' ) ), 2000 );
		$preset   = isset( $request['preset'] ) ? sanitize_key( (string) $request['preset'] ) : '';

		$presets = self::presets();
		if ( $preset && isset( $presets[ $preset ] ) ) {
			$base = $presets[ $preset ];
		} elseif ( $preset && 'default' === $preset ) {
			$base = $presets['default'];
		} elseif ( '' !== trim( $prompt ) ) {
			$base = self::preset_for_prompt( $prompt );
		} else {
			$base = $presets['soft'];
		}

		$merged = self::apply_prompt_overrides( $base, $prompt );

		if ( 'mock' === $mode || '' === $prompt || $preset ) {
			return self::sanitize_style( $merged );
		}

		$provider = Provider_Resolver::resolve();
		if ( is_wp_error( $provider ) ) {
			return $provider;
		}

		if ( $provider instanceof Mock_Provider ) {
			return self::sanitize_style( $merged );
		}

		$system = 'Return JSON only for Styble Container style: '
			. '{target:"section", blockPatches:{advancedTextColor}, '
			. 'sectionPatches:{horizontalGap,verticalGap,sectionBg,sectionBorder,sectionBorderWidth,sectionBorderRadius,sectionPadding,sectionMargin}, '
			. 'childTextPatches:{advancedTextColor}, globalPreset:null}. '
			. 'Prefer CSS vars: var(--styble-primary), var(--styble-text-color), var(--styble-heading-color), '
			. 'var(--styble-light-neutral), var(--styble-border-color), var(--styble-white), var(--styble-dark-neutral). '
			. 'sectionBg = {color:{style:"bgColor"|"transparent", solidColor}}. '
			. 'sectionBorder = {style:"none"|"solid", color}. '
			. 'Gaps = {device:{Desktop:n},unit:{Desktop:"px"}}. Honor prompt for background, color, border.';
		$raw    = $provider->complete(
			array(
				array(
					'role'    => 'system',
					'content' => $system,
				),
				array(
					'role'    => 'user',
					'content' => $prompt . ( $preset ? ' Look: ' . $preset : '' ),
				),
			),
			array(
				'task'        => 'style',
				'model'       => (string) $settings['model'],
				'max_tokens'  => 400,
				'temperature' => 0.3,
				'json_mode'   => true,
			)
		);

		if ( is_wp_error( $raw ) ) {
			return self::sanitize_style( $merged );
		}

		$decoded = Sanitize::decode_json_object( $raw );
		if ( is_wp_error( $decoded ) ) {
			return self::sanitize_style( $merged );
		}

		// Prefer model patches but keep look defaults for missing keys.
		$decoded                     = array_merge( $merged, $decoded );
		$decoded['sectionPatches']   = array_merge( $merged['sectionPatches'] ?? array(), $decoded['sectionPatches'] ?? array() );
		$decoded['blockPatches']     = array_merge( $merged['blockPatches'] ?? array(), $decoded['blockPatches'] ?? array() );
		$decoded['childTextPatches'] = array_merge( $merged['childTextPatches'] ?? array(), $decoded['childTextPatches'] ?? array() );
		$decoded                     = self::apply_prompt_overrides( $decoded, $prompt );

		return self::sanitize_style( $decoded );
	}
}
