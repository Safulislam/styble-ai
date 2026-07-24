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
	 * Solid background attr (Container sectionBg / Advanced Text advancedTextBg).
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
		$bg = null;
		if ( preg_match( '/(?:background|bg)(?:\s+color)?\s*(?:will\s+be|should\s+be|to|:|=|be)?\s*' . $color_token . '/i', $prompt, $m ) ) {
			$bg = self::resolve_color_token( $m[1] );
		} elseif ( preg_match( '/\b' . $color_token . '\s+(?:background|bg)\b/i', $prompt, $m ) ) {
			$bg = self::resolve_color_token( $m[1] );
		} elseif ( preg_match( '/\b(no|transparent|clear)\s+(?:background|bg)\b/i', $p ) ) {
			$style['sectionPatches']['sectionBg'] = self::transparent_bg();
		} elseif ( preg_match( '/\b(light|soft|muted|neutral)\s+(?:background|bg)\b/i', $p ) ) {
			$bg = 'var(--styble-light-neutral)';
		} elseif ( preg_match( '/\b(dark|charcoal)\s+(?:background|bg)\b/i', $p ) ) {
			$bg = 'var(--styble-dark-neutral)';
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

		// Explicit button / CTA color only (never from generic background).
		if ( preg_match( '/\b(?:button|btn|cta)(?:\s+text)?(?:\s+color)?\s*(?:will\s+be|should\s+be|to|:|=|be)?\s*' . $color_token . '/i', $prompt, $m ) ) {
			$style['intent']                = isset( $style['intent'] ) && is_array( $style['intent'] ) ? $style['intent'] : array();
			$style['intent']['buttonColor'] = self::resolve_color_token( $m[1] );
		}
		if ( preg_match( '/\b(?:button|btn|cta)\s+(?:background|bg)(?:\s+color)?\s*(?:will\s+be|should\s+be|to|:|=|be)?\s*' . $color_token . '/i', $prompt, $m ) ) {
			$style['intent']                     = isset( $style['intent'] ) && is_array( $style['intent'] ) ? $style['intent'] : array();
			$style['intent']['buttonBackground'] = self::resolve_color_token( $m[1] );
		}

		// Padding — "padding 40", "padding will be 32px", "comfortable padding", "no padding".
		$pad = self::parse_spacing_intent( $prompt, 'padding' );
		if ( null !== $pad ) {
			$style['sectionPatches']['sectionPadding'] = self::padding( $pad['y'], $pad['x'] );
			$style['intent']                           = isset( $style['intent'] ) && is_array( $style['intent'] ) ? $style['intent'] : array();
			$style['intent']['padding']                = $pad;
		}

		// Margin — same patterns.
		$mar = self::parse_spacing_intent( $prompt, 'margin' );
		if ( null !== $mar ) {
			$style['sectionPatches']['sectionMargin'] = self::padding( $mar['y'], $mar['x'] );
			$style['intent']                          = isset( $style['intent'] ) && is_array( $style['intent'] ) ? $style['intent'] : array();
			$style['intent']['margin']                = $mar;
		}

		// Border.
		if ( preg_match( '/\bno\s+border\b|\bborderless\b/i', $p ) ) {
			$style['sectionPatches']['sectionBorder']      = self::border( 'none', 'var(--styble-border-color)' );
			$style['sectionPatches']['sectionBorderWidth'] = self::spacing_box( 0 );
			$style['intent']                               = isset( $style['intent'] ) && is_array( $style['intent'] ) ? $style['intent'] : array();
			$style['intent']['border']                     = 'none';
		} elseif ( preg_match( '/\bborder\s*(?:width)?\s*(?:will\s+be|to|:|=|be)?\s*(\d{1,2})(?:\s*px)?\b/i', $prompt, $m ) ) {
			$w                                        = max( 1, min( 20, (int) $m[1] ) );
			$style['sectionPatches']['sectionBorder'] = self::border( 'solid', 'var(--styble-border-color)' );
			$style['sectionPatches']['sectionBorderWidth'] = self::spacing_box( $w );
			$style['intent']                               = isset( $style['intent'] ) && is_array( $style['intent'] ) ? $style['intent'] : array();
			$style['intent']['borderWidth']                = $w;
		} elseif ( preg_match( '/\b(\d{1,2})(?:\s*px)?\s+border\b/i', $prompt, $m ) ) {
			$w                                        = max( 1, min( 20, (int) $m[1] ) );
			$style['sectionPatches']['sectionBorder'] = self::border( 'solid', 'var(--styble-border-color)' );
			$style['sectionPatches']['sectionBorderWidth'] = self::spacing_box( $w );
			$style['intent']                               = isset( $style['intent'] ) && is_array( $style['intent'] ) ? $style['intent'] : array();
			$style['intent']['borderWidth']                = $w;
		} elseif ( preg_match( '/\bborder\s*(?:color)?\s*(?:will\s+be|to|:|=|be)?\s*' . $color_token . '/i', $prompt, $m ) ) {
			$style['sectionPatches']['sectionBorder']      = self::border( 'solid', self::resolve_color_token( $m[1] ) );
			$style['sectionPatches']['sectionBorderWidth'] = self::spacing_box( 1 );
			$style['intent']                               = isset( $style['intent'] ) && is_array( $style['intent'] ) ? $style['intent'] : array();
			$style['intent']['border']                     = self::resolve_color_token( $m[1] );
		} elseif ( preg_match( '/\b(primary|brand)\s+border\b/i', $p ) ) {
			$style['sectionPatches']['sectionBorder']      = self::border( 'solid', 'var(--styble-primary)' );
			$style['sectionPatches']['sectionBorderWidth'] = self::spacing_box( 1 );
		} elseif ( preg_match( '/\b(thick|bold|strong)\s+border\b/i', $p ) ) {
			$style['sectionPatches']['sectionBorder']      = self::border( 'solid', 'var(--styble-dark-neutral)' );
			$style['sectionPatches']['sectionBorderWidth'] = self::spacing_box( 2 );
		} elseif ( preg_match( '/\b(soft|subtle|thin)\s+border\b|\bwith\s+border\b/i', $p ) && ! preg_match( '/border\s*radius/i', $p ) ) {
			$style['sectionPatches']['sectionBorder']      = self::border( 'solid', 'var(--styble-border-color)' );
			$style['sectionPatches']['sectionBorderWidth'] = self::spacing_box( 1 );
		}

		// Border radius.
		if ( preg_match( '/border\s*radius\s*(?:to|:|=)?\s*(\d{1,2})/i', $prompt, $m ) ) {
			$style['sectionPatches']['sectionBorderRadius'] = self::spacing_box( (int) $m[1] );
		} elseif ( preg_match( '/\brounded\b|\bsoft\s+corners\b/i', $p ) ) {
			$style['sectionPatches']['sectionBorderRadius'] = self::spacing_box( 12 );
		} elseif ( preg_match( '/\b(square|sharp)\s+corners\b|\bno\s+radius\b/i', $p ) ) {
			$style['sectionPatches']['sectionBorderRadius'] = self::spacing_box( 0 );
		}

		return self::attach_block_type_patches( $style );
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

		$color = isset( $intent['color'] ) ? self::sanitize_color( (string) $intent['color'] ) : '';
		$bg    = isset( $intent['background'] ) ? self::sanitize_color( (string) $intent['background'] ) : '';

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
			$by_type['styble/icon-list-item'] = array_merge(
				isset( $by_type['styble/icon-list-item'] ) && is_array( $by_type['styble/icon-list-item'] ) ? $by_type['styble/icon-list-item'] : array(),
				array( 'listTextColor' => $color )
			);
			$by_type['styble/icon-list']      = array_merge(
				isset( $by_type['styble/icon-list'] ) && is_array( $by_type['styble/icon-list'] ) ? $by_type['styble/icon-list'] : array(),
				array( 'iconListIconColor' => $color )
			);
			$by_type['styble/icon-picker']    = array_merge(
				isset( $by_type['styble/icon-picker'] ) && is_array( $by_type['styble/icon-picker'] ) ? $by_type['styble/icon-picker'] : array(),
				array( 'iconColor' => $color )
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

		// Leaf Advanced Text can also take background when selected alone (applied in JS).
		if ( $bg ) {
			$by_type['styble/advanced-text'] = array_merge(
				isset( $by_type['styble/advanced-text'] ) && is_array( $by_type['styble/advanced-text'] ) ? $by_type['styble/advanced-text'] : array(),
				array(
					'advancedTextBg' => self::solid_bg( $bg ),
					'showBg'         => true,
				)
			);
		}

		// Leaf text spacing (used when Advanced Text is selected alone; stripped under a section).
		if ( ! empty( $intent['padding'] ) && is_array( $intent['padding'] ) ) {
			$py                              = isset( $intent['padding']['y'] ) ? (int) $intent['padding']['y'] : 0;
			$px                              = isset( $intent['padding']['x'] ) ? (int) $intent['padding']['x'] : $py;
			$by_type['styble/advanced-text'] = array_merge(
				isset( $by_type['styble/advanced-text'] ) && is_array( $by_type['styble/advanced-text'] ) ? $by_type['styble/advanced-text'] : array(),
				array( 'textPadding' => self::padding( $py, $px ) )
			);
		}
		if ( ! empty( $intent['margin'] ) && is_array( $intent['margin'] ) ) {
			$my                              = isset( $intent['margin']['y'] ) ? (int) $intent['margin']['y'] : 0;
			$mx                              = isset( $intent['margin']['x'] ) ? (int) $intent['margin']['x'] : $my;
			$by_type['styble/advanced-text'] = array_merge(
				isset( $by_type['styble/advanced-text'] ) && is_array( $by_type['styble/advanced-text'] ) ? $by_type['styble/advanced-text'] : array(),
				array( 'advancedTextMargin' => self::padding( $my, $mx ) )
			);
		}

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
			foreach ( array( 'background', 'color', 'border', 'buttonColor', 'buttonBackground' ) as $ik ) {
				if ( empty( $data['intent'][ $ik ] ) ) {
					continue;
				}
				if ( 'border' === $ik && 'none' === $data['intent'][ $ik ] ) {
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
			foreach ( array( 'padding', 'margin' ) as $sk ) {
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
			if ( in_array( $key, array( 'advancedTextColor', 'btnTextColor', 'btnIconColor', 'listTextColor', 'iconListIconColor', 'iconColor', 'separatorLabelColor', 'captionColor' ), true ) ) {
				$out[ $key ] = self::sanitize_color( is_scalar( $value ) ? (string) $value : '' );
				continue;
			}
			if ( 'showBg' === $key ) {
				$out[ $key ] = (bool) $value;
				continue;
			}
			if ( in_array( $key, array( 'advancedTextBg', 'textFillBg', 'subHeadingBg' ), true ) && is_array( $value ) ) {
				$out[ $key ] = self::sanitize_background( $value );
				continue;
			}
			if ( 'btnBg' === $key && is_array( $value ) ) {
				$out[ $key ] = self::sanitize_simple_bg( $value );
				continue;
			}
			if ( in_array( $key, array( 'horizontalGap', 'verticalGap' ), true ) && is_array( $value ) ) {
				$out[ $key ] = self::sanitize_responsive_number( $value );
				continue;
			}
			if ( 'sectionBg' === $key && is_array( $value ) ) {
				$out[ $key ] = self::sanitize_background( $value );
				continue;
			}
			if ( 'sectionBorder' === $key && is_array( $value ) ) {
				$out[ $key ] = self::sanitize_border( $value );
				continue;
			}
			if ( in_array( $key, array( 'sectionBorderWidth', 'sectionBorderRadius' ), true ) && is_array( $value ) ) {
				$out[ $key ] = self::sanitize_spacing_box( $value );
				continue;
			}
			if ( in_array( $key, array( 'sectionPadding', 'sectionMargin', 'textPadding', 'advancedTextMargin' ), true ) && is_array( $value ) ) {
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
	 * Sanitize Att_Utils::bg-shaped object.
	 *
	 * @param array<string, mixed> $value Value.
	 * @return array<string, string>
	 */
	private static function sanitize_simple_bg( array $value ) {
		$solid = self::sanitize_color( isset( $value['solid'] ) ? (string) $value['solid'] : ( isset( $value['solidColor'] ) ? (string) $value['solidColor'] : '' ) );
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
