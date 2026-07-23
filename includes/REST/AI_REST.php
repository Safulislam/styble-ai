<?php
/**
 * Styble AI REST API (styble-ai/v1).
 *
 * @package ShapedPlugin\StybleAI\REST
 */

namespace ShapedPlugin\StybleAI\REST;

use ShapedPlugin\StybleAI\Services\Content_Service;
use ShapedPlugin\StybleAI\Services\Layout_Service;
use ShapedPlugin\StybleAI\Services\Page_Service;
use ShapedPlugin\StybleAI\Services\Prompt_Examples;
use ShapedPlugin\StybleAI\Services\Style_Service;
use ShapedPlugin\StybleAI\Services\Rate_Limit;
use ShapedPlugin\StybleAI\Settings;
use ShapedPlugin\StybleAI\Schema\Allowlist;

defined( 'ABSPATH' ) || exit;

/**
 * AI_REST class.
 */
class AI_REST {

	const NAMESPACE = 'styble-ai/v1';

	/**
	 * Hook registration.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public static function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/status',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_status' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/content',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'post_content' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/layout',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'post_layout' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/style',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'post_style' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/page',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'post_page' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/schema',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_schema' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/settings',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_settings' ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'save_settings' ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/providers',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_providers' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			)
		);
	}

	/**
	 * edit_posts.
	 *
	 * @return bool
	 */
	public static function can_edit() {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * manage_options.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * GET /status
	 *
	 * @return \WP_REST_Response
	 */
	public static function get_status() {
		return rest_ensure_response( Settings::get_status_for_js() );
	}

	/**
	 * POST /content
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function post_content( \WP_REST_Request $request ) {
		$limited = Rate_Limit::check( 'content' );
		if ( is_wp_error( $limited ) ) {
			return $limited;
		}

		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			$body = $request->get_params();
		}
		if ( ! is_array( $body ) ) {
			$body = array();
		}

		$result = Content_Service::generate( $body );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( $result );
	}

	/**
	 * POST /layout
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function post_layout( \WP_REST_Request $request ) {
		$limited = Rate_Limit::check( 'layout' );
		if ( is_wp_error( $limited ) ) {
			return $limited;
		}

		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			$body = array();
		}

		$result = Layout_Service::generate( $body );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( $result );
	}

	/**
	 * POST /style
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function post_style( \WP_REST_Request $request ) {
		$limited = Rate_Limit::check( 'style' );
		if ( is_wp_error( $limited ) ) {
			return $limited;
		}

		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			$body = array();
		}

		$result = Style_Service::generate( $body );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( $result );
	}

	/**
	 * POST /page
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function post_page( \WP_REST_Request $request ) {
		$limited = Rate_Limit::check( 'page' );
		if ( is_wp_error( $limited ) ) {
			return $limited;
		}

		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			$body = array();
		}

		$result = Page_Service::generate( $body );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( $result );
	}

	/**
	 * GET /schema — allowlists for editor adapters.
	 *
	 * @return \WP_REST_Response
	 */
	public static function get_schema() {
		$preset_list = array();
		foreach ( Style_Service::presets() as $id => $preset ) {
			$preset_list[] = array(
				'id'    => $id,
				'label' => isset( $preset['label'] ) ? $preset['label'] : $id,
			);
		}

		return rest_ensure_response(
			array(
				'version'        => Settings::SCHEMA_VERSION,
				'layoutIds'      => Allowlist::layout_ids(),
				'typeMap'        => Allowlist::type_map(),
				'contentFields'  => Allowlist::content_fields(),
				'styleAttrs'     => Allowlist::style_attr_paths(),
				'stylePresets'   => $preset_list,
				'examplePrompts' => Prompt_Examples::all(),
				'layoutExamples' => Prompt_Examples::layout(),
				'pageTemplates'  => Page_Service::templates(),
				'designStyles'   => Prompt_Examples::design_styles(),
				'promptTips'     => Prompt_Examples::tips(),
				'limits'         => array(
					'maxColumns'      => Allowlist::MAX_COLUMNS,
					'maxBlocksPerCol' => Allowlist::MAX_BLOCKS_PER_COL,
					'maxSections'     => Allowlist::MAX_SECTIONS,
					'maxPromptLen'    => Allowlist::MAX_PROMPT_LEN,
				),
			)
		);
	}

	/**
	 * GET /settings
	 *
	 * @return \WP_REST_Response
	 */
	public static function get_settings() {
		return rest_ensure_response( Settings::get_for_admin() );
	}

	/**
	 * POST /settings
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function save_settings( \WP_REST_Request $request ) {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			$body = array();
		}
		$saved = Settings::sanitize_and_save( $body );
		return rest_ensure_response( Settings::get_for_admin() );
	}

	/**
	 * Curated provider/model list.
	 *
	 * @return \WP_REST_Response
	 */
	public static function get_providers() {
		return rest_ensure_response(
			array(
				'providers' => \ShapedPlugin\StybleAI\Providers::catalog(),
				'modes'     => array( 'mock', 'byok', 'managed' ),
			)
		);
	}
}
