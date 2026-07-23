/**
 * Phase 2 — Content AI BlockControls for Advanced Text + Info Box.
 * Registered via editor.BlockEdit filter (no Styble Pro source edits).
 */
( function ( wp, window ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var createHigherOrderComponent = wp.compose.createHigherOrderComponent;
	var addFilter = wp.hooks.addFilter;
	var BlockControls = wp.blockEditor.BlockControls;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var ToolbarGroup = wp.components.ToolbarGroup;
	var ToolbarDropdownMenu = wp.components.ToolbarDropdownMenu;
	var PanelBody = wp.components.PanelBody;
	var Button = wp.components.Button;
	var TextControl = wp.components.TextControl;
	var SelectControl = wp.components.SelectControl;
	var Notice = wp.components.Notice;
	var Spinner = wp.components.Spinner;
	var __ = wp.i18n.__;
	var apiFetch = wp.apiFetch;

	var TARGET_BLOCKS = {
		'styble/advanced-text': true,
		'styble/info-box': true,
	};

	var NS = 'styble-ai/v1';

	var TONE_ITEMS = [
		{ label: __( 'Professional', 'styble-ai' ), value: 'professional' },
		{ label: __( 'Casual', 'styble-ai' ), value: 'casual' },
		{ label: __( 'Bold', 'styble-ai' ), value: 'bold' },
		{ label: __( 'Friendly', 'styble-ai' ), value: 'friendly' },
	];

	function openCopilot( prompt ) {
		window.stybleAi = window.stybleAi || {};
		if ( prompt ) {
			window.stybleAi.pendingPrompt = prompt;
			window.stybleAi.pendingIntent = 'content';
		}
		try {
			wp.data.dispatch( 'core/edit-post' ).openGeneralSidebar( 'styble-ai/styble-ai-sidebar' );
		} catch ( e ) {
			/* Sidebar API may differ by WP version. */
		}
		try {
			window.dispatchEvent( new CustomEvent( 'styble-ai-sync-prompt' ) );
		} catch ( e2 ) {
			/* Ignore. */
		}
	}

	function isConfigured() {
		var boot = window.stybleAiEditor && window.stybleAiEditor.status;
		return !!( boot && boot.configured && boot.enabled !== false );
	}

	function fieldsForBlock( name, attributes, prompt ) {
		// While editing a selected block, stay on that block’s defaults.
		if ( name === 'styble/info-box' ) {
			return [ 'title', 'description', 'cta' ];
		}
		if ( name === 'styble/advanced-text' ) {
			if ( prompt && window.stybleAi && window.stybleAi.planFromPrompt ) {
				var plan = window.stybleAi.planFromPrompt( prompt );
				// Don't switch to Info Box mid-update; only enable subHeading when asked.
				if ( plan.enableSubHeading ) {
					return [ 'heading', 'subHeading' ];
				}
			}
			var fields = [ 'heading' ];
			if ( attributes && attributes.subHeading ) {
				fields.push( 'subHeading' );
			}
			return fields;
		}
		return [ 'title', 'description', 'cta' ];
	}

	function currentSnapshot( name, attributes, clientId ) {
		var current = {};
		if ( name === 'styble/advanced-text' && attributes ) {
			current.heading = attributes.advancedTextContent || '';
			if ( attributes.subHeading ) {
				current.subHeading = attributes.subHeadingContent || '';
			}
			return current;
		}
		if ( name === 'styble/info-box' && window.stybleAi && window.stybleAi.getInfoBoxSnapshot ) {
			return window.stybleAi.getInfoBoxSnapshot( clientId );
		}
		return current;
	}

	function runContentAction( opts ) {
		var ai = window.stybleAi;
		return apiFetch( {
			path: '/' + NS + '/content',
			method: 'POST',
			data: {
				action: opts.action,
				tone: opts.tone || 'professional',
				prompt: opts.prompt || '',
				locale: opts.locale || 'en',
				context: {
					block: opts.block === 'styble/info-box' ? 'info-box' : 'advanced-text',
					fields: opts.fields,
					current: opts.current || {},
				},
			},
		} ).then( function ( data ) {
			if ( ai && ai.applyContent ) {
				var plan = ai.planFromPrompt ? ai.planFromPrompt( opts.prompt || '' ) : null;
				return ai.applyContent( data, 'update', {
					clientId: opts.clientId,
					blockName: opts.block,
					plan: plan,
					prompt: opts.prompt || '',
				} );
			}
			return { ok: false, reason: 'no-adapter' };
		} );
	}

	function ContentAiToolbar( props ) {
		var name = props.name;
		var attributes = props.attributes;
		var clientId = props.clientId;
		var busyState = useState( false );
		var busy = busyState[ 0 ];
		var setBusy = busyState[ 1 ];
		var msgState = useState( null );
		var msg = msgState[ 0 ];
		var setMsg = msgState[ 1 ];
		var toneState = useState( 'professional' );
		var tone = toneState[ 0 ];
		var setTone = toneState[ 1 ];
		var promptState = useState( '' );
		var prompt = promptState[ 0 ];
		var setPrompt = promptState[ 1 ];

		if ( ! TARGET_BLOCKS[ name ] || ! isConfigured() ) {
			return null;
		}

		function fire( action, extraPrompt ) {
			setBusy( true );
			setMsg( null );
			var nextPrompt = extraPrompt != null ? extraPrompt : prompt;

			if ( action === 'generate' && ! String( nextPrompt || '' ).trim() ) {
				setBusy( false );
				setMsg( __( 'Enter a prompt describing the copy you want, then Generate.', 'styble-ai' ) );
				return;
			}

			var fields = fieldsForBlock( name, attributes, nextPrompt );

			runContentAction( {
				action: action,
				tone: tone,
				prompt: nextPrompt,
				fields: fields,
				current: currentSnapshot( name, attributes, clientId ),
				clientId: clientId,
				block: name,
			} )
				.then( function ( result ) {
					if ( result && result.skipped && result.skipped.length && ! ( result.applied && Object.keys( result.applied ).length ) ) {
						setMsg(
							__( 'Nothing applied — fields are Dynamic Content bound: ', 'styble-ai' ) +
								result.skipped.join( ', ' )
						);
					} else if ( result && result.ok ) {
						var shown =
							( result.applied && result.applied.advancedTextContent ) ||
							'';
						setMsg(
							shown
								? __( 'Content updated: ', 'styble-ai' ) + '“' + shown + '”'
								: __( 'Content updated.', 'styble-ai' )
						);
					} else {
						setMsg( __( 'Nothing to apply (fields may be Dynamic Content bound).', 'styble-ai' ) );
					}
				} )
				.catch( function ( err ) {
					setMsg( ( err && err.message ) || String( err ) );
				} )
				.finally( function () {
					setBusy( false );
				} );
		}

		var controls = [
			{
				title: __( 'Generate', 'styble-ai' ),
				onClick: function () {
					fire( 'generate' );
				},
			},
			{
				title: __( 'Rewrite', 'styble-ai' ),
				onClick: function () {
					fire( 'rewrite' );
				},
			},
			{
				title: __( 'Shorten', 'styble-ai' ),
				onClick: function () {
					fire( 'shorten' );
				},
			},
			{
				title: __( 'Expand', 'styble-ai' ),
				onClick: function () {
					fire( 'expand' );
				},
			},
			{
				title: __( 'Apply tone', 'styble-ai' ),
				onClick: function () {
					fire( 'tone' );
				},
			},
		];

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
						icon: busy ? el( Spinner ) : 'superhero',
						label: __( 'Styble AI content', 'styble-ai' ),
						controls: busy ? [] : controls,
					} )
				)
			),
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Styble AI', 'styble-ai' ), initialOpen: false },
					el( SelectControl, {
						label: __( 'Tone', 'styble-ai' ),
						value: tone,
						options: TONE_ITEMS,
						onChange: setTone,
					} ),
					el( TextControl, {
						label: __( 'Prompt', 'styble-ai' ),
						value: prompt,
						onChange: setPrompt,
						help: __(
							'Required for Generate. Copy comes only from this prompt.',
							'styble-ai'
						),
						placeholder: __( 'e.g. Eco coffee subscription for busy parents', 'styble-ai' ),
					} ),
					el(
						'div',
						{ className: 'styble-ai-inspector-actions' },
						el(
							Button,
							{
								variant: 'primary',
								disabled: busy || ! String( prompt || '' ).trim(),
								onClick: function () {
									fire( 'generate' );
								},
							},
							busy ? el( Spinner ) : __( 'Generate with AI', 'styble-ai' )
						),
						el(
							Button,
							{
								variant: 'secondary',
								disabled: busy,
								onClick: function () {
									fire( 'rewrite' );
								},
							},
							__( 'Rewrite', 'styble-ai' )
						),
						el(
							Button,
							{
								variant: 'tertiary',
								onClick: function () {
									openCopilot( prompt );
								},
							},
							__( 'Open Styble AI Copilot', 'styble-ai' )
						)
					),
					msg &&
						el(
							Notice,
							{
								status: msg.indexOf( 'Updated' ) === 0 || msg.indexOf( 'Content' ) === 0 ? 'success' : 'error',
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

	var withContentAi = createHigherOrderComponent( function ( BlockEdit ) {
		return function ( props ) {
			return el(
				Fragment,
				null,
				el( BlockEdit, props ),
				el( ContentAiToolbar, props )
			);
		};
	}, 'withStybleAiContent' );

	addFilter( 'editor.BlockEdit', 'styble-ai/content-toolbar', withContentAi );
} )( window.wp, window );
