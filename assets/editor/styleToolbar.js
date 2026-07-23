/**
 * Phase 4 — Style AI toolbar/inspector for Container, Advanced Text, Info Box.
 */
( function ( wp, window ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var createHigherOrderComponent = wp.compose.createHigherOrderComponent;
	var addFilter = wp.hooks.addFilter;
	var BlockControls = wp.blockEditor.BlockControls;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var ToolbarGroup = wp.components.ToolbarGroup;
	var ToolbarDropdownMenu = wp.components.ToolbarDropdownMenu;
	var PanelBody = wp.components.PanelBody;
	var Button = wp.components.Button;
	var TextControl = wp.components.TextControl;
	var ToggleControl = wp.components.ToggleControl;
	var Notice = wp.components.Notice;
	var Spinner = wp.components.Spinner;
	var __ = wp.i18n.__;
	var apiFetch = wp.apiFetch;

	var TARGETS = {
		'styble/container': true,
		'styble/advanced-text': true,
		'styble/advanced-button': true,
		'styble/advanced-buttons': true,
		'styble/info-box': true,
		'styble/icon-list': true,
		'styble/separator': true,
		'styble/advanced-image': true,
		'styble/icon-picker': true,
	};

	var NS = 'styble-ai/v1';
	var DEFAULT_PRESETS = [
		{ id: 'default', label: __( 'Default', 'styble-ai' ) },
		{ id: 'soft', label: __( 'Soft', 'styble-ai' ) },
		{ id: 'bold', label: __( 'Bold', 'styble-ai' ) },
		{ id: 'brand', label: __( 'Brand', 'styble-ai' ) },
		{ id: 'minimal', label: __( 'Minimal', 'styble-ai' ) },
	];

	function isConfigured() {
		var boot = window.stybleAiEditor && window.stybleAiEditor.status;
		return !!( boot && boot.configured );
	}

	function canManage() {
		var boot = window.stybleAiEditor && window.stybleAiEditor.status;
		return !!( boot && boot.canManage );
	}

	function runStyle( body, clientId, applyGlobal ) {
		var ai = window.stybleAi;
		return apiFetch( {
			path: '/' + NS + '/style',
			method: 'POST',
			data: body,
		} ).then( function ( style ) {
			if ( ! ai || ! ai.applyStyle ) {
				return { ok: false };
			}
			var result = ai.applyStyle( style, { clientId: clientId } );
			if (
				applyGlobal &&
				result.hasGlobalPreset &&
				canManage() &&
				ai.confirmGlobalPreset &&
				ai.confirmGlobalPreset( style.globalPreset && style.globalPreset.name )
			) {
				return ai.applyGlobalPreset( style.globalPreset ).then( function () {
					result.globalApplied = true;
					return result;
				} );
			}
			return result;
		} );
	}

	function StyleAiControls( props ) {
		var name = props.name;
		var clientId = props.clientId;
		var busyState = useState( false );
		var busy = busyState[ 0 ];
		var setBusy = busyState[ 1 ];
		var msgState = useState( null );
		var msg = msgState[ 0 ];
		var setMsg = msgState[ 1 ];
		var promptState = useState( 'soft modern section' );
		var prompt = promptState[ 0 ];
		var setPrompt = promptState[ 1 ];
		var globalState = useState( false );
		var applyGlobal = globalState[ 0 ];
		var setApplyGlobal = globalState[ 1 ];
		var presetsState = useState( DEFAULT_PRESETS );
		var presets = presetsState[ 0 ];
		var setPresets = presetsState[ 1 ];

		useEffect( function () {
			apiFetch( { path: '/' + NS + '/schema' } )
				.then( function ( schema ) {
					if ( schema && schema.stylePresets && schema.stylePresets.length ) {
						setPresets( schema.stylePresets );
					}
				} )
				.catch( function () {} );
		}, [] );

		if ( ! TARGETS[ name ] || ! isConfigured() ) {
			return null;
		}

		function fire( body ) {
			setBusy( true );
			setMsg( null );
			runStyle( body, clientId, applyGlobal )
				.then( function ( result ) {
					if ( result && result.globalApplied ) {
						setMsg( __( 'Style applied (including Global Settings colors).', 'styble-ai' ) );
					} else if ( result && result.ok ) {
						setMsg( __( 'Style applied to selection.', 'styble-ai' ) );
					} else {
						setMsg( __( 'No style attributes applied.', 'styble-ai' ) );
					}
				} )
				.catch( function ( err ) {
					setMsg( ( err && err.message ) || String( err ) );
				} )
				.finally( function () {
					setBusy( false );
				} );
		}

		var controls = presets.map( function ( p ) {
			return {
				title: p.label || p.id,
				onClick: function () {
					fire( { preset: p.id } );
				},
			};
		} );

		return el(
			Fragment,
			null,
			el(
				BlockControls,
				{ group: 'other' },
				el(
					ToolbarGroup,
					null,
					el( ToolbarDropdownMenu, {
						icon: busy ? el( Spinner ) : 'art',
						label: __( 'Styble AI style', 'styble-ai' ),
						controls: busy ? [] : controls,
					} )
				)
			),
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Styble AI style', 'styble-ai' ), initialOpen: false },
					el(
						'p',
						{ className: 'styble-ai-sidebar__help' },
						__( 'Background and color from the prompt apply to this block and every Styble block in its section (Text, Buttons, icons…).', 'styble-ai' )
					),
					el( TextControl, {
						label: __( 'Style prompt', 'styble-ai' ),
						value: prompt,
						onChange: setPrompt,
					} ),
					canManage() &&
						el( ToggleControl, {
							label: __( 'Also update Global Settings colors', 'styble-ai' ),
							help: __( 'Asks for confirmation. Requires manage_options.', 'styble-ai' ),
							checked: applyGlobal,
							onChange: setApplyGlobal,
						} ),
					el(
						'div',
						{ className: 'styble-ai-layout-modal__chips' },
						presets.map( function ( p ) {
							return el(
								Button,
								{
									key: p.id,
									variant: 'secondary',
									isSmall: true,
									disabled: busy,
									onClick: function () {
										fire( { preset: p.id } );
									},
								},
								p.label || p.id
							);
						} )
					),
					el(
						'div',
						{ className: 'styble-ai-inspector-actions' },
						el(
							Button,
							{
								variant: 'primary',
								disabled: busy || ! prompt,
								onClick: function () {
									fire( { prompt: prompt } );
								},
							},
							busy ? el( Spinner ) : __( 'Suggest style', 'styble-ai' )
						)
					),
					msg &&
						el(
							Notice,
							{
								status: msg.indexOf( 'Style applied' ) === 0 ? 'success' : 'error',
								isDismissible: true,
								onRemove: function () {
									setMsg( null );
								},
							},
							msg
						)
				)
			)
		);
	}

	var withStyleAi = createHigherOrderComponent( function ( BlockEdit ) {
		return function ( props ) {
			return el(
				Fragment,
				null,
				el( BlockEdit, props ),
				el( StyleAiControls, props )
			);
		};
	}, 'withStybleAiStyle' );

	addFilter( 'editor.BlockEdit', 'styble-ai/style-toolbar', withStyleAi );
} )( window.wp, window );
