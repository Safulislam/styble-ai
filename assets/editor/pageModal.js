/**
 * Phase 5 — Page generator modal (outline → Insert page / checked / Update selected).
 * Exposes window.stybleAi.openPageModal(options).
 */
( function ( wp, window ) {
	'use strict';

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var registerPlugin = wp.plugins.registerPlugin;
	var Modal = wp.components.Modal;
	var Button = wp.components.Button;
	var TextareaControl = wp.components.TextareaControl;
	var SelectControl = wp.components.SelectControl;
	var CheckboxControl = wp.components.CheckboxControl;
	var Notice = wp.components.Notice;
	var Spinner = wp.components.Spinner;
	var __ = wp.i18n.__;
	var apiFetch = wp.apiFetch;

	var NS = 'styble-ai/v1';
	var DEFAULT_TEMPLATES = [
		{
			id: 'page-landing',
			label: __( 'Landing', 'styble-ai' ),
			prompt: 'Landing: hero, features, social proof, CTA',
		},
		{
			id: 'page-about',
			label: __( 'About', 'styble-ai' ),
			prompt: 'About: intro, story, team, CTA',
		},
		{
			id: 'page-pricing',
			label: __( 'Pricing', 'styble-ai' ),
			prompt: 'Pricing: intro, 3 plans, tips, CTA',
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

	function openPageModal( opts ) {
		modalState.open = true;
		modalState.opts = opts || {};
		notify();
	}

	function closePageModal() {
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

	function checkedMapFromPage( page ) {
		var map = {};
		( ( page && page.sections ) || [] ).forEach( function ( s ) {
			if ( s && s.id ) {
				map[ s.id ] = true;
			}
		} );
		return map;
	}

	function applyPage( page, mode, checked, outlineId ) {
		var ai = window.stybleAi;
		if ( ! ai ) {
			return Promise.reject( new Error( 'Adapters missing' ) );
		}

		if ( mode === 'update-selected' ) {
			var sel = ai.resolveSelection ? ai.resolveSelection() : {};
			var sectionId = sel.sectionClientId;
			if ( ! sectionId ) {
				return Promise.resolve( { ok: false, reason: 'no-section' } );
			}
			if ( ! outlineId ) {
				return Promise.resolve( { ok: false, reason: 'no-outline' } );
			}
			var result = ai.updatePageSection( page, {
				outlineId: outlineId,
				sectionClientId: sectionId,
			} );
			if ( result && result.reason === 'needs-confirm' ) {
				if ( ! ai.confirmReplaceSection() ) {
					return Promise.resolve( { cancelled: true } );
				}
				result = ai.updatePageSection( page, {
					outlineId: outlineId,
					sectionClientId: sectionId,
					confirmed: true,
				} );
			}
			return Promise.resolve( result );
		}

		if ( mode === 'insert-checked' ) {
			var ids = Object.keys( checked ).filter( function ( id ) {
				return checked[ id ];
			} );
			return Promise.resolve(
				ai.insertPageSections( page, ids, { placement: 'after-selection' } )
			);
		}

		// insert-page
		return Promise.resolve( ai.insertPage( page, { placement: 'end' } ) );
	}

	function PageModalHost() {
		var openState = useState( false );
		var open = openState[ 0 ];
		var setOpen = openState[ 1 ];
		var optsState = useState( {} );
		var opts = optsState[ 0 ];
		var setOpts = optsState[ 1 ];

		var templatesState = useState( DEFAULT_TEMPLATES );
		var templates = templatesState[ 0 ];
		var setTemplates = templatesState[ 1 ];
		var templateState = useState( 'landing' );
		var template = templateState[ 0 ];
		var setTemplate = templateState[ 1 ];
		var promptState = useState( DEFAULT_TEMPLATES[ 0 ].prompt );
		var prompt = promptState[ 0 ];
		var setPrompt = promptState[ 1 ];
		var modeState = useState( 'insert-page' );
		var mode = modeState[ 0 ];
		var setMode = modeState[ 1 ];
		var pageState = useState( null );
		var page = pageState[ 0 ];
		var setPage = pageState[ 1 ];
		var checkedState = useState( {} );
		var checked = checkedState[ 0 ];
		var setChecked = checkedState[ 1 ];
		var outlineState = useState( '' );
		var outlineId = outlineState[ 0 ];
		var setOutlineId = outlineState[ 1 ];
		var busyState = useState( false );
		var busy = busyState[ 0 ];
		var setBusy = busyState[ 1 ];
		var errorState = useState( null );
		var error = errorState[ 0 ];
		var setError = errorState[ 1 ];

		useEffect( function () {
			return subscribe( function ( isOpen, nextOpts ) {
				setOpen( isOpen );
				setOpts( nextOpts || {} );
				if ( isOpen ) {
					var m = ( nextOpts && nextOpts.mode ) || 'insert-page';
					setMode(
						m === 'update-selected' || m === 'insert-checked' || m === 'insert-page'
							? m
							: 'insert-page'
					);
					if ( nextOpts && nextOpts.template ) {
						setTemplate( nextOpts.template );
					}
					if ( nextOpts && nextOpts.prompt ) {
						setPrompt( nextOpts.prompt );
					}
					setPage( null );
					setChecked( {} );
					setOutlineId( '' );
					setError( null );
				}
			} );
		}, [] );

		useEffect( function () {
			apiFetch( { path: '/' + NS + '/schema' } )
				.then( function ( schema ) {
					if ( schema && schema.pageTemplates && schema.pageTemplates.length ) {
						setTemplates( schema.pageTemplates );
					}
				} )
				.catch( function () {} );
		}, [] );

		if ( ! open ) {
			return null;
		}

		function onGenerate() {
			setBusy( true );
			setError( null );
			apiFetch( {
				path: '/' + NS + '/page',
				method: 'POST',
				data: { prompt: prompt, template: template },
			} )
				.then( function ( data ) {
					setPage( data );
					setChecked( checkedMapFromPage( data ) );
					var first =
						data && data.sections && data.sections[ 0 ] && data.sections[ 0 ].id
							? data.sections[ 0 ].id
							: '';
					setOutlineId( first );
				} )
				.catch( function ( err ) {
					setError( ( err && err.message ) || String( err ) );
				} )
				.finally( function () {
					setBusy( false );
				} );
		}

		function onApply() {
			if ( ! page ) {
				setError( __( 'Generate an outline first.', 'styble-ai' ) );
				return;
			}
			setBusy( true );
			setError( null );
			applyPage( page, mode, checked, outlineId )
				.then( function ( result ) {
					if ( result && result.cancelled ) {
						return;
					}
					if ( result && result.ok === false ) {
						if ( result.reason === 'no-section' ) {
							setError( __( 'Select a Styble Container to update.', 'styble-ai' ) );
							return;
						}
						if ( result.reason === 'no-outline' ) {
							setError( __( 'Choose an outline section to apply.', 'styble-ai' ) );
							return;
						}
						if ( result.reason === 'no-sections' ) {
							setError( __( 'Check at least one section to insert.', 'styble-ai' ) );
							return;
						}
						setError( __( 'Could not apply page outline.', 'styble-ai' ) );
						return;
					}
					closePageModal();
				} )
				.catch( function ( err ) {
					setError( ( err && err.message ) || String( err ) );
				} )
				.finally( function () {
					setBusy( false );
				} );
		}

		var modeOptions = [
			{ label: __( 'Insert full page', 'styble-ai' ), value: 'insert-page' },
			{ label: __( 'Insert checked sections', 'styble-ai' ), value: 'insert-checked' },
			{ label: __( 'Update selected section from outline', 'styble-ai' ), value: 'update-selected' },
		];

		var templateOptions = templates.map( function ( t ) {
			return { label: t.label || t.id, value: t.id };
		} );

		return el(
			Modal,
			{
				title: __( 'Styble AI — Page generator', 'styble-ai' ),
				onRequestClose: closePageModal,
				className: 'styble-ai-page-modal',
			},
			el(
				'div',
				{ className: 'styble-ai-page-modal__body' },
				! isConfigured() &&
					el(
						Notice,
						{ status: 'warning', isDismissible: false },
						__( 'Styble AI is not configured. Open Settings → Styble AI (Mock works without a key).', 'styble-ai' )
					),
				error && el( Notice, { status: 'error', isDismissible: false }, error ),
				el( SelectControl, {
					label: __( 'Template', 'styble-ai' ),
					value: template,
					options: templateOptions,
					onChange: function ( value ) {
						setTemplate( value );
						var match = null;
						for ( var i = 0; i < templates.length; i++ ) {
							if ( templates[ i ].id === value ) {
								match = templates[ i ];
								break;
							}
						}
						if ( match && match.prompt ) {
							setPrompt( match.prompt );
						}
						setPage( null );
					},
				} ),
				el( SelectControl, {
					label: __( 'Apply mode', 'styble-ai' ),
					value: mode,
					options: modeOptions,
					onChange: setMode,
				} ),
				el( TextareaControl, {
					label: __( 'Describe the page', 'styble-ai' ),
					value: prompt,
					onChange: setPrompt,
					rows: 3,
				} ),
				page &&
					el(
						'div',
						{ className: 'styble-ai-page-modal__outline' },
						el(
							'strong',
							null,
							( page.title || __( 'Outline', 'styble-ai' ) ) +
								' · ' +
								( ( page.sections && page.sections.length ) || 0 ) +
								' ' +
								__( 'sections', 'styble-ai' )
						),
						el(
							'ul',
							{ className: 'styble-ai-page-modal__sections' },
							( page.sections || [] ).map( function ( section ) {
								var sid = section.id;
								var layoutId =
									section.layout && section.layout.layoutId
										? section.layout.layoutId
										: '?';
								return el(
									'li',
									{ key: sid, className: 'styble-ai-page-modal__section' },
									mode === 'insert-checked'
										? el( CheckboxControl, {
												label:
													( section.label || sid ) + ' (' + layoutId + ')',
												checked: !! checked[ sid ],
												onChange: function ( val ) {
													setChecked(
														Object.assign( {}, checked, {
															[ sid ]: val,
														} )
													);
												},
										  } )
										: mode === 'update-selected'
											? el(
													'label',
													{ className: 'styble-ai-page-modal__radio' },
													el( 'input', {
														type: 'radio',
														name: 'styble-ai-outline',
														checked: outlineId === sid,
														onChange: function () {
															setOutlineId( sid );
														},
													} ),
													' ',
													( section.label || sid ) + ' (' + layoutId + ')'
											  )
											: el(
													'span',
													null,
													( section.label || sid ) + ' · ' + layoutId
											  )
								);
							} )
						)
					),
				el(
					'div',
					{ className: 'styble-ai-page-modal__actions' },
					el(
						Button,
						{
							variant: 'secondary',
							onClick: onGenerate,
							disabled: busy || ! prompt || ! isConfigured(),
						},
						busy ? el( Spinner ) : __( 'Generate outline', 'styble-ai' )
					),
					el(
						Button,
						{
							variant: 'primary',
							onClick: onApply,
							disabled: busy || ! page || ! isConfigured(),
						},
						busy ? el( Spinner ) : __( 'Apply', 'styble-ai' )
					),
					el(
						Button,
						{ variant: 'tertiary', onClick: closePageModal, disabled: busy },
						__( 'Cancel', 'styble-ai' )
					)
				)
			)
		);
	}

	registerPlugin( 'styble-ai-page-modal', {
		render: PageModalHost,
	} );

	window.stybleAi = window.stybleAi || {};
	window.stybleAi.openPageModal = openPageModal;
	window.stybleAi.closePageModal = closePageModal;
} )( window.wp, window );
