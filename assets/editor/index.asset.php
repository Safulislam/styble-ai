<?php
/**
 * Asset dependencies for styble-ai-editor (Phase 0 ships plain WP-global JS).
 *
 * @package StybleAI
 */

return array(
	'dependencies' => array(
		'wp-plugins',
		'wp-edit-post',
		'wp-element',
		'wp-components',
		'wp-i18n',
		'wp-api-fetch',
		'wp-data',
		'wp-block-editor',
		'wp-blocks',
	),
	'version'      => defined( 'STYBLE_AI_VERSION' ) ? STYBLE_AI_VERSION : '0.1.0',
);
