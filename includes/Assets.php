<?php
/**
 * Editor / admin assets.
 *
 * @package ShapedPlugin\StybleAI
 */

namespace ShapedPlugin\StybleAI;

defined( 'ABSPATH' ) || exit;

/**
 * Assets class.
 */
class Assets {

	const EDITOR_HANDLE   = 'styble-ai-editor';
	const ADAPTERS_HANDLE = 'styble-ai-adapters';

	/**
	 * Hook registration.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue_editor' ) );
	}

	/**
	 * Enqueue adapters + sidebar after Styble Pro editor when possible.
	 *
	 * @return void
	 */
	public static function enqueue_editor() {
		if ( ! Dependency::styble_pro_active() ) {
			return;
		}

		$deps = array(
			'wp-plugins',
			'wp-edit-post',
			'wp-element',
			'wp-components',
			'wp-i18n',
			'wp-api-fetch',
			'wp-data',
			'wp-blocks',
			'wp-block-editor',
		);

		$asset_file = STYBLE_AI_PATH . 'assets/editor/index.asset.php';
		if ( file_exists( $asset_file ) ) {
			$asset = require $asset_file;
			if ( ! empty( $asset['dependencies'] ) && is_array( $asset['dependencies'] ) ) {
				$deps = array_values( array_unique( array_merge( $deps, $asset['dependencies'] ) ) );
			}
		}

		// Always include filemtime so editor JS/CSS updates are not stuck in browser cache.
		$version = STYBLE_AI_VERSION;
		foreach ( array( 'index.js', 'adapters.js', 'contentToolbar.js', 'index.css' ) as $file ) {
			$path = STYBLE_AI_PATH . 'assets/editor/' . $file;
			if ( file_exists( $path ) ) {
				$version .= '.' . (string) filemtime( $path );
				break;
			}
		}

		if ( wp_script_is( 'sp-styble-blocks-editor', 'registered' ) ) {
			$deps[] = 'sp-styble-blocks-editor';
		}

		$adapter_deps = array( 'wp-blocks', 'wp-data', 'wp-i18n', 'wp-block-editor' );
		if ( wp_script_is( 'sp-styble-blocks-editor', 'registered' ) ) {
			$adapter_deps[] = 'sp-styble-blocks-editor';
		}

		wp_enqueue_script(
			self::ADAPTERS_HANDLE,
			STYBLE_AI_URL . 'assets/editor/adapters.js',
			$adapter_deps,
			$version,
			true
		);

		wp_enqueue_script(
			'styble-ai-content-toolbar',
			STYBLE_AI_URL . 'assets/editor/contentToolbar.js',
			array(
				self::ADAPTERS_HANDLE,
				'wp-hooks',
				'wp-compose',
				'wp-element',
				'wp-block-editor',
				'wp-components',
				'wp-i18n',
				'wp-api-fetch',
				'wp-data',
				'wp-edit-post',
			),
			$version,
			true
		);

		wp_enqueue_script(
			'styble-ai-layout-modal',
			STYBLE_AI_URL . 'assets/editor/layoutModal.js',
			array(
				self::ADAPTERS_HANDLE,
				'wp-plugins',
				'wp-element',
				'wp-components',
				'wp-i18n',
				'wp-api-fetch',
				'wp-data',
			),
			$version,
			true
		);

		wp_enqueue_script(
			'styble-ai-container-layout',
			STYBLE_AI_URL . 'assets/editor/containerLayoutAi.js',
			array(
				self::ADAPTERS_HANDLE,
				'styble-ai-layout-modal',
				'wp-hooks',
				'wp-compose',
				'wp-element',
				'wp-block-editor',
				'wp-components',
				'wp-i18n',
				'wp-data',
			),
			$version,
			true
		);

		wp_enqueue_script(
			'styble-ai-style-toolbar',
			STYBLE_AI_URL . 'assets/editor/styleToolbar.js',
			array(
				self::ADAPTERS_HANDLE,
				'wp-hooks',
				'wp-compose',
				'wp-element',
				'wp-block-editor',
				'wp-components',
				'wp-i18n',
				'wp-api-fetch',
			),
			$version,
			true
		);

		wp_enqueue_script(
			'styble-ai-page-modal',
			STYBLE_AI_URL . 'assets/editor/pageModal.js',
			array(
				self::ADAPTERS_HANDLE,
				'wp-plugins',
				'wp-element',
				'wp-components',
				'wp-i18n',
				'wp-api-fetch',
			),
			$version,
			true
		);

		$editor_deps   = $deps;
		$editor_deps[] = self::ADAPTERS_HANDLE;
		$editor_deps[] = 'styble-ai-content-toolbar';
		$editor_deps[] = 'styble-ai-layout-modal';
		$editor_deps[] = 'styble-ai-container-layout';
		$editor_deps[] = 'styble-ai-style-toolbar';
		$editor_deps[] = 'styble-ai-page-modal';

		wp_enqueue_script(
			self::EDITOR_HANDLE,
			STYBLE_AI_URL . 'assets/editor/index.js',
			array_values( array_unique( $editor_deps ) ),
			$version,
			true
		);

		$style = STYBLE_AI_PATH . 'assets/editor/index.css';
		if ( file_exists( $style ) ) {
			wp_enqueue_style(
				self::EDITOR_HANDLE,
				STYBLE_AI_URL . 'assets/editor/index.css',
				array(),
				$version
			);
		}

		wp_localize_script(
			self::EDITOR_HANDLE,
			'stybleAiEditor',
			array(
				'restNamespace' => 'styble-ai/v1',
				'status'        => Settings::get_status_for_js(),
				'pluginUrl'     => STYBLE_AI_URL,
				'version'       => STYBLE_AI_VERSION,
			)
		);
	}
}
