<?php
/**
 * Content generation service.
 *
 * @package ShapedPlugin\StybleAI\Services
 */

namespace ShapedPlugin\StybleAI\Services;

use ShapedPlugin\StybleAI\Provider\Mock_Provider;
use ShapedPlugin\StybleAI\Provider\Provider_Resolver;
use ShapedPlugin\StybleAI\Sanitize;
use ShapedPlugin\StybleAI\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Content_Service class.
 */
class Content_Service {

	const ACTIONS = array( 'generate', 'rewrite', 'shorten', 'expand', 'tone' );
	const TONES   = array( 'professional', 'casual', 'bold', 'friendly' );

	/**
	 * Generate content fields.
	 *
	 * @param array<string, mixed> $request Request body.
	 * @return array<string, string>|\WP_Error
	 */
	public static function generate( array $request ) {
		$action = isset( $request['action'] ) ? sanitize_key( (string) $request['action'] ) : 'generate';
		if ( ! in_array( $action, self::ACTIONS, true ) ) {
			$action = 'generate';
		}

		$tone = isset( $request['tone'] ) ? sanitize_key( (string) $request['tone'] ) : 'professional';
		if ( ! in_array( $tone, self::TONES, true ) ) {
			$tone = 'professional';
		}

		// Preserve punctuation / meaning; sanitize_textarea_field is too aggressive for prompts.
		$prompt_raw = isset( $request['prompt'] ) ? (string) $request['prompt'] : '';
		$prompt     = Sanitize::truncate( self::clean_prompt( $prompt_raw ), 2000 );
		$locale     = isset( $request['locale'] ) ? sanitize_text_field( (string) $request['locale'] ) : 'en';

		$context = isset( $request['context'] ) && is_array( $request['context'] ) ? $request['context'] : array();
		$fields  = isset( $context['fields'] ) && is_array( $context['fields'] ) ? $context['fields'] : array();
		$fields  = array_values(
			array_filter(
				array_map( 'strval', $fields ),
				function ( $f ) {
					return in_array( $f, Sanitize::ALLOWED_CONTENT_KEYS, true );
				}
			)
		);

		// Infer fields from prompt only when the client did not specify them.
		if ( empty( $fields ) ) {
			$plan   = self::plan_from_prompt( $prompt );
			$fields = $plan['fields'];
		}
		if ( empty( $fields ) ) {
			$fields = array( 'heading' );
		}

		$current = isset( $context['current'] ) && is_array( $context['current'] ) ? $context['current'] : array();
		$excerpt = array();
		foreach ( $fields as $field ) {
			if ( isset( $current[ $field ] ) && is_scalar( $current[ $field ] ) ) {
				$excerpt[ $field ] = Sanitize::truncate( wp_strip_all_tags( (string) $current[ $field ] ), 280 );
			}
		}

		if ( 'generate' === $action && '' === trim( $prompt ) ) {
			return new \WP_Error(
				'styble_ai_prompt_required',
				__( 'Enter a prompt describing the copy you want.', 'styble-ai' ),
				array( 'status' => 400 )
			);
		}

		if ( 'generate' !== $action && '' === trim( $prompt ) && empty( $excerpt ) ) {
			return new \WP_Error(
				'styble_ai_content_required',
				__( 'Add a prompt or existing block text to rewrite.', 'styble-ai' ),
				array( 'status' => 400 )
			);
		}

		$settings = Settings::get();
		$mode     = (string) $settings['mode'];

		if ( 'mock' === $mode ) {
			return self::from_prompt( $prompt, $action, $tone, $fields, $excerpt );
		}

		$provider = Provider_Resolver::resolve();
		if ( is_wp_error( $provider ) ) {
			return $provider;
		}

		if ( $provider instanceof Mock_Provider ) {
			return self::from_prompt( $prompt, $action, $tone, $fields, $excerpt );
		}

		$topic  = self::topic_from_prompt( $prompt );
		$limits = self::parse_prompt( $prompt );
		$system = 'You write short marketing copy for WordPress Styble blocks. Reply with JSON only. '
			. 'Keys must be exactly a subset of: ' . implode( ', ', $fields ) . '. '
			. 'Styble Advanced Text: "heading" = Text (advancedTextContent). "subHeading" = Subheading only when requested. '
			. 'CRITICAL: If subHeading is in the keys, subHeading must be ONE short line and heading holds the full body. '
			. 'If subHeading is NOT in the keys, put ALL body copy in "heading". Never invent a subheading. '
			. 'CRITICAL: Base EVERY string on the TOPIC, not the layout instructions. '
			. 'Fulfill writing limits exactly when provided: sentences, words, paragraphs, characters. '
			. 'Never copy the user prompt. Ignore words like Hero, Advanced Buttons, image on the right — those are layout only. '
			. 'Never use placeholder brands like Styble, Acme, or generic “Build faster” filler unless the prompt asks for them. '
			. 'No markdown.';

		$user_payload = array(
			'action'  => $action,
			'tone'    => $tone,
			'locale'  => $locale,
			'prompt'  => $prompt,
			'topic'   => $topic,
			'limits'  => array(
				'sentences'  => (int) ( $limits['sentence_count'] ?? 0 ),
				'words'      => (int) ( $limits['word_count'] ?? 0 ),
				'paragraphs' => (int) ( $limits['paragraph_count'] ?? 0 ),
				'characters' => (int) ( $limits['character_count'] ?? 0 ),
				'form'       => (string) ( $limits['form'] ?? '' ),
			),
			'fields'  => $fields,
			'current' => $excerpt,
			'rules'   => array(
				'generate' => 'Write original copy ABOUT the topic. Honor limits.words / limits.sentences / limits.paragraphs / limits.characters when > 0. If only heading is requested, put all body text in heading.',
				'rewrite'  => 'Rewrite current toward the prompt topic and tone; keep limits.',
				'shorten'  => 'Shorten while staying on the prompt topic; respect word/character limits.',
				'expand'   => 'Expand while staying on the prompt topic; respect max word/character limits.',
				'tone'     => 'Restyle to tone; keep the prompt topic and limits.',
			),
		);

		$raw = $provider->complete(
			array(
				array(
					'role'    => 'system',
					'content' => $system,
				),
				array(
					'role'    => 'user',
					'content' => (string) wp_json_encode( $user_payload ),
				),
			),
			array(
				'task'        => 'content',
				'model'       => (string) $settings['model'],
				'max_tokens'  => 300,
				'temperature' => 0.5,
				'json_mode'   => true,
			)
		);

		if ( is_wp_error( $raw ) ) {
			return $raw;
		}

		$decoded = Sanitize::decode_json_object( $raw );
		if ( is_wp_error( $decoded ) ) {
			return self::from_prompt( $prompt, $action, $tone, $fields, $excerpt );
		}

		$out = Sanitize::content_fields( $decoded, $fields );
		if ( empty( $out ) || self::looks_like_generic_filler( $out ) ) {
			return self::from_prompt( $prompt, $action, $tone, $fields, $excerpt );
		}

		// Always enforce word / character / sentence limits from the prompt (LLM may ignore them).
		return self::enforce_prompt_limits( $out, $prompt, $tone );
	}

	/**
	 * Re-apply parsed word/character/sentence limits onto generated fields.
	 *
	 * @param array<string, string> $out    Fields.
	 * @param string                $prompt Prompt.
	 * @param string                $tone   Tone.
	 * @return array<string, string>
	 */
	public static function enforce_prompt_limits( array $out, $prompt, $tone = 'professional' ) {
		$parsed = self::parse_prompt( $prompt );
		$has    = ( ! empty( $parsed['word_count'] ) || ! empty( $parsed['character_count'] ) || ! empty( $parsed['sentence_count'] ) || ! empty( $parsed['paragraph_count'] ) );
		if ( ! $has ) {
			return $out;
		}
		$topic = $parsed['topic'] ? $parsed['topic'] : self::topic_from_prompt( $prompt );
		foreach ( array( 'heading', 'description', 'title' ) as $key ) {
			if ( empty( $out[ $key ] ) ) {
				continue;
			}
			// Rebuild body fields to exact limits; keep short titles unless they are the only body.
			if ( 'title' === $key && ! empty( $out['heading'] ) ) {
				continue;
			}
			$seed        = (string) $out[ $key ];
			$out[ $key ] = self::compose_for_limits( $topic, $parsed, $tone, 0, '', 'generate' );
			// If compose produced empty, fall back to fitting the LLM seed.
			if ( '' === trim( $out[ $key ] ) ) {
				$out[ $key ] = self::fit_text_to_parsed_limits( $seed, $parsed, $topic, $tone );
			}
		}
		return $out;
	}

	/**
	 * Fit existing text to parsed limits (exact words / chars).
	 *
	 * @param string               $text   Seed.
	 * @param array<string, mixed> $parsed Limits.
	 * @param string               $topic  Topic.
	 * @param string               $tone   Tone.
	 * @return string
	 */
	private static function fit_text_to_parsed_limits( $text, array $parsed, $topic, $tone ) {
		$text  = trim( (string) $text );
		$words = isset( $parsed['word_count'] ) ? (int) $parsed['word_count'] : 0;
		$chars = isset( $parsed['character_count'] ) ? (int) $parsed['character_count'] : 0;
		if ( $words > 0 ) {
			$text = self::fit_to_word_count( $text, $words, $topic, $tone );
		}
		if ( $chars > 0 ) {
			$text = self::fit_to_character_count( $text, $chars, $topic, $tone );
		}
		return $text;
	}

	/**
	 * Infer target + fields from prompt.
	 * Advanced Text: "heading" JSON key → Text (advancedTextContent); "subHeading" → Subheading.
	 * Default: Text only. Text + Subheading when asked. Text + Subheading + CTA → Info Box.
	 *
	 * @param string $prompt Prompt.
	 * @return array{target:string,fields:array<int,string>}
	 */
	public static function plan_from_prompt( $prompt ) {
		$p = strtolower( self::clean_prompt( $prompt ) );

		// "text" / "heading" both mean Advanced Text Text field.
		$wants_text = (bool) preg_match( '/\b(text|heading|headline|title|h1|h2)\b/i', $p );
		$wants_sub  = (bool) preg_match( '/\b(sub[-\s]?heading|sub[-\s]?head|subtitle|sub[-\s]?title)\b/i', $p );
		// Don't treat "Advanced Buttons" as a CTA / Info Box trigger.
		$wants_cta = (bool) preg_match( '/\b(cta|call[-\s]?to[-\s]?action|\bbtn\b)\b/i', $p );
		if ( ! $wants_cta && preg_match( '/\bbuttons?\b/i', $p ) && ! preg_match( '/\badvanced\s+buttons?\b/i', $p ) ) {
			$wants_cta = true;
		}

		if ( $wants_text && $wants_sub && $wants_cta ) {
			return array(
				'target' => 'info-box',
				'fields' => array( 'title', 'description', 'cta' ),
			);
		}

		if ( $wants_sub ) {
			return array(
				'target' => 'advanced-text',
				'fields' => array( 'heading', 'subHeading' ),
			);
		}

		return array(
			'target' => 'advanced-text',
			'fields' => array( 'heading' ),
		);
	}

	/**
	 * Default HTML tag for Advanced Text is always <p>.
	 * Only upgrade when the prompt explicitly asks for h1–h6.
	 *
	 * @param string $prompt Prompt.
	 * @return string
	 */
	public static function text_tag_from_prompt( $prompt ) {
		$p = strtolower( self::clean_prompt( $prompt ) );
		if ( preg_match( '/\b(h1|h2|h3|h4|h5|h6)\b/i', $p, $m ) ) {
			return strtolower( $m[1] );
		}
		return 'p';
	}

	/**
	 * Soft-clean prompt (keep meaning).
	 *
	 * @param string $prompt Raw.
	 * @return string
	 */
	public static function clean_prompt( $prompt ) {
		$prompt = wp_strip_all_tags( (string) $prompt );
		$prompt = preg_replace( '/\s+/u', ' ', $prompt );
		return trim( (string) $prompt );
	}

	/**
	 * Parse structured prompts for topic + writing limits.
	 * Supports sentences, words, paragraphs, characters — not only "N sentences".
	 *
	 * Examples:
	 * - "write a paragraph about Bangladesh independence within fifty words"
	 * - "Hero: Text about WWII with 3 sentences"
	 * - "about meal kits in 120 characters"
	 *
	 * @param string $prompt Prompt.
	 * @return array{
	 *   topic:string,
	 *   sentence_count:int,
	 *   word_count:int,
	 *   paragraph_count:int,
	 *   character_count:int,
	 *   form:string,
	 *   raw:string
	 * }
	 */
	public static function parse_prompt( $prompt ) {
		$raw = self::clean_prompt( $prompt );
		$raw = preg_replace( '/\s*Design:\s*.+$/iu', '', $raw );
		$raw = trim( (string) $raw );

		$num = self::count_token_re();

		$sentence_count  = 0;
		$word_count      = 0;
		$paragraph_count = 0;
		$character_count = 0;
		$form            = '';

		if ( preg_match( '/\b(paragraphs?|para)\b/iu', $raw ) ) {
			$form = 'paragraph';
		} elseif ( preg_match( '/\b(sentences?)\b/iu', $raw ) ) {
			$form = 'sentences';
		} elseif ( preg_match( '/\b(short\s+)?(phrase|headline|title|tagline)\b/iu', $raw ) ) {
			$form = 'title';
		}

		// Slash compounds first: "in 80 characters/words", "80 words/chars".
		// Prefer words when both are named (paragraph-scale); characters only when chars-only.
		if ( preg_match(
			'/\b(?:within|under|max(?:imum)?|up\s+to|no\s+more\s+than|at\s+most|about|around|in)\s+' . $num . '\s+(?:char(?:acter)?s?\s*\/\s*words?|words?\s*\/\s*char(?:acter)?s?)\b/iu',
			$raw,
			$m
		) || preg_match(
			'/\b' . $num . '\s+(?:char(?:acter)?s?\s*\/\s*words?|words?\s*\/\s*char(?:acter)?s?)\b/iu',
			$raw,
			$m
		) ) {
			$n = self::number_word_to_int( preg_replace( '/[-\s]+/', ' ', $m[1] ) );
			// Paragraph / body copy → word budget; tiny numbers still ok as words.
			$word_count = max( 1, min( 500, $n ) );
		}

		if ( $word_count < 1 && (
			preg_match( '/\b(?:within|under|max(?:imum)?|up\s+to|no\s+more\s+than|at\s+most|about|around|approx(?:imately)?|in)\s+' . $num . '\s+words?\b/iu', $raw, $m )
			|| preg_match( '/\b' . $num . '\s+words?\s+(?:max|maximum|limit|or\s+less|max\.?)\b/iu', $raw, $m )
			|| preg_match( '/\b(?:write|keep|limit(?:\s+to)?|use)\s+' . $num . '\s+words?\b/iu', $raw, $m )
			|| preg_match( '/\b' . $num . '\s*-?\s*word\b/iu', $raw, $m )
		) ) {
			$word_count = max( 1, min( 500, self::number_word_to_int( preg_replace( '/[-\s]+/', ' ', $m[1] ) ) ) );
		}

		// Characters only when not already resolved via slash → words.
		if ( $word_count < 1 && (
			preg_match( '/\b(?:within|under|max(?:imum)?|up\s+to|no\s+more\s+than|at\s+most|about|in)\s+' . $num . '\s+char(?:acter)?s?\b/iu', $raw, $m )
			|| preg_match( '/\b' . $num . '\s+char(?:acter)?s?\b/iu', $raw, $m )
		) ) {
			$character_count = max( 10, min( 2000, self::number_word_to_int( preg_replace( '/[-\s]+/', ' ', $m[1] ) ) ) );
		}

		if ( preg_match( '/\bwith\s+' . $num . '\s+sentences?\b/iu', $raw, $m )
			|| preg_match( '/\b(?:in|of|exactly|just|only)\s+' . $num . '\s+sentences?\b/iu', $raw, $m )
			|| preg_match( '/\bwrite\s+' . $num . '\s+sentences?\b/iu', $raw, $m )
			|| preg_match( '/\b' . $num . '\s+sentences?\b/iu', $raw, $m )
		) {
			$sentence_count = max( 1, min( 20, self::number_word_to_int( preg_replace( '/[-\s]+/', ' ', $m[1] ) ) ) );
			if ( '' === $form ) {
				$form = 'sentences';
			}
		}

		if ( preg_match( '/\b(?:write\s+)?(?:a|an|one)\s+paragraphs?\b/iu', $raw ) ) {
			$paragraph_count = 1;
			$form            = 'paragraph';
		} elseif ( preg_match( '/\b(?:write|in|with)\s+' . $num . '\s+paragraphs?\b/iu', $raw, $m )
			|| preg_match( '/\b' . $num . '\s+paragraphs?\b/iu', $raw, $m )
		) {
			$paragraph_count = max( 1, min( 6, self::number_word_to_int( preg_replace( '/[-\s]+/', ' ', $m[1] ) ) ) );
			$form            = 'paragraph';
		}

		$work   = $raw;
		$work   = preg_replace(
			'/\bwith\s+' . $num . '\s+sentences?\s+in\s+(?:the\s+)?(?:first|1st|second|2nd|third|3rd|fourth|4th|\d+|every).*$/iu',
			'',
			$work
		);
		$work   = preg_replace(
			'/\b(?:and\s+)?(?:the\s+)?(?:first|1st|second|2nd|third|3rd|fourth|4th|\d+)(?:\s*,\s*|\s+and\s+(?:the\s+)?)+\s*columns?\s+(?:will\s+be|with|get|:)\s*' . $num . '\s+sentences?\b/iu',
			'',
			$work
		);
		$strips = array(
			// Slash compounds before single-unit strips.
			'/\b(?:within|under|max(?:imum)?|up\s+to|no\s+more\s+than|at\s+most|about|around|in)\s+' . $num . '\s+(?:char(?:acter)?s?\s*\/\s*words?|words?\s*\/\s*char(?:acter)?s?)\b/iu',
			'/\b' . $num . '\s+(?:char(?:acter)?s?\s*\/\s*words?|words?\s*\/\s*char(?:acter)?s?)\b/iu',
			'/\b(?:within|under|max(?:imum)?|up\s+to|no\s+more\s+than|at\s+most|about|around|approx(?:imately)?|in)\s+' . $num . '\s+words?\b/iu',
			'/\b' . $num . '\s+words?\s+(?:max|maximum|limit|or\s+less)\b/iu',
			'/\b(?:write|keep|limit(?:\s+to)?|use)\s+' . $num . '\s+words?\b/iu',
			'/\b' . $num . '\s*-?\s*word\b/iu',
			'/\b(?:within|under|max(?:imum)?|up\s+to|no\s+more\s+than|at\s+most|about|in)\s+' . $num . '\s+char(?:acter)?s?\b/iu',
			'/\b' . $num . '\s+char(?:acter)?s?\b/iu',
			'/\bwith\s+' . $num . '\s+sentences?\b/iu',
			'/\b(?:in|of|exactly|just|only)\s+' . $num . '\s+sentences?\b/iu',
			'/\bwrite\s+' . $num . '\s+sentences?\b/iu',
			'/\b' . $num . '\s+sentences?\b/iu',
			'/\b(?:write\s+)?(?:a|an|one)\s+paragraphs?\b/iu',
			'/\b(?:write|in|with)\s+' . $num . '\s+paragraphs?\b/iu',
			'/\b' . $num . '\s+paragraphs?\b/iu',
			'/\bwrite\s+(?:me\s+)?(?:a|an|some|the)\s+/iu',
			'/\bplease\s+/iu',
			'/\/\s*(?:words?|char(?:acter)?s?)\b/iu',
		);
		foreach ( $strips as $re ) {
			$work = preg_replace( $re, ' ', $work );
		}
		$work = preg_replace( '/\s+/u', ' ', (string) $work );
		$work = trim( (string) $work, " \t.,;:—–-/" );

		$topic = '';
		if ( preg_match( '/\babout\s+(.+?)(?=\s+faqs?\b|\s+in\s+(?:an?\s+|\d+)|\s+with\s+\d|\s+within\b|\s+under\b|\s+on\s+the\s+(?:left|right|top)\b|\s*[—.–]|\s+keep\s+the\b|\s+using\b|$)/iu', $work, $m ) ) {
			$topic = trim( $m[1] );
		} elseif ( preg_match( '/\babout\s+(.+)$/iu', $work, $m ) ) {
			$topic = trim( $m[1] );
		} elseif ( preg_match( '/\bon\s+(.+)$/iu', $work, $m ) && ! preg_match( '/\bon the (?:right|left|top)\b/iu', $work ) ) {
			$topic = trim( $m[1] );
		} elseif ( preg_match( '/[—–-]\s*(?:about\s+)?(.+)$/iu', $work, $m ) ) {
			$topic = trim( $m[1] );
		} else {
			$topic = $work;
		}

		$topic = preg_replace( '/\s+focusing on\s+.+$/iu', '', (string) $topic );
		$topic = preg_replace( '/\s+—\s*column\s+\d+.*$/iu', '', (string) $topic );
		$topic = preg_replace(
			'/\b(?:background|bg|text|heading|border|color)\s+(?:will\s+be|should\s+be|to|:|=|be)\s+.+$/iu',
			'',
			(string) $topic
		);
		$topic = preg_replace(
			'/\b(?:blue|sky|navy|red|green|teal|orange|purple|pink|yellow|black|white|gray|grey)\s+(?:background|bg|text|color)\b.*$/iu',
			'',
			(string) $topic
		);
		$topic = preg_replace( '/^(?:a|an|the|some)\s+(?:short\s+)?(?:paragraph|sentence|text|copy|article)\s+/iu', '', (string) $topic );
		// Leftover limit crumbs: "/words", "80 words", trailing slashes.
		$topic = preg_replace( '/(?:^|\s)\/?\s*(?:words?|char(?:acter)?s?)\s*$/iu', '', (string) $topic );
		$topic = preg_replace( '/\s+' . $num . '\s*$/iu', '', (string) $topic );
		$topic = trim( (string) $topic, " \t.,;:—–-/" );

		$topic = self::strip_layout_vocab( $topic );
		$topic = self::normalize_topic( $topic );

		if ( '' === $topic ) {
			$topic = self::strip_layout_vocab( $work );
			$topic = self::normalize_topic( $topic );
		}

		return array(
			'topic'           => $topic,
			'sentence_count'  => $sentence_count,
			'word_count'      => $word_count,
			'paragraph_count' => $paragraph_count,
			'character_count' => $character_count,
			'form'            => $form,
			'raw'             => $raw,
		);
	}

	/**
	 * Map ordinal / digit to 1-based column index.
	 *
	 * @param string $word Ordinal or digit.
	 * @return int 0 if unknown.
	 */
	private static function ordinal_to_column( $word ) {
		$w   = strtolower( trim( (string) $word ) );
		$map = array(
			'first'  => 1,
			'1st'    => 1,
			'1'      => 1,
			'second' => 2,
			'2nd'    => 2,
			'2'      => 2,
			'third'  => 3,
			'3rd'    => 3,
			'3'      => 3,
			'fourth' => 4,
			'4th'    => 4,
			'4'      => 4,
			'fifth'  => 5,
			'5th'    => 5,
			'5'      => 5,
			'sixth'  => 6,
			'6th'    => 6,
			'6'      => 6,
		);
		return isset( $map[ $w ] ) ? (int) $map[ $w ] : 0;
	}

	/**
	 * Per-column sentence counts from the user prompt (dynamic).
	 *
	 * Examples:
	 * - "10 sentences in every column" → [10,10,10]
	 * - "10 sentences in first column and second and third column will be 5 sentence" → [10,5,5]
	 * - "with 10 sentences" (no per-column) → [10,10,…] for all columns
	 *
	 * @param string $prompt       Prompt.
	 * @param int    $num_columns  Column count.
	 * @return array<int, int>
	 */
	public static function column_sentence_counts( $prompt, $num_columns ) {
		$raw         = strtolower( self::clean_prompt( $prompt ) );
		$num_columns = max( 1, min( 6, (int) $num_columns ) );
		$counts      = array_fill( 0, $num_columns, 0 );
		$num_re      = '(\d+|one|two|three|four|five|six|seven|eight|nine|ten)';
		$ord_re      = '(first|1st|second|2nd|third|3rd|fourth|4th|fifth|5th|sixth|6th|\d+)';

		// N sentences in every column.
		if ( preg_match( '/\b' . $num_re . '\s+sentences?\s+in\s+every\s+column\b/u', $raw, $m ) ) {
			$n = max( 1, min( 10, self::number_word_to_int( $m[1] ) ) );
			return array_fill( 0, $num_columns, $n );
		}

		// "10 sentences in first column"
		if ( preg_match_all( '/\b' . $num_re . '\s+sentences?\s+in\s+(?:the\s+)?' . $ord_re . '(?:\s+column)?\b/u', $raw, $all, PREG_SET_ORDER ) ) {
			foreach ( $all as $m ) {
				$col = self::ordinal_to_column( $m[2] );
				if ( $col >= 1 && $col <= $num_columns ) {
					$counts[ $col - 1 ] = max( 1, min( 10, self::number_word_to_int( $m[1] ) ) );
				}
			}
		}

		// "second and third column will be 5 sentence"
		if ( preg_match_all(
			'/((?:(?:the\s+)?' . $ord_re . '(?:\s*,\s*|\s+and\s+(?:the\s+)?)*)+)\s+columns?\s+(?:will\s+be|with|get|:)\s*' . $num_re . '\s+sentences?/u',
			$raw,
			$all,
			PREG_SET_ORDER
		) ) {
			foreach ( $all as $m ) {
				$n = max( 1, min( 10, self::number_word_to_int( $m[ count( $m ) - 1 ] ) ) );
				if ( preg_match_all( '/' . $ord_re . '/u', $m[1], $ords ) ) {
					foreach ( $ords[1] as $o ) {
						$col = self::ordinal_to_column( $o );
						if ( $col >= 1 && $col <= $num_columns ) {
							$counts[ $col - 1 ] = $n;
						}
					}
				}
			}
		}

		// "first column: 10 sentences" / "column 2 with 5 sentences"
		if ( preg_match_all(
			'/\b(?:column\s+)?' . $ord_re . '(?:\s+column)?\s*(?::|with|gets?|has)\s*' . $num_re . '\s+sentences?\b/u',
			$raw,
			$all,
			PREG_SET_ORDER
		) ) {
			foreach ( $all as $m ) {
				$col = self::ordinal_to_column( $m[1] );
				if ( $col >= 1 && $col <= $num_columns ) {
					$counts[ $col - 1 ] = max( 1, min( 10, self::number_word_to_int( $m[2] ) ) );
				}
			}
		}

		$global = 0;
		if ( preg_match( '/\bwith\s+' . $num_re . '\s+sentences?\b/u', $raw, $m ) ) {
			$global = max( 1, min( 10, self::number_word_to_int( $m[1] ) ) );
		}

		$any = false;
		foreach ( $counts as $c ) {
			if ( $c > 0 ) {
				$any = true;
				break;
			}
		}
		if ( ! $any ) {
			$fill = $global > 0 ? $global : 2;
			return array_fill( 0, $num_columns, $fill );
		}

		$fill = $global > 0 ? $global : 2;
		for ( $i = 0; $i < $num_columns; $i++ ) {
			if ( $counts[ $i ] < 1 ) {
				$counts[ $i ] = $fill;
			}
		}
		return $counts;
	}

	/**
	 * Focus angle so each column feels different.
	 *
	 * @param string $topic Topic.
	 * @param int    $col_i 1-based column index.
	 * @return string
	 */
	private static function column_focus( $topic, $col_i ) {
		$col_i = max( 1, (int) $col_i );
		if ( 'World War II' === $topic ) {
			$angles = array(
				'causes and the outbreak of war',
				'major battles and military fronts',
				'civilians and the home front',
				'technology, industry, and codebreaking',
				'aftermath, peace, and lasting legacy',
				'leaders, alliances, and diplomacy',
			);
			return $angles[ ( $col_i - 1 ) % count( $angles ) ];
		}
		$angles = array(
			'key facts and overview',
			'people and everyday impact',
			'turning points and change',
			'lessons and lasting meaning',
			'details often overlooked',
			'why it still matters today',
		);
		return $angles[ ( $col_i - 1 ) % count( $angles ) ];
	}

	/**
	 * Extract topic from an instruction-style prompt.
	 *
	 * @param string $prompt Prompt.
	 * @return string
	 */
	public static function topic_from_prompt( $prompt ) {
		$parsed = self::parse_prompt( $prompt );
		return $parsed['topic'];
	}

	/**
	 * Remove layout/structure words so they never become visible copy.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function strip_layout_vocab( $text ) {
		$p = self::clean_prompt( $text );
		$p = preg_replace(
			'/^(please\s+)?(write|create|generate|make|draft|give me|come up with|produce)\s+/iu',
			'',
			$p
		);
		// Leading "Hero:" / "Section:" style labels.
		$p        = preg_replace( '/^(hero|section|layout|cta|features?|landing|faq|tabs?|accordion)\s*:\s*/iu', '', $p );
		$patterns = array(
			'/\badvanced\s+buttons?\b/iu',
			'/\badvanced\s+text\b/iu',
			'/\badvanced\s+tabs?\b/iu',
			'/\bicon\s*list\b/iu',
			'/\binfo\s*box(?:es)?\b/iu',
			'/\b(faq|faqs|accordion|checklist)\b/iu',
			'/\bfeature\s+cards?\b/iu',
			'/\b(responsive|two[-\s]?column|2[-\s]?col|mobile[-\s]?friendly)\b/iu',
			'/\b(image|img|photo|picture|visual)\s+(on\s+the\s+)?(right|left|top)\b/iu',
			'/\b(on\s+the\s+)?(right|left|top)\s+(image|img|photo|picture)\b/iu',
			'/\b(accordion|tabs?|list)\s+on\s+the\s+(left|right)\b/iu',
			'/\bon\s+the\s+(left|right|top)\b/iu',
			'/\bkeep\s+the\s+design\b.*$/iu',
			'/\b(clean|modern|minimal)\b/iu',
			'/\b(background|bg|text|heading|border)\s+(will\s+be|should\s+be|to|:|=|be)\s+\S+/iu',
			'/\b(blue|sky|navy|red|green|white|black|gray|grey)\s+(background|bg|text|color)\b/iu',
			'/\b(?:with|display|show)\s+(\d+|one|two|three|four|five|six|seven|eight|nine|ten)\s+(questions?|faqs?|items?|benefits?|tabs?|points?)\b/iu',
			'/\bfull[-\s]?width\b/iu',
			'/\b(two|2|three|3|four|4)\s+columns?\b/iu',
			'/\bequal\s+(feature\s+)?columns?\b/iu',
			'/\b(heading|headline|title|subheading|sub[-\s]?head|subtitle|copy|text|description|tagline|cta|button|buttons|hero|section|layout|design)\b/iu',
		);
		foreach ( $patterns as $rx ) {
			$p = preg_replace( $rx, ' ', $p );
		}
		$p = preg_replace( '/\s*,\s*/u', ' ', (string) $p );
		$p = preg_replace( '/\s+/u', ' ', (string) $p );
		return trim( (string) $p, " \t.,;:—–-" );
	}

	/**
	 * Normalize common topic phrases.
	 *
	 * @param string $topic Topic.
	 * @return string
	 */
	private static function normalize_topic( $topic ) {
		$t = trim( (string) $topic );
		if ( '' === $t ) {
			return '';
		}
		$lower = strtolower( $t );
		if ( preg_match( '/\b(second|2nd)\s+world\s+war(\s+(two|2|ii))?\b/i', $lower )
			|| preg_match( '/\bww\s*ii\b/i', $lower )
			|| preg_match( '/\bworld\s+war\s*(two|2|ii)\b/i', $lower ) ) {
			return 'World War II';
		}
		if ( preg_match( '/\b(first|1st)\s+world\s+war(\s+(one|1|i))?\b/i', $lower )
			|| preg_match( '/\bww\s*i\b/i', $lower ) ) {
			return 'World War I';
		}
		if ( preg_match( '/\bbangladesh\b.*\b(independence|liberation|1971)\b|\b(independence|liberation)\b.*\bbangladesh\b/i', $lower )
			|| preg_match( '/\bbangladeshi?\s+independence\b/i', $lower ) ) {
			return 'Bangladesh independence';
		}
		return self::sentence_case( $t );
	}

	/**
	 * Map number words / digits to int (supports common writing limits up to 500).
	 *
	 * @param string $word Digit or word.
	 * @return int
	 */
	private static function number_word_to_int( $word ) {
		$word = strtolower( trim( (string) $word ) );
		$word = str_replace( array( '-', '_' ), ' ', $word );
		$word = preg_replace( '/\s+/', ' ', $word );

		$map = array(
			'zero'          => 0,
			'one'           => 1,
			'two'           => 2,
			'three'         => 3,
			'four'          => 4,
			'five'          => 5,
			'six'           => 6,
			'seven'         => 7,
			'eight'         => 8,
			'nine'          => 9,
			'ten'           => 10,
			'eleven'        => 11,
			'twelve'        => 12,
			'thirteen'      => 13,
			'fourteen'      => 14,
			'fifteen'       => 15,
			'sixteen'       => 16,
			'seventeen'     => 17,
			'eighteen'      => 18,
			'nineteen'      => 19,
			'twenty'        => 20,
			'thirty'        => 30,
			'forty'         => 40,
			'fifty'         => 50,
			'sixty'         => 60,
			'seventy'       => 70,
			'eighty'        => 80,
			'ninety'        => 90,
			'hundred'       => 100,
			'a hundred'     => 100,
			'one hundred'   => 100,
			'two hundred'   => 200,
			'three hundred' => 300,
			'four hundred'  => 400,
			'five hundred'  => 500,
		);
		if ( isset( $map[ $word ] ) ) {
			return $map[ $word ];
		}
		if ( preg_match( '/^(twenty|thirty|forty|fifty|sixty|seventy|eighty|ninety)\s+(one|two|three|four|five|six|seven|eight|nine)$/', $word, $m ) ) {
			return $map[ $m[1] ] + $map[ $m[2] ];
		}
		if ( preg_match( '/^(\d{1,4})$/', $word, $m ) ) {
			return max( 0, min( 2000, (int) $m[1] ) );
		}
		return max( 0, (int) $word );
	}

	/**
	 * Regex fragment for a count token (digit or number-word).
	 *
	 * @return string
	 */
	private static function count_token_re() {
		return '(\d{1,4}|a\s+hundred|one\s+hundred|two\s+hundred|three\s+hundred|four\s+hundred|five\s+hundred|twenty[-\s]?one|twenty[-\s]?two|twenty[-\s]?three|twenty[-\s]?four|twenty[-\s]?five|twenty[-\s]?six|twenty[-\s]?seven|twenty[-\s]?eight|twenty[-\s]?nine|thirty[-\s]?five|forty[-\s]?five|fifty[-\s]?five|zero|one|two|three|four|five|six|seven|eight|nine|ten|eleven|twelve|thirteen|fourteen|fifteen|sixteen|seventeen|eighteen|nineteen|twenty|thirty|forty|fifty|sixty|seventy|eighty|ninety|hundred)';
	}

	/**
	 * Public wrapper for layout recipe counts.
	 *
	 * @param string $word Digit or word.
	 * @return int
	 */
	public static function number_word_to_int_public( $word ) {
		return self::number_word_to_int( $word );
	}

	/**
	 * Build field values from the user prompt (mock + safe fallback).
	 * Visible copy is ABOUT the topic — never a paste of the prompt / layout words.
	 *
	 * @param string                $prompt  User prompt.
	 * @param string                $action  Action.
	 * @param string                $tone    Tone.
	 * @param array<int, string>    $fields  Requested fields.
	 * @param array<string, string> $current Current excerpt.
	 * @return array<string, string>
	 */
	public static function from_prompt( $prompt, $action, $tone, array $fields, array $current = array() ) {
		$prompt = self::clean_prompt( $prompt );
		$action = (string) $action;
		$tone   = (string) $tone;
		$parsed = self::parse_prompt( $prompt );
		$topic  = $parsed['topic'];

		if ( '' === $topic ) {
			foreach ( array( 'heading', 'title', 'description', 'subHeading' ) as $key ) {
				if ( ! empty( $current[ $key ] ) ) {
					$topic = wp_strip_all_tags( (string) $current[ $key ] );
					break;
				}
			}
		}
		if ( '' === $topic ) {
			$topic = __( 'Untitled section', 'styble-ai' );
		}

		$cta   = self::shape_cta( $topic, $tone, $current );
		$badge = self::shape_badge( $topic, $current );

		$offset = 0;
		$focus  = '';
		if ( preg_match( '/column\s+(\d+)/i', $prompt, $col_m ) ) {
			$offset = ( max( 1, (int) $col_m[1] ) - 1 ) * 3;
		}
		if ( preg_match( '/focusing on\s+(.+?)(?:\s+with\s+\d+\s+sentences?)?(?:\s+within\b|\s+—|\s+-|$)/iu', $prompt, $f_m ) ) {
			$focus = trim( $f_m[1] );
		}

		$wants_sub = in_array( 'subHeading', $fields, true );
		// Honor word / sentence / paragraph / character limits from the prompt.
		$heading = self::compose_for_limits( $topic, $parsed, $tone, $offset, $focus, $action );
		$body    = '';

		if ( $wants_sub ) {
			$body = self::compose_one_line_subheading( $topic, $tone );
		}

		$heading = self::ensure_not_prompt_echo( $heading, $prompt, $topic, 'heading' );
		if ( $wants_sub ) {
			$body = self::ensure_not_prompt_echo( $body, $prompt, $topic, 'body' );
			$body = self::limit_to_words( $body, 14 );
			if ( false !== strpos( $body, '. ' ) ) {
				$body = trim( explode( '. ', $body )[0] ) . '.';
			}
		}

		$pool = array(
			'heading'     => $heading,
			'subHeading'  => $body,
			'title'       => Sanitize::truncate( self::compose_title( $topic ), 48 ),
			'description' => $wants_sub ? $body : $heading,
			'cta'         => $cta,
			'badge'       => $badge,
		);

		$out = array();
		foreach ( $fields as $field ) {
			if ( isset( $pool[ $field ] ) && '' !== (string) $pool[ $field ] ) {
				$out[ $field ] = wp_kses_post( $pool[ $field ] );
			}
		}
		return $out;
	}

	/**
	 * Compose copy that fulfills prompt limits (words, sentences, paragraphs, characters).
	 *
	 * @param string               $topic  Topic.
	 * @param array<string, mixed> $parsed From parse_prompt().
	 * @param string               $tone   Tone.
	 * @param int                  $offset Column offset.
	 * @param string               $focus  Focus angle.
	 * @param string               $action Action.
	 * @return string
	 */
	public static function compose_for_limits( $topic, array $parsed, $tone = 'professional', $offset = 0, $focus = '', $action = 'generate' ) {
		$sentences  = isset( $parsed['sentence_count'] ) ? (int) $parsed['sentence_count'] : 0;
		$words      = isset( $parsed['word_count'] ) ? (int) $parsed['word_count'] : 0;
		$paragraphs = isset( $parsed['paragraph_count'] ) ? (int) $parsed['paragraph_count'] : 0;
		$chars      = isset( $parsed['character_count'] ) ? (int) $parsed['character_count'] : 0;
		$form       = isset( $parsed['form'] ) ? (string) $parsed['form'] : '';

		// Decide how much to generate before applying hard caps.
		if ( $sentences > 0 ) {
			$n = $sentences;
		} elseif ( $paragraphs > 0 ) {
			$n = max( 2, $paragraphs * 3 );
		} elseif ( $words > 0 ) {
			// ~12–14 words per sentence → generate enough then trim.
			$n = max( 2, min( 20, (int) ceil( $words / 12 ) + 1 ) );
		} elseif ( 'paragraph' === $form ) {
			$n = 3;
		} elseif ( 'title' === $form ) {
			return self::compose_title( $topic );
		} elseif ( 'generate' === $action ) {
			$n = 2;
		} else {
			$n = 2;
		}

		if ( $paragraphs > 1 ) {
			$chunks = array();
			$per    = max( 2, (int) ceil( $n / $paragraphs ) );
			for ( $i = 0; $i < $paragraphs; $i++ ) {
				$chunks[] = self::compose_sentences( $topic, $per, $tone, $offset + ( $i * 3 ), $focus );
			}
			$text = implode( "\n\n", $chunks );
		} else {
			$text = self::compose_sentences( $topic, $n, $tone, $offset, $focus );
		}

		if ( $words > 0 ) {
			$text = self::fit_to_word_count( $text, $words, $topic, $tone, $offset, $focus );
		}
		if ( $chars > 0 ) {
			$text = self::fit_to_character_count( $text, $chars, $topic, $tone, $offset, $focus );
		}

		return trim( $text );
	}


	/**
	 * Fit text to an exact target word count (expand then hard-cut to N words).
	 *
	 * @param string $text   Seed text.
	 * @param int    $target Target words.
	 * @param string $topic  Topic.
	 * @param string $tone   Tone.
	 * @param int    $offset Offset.
	 * @param string $focus  Focus.
	 * @return string
	 */
	private static function fit_to_word_count( $text, $target, $topic, $tone, $offset = 0, $focus = '' ) {
		$target = max( 1, min( 500, (int) $target ) );
		$text   = trim( (string) $text );
		$count  = self::count_words( $text );

		$guard = 0;
		while ( $count < $target && $guard < 12 ) {
			$extra = self::compose_sentences( $topic, 3, $tone, $offset + $guard + 3, $focus );
			$text  = trim( $text . ' ' . $extra );
			$count = self::count_words( $text );
			++$guard;
		}

		return self::limit_to_words( $text, $target, true );
	}

	/**
	 * Fit text to an exact character budget (expand then cut).
	 *
	 * @param string $text   Seed.
	 * @param int    $target Target characters.
	 * @param string $topic  Topic.
	 * @param string $tone   Tone.
	 * @param int    $offset Offset.
	 * @param string $focus  Focus.
	 * @return string
	 */
	private static function fit_to_character_count( $text, $target, $topic, $tone, $offset = 0, $focus = '' ) {
		$target = max( 10, min( 2000, (int) $target ) );
		$text   = trim( (string) $text );

		$guard = 0;
		while ( self::count_chars( $text ) < $target && $guard < 12 ) {
			$extra = self::compose_sentences( $topic, 2, $tone, $offset + $guard + 2, $focus );
			$text  = trim( $text . ' ' . $extra );
			++$guard;
		}

		return self::limit_to_chars( $text, $target, true );
	}

	/**
	 * Count words in text.
	 *
	 * @param string $text Text.
	 * @return int
	 */
	public static function count_words( $text ) {
		$text = trim( wp_strip_all_tags( (string) $text ) );
		if ( '' === $text ) {
			return 0;
		}
		$parts = preg_split( '/\s+/u', $text );
		return is_array( $parts ) ? count( array_filter( $parts, 'strlen' ) ) : 0;
	}

	/**
	 * Count characters (Unicode-aware when mbstring is available).
	 *
	 * @param string $text Text.
	 * @return int
	 */
	public static function count_chars( $text ) {
		$text = (string) $text;
		if ( function_exists( 'mb_strlen' ) ) {
			return (int) mb_strlen( $text, 'UTF-8' );
		}
		return strlen( $text );
	}

	/**
	 * Limit to N words.
	 *
	 * @param string $text  Text.
	 * @param int    $max   Max words.
	 * @param bool   $exact When true, return exactly $max words.
	 * @return string
	 */
	public static function limit_to_words( $text, $max, $exact = false ) {
		$text = trim( (string) $text );
		$max  = max( 1, (int) $max );

		if ( false !== strpos( $text, "\n\n" ) && ! $exact ) {
			$paras  = preg_split( '/\n\s*\n/u', $text );
			$paras  = is_array( $paras ) ? array_values( array_filter( array_map( 'trim', $paras ) ) ) : array( $text );
			$n      = max( 1, count( $paras ) );
			$budget = $max;
			$out    = array();
			foreach ( $paras as $i => $para ) {
				$remaining_paras = $n - $i;
				$share           = ( 1 === $remaining_paras ) ? $budget : max( 1, (int) floor( $budget / $remaining_paras ) );
				$cut             = self::limit_to_words_flat( $para, $share, false );
				$used            = self::count_words( $cut );
				$budget          = max( 0, $budget - $used );
				if ( '' !== $cut ) {
					$out[] = $cut;
				}
				if ( $budget < 1 ) {
					break;
				}
			}
			return implode( "\n\n", $out );
		}

		return self::limit_to_words_flat( $text, $max, $exact );
	}

	/**
	 * Flat word limit (single paragraph).
	 *
	 * @param string $text  Text.
	 * @param int    $max   Max words.
	 * @param bool   $exact Exact count.
	 * @return string
	 */
	private static function limit_to_words_flat( $text, $max, $exact = false ) {
		$text  = trim( preg_replace( '/\s+/u', ' ', (string) $text ) );
		$max   = max( 1, (int) $max );
		$parts = preg_split( '/\s+/u', $text );
		if ( ! is_array( $parts ) ) {
			$parts = array();
		}
		$parts = array_values( array_filter( $parts, 'strlen' ) );

		if ( count( $parts ) > $max ) {
			$parts = array_slice( $parts, 0, $max );
		}

		if ( empty( $parts ) ) {
			return '';
		}

		$cut = implode( ' ', $parts );
		$cut = rtrim( $cut, '.,;: ' );

		if ( $exact ) {
			if ( ! preg_match( '/[.!?]$/u', $cut ) ) {
				$cut .= '.';
			}
			return $cut;
		}

		if ( ! preg_match( '/[.!?]$/u', $cut ) ) {
			if ( preg_match_all( '/[^.!?]+[.!?]+/u', $text, $all ) && ! empty( $all[0] ) ) {
				$built = '';
				foreach ( $all[0] as $sent ) {
					$candidate = trim( $built . ' ' . trim( $sent ) );
					if ( self::count_words( $candidate ) > $max ) {
						break;
					}
					$built = $candidate;
				}
				if ( '' !== $built && self::count_words( $built ) >= (int) max( 1, $max * 0.85 ) ) {
					return $built;
				}
			}
			return $cut . '.';
		}
		return $cut;
	}

	/**
	 * Limit to N characters.
	 *
	 * @param string $text  Text.
	 * @param int    $max   Max chars.
	 * @param bool   $exact Prefer filling up to $max.
	 * @return string
	 */
	public static function limit_to_chars( $text, $max, $exact = false ) {
		$text = trim( (string) $text );
		$max  = max( 10, (int) $max );
		$len  = self::count_chars( $text );
		if ( $len <= $max ) {
			return $text;
		}

		if ( function_exists( 'mb_substr' ) ) {
			$hard = mb_substr( $text, 0, $max, 'UTF-8' );
		} else {
			$hard = substr( $text, 0, $max );
		}

		$sp       = function_exists( 'mb_strrpos' ) ? mb_strrpos( $hard, ' ', 0, 'UTF-8' ) : strrpos( $hard, ' ' );
		$min_keep = $exact ? (int) max( 1, floor( $max * 0.92 ) ) : (int) max( 1, floor( $max * 0.5 ) );
		if ( false !== $sp && $sp >= $min_keep ) {
			$cut = function_exists( 'mb_substr' ) ? mb_substr( $hard, 0, $sp, 'UTF-8' ) : substr( $hard, 0, $sp );
		} else {
			// Exact mode: prefer filling the budget — hard cut, then trim partial glyph/space.
			$cut = rtrim( $hard );
		}

		$cut = rtrim( $cut, " \t.,;:" );
		if ( $exact && self::count_chars( $cut ) < $max ) {
			// Top up with characters from the original (may split a word) to hit the budget.
			$need = $max - self::count_chars( $cut );
			if ( $need > 0 && self::count_chars( $hard ) >= $max ) {
				$extra = function_exists( 'mb_substr' )
					? mb_substr( $hard, self::count_chars( $cut ), $need, 'UTF-8' )
					: substr( $hard, strlen( $cut ), $need );
				$cut   = rtrim( $cut . $extra, " \t" );
			}
		}
		if ( '' !== $cut && ! preg_match( '/[.!?]$/u', $cut ) && self::count_chars( $cut ) + 1 <= $max ) {
			$cut .= '.';
		}
		while ( self::count_chars( $cut ) > $max ) {
			$cut = function_exists( 'mb_substr' ) ? mb_substr( $cut, 0, $max, 'UTF-8' ) : substr( $cut, 0, $max );
			$cut = rtrim( $cut, " \t.,;:" );
			if ( self::count_chars( $cut ) <= $max ) {
				break;
			}
			$cut = function_exists( 'mb_substr' ) ? mb_substr( $cut, 0, -1, 'UTF-8' ) : substr( $cut, 0, -1 );
		}
		return $cut;
	}

	/**
	 * Re-attach word / paragraph / character limits onto a scoped content prompt.
	 *
	 * @param string               $scoped            Scoped prompt.
	 * @param array<string, mixed> $parsed            Original parse_prompt().
	 * @param bool                 $skip_sentence_dup When true, sentence count already in scoped.
	 * @return string
	 */
	private static function append_copy_limits( $scoped, array $parsed, $skip_sentence_dup = false ) {
		$scoped = (string) $scoped;
		if ( ! empty( $parsed['word_count'] ) ) {
			$scoped .= ' within ' . (int) $parsed['word_count'] . ' words';
		}
		if ( ! empty( $parsed['character_count'] ) ) {
			$scoped .= ' within ' . (int) $parsed['character_count'] . ' characters';
		}
		if ( ! empty( $parsed['paragraph_count'] ) ) {
			$scoped .= ' ' . (int) $parsed['paragraph_count'] . ' paragraphs';
		} elseif ( ! empty( $parsed['form'] ) && 'paragraph' === $parsed['form'] && empty( $parsed['sentence_count'] ) ) {
			$scoped .= ' a paragraph';
		}
		if ( ! $skip_sentence_dup && ! empty( $parsed['sentence_count'] ) ) {
			$scoped .= ' with ' . (int) $parsed['sentence_count'] . ' sentences';
		}
		return $scoped;
	}

	/**
	 * Fill layout text fields from the prompt topic.
	 *
	 * @param array<string, mixed> $layout     Layout.
	 * @param string               $prompt     Prompt.
	 * @param string               $tone       Tone.
	 * @param bool                 $only_empty When true, keep non-empty model copy (LLM path).
	 * @return array<string, mixed>
	 */
	public static function enrich_layout_copy( array $layout, $prompt, $tone = 'professional', $only_empty = false ) {
		$prompt = self::clean_prompt( $prompt );
		if ( '' === $prompt ) {
			return $layout;
		}

		$tone       = in_array( $tone, self::TONES, true ) ? $tone : 'professional';
		$wants_sub  = (bool) preg_match( '/\b(sub[-\s]?heading|sub[-\s]?head|subtitle|sub[-\s]?title)\b/i', $prompt );
		$parsed     = self::parse_prompt( $prompt );
		$topic      = $parsed['topic'] ? $parsed['topic'] : $prompt;
		$columns    = isset( $layout['columns'] ) && is_array( $layout['columns'] ) ? $layout['columns'] : array();
		$col_total  = max( 1, count( $columns ) );
		$col_counts = self::column_sentence_counts( $prompt, $col_total );
		$out_cols   = array();
		$col_i      = 0;

		foreach ( $columns as $col ) {
			++$col_i;
			$blocks_in = isset( $col['blocks'] ) && is_array( $col['blocks'] ) ? $col['blocks'] : array();
			$blocks    = array();

			$text_total = 0;
			foreach ( $blocks_in as $b ) {
				if ( is_array( $b ) && 'advanced-text' === sanitize_key( (string) ( $b['type'] ?? '' ) ) ) {
					++$text_total;
				}
			}

			$text_in_col = 0;
			$n_for_col   = isset( $col_counts[ $col_i - 1 ] ) ? (int) $col_counts[ $col_i - 1 ] : 2;
			$focus       = self::column_focus( $topic, $col_i );

			foreach ( $blocks_in as $block ) {
				if ( ! is_array( $block ) ) {
					continue;
				}
				$type = isset( $block['type'] ) ? sanitize_key( (string) $block['type'] ) : '';
				if ( 'advanced-text' === $type ) {
					$existing = isset( $block['advancedTextContent'] ) ? trim( wp_strip_all_tags( (string) $block['advancedTextContent'] ) ) : '';
					if ( $only_empty && '' !== $existing && ! self::is_layout_placeholder_text( $existing ) ) {
						$blocks[] = $block;
						continue;
					}
					++$text_in_col;
					$n = $n_for_col;
					if ( $text_total > 1 && 1 === $text_in_col ) {
						// Title line inside a multi-text column.
						$n = 0;
					} elseif ( $n < 1 ) {
						$n = 1;
					}

					$scoped = 'about ' . $topic . ' focusing on ' . $focus;
					if ( $n > 0 ) {
						$scoped .= ' with ' . $n . ' sentences';
					}
					$scoped  = self::append_copy_limits( $scoped, $parsed, $n > 0 );
					$scoped .= ' — column ' . $col_i;
					if ( $text_total > 1 && $text_in_col > 1 ) {
						$scoped .= ' body';
					}

					$want = array( 'heading' );
					if ( $wants_sub && ( 1 === $text_total || $text_in_col > 1 ) ) {
						$want[] = 'subHeading';
					}
					$fields = self::from_prompt( $scoped, 'generate', $tone, $want, array() );
					if ( isset( $fields['heading'] ) ) {
						$block['advancedTextContent'] = $fields['heading'];
					}
					if ( in_array( 'subHeading', $want, true ) && isset( $fields['subHeading'] ) ) {
						$block['subHeadingContent']  = $fields['subHeading'];
						$block['subHeading']         = true;
						$block['subHeadingPosition'] = 'top';
						$block['subHeadingHTMLTag']  = 'h4';
					} else {
						$block['subHeading']        = false;
						$block['subHeadingContent'] = '';
					}
					$block['textHTMLTag'] = self::text_tag_from_prompt( $prompt );
				} elseif ( in_array( $type, array( 'advanced-button', 'advanced-buttons', 'button' ), true ) ) {
					$existing_cta = isset( $block['labelText'] ) ? trim( (string) $block['labelText'] ) : '';
					if ( ! ( $only_empty && '' !== $existing_cta && ! self::is_layout_placeholder_text( $existing_cta ) ) ) {
						$fields = self::from_prompt( $prompt, 'generate', $tone, array( 'cta' ), array() );
						if ( ! empty( $fields['cta'] ) ) {
							$block['labelText'] = $fields['cta'];
						}
					}
					$block['type'] = 'advanced-buttons';
				} elseif ( 'icon-list' === $type ) {
					$block = self::enrich_icon_list_block( $block, $topic, $tone, $only_empty );
				} elseif ( 'accordion' === $type ) {
					$block = self::enrich_accordion_block( $block, $topic, $tone, $only_empty );
				} elseif ( 'advanced-tabs' === $type ) {
					$block = self::enrich_tabs_block( $block, $topic, $tone, $prompt, $only_empty );
				} elseif ( 'info-box' === $type ) {
					$block = self::enrich_info_box_block( $block, $topic, $tone, $col_i, $only_empty );
				}
				$blocks[] = $block;
			}
			$out_cols[] = array( 'blocks' => $blocks );
		}

		$layout['columns'] = $out_cols;
		return $layout;
	}

	/**
	 * Whether text looks like a composer / fixture placeholder.
	 *
	 * @param string $text Text.
	 * @return bool
	 */
	private static function is_layout_placeholder_text( $text ) {
		$t = strtolower( trim( (string) $text ) );
		if ( '' === $t ) {
			return true;
		}
		return (bool) preg_match(
			'/^(section title|content|learn more|get started|question\s*\d*|answer\s*\d*|benefit\s*\d*|feature(\s+(one|two|three))?|why choose us|frequently asked|explore the topics|build faster with styble|short description)/i',
			$t
		);
	}

	/**
	 * Fill icon-list item texts from topic.
	 *
	 * @param array<string, mixed> $block      Block.
	 * @param string               $topic      Topic.
	 * @param string               $tone       Tone.
	 * @param bool                 $only_empty Skip filled items.
	 * @return array<string, mixed>
	 */
	private static function enrich_icon_list_block( array $block, $topic, $tone, $only_empty = false ) {
		$items_in = isset( $block['items'] ) && is_array( $block['items'] ) ? $block['items'] : array();
		$items    = array();
		$i        = 0;
		foreach ( $items_in as $item ) {
			++$i;
			$existing = isset( $item['listText'] ) ? trim( (string) $item['listText'] ) : '';
			if ( $only_empty && '' !== $existing && ! self::is_layout_placeholder_text( $existing ) ) {
				$items[] = array( 'listText' => $existing );
				continue;
			}
			$focus   = self::column_focus( $topic, $i );
			$line    = self::compose_title( $topic . ' — ' . $focus );
			$items[] = array( 'listText' => self::truncate_words( $line, 56 ) );
		}
		if ( empty( $items ) ) {
			$items[] = array( 'listText' => self::compose_title( $topic ) );
		}
		$block['items'] = $items;
		unset( $tone );
		return $block;
	}

	/**
	 * Fill accordion FAQ titles + answers.
	 *
	 * @param array<string, mixed> $block      Block.
	 * @param string               $topic      Topic.
	 * @param string               $tone       Tone.
	 * @param bool                 $only_empty Skip filled items.
	 * @return array<string, mixed>
	 */
	private static function enrich_accordion_block( array $block, $topic, $tone, $only_empty = false ) {
		$items_in = isset( $block['items'] ) && is_array( $block['items'] ) ? $block['items'] : array();
		$items    = array();
		$i        = 0;
		$starters = array( 'What is', 'How does', 'Why choose', 'When should', 'Who can use', 'Where can I', 'Can I', 'Do you' );
		foreach ( $items_in as $item ) {
			++$i;
			$ex_title = isset( $item['title'] ) ? trim( (string) $item['title'] ) : '';
			$ex_body  = isset( $item['content'] ) ? trim( wp_strip_all_tags( (string) $item['content'] ) ) : '';
			if ( $only_empty && '' !== $ex_title && ! self::is_layout_placeholder_text( $ex_title ) && '' !== $ex_body && ! self::is_layout_placeholder_text( $ex_body ) ) {
				$items[] = array(
					'title'   => $ex_title,
					'content' => $ex_body,
				);
				continue;
			}
			$focus   = self::column_focus( $topic, $i );
			$q       = $starters[ ( $i - 1 ) % count( $starters ) ] . ' ' . lcfirst( self::compose_title( $focus ) ) . '?';
			$a       = self::compose_sentences( $topic, 2, $tone, $i, $focus );
			$items[] = array(
				'title'   => self::truncate_words( $q, 72 ),
				'content' => $a,
			);
		}
		if ( empty( $items ) ) {
			$items[] = array(
				'title'   => 'What should I know about ' . lcfirst( self::compose_title( $topic ) ) . '?',
				'content' => self::compose_sentences( $topic, 2, $tone ),
			);
		}
		$block['items'] = $items;
		return $block;
	}

	/**
	 * Fill tab pane copy (keep explicit labels when provided).
	 *
	 * @param array<string, mixed> $block      Block.
	 * @param string               $topic      Topic.
	 * @param string               $tone       Tone.
	 * @param string               $prompt     Prompt.
	 * @param bool                 $only_empty Skip filled panes.
	 * @return array<string, mixed>
	 */
	private static function enrich_tabs_block( array $block, $topic, $tone, $prompt, $only_empty = false ) {
		$labels    = isset( $block['tabLabels'] ) && is_array( $block['tabLabels'] ) ? $block['tabLabels'] : array();
		$panes     = isset( $block['panes'] ) && is_array( $block['panes'] ) ? $block['panes'] : array();
		$out_panes = array();
		foreach ( $labels as $idx => $label ) {
			$label     = sanitize_text_field( (string) $label );
			$pane      = isset( $panes[ $idx ] ) && is_array( $panes[ $idx ] ) ? $panes[ $idx ] : array( 'blocks' => array() );
			$inner     = isset( $pane['blocks'] ) && is_array( $pane['blocks'] ) ? $pane['blocks'] : array();
			$body      = self::compose_sentences( $topic, 2, $tone, $idx + 1, $label );
			$has_text  = false;
			$new_inner = array();
			foreach ( $inner as $ib ) {
				if ( ! is_array( $ib ) ) {
					continue;
				}
				if ( 'advanced-text' === sanitize_key( (string) ( $ib['type'] ?? '' ) ) ) {
					$existing = isset( $ib['advancedTextContent'] ) ? trim( wp_strip_all_tags( (string) $ib['advancedTextContent'] ) ) : '';
					if ( ! ( $only_empty && '' !== $existing && ! self::is_layout_placeholder_text( $existing ) ) ) {
						$ib['advancedTextContent'] = $body;
					}
					$ib['subHeading']  = false;
					$ib['textHTMLTag'] = 'p';
					$has_text          = true;
				}
				$new_inner[] = $ib;
			}
			if ( ! $has_text ) {
				$new_inner[] = array(
					'type'                => 'advanced-text',
					'advancedTextContent' => $body,
					'textHTMLTag'         => 'p',
					'subHeading'          => false,
				);
			}
			$out_panes[] = array( 'blocks' => $new_inner );
		}
		$block['tabLabels'] = $labels;
		$block['panes']     = $out_panes;
		unset( $prompt );
		return $block;
	}

	/**
	 * Fill info-box title / description / CTA for feature cards.
	 *
	 * @param array<string, mixed> $block      Block.
	 * @param string               $topic      Topic.
	 * @param string               $tone       Tone.
	 * @param int                  $col_i      Column index.
	 * @param bool                 $only_empty Skip filled fields.
	 * @return array<string, mixed>
	 */
	private static function enrich_info_box_block( array $block, $topic, $tone, $col_i, $only_empty = false ) {
		$focus = self::column_focus( $topic, (int) $col_i );
		$title = isset( $block['title'] ) ? trim( (string) $block['title'] ) : '';
		$desc  = isset( $block['description'] ) ? trim( wp_strip_all_tags( (string) $block['description'] ) ) : '';
		$cta   = isset( $block['cta'] ) ? trim( (string) $block['cta'] ) : '';

		if ( ! ( $only_empty && '' !== $title && ! self::is_layout_placeholder_text( $title ) ) ) {
			$block['title'] = self::truncate_words( self::compose_title( $focus ), 48 );
		}
		if ( ! ( $only_empty && '' !== $desc && ! self::is_layout_placeholder_text( $desc ) ) ) {
			$block['description'] = self::compose_sentences( $topic, 2, $tone, $col_i, $focus );
		}
		if ( ! ( $only_empty && '' !== $cta && ! self::is_layout_placeholder_text( $cta ) ) ) {
			$cta_fields   = self::from_prompt( $topic, 'generate', $tone, array( 'cta' ), array() );
			$block['cta'] = ! empty( $cta_fields['cta'] ) ? $cta_fields['cta'] : 'Learn more';
		}
		$block['layoutType'] = isset( $block['layoutType'] ) ? $block['layoutType'] : 'layout1';
		return $block;
	}

	/**
	 * Detect generic filler so we can fall back to prompt-based copy.
	 *
	 * @param array<string, string> $fields Fields.
	 * @return bool
	 */
	private static function looks_like_generic_filler( array $fields ) {
		$blob = strtolower( implode( ' ', $fields ) );
		return (bool) preg_match( '/build faster with styble|flexible gutenberg blocks|feature highlight|ship polished sections/i', $blob );
	}

	/**
	 * Shape heading from topic — short title ABOUT the topic (never the prompt).
	 *
	 * @param string                $topic   Topic.
	 * @param string                $action  Action.
	 * @param string                $tone    Tone.
	 * @param array<string, string> $current Current.
	 * @param string                $prompt  Original prompt.
	 * @return string
	 */
	private static function shape_heading( $topic, $action, $tone, array $current, $prompt ) {
		if ( 'generate' !== $action && ! empty( $current['heading'] ) && '' === trim( (string) $prompt ) ) {
			return self::sentence_case( wp_strip_all_tags( (string) $current['heading'] ) );
		}

		$title = self::compose_title( $topic );
		if ( 'shorten' === $action ) {
			$title = self::truncate_words( $title, 48 );
		}
		if ( 'expand' === $action && strlen( $title ) < 28 ) {
			$title = rtrim( $title, '.' ) . self::tone_tail( $tone, false );
		}
		if ( 'tone' === $action || 'rewrite' === $action ) {
			$title = self::apply_tone_prefix( $title, $tone );
		}

		return self::sentence_case( self::truncate_words( $title, 72 ) );
	}

	/**
	 * Shape body / subheading — original sentences about the topic.
	 *
	 * @param string                $topic   Topic.
	 * @param string                $action  Action.
	 * @param string                $tone    Tone.
	 * @param array<string, string> $current Current.
	 * @param int                   $count   Requested sentence count (0 = default 2).
	 * @return string
	 */
	private static function shape_body( $topic, $action, $tone, array $current, $count = 0 ) {
		if ( 'generate' !== $action ) {
			foreach ( array( 'subHeading', 'description' ) as $key ) {
				if ( ! empty( $current[ $key ] ) ) {
					$base = wp_strip_all_tags( (string) $current[ $key ] );
					if ( 'shorten' === $action ) {
						return self::sentence_case( self::truncate_words( $base, 90 ) );
					}
					if ( 'tone' === $action || 'rewrite' === $action ) {
						return self::apply_tone_prefix( self::sentence_case( $base ), $tone );
					}
					if ( 'expand' === $action ) {
						$count = max( 3, $count );
						return self::compose_sentences( $topic, $count, $tone );
					}
					return self::sentence_case( $base );
				}
			}
		}

		$n = $count > 0 ? $count : 2;
		if ( 'shorten' === $action ) {
			$n = 1;
		} elseif ( 'expand' === $action && $count < 1 ) {
			$n = 4;
		}

		return self::compose_sentences( $topic, $n, $tone );
	}

	/**
	 * Short one-line Subheading (never multi-sentence body).
	 *
	 * @param string $topic Topic.
	 * @param string $tone  Tone.
	 * @return string
	 */
	private static function compose_one_line_subheading( $topic, $tone ) {
		$title = self::compose_title( $topic );
		if ( 'World War II' === $topic ) {
			return 'A global conflict that reshaped the modern world';
		}
		if ( 'World War I' === $topic ) {
			return 'The war that redefined the twentieth century';
		}
		$line = $title;
		if ( strlen( $line ) < 28 ) {
			$line = 'A closer look at ' . lcfirst( $title );
		}
		if ( 'bold' === $tone ) {
			$line = $title . ' — worth remembering';
		} elseif ( 'friendly' === $tone ) {
			$line = 'Let’s explore ' . lcfirst( $title );
		} elseif ( 'casual' === $tone ) {
			$line = 'Quick intro to ' . lcfirst( $title );
		}
		return self::sentence_case( self::truncate_words( rtrim( $line, '.' ), 68 ) );
	}

	/**
	 * Short display title from topic.
	 *
	 * @param string $topic Topic.
	 * @return string
	 */
	private static function compose_title( $topic ) {
		$topic = trim( (string) $topic );
		if ( 'World War II' === $topic ) {
			return 'World War II';
		}
		if ( 'World War I' === $topic ) {
			return 'World War I';
		}
		// “X for Y” → keep as a product-style title.
		if ( preg_match( '/^(.+?)\s+for\s+(.+)$/iu', $topic, $m ) ) {
			return trim( $m[1] ) . ' for ' . trim( $m[2] );
		}
		if ( strlen( $topic ) <= 48 ) {
			return $topic;
		}
		return self::truncate_words( $topic, 48 );
	}

	/**
	 * Build N sentences about a topic (mock / fallback — never echoes the prompt).
	 * Varies by column offset and reshuffles so regenerates differ.
	 *
	 * @param string $topic  Topic.
	 * @param int    $count  Count 1–10.
	 * @param string $tone   Tone.
	 * @param int    $offset Rotate / vary bank for column.
	 * @param string $focus  Optional column focus angle.
	 * @return string
	 */
	private static function compose_sentences( $topic, $count, $tone, $offset = 0, $focus = '' ) {
		$count  = max( 1, min( 20, (int) $count ) );
		$offset = max( 0, (int) $offset );
		$bank   = self::topic_sentence_bank( $topic, $tone, $focus );
		$total  = count( $bank );
		if ( $total < 1 ) {
			return self::generic_topic_sentence( $topic, 1, $tone );
		}

		// Shuffle a working copy so each generate differs (still on-topic).
		$work = $bank;
		$seed = (int) ( microtime( true ) * 10000 ) + ( $offset * 97 );
		if ( function_exists( 'wp_rand' ) ) {
			$seed += (int) wp_rand( 1, 5000 );
		} else {
			$seed += (int) mt_rand( 1, 5000 );
		}
		mt_srand( $seed );
		for ( $i = $total - 1; $i > 0; $i-- ) {
			$j          = mt_rand( 0, $i );
			$tmp        = $work[ $i ];
			$work[ $i ] = $work[ $j ];
			$work[ $j ] = $tmp;
		}
		mt_srand();

		$out = array();
		for ( $i = 0; $i < $count; $i++ ) {
			$out[] = $work[ ( $i + $offset ) % $total ];
		}
		return implode( ' ', $out );
	}

	/**
	 * Curated / templated sentences for a topic (optionally angled by focus).
	 *
	 * @param string $topic Topic.
	 * @param string $tone  Tone.
	 * @param string $focus Focus angle.
	 * @return array<int, string>
	 */
	private static function topic_sentence_bank( $topic, $tone, $focus = '' ) {
		$focus = strtolower( trim( (string) $focus ) );

		if ( 'World War II' === $topic ) {
			$by_focus = array(
				'causes'     => array(
					'Rising tensions in the 1930s pushed nations toward open conflict.',
					'Aggressive expansion and broken treaties made peace harder to hold.',
					'Alliances formed as countries prepared for a wider war.',
					'Economic strain and political extremism fueled dangerous choices.',
					'Early invasions showed that diplomacy alone would not stop the crisis.',
					'Leaders misread each other’s limits until fighting spread across continents.',
					'Fear, ambition, and unresolved wounds from earlier wars collided.',
					'Neutral hopes faded as more borders came under threat.',
					'Mobilization turned regional disputes into a global emergency.',
					'The outbreak of World War II redrew the map of power overnight.',
				),
				'battles'    => array(
					'Major battles stretched from Europe to the Pacific and North Africa.',
					'Front lines shifted as armies adapted tactics under extreme pressure.',
					'Air, land, and sea campaigns decided supply lines and momentum.',
					'Hard-won victories came at a devastating human cost.',
					'Occupied territories became flashpoints for resistance and reprisal.',
					'Combined operations showed how allies could fight as one force.',
					'Turning-point campaigns changed who held the initiative.',
					'Soldiers faced weather, terrain, and technology as constant enemies.',
					'Intelligence and timing often mattered as much as firepower.',
					'Each front left scars that outlasted the ceasefire.',
				),
				'civilians'  => array(
					'Civilians endured rationing, blackouts, and constant uncertainty.',
					'Cities became targets, forcing families to rebuild again and again.',
					'Refugees crossed borders seeking safety from advancing armies.',
					'Women entered factories and farms to keep nations running.',
					'Children grew up with air-raid drills as part of daily life.',
					'Community networks shared scarce food, news, and hope.',
					'Propaganda shaped what people feared and what they believed.',
					'Quiet acts of courage kept neighborhoods standing.',
					'Loss was personal: letters stopped arriving, and homes disappeared.',
					'The home front proved that war is never only fought by soldiers.',
				),
				'technology' => array(
					'Radar, aircraft, and armor transformed how battles were planned.',
					'Codebreaking shortened campaigns by revealing enemy intentions.',
					'Industry scaled overnight to produce ships, planes, and munitions.',
					'Medical advances saved lives that earlier wars could not.',
					'Logistics became a weapon: fuel and food decided advances.',
					'New weapons raised ethical questions that still echo today.',
					'Scientists and engineers worked under secrecy and urgency.',
					'Communication networks linked distant fronts into one war.',
					'Innovation raced ahead of the rules meant to restrain it.',
					'Technology made victory possible — and destruction larger than ever.',
				),
				'aftermath'  => array(
					'Peace arrived with ruined cities and millions of displaced people.',
					'Trials and treaties tried to set a new standard for justice.',
					'International institutions formed to prevent another global collapse.',
					'Rebuilding took decades of labor, aid, and uneasy compromise.',
					'Borders changed, and so did the balance between superpowers.',
					'Memory work began in museums, memorials, and family stories.',
					'Veterans carried wounds that peacetime could not quickly heal.',
					'Economic recovery reshaped work, trade, and daily ambition.',
					'Human rights language grew from the lessons of catastrophe.',
					'The legacy of World War II still guides debates about war and peace.',
				),
				'leaders'    => array(
					'Wartime leaders made choices that shaped generations afterward.',
					'Alliances held through distrust, distance, and competing goals.',
					'Diplomacy continued even while battles raged on multiple fronts.',
					'Conferences set plans for both victory and the peace to follow.',
					'Public speeches aimed to steady fear and keep nations united.',
					'Command structures learned to coordinate across oceans.',
					'Political risk rose with every delayed or premature attack.',
					'Trust between partners was tested by setbacks and surprises.',
					'Strategy mixed idealism with cold calculations of power.',
					'Leadership in crisis revealed both resolve and costly mistakes.',
				),
			);

			$pick = 'causes';
			if ( false !== strpos( $focus, 'battle' ) || false !== strpos( $focus, 'military' ) || ( false !== strpos( $focus, 'front' ) && false === strpos( $focus, 'home' ) ) ) {
				$pick = 'battles';
			} elseif ( false !== strpos( $focus, 'civilian' ) || false !== strpos( $focus, 'home front' ) ) {
				$pick = 'civilians';
			} elseif ( false !== strpos( $focus, 'technolog' ) || false !== strpos( $focus, 'industry' ) || false !== strpos( $focus, 'code' ) ) {
				$pick = 'technology';
			} elseif ( false !== strpos( $focus, 'aftermath' ) || false !== strpos( $focus, 'legacy' ) || false !== strpos( $focus, 'peace' ) ) {
				$pick = 'aftermath';
			} elseif ( false !== strpos( $focus, 'leader' ) || false !== strpos( $focus, 'alliances' ) || false !== strpos( $focus, 'diplomacy' ) ) {
				$pick = 'leaders';
			} elseif ( false !== strpos( $focus, 'cause' ) || false !== strpos( $focus, 'outbreak' ) ) {
				$pick = 'causes';
			} else {
				// Rotate default banks by hashing focus+tone so columns differ.
				$keys = array_keys( $by_focus );
				$pick = $keys[ abs( crc32( $focus . $tone ) ) % count( $keys ) ];
			}
			return $by_focus[ $pick ];
		}

		if ( 'World War I' === $topic ) {
			return array(
				'World War I marked a turning point in modern warfare and global politics.',
				'Trenches, empires, and new weapons changed how nations fought and negotiated.',
				'Millions of lives were affected on the front lines and the home front.',
				'The war’s end redrew maps and planted seeds of later conflict.',
				'Alliances pulled distant countries into a single, grinding struggle.',
				'Industrial power decided who could sustain years of attrition.',
				'Armistice brought relief, but not an easy or lasting peace.',
				'Soldiers returned to societies forever changed by loss.',
				'Diplomacy after the fighting reshaped borders and blame.',
				'Remembering World War I still warns against unchecked rivalry.',
			);
		}

		if ( 'Bangladesh independence' === $topic ) {
			return array(
				'Bangladesh won independence in 1971 after a hard-fought liberation war.',
				'The struggle united people across the land in a demand for freedom and dignity.',
				'Language, culture, and self-rule stood at the heart of the movement.',
				'Millions endured sacrifice so a new nation could stand on its own.',
				'March 26 remains a day of pride, remembrance, and national resolve.',
				'Leaders and ordinary citizens alike shaped the path to sovereignty.',
				'Victory brought hope, rebuilding, and a lasting identity for Bangladesh.',
				'Stories of courage from 1971 still inspire new generations.',
				'Independence affirmed the right of the Bengali people to decide their future.',
				'The birth of Bangladesh remains a defining chapter in South Asian history.',
			);
		}

		$t    = $topic;
		$bank = array(
			self::sentence_case( $t ) . ' continues to shape how people learn, remember, and share ideas.',
			'Clear stories about ' . lcfirst( $t ) . ' help readers grasp what matters most.',
			'Key moments around ' . lcfirst( $t ) . ' show both challenge and resilience.',
			'Exploring ' . lcfirst( $t ) . ' reveals context that short headlines often miss.',
			'Communities still discuss ' . lcfirst( $t ) . ' because its impact remains visible.',
			'Facts and firsthand accounts make ' . lcfirst( $t ) . ' feel real, not distant.',
			'Understanding ' . lcfirst( $t ) . ' starts with simple, honest sentences.',
			'Each detail about ' . lcfirst( $t ) . ' builds a fuller picture for newcomers.',
			'Teachers and storytellers return to ' . lcfirst( $t ) . ' to spark curiosity.',
			'A thoughtful look at ' . lcfirst( $t ) . ' invites reflection long after reading.',
		);
		if ( $focus ) {
			array_unshift(
				$bank,
				self::sentence_case( 'This section focuses on ' . $focus . ' within ' . lcfirst( $t ) . '.' )
			);
		}
		if ( 'bold' === $tone ) {
			$bank[0] = self::sentence_case( $t ) . ' demands attention — and rewards it.';
		} elseif ( 'friendly' === $tone ) {
			$bank[0] = 'Let’s explore ' . lcfirst( $t ) . ' together, one clear idea at a time.';
		} elseif ( 'casual' === $tone ) {
			$bank[0] = 'Here’s a simple take on ' . lcfirst( $t ) . ' without the fluff.';
		}
		return $bank;
	}

	/**
	 * Extra sentence when count exceeds the bank.
	 *
	 * @param string $topic Topic.
	 * @param int    $n     Sentence index.
	 * @param string $tone  Tone.
	 * @return string
	 */
	private static function generic_topic_sentence( $topic, $n, $tone ) {
		$t = lcfirst( trim( (string) $topic ) );
		return self::sentence_case( 'Point ' . (int) $n . ' on ' . $t . ' adds another useful layer of context.' );
	}

	/**
	 * Replace echo of the full prompt with real topic copy.
	 *
	 * @param string $text   Candidate.
	 * @param string $prompt Prompt.
	 * @param string $topic  Topic.
	 * @param string $role   heading|body.
	 * @return string
	 */
	private static function ensure_not_prompt_echo( $text, $prompt, $topic, $role ) {
		$text   = trim( wp_strip_all_tags( (string) $text ) );
		$prompt = strtolower( self::clean_prompt( $prompt ) );
		$check  = strtolower( $text );
		$bad    = (
			$check === $prompt
			|| ( strlen( $prompt ) > 20 && false !== strpos( $check, 'hero:' ) )
			|| false !== strpos( $check, 'advanced buttons' )
			|| false !== strpos( $check, 'image on the right' )
			|| preg_match( '/\bwith\s+\d+\s+sentences?\b/i', $check )
			|| preg_match( '/\bwithin\s+\d+\s+words?\b/i', $check )
			|| preg_match( '/\bwrite\s+a\s+paragraph\b/i', $check )
		);
		if ( ! $bad ) {
			return $text;
		}
		if ( 'heading' === $role ) {
			$parsed          = self::parse_prompt( $prompt );
			$parsed['topic'] = $topic ? $topic : ( $parsed['topic'] ?? '' );
			return self::compose_for_limits( $parsed['topic'], $parsed, 'professional' );
		}
		return self::compose_one_line_subheading( $topic, 'professional' );
	}

	/**
	 * CTA from topic / tone.
	 *
	 * @param string                $topic   Topic.
	 * @param string                $tone    Tone.
	 * @param array<string, string> $current Current.
	 * @return string
	 */
	private static function shape_cta( $topic, $tone, array $current ) {
		if ( ! empty( $current['cta'] ) && '' === trim( $topic ) ) {
			return Sanitize::truncate( wp_strip_all_tags( (string) $current['cta'] ), 40 );
		}
		if ( preg_match( '/\b(get started|sign up|book now|buy now|try free|join now|learn more|contact us|subscribe|download)\b/i', $topic, $m ) ) {
			return self::sentence_case( $m[1] );
		}
		if ( preg_match( '/\b(war|history|museum|memorial)\b/i', $topic ) ) {
			return 'Explore history';
		}
		if ( preg_match( '/\b(coffee|food|shop|store|product)\b/i', $topic ) ) {
			return 'Shop now';
		}
		if ( preg_match( '/\b(course|class|yoga|studio|coach)\b/i', $topic ) ) {
			return 'Book a class';
		}
		if ( preg_match( '/\b(saas|software|app|platform|tool)\b/i', $topic ) ) {
			return 'Start free';
		}
		$map = array(
			'professional' => 'Learn more',
			'casual'       => 'Let’s go',
			'bold'         => 'Start now',
			'friendly'     => 'Say hello',
		);
		return isset( $map[ $tone ] ) ? $map[ $tone ] : 'Learn more';
	}

	/**
	 * Badge from topic.
	 *
	 * @param string                $topic   Topic.
	 * @param array<string, string> $current Current.
	 * @return string
	 */
	private static function shape_badge( $topic, array $current ) {
		if ( ! empty( $current['badge'] ) ) {
			return Sanitize::truncate( wp_strip_all_tags( (string) $current['badge'] ), 24 );
		}
		if ( preg_match( '/\b(new|pro|beta|sale|hot|free)\b/i', $topic, $m ) ) {
			return self::sentence_case( $m[1] );
		}
		return 'New';
	}

	/**
	 * Tone suffix.
	 *
	 * @param string $tone   Tone.
	 * @param bool   $clause Full clause.
	 * @return string
	 */
	private static function tone_tail( $tone, $clause ) {
		$tails = array(
			'professional' => $clause ? ' — clear, reliable, and ready when you are.' : ' for your team',
			'casual'       => $clause ? ' — simple, friendly, and easy to love.' : ', made simple',
			'bold'         => $clause ? '. Stand out. Move faster.' : ' that stands out',
			'friendly'     => $clause ? '. We’re glad you’re here.' : ', with a warm welcome',
		);
		return isset( $tails[ $tone ] ) ? $tails[ $tone ] : '';
	}

	/**
	 * Light tone marker.
	 *
	 * @param string $text Text.
	 * @param string $tone Tone.
	 * @return string
	 */
	private static function apply_tone_prefix( $text, $tone ) {
		$text     = trim( $text );
		$text     = preg_replace( '/^(Friendly note:|Quick take:|Bold take:|Pro tip:)\s*/i', '', $text );
		$prefixes = array(
			'professional' => '',
			'casual'       => 'Quick take: ',
			'bold'         => 'Bold take: ',
			'friendly'     => 'Friendly note: ',
		);
		$prefix   = isset( $prefixes[ $tone ] ) ? $prefixes[ $tone ] : '';
		return $prefix . $text;
	}

	/**
	 * Truncate on word boundary.
	 *
	 * @param string $text Text.
	 * @param int    $max  Max chars.
	 * @return string
	 */
	private static function truncate_words( $text, $max ) {
		$text = trim( (string) $text );
		if ( strlen( $text ) <= $max ) {
			return $text;
		}
		$cut = substr( $text, 0, $max );
		$sp  = strrpos( $cut, ' ' );
		if ( false !== $sp && $sp > (int) ( $max * 0.5 ) ) {
			$cut = substr( $cut, 0, $sp );
		}
		return rtrim( $cut, '.,;: ' );
	}

	/**
	 * Sentence case.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function sentence_case( $text ) {
		$text = trim( (string) $text );
		if ( '' === $text ) {
			return $text;
		}
		return strtoupper( substr( $text, 0, 1 ) ) . substr( $text, 1 );
	}
}
