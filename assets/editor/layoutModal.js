/**
 * Phase 3 — Layout AI modal (prompt → preview → Insert / Update).
 * Exposes window.stybleAi.openLayoutModal(options).
 */
( function ( wp, window ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var registerPlugin = wp.plugins.registerPlugin;
	var Modal = wp.components.Modal;
	var Button = wp.components.Button;
	var TextareaControl = wp.components.TextareaControl;
	var ToggleControl = wp.components.ToggleControl;
	var SelectControl = wp.components.SelectControl;
	var Notice = wp.components.Notice;
	var Spinner = wp.components.Spinner;
	var __ = wp.i18n.__;
	var apiFetch = wp.apiFetch;

	var NS = 'styble-ai/v1';
	var DEFAULT_EXAMPLES = [
		{
			id: 'layout-hero',
			label: __( 'Hero', 'styble-ai' ),
			prompt: 'Hero: Text, Advanced Buttons, image on the right — about World War II with 3 sentences',
		},
		{
			id: 'layout-faq',
			label: __( 'FAQ', 'styble-ai' ),
			prompt: 'Create a responsive two-column FAQ section. Display 4 benefits about meal kits FAQs in an accordion on the left and a relevant image on the right. Keep the design clean, modern, and mobile-friendly.',
		},
		{
			id: 'layout-tabs',
			label: __( 'Tabs', 'styble-ai' ),
			prompt: 'Tabs: Overview, Features, Pricing — about a yoga studio',
		},
		{
			id: 'layout-icon-list',
			label: __( 'Icon list', 'styble-ai' ),
			prompt: 'Icon list of 4 benefits about meal kits with Advanced Buttons',
		},
		{
			id: 'layout-cards',
			label: __( 'Feature cards', 'styble-ai' ),
			prompt: 'Feature cards: 3 Info Boxes about World War II',
		},
		{
			id: 'layout-cta',
			label: __( 'CTA band', 'styble-ai' ),
			prompt: 'Full-width CTA with heading and Advanced Buttons',
		},
	];

	var modalState = {
		open: false,
		opts: {},
		listeners: [],
	};

	function notify() {
		modalState.listeners.forEach( function ( fn ) {
			fn( modalState.open, modalState.opts );
		} );
	}

	function openLayoutModal( opts ) {
		modalState.open = true;
		modalState.opts = opts || {};
		notify();
	}

	function closeLayoutModal() {
		modalState.open = false;
		modalState.opts = {};
		notify();
	}

	function subscribe( fn ) {
		modalState.listeners.push( fn );
		return function () {
			modalState.listeners = modalState.listeners.filter( function ( x ) {
				return x !== fn;
			} );
		};
	}

	function isConfigured() {
		var boot = window.stybleAiEditor && window.stybleAiEditor.status;
		return !!( boot && boot.configured );
	}

	function summarizeLayout( layout ) {
		if ( ! layout ) {
			return '';
		}
		var cols = Array.isArray( layout.columns ) ? layout.columns : [];
		var blocks = 0;
		cols.forEach( function ( c ) {
			blocks += ( c.blocks && c.blocks.length ) || 0;
		} );
		return (
			( layout.layoutId || '?' ) +
			' · ' +
			cols.length +
			' ' +
			__( 'cols', 'styble-ai' ) +
			' · ' +
			blocks +
			' ' +
			__( 'blocks', 'styble-ai' )
		);
	}

	function applyLayout( layout, opts, fillCopy ) {
		var ai = window.stybleAi;
		if ( ! ai ) {
			return Promise.reject( new Error( 'Adapters missing' ) );
		}
		var mode = opts.mode || 'insert';
		var result;

		if ( mode === 'update' ) {
			var sectionId = opts.clientId;
			if ( ! sectionId && ai.resolveSelection ) {
				var sel = ai.resolveSelection();
				sectionId = sel.sectionClientId;
			}
			var forceEmpty = !! opts.empty;
			result = ai.updateLayout( layout, {
				sectionClientId: sectionId,
				confirmed: forceEmpty ? true : undefined,
				force: forceEmpty,
			} );
			if ( result.reason === 'needs-confirm' ) {
				if ( ! ai.confirmReplaceSection() ) {
					return Promise.resolve( { cancelled: true } );
				}
				result = ai.updateLayout( layout, {
					sectionClientId: sectionId,
					confirmed: true,
				} );
			}
		} else if ( mode === 'insert-below' ) {
			result = { ok: true, clientId: ai.insertLayout( layout, 'after-selection' ) };
		} else {
			result = { ok: true, clientId: ai.insertLayout( layout, opts.placement || 'after-selection' ) };
		}

		if ( ! result || ! result.ok ) {
			return Promise.resolve( result || { ok: false } );
		}

		if ( ! fillCopy || ! result.clientId ) {
			return Promise.resolve( result );
		}

		// Layout response already has per-column copy — apply to every column.
		if ( ai.applyLayoutTextsToSection && layout && layout.columns ) {
			ai.applyLayoutTextsToSection( result.clientId, layout );
			return Promise.resolve( result );
		}

		return apiFetch( {
			path: '/' + NS + '/content',
			method: 'POST',
			data: {
				action: 'generate',
				tone: 'professional',
				prompt: opts.prompt || layout.label || 'Section copy',
				context: {
					block: 'advanced-text',
					fields: [ 'heading' ],
					current: {},
				},
			},
		} )
			.then( function ( fields ) {
				if ( ai.applyContentToSection ) {
					ai.applyContentToSection( result.clientId, fields );
				}
				return result;
			} )
			.catch( function () {
				return result;
			} );
	}

	function LayoutModalHost() {
		var openState = useState( false );
		var open = openState[ 0 ];
		var setOpen = openState[ 1 ];
		var optsState = useState( {} );
		var opts = optsState[ 0 ];
		var setOpts = optsState[ 1 ];

		var promptState = useState( DEFAULT_EXAMPLES[ 0 ].prompt );
		var prompt = promptState[ 0 ];
		var setPrompt = promptState[ 1 ];
		var modeState = useState( 'insert' );
		var mode = modeState[ 0 ];
		var setMode = modeState[ 1 ];
		var fillState = useState( false );
		var fillCopy = fillState[ 0 ];
		var setFillCopy = fillState[ 1 ];
		var previewState = useState( null );
		var preview = previewState[ 0 ];
		var setPreview = previewState[ 1 ];
		var busyState = useState( false );
		var busy = busyState[ 0 ];
		var setBusy = busyState[ 1 ];
		var errorState = useState( null );
		var error = errorState[ 0 ];
		var setError = errorState[ 1 ];
		var examplesState = useState( DEFAULT_EXAMPLES );
		var examples = examplesState[ 0 ];
		var setExamples = examplesState[ 1 ];

		useEffect( function () {
			return subscribe( function ( isOpen, nextOpts ) {
				setOpen( isOpen );
				setOpts( nextOpts || {} );
				if ( isOpen ) {
					var m = ( nextOpts && nextOpts.mode ) || 'insert';
					setMode( m === 'update' || m === 'insert-below' || m === 'insert' ? m : 'insert' );
					if ( nextOpts && nextOpts.prompt ) {
						setPrompt( nextOpts.prompt );
					}
					setPreview( null );
					setError( null );
				}
			} );
		}, [] );

		useEffect( function () {
			apiFetch( { path: '/' + NS + '/schema' } )
				.then( function ( schema ) {
					if ( schema && schema.layoutExamples && schema.layoutExamples.length ) {
						setExamples( schema.layoutExamples );
					} else if ( schema && schema.examplePrompts && schema.examplePrompts.length ) {
						setExamples(
							schema.examplePrompts.filter( function ( ex ) {
								return ex.intent === 'layout';
							} )
						);
					}
				} )
				.catch( function () {} );
		}, [] );

		if ( ! open ) {
			return null;
		}

		function onPreview() {
			setBusy( true );
			setError( null );
			apiFetch( {
				path: '/' + NS + '/layout',
				method: 'POST',
				data: { prompt: prompt },
			} )
				.then( function ( layout ) {
					setPreview( layout );
				} )
				.catch( function ( err ) {
					setError( ( err && err.message ) || String( err ) );
				} )
				.finally( function () {
					setBusy( false );
				} );
		}

		function onApply() {
			var run = preview
				? Promise.resolve( preview )
				: apiFetch( {
						path: '/' + NS + '/layout',
						method: 'POST',
						data: { prompt: prompt },
				  } );

			setBusy( true );
			setError( null );
			run
				.then( function ( layout ) {
					setPreview( layout );
					return applyLayout(
						layout,
						Object.assign( {}, opts, { mode: mode, prompt: prompt } ),
						fillCopy
					);
				} )
				.then( function ( result ) {
					if ( result && result.cancelled ) {
						return;
					}
					if ( result && result.ok === false && result.reason === 'no-section' ) {
						setError( __( 'Select a Styble Container to update.', 'styble-ai' ) );
						return;
					}
					closeLayoutModal();
				} )
				.catch( function ( err ) {
					setError( ( err && err.message ) || String( err ) );
				} )
				.finally( function () {
					setBusy( false );
				} );
		}

		var modeOptions = [
			{ label: __( 'Insert new section', 'styble-ai' ), value: 'insert' },
			{ label: __( 'Insert below selection', 'styble-ai' ), value: 'insert-below' },
			{ label: __( 'Update selected section', 'styble-ai' ), value: 'update' },
		];

		return el(
			Modal,
			{
				title: __( 'Styble AI — Layout', 'styble-ai' ),
				onRequestClose: closeLayoutModal,
				className: 'styble-ai-layout-modal',
			},
			el(
				'div',
				{ className: 'styble-ai-layout-modal__body' },
				! isConfigured() &&
					el(
						Notice,
						{ status: 'warning', isDismissible: false },
						__( 'Styble AI is not configured. Open Settings → Styble AI (Mock works without a key).', 'styble-ai' )
					),
				error && el( Notice, { status: 'error', isDismissible: false }, error ),
				el( SelectControl, {
					label: __( 'Apply mode', 'styble-ai' ),
					value: mode,
					options: modeOptions,
					onChange: setMode,
				} ),
				el(
					'div',
					{ className: 'styble-ai-layout-modal__examples' },
					el( 'p', { className: 'styble-ai-layout-modal__label' }, __( 'Examples', 'styble-ai' ) ),
					el(
						'div',
						{ className: 'styble-ai-layout-modal__chips' },
						examples.map( function ( ex ) {
							return el(
								Button,
								{
									key: ex.id || ex.label,
									variant: 'secondary',
									isSmall: true,
									onClick: function () {
										setPrompt( ex.prompt );
										setPreview( null );
									},
								},
								ex.label
							);
						} )
					)
				),
				el( TextareaControl, {
					label: __( 'Describe the section', 'styble-ai' ),
					value: prompt,
					onChange: setPrompt,
					rows: 3,
				} ),
				el( ToggleControl, {
					label: __( 'Also refresh copy after apply', 'styble-ai' ),
					checked: fillCopy,
					onChange: setFillCopy,
					help: __( 'Runs Content AI on text inside the new/updated section.', 'styble-ai' ),
				} ),
				preview &&
					el(
						'div',
						{ className: 'styble-ai-layout-modal__preview' },
						el( 'strong', null, __( 'Preview', 'styble-ai' ) ),
						el( 'p', null, summarizeLayout( preview ) ),
						el( 'pre', null, JSON.stringify( preview, null, 2 ) )
					),
				el(
					'div',
					{ className: 'styble-ai-layout-modal__actions' },
					el(
						Button,
						{ variant: 'secondary', onClick: onPreview, disabled: busy || ! prompt },
						busy ? el( Spinner ) : __( 'Preview', 'styble-ai' )
					),
					el(
						Button,
						{
							variant: 'primary',
							onClick: onApply,
							disabled: busy || ! isConfigured() || ! prompt,
						},
						busy ? el( Spinner ) : __( 'Apply', 'styble-ai' )
					),
					el(
						Button,
						{ variant: 'tertiary', onClick: closeLayoutModal, disabled: busy },
						__( 'Cancel', 'styble-ai' )
					)
				)
			)
		);
	}

	registerPlugin( 'styble-ai-layout-modal', {
		render: LayoutModalHost,
	} );

	window.stybleAi = window.stybleAi || {};
	window.stybleAi.openLayoutModal = openLayoutModal;
	window.stybleAi.closeLayoutModal = closeLayoutModal;
} )( window.wp, window );
