/**
 * Styble AI Copilot — prompt-first sidebar (content / layout / style / page).
 * Inspired by native Gutenberg AI builders: one prompt drives all actions.
 */
( function ( wp, window ) {
	'use strict';

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useCallback = wp.element.useCallback;
	var Fragment = wp.element.Fragment;
	var registerPlugin = wp.plugins.registerPlugin;
	var PluginSidebar = wp.editPost.PluginSidebar;
	var PluginSidebarMoreMenuItem = wp.editPost.PluginSidebarMoreMenuItem;
	var Button = wp.components.Button;
	var TextareaControl = wp.components.TextareaControl;
	var SelectControl = wp.components.SelectControl;
	var Notice = wp.components.Notice;
	var Spinner = wp.components.Spinner;
	var __ = wp.i18n.__;
	var apiFetch = wp.apiFetch;
	var useSelect = wp.data.useSelect;
	var NS = 'styble-ai/v1';

	var INTENTS = [
		{ id: 'auto', label: __( 'Auto', 'styble-ai' ), hint: __( 'Smart pick from selection', 'styble-ai' ) },
		{ id: 'content', label: __( 'Text', 'styble-ai' ), hint: __( 'Headlines & copy', 'styble-ai' ) },
		{ id: 'layout', label: __( 'Section', 'styble-ai' ), hint: __( 'Container layout', 'styble-ai' ) },
		{ id: 'style', label: __( 'Style', 'styble-ai' ), hint: __( 'Colors & spacing', 'styble-ai' ) },
		{ id: 'page', label: __( 'Page', 'styble-ai' ), hint: __( 'Multi-section page', 'styble-ai' ) },
	];

	var DESIGN_STYLES = [
		{ id: 'default', label: __( 'Default', 'styble-ai' ), suffix: '' },
		{ id: 'soft', label: __( 'Soft', 'styble-ai' ), suffix: ' Style: soft.' },
		{ id: 'bold', label: __( 'Bold', 'styble-ai' ), suffix: ' Style: bold.' },
		{ id: 'brand', label: __( 'Brand', 'styble-ai' ), suffix: ' Style: brand primary.' },
		{ id: 'minimal', label: __( 'Minimal', 'styble-ai' ), suffix: ' Style: minimal.' },
	];

	// Fallback if /schema is unavailable — keep short (low cost).
	var EXAMPLE_PROMPTS = [
		{
			id: 'text-plain',
			intent: 'content',
			label: __( 'Text', 'styble-ai' ),
			prompt: 'One short sentence about FIFA World Cup 2026',
			tip: __( 'Advanced Text → Text field', 'styble-ai' ),
		},
		{
			id: 'text-heading',
			intent: 'content',
			label: __( 'Text + sub', 'styble-ai' ),
			prompt: 'Text and subheading for a yoga studio downtown',
			tip: __( 'Text + Subheading', 'styble-ai' ),
		},
		{
			id: 'text-infobox',
			intent: 'content',
			label: __( 'Info Box', 'styble-ai' ),
			prompt: 'Text, subheading, and CTA button for a free trial',
			tip: __( 'Info Box block', 'styble-ai' ),
		},
		{
			id: 'layout-hero',
			intent: 'layout',
			label: __( 'Hero', 'styble-ai' ),
			prompt: 'Hero: Text about World War II with 3 sentences, Advanced Buttons, image on the right. Background will be blue and text will be white',
			tip: __( '60/40 · blue bg · white text', 'styble-ai' ),
		},
		{
			id: 'layout-features',
			intent: 'layout',
			label: __( 'Features', 'styble-ai' ),
			prompt: 'three equal feature columns with text about World War II with 10 sentences in first column and second and third column will be 5 sentence',
			tip: __( 'Per-column counts · different copy each generate', 'styble-ai' ),
		},
		{
			id: 'layout-cta',
			intent: 'layout',
			label: __( 'CTA band', 'styble-ai' ),
			prompt: 'Full-width CTA with heading and Advanced Buttons',
			tip: __( 'Full-width Container', 'styble-ai' ),
		},
		{
			id: 'layout-faq',
			intent: 'layout',
			label: __( 'FAQ', 'styble-ai' ),
			prompt: 'Create a responsive two-column FAQ section. Display 4 benefits about meal kits FAQs in an accordion on the left and a relevant image on the right. Keep the design clean, modern, and mobile-friendly.',
			tip: __( 'Equal columns · accordion + image (or say 60/40)', 'styble-ai' ),
		},
		{
			id: 'layout-tabs',
			intent: 'layout',
			label: __( 'Tabs', 'styble-ai' ),
			prompt: 'Tabs: Overview, Features, Pricing — about a yoga studio',
			tip: __( 'Advanced Tabs', 'styble-ai' ),
		},
		{
			id: 'layout-icon-list',
			intent: 'layout',
			label: __( 'Icon list', 'styble-ai' ),
			prompt: 'Icon list of 4 benefits about meal kits with Advanced Buttons',
			tip: __( 'Icon List + buttons', 'styble-ai' ),
		},
		{
			id: 'layout-cards',
			intent: 'layout',
			label: __( 'Feature cards', 'styble-ai' ),
			prompt: 'Feature cards: 3 Info Boxes about World War II',
			tip: __( '3 Info Boxes', 'styble-ai' ),
		},
		{
			id: 'style-soft',
			intent: 'style',
			label: __( 'Soft', 'styble-ai' ),
			prompt: 'Soft look with light background and subtle border',
		},
		{
			id: 'style-bg',
			intent: 'style',
			label: __( 'BG + border', 'styble-ai' ),
			prompt: 'Light background, primary border, rounded corners',
		},
		{
			id: 'page-landing',
			intent: 'page',
			label: __( 'Landing', 'styble-ai' ),
			prompt: 'Landing: hero, features, social proof, CTA',
		},
		{
			id: 'page-pricing',
			intent: 'page',
			label: __( 'Pricing', 'styble-ai' ),
			prompt: 'Pricing: intro, 3 plans, tips, CTA',
		},
	];

	var PROMPT_TIPS = {
		general: __( 'Short prompts work best. Name only what you need.', 'styble-ai' ),
		content: __( 'All copy → Text field. Say “subheading” to add Subheading. CTA → Info Box.', 'styble-ai' ),
		layout: __( 'Describe columns, left/right/top placement, and blocks — layout adapts to your prompt.', 'styble-ai' ),
		style: __( 'Prompt can set background, text color, padding, margin, and border on the section (and Text/icons for color).', 'styble-ai' ),
		page: __( 'Landing, About, or Pricing — several Containers at once.', 'styble-ai' ),
	};

	function fetchStatus() {
		return apiFetch( { path: '/' + NS + '/status' } );
	}

	function withDesign( prompt, designId, styles ) {
		styles = styles || DESIGN_STYLES;
		var style = null;
		for ( var i = 0; i < styles.length; i++ ) {
			if ( styles[ i ].id === designId ) {
				style = styles[ i ];
				break;
			}
		}
		var base = String( prompt || '' ).trim();
		if ( ! style || ! style.suffix ) {
			return base;
		}
		return base + style.suffix;
	}

	function examplesForIntent( list, intentId, resolved ) {
		var key = intentId === 'auto' ? resolved : intentId;
		var filtered = ( list || [] ).filter( function ( ex ) {
			return ex.intent === key;
		} );
		if ( filtered.length ) {
			return filtered;
		}
		if ( intentId === 'auto' ) {
			return ( list || [] )
				.filter( function ( ex ) {
					return ex.intent === 'content' || ex.intent === 'layout';
				} )
				.slice( 0, 6 );
		}
		return ( list || [] ).slice( 0, 6 );
	}

	function guessIntent( sel ) {
		if ( ! sel ) {
			return 'page';
		}
		if ( sel.leafName === 'styble/advanced-text' || sel.leafName === 'styble/info-box' ) {
			return 'content';
		}
		if ( sel.sectionClientId ) {
			return 'layout';
		}
		return 'page';
	}

	function guessApplyMode( sel, intent ) {
		if ( intent === 'page' ) {
			return 'insert';
		}
		if ( intent === 'content' ) {
			return sel &&
				( sel.leafName === 'styble/advanced-text' || sel.leafName === 'styble/info-box' )
				? 'update'
				: 'insert';
		}
		if ( intent === 'style' ) {
			return 'update';
		}
		// layout
		return sel && sel.sectionClientId ? 'update' : 'insert';
	}

	function selectionLabel( sel, intent, applyMode ) {
		var target = __( 'Insert at end of post', 'styble-ai' );
		if ( sel && sel.sectionClientId ) {
			target = sel.hasInnerBlocks
				? __( 'Selected Container (has content)', 'styble-ai' )
				: __( 'Selected Container (empty)', 'styble-ai' );
		} else if ( sel && sel.leafName ) {
			target = ( sel.leafName || '' ).replace( 'styble/', '' );
		}
		return (
			( applyMode === 'update' ? __( 'Update', 'styble-ai' ) : __( 'Insert', 'styble-ai' ) ) +
			' · ' +
			intent +
			' · ' +
			target
		);
	}

	function fieldsForSelection( sel ) {
		if ( sel && sel.leafName === 'styble/info-box' ) {
			return [ 'title', 'description', 'cta' ];
		}
		return [ 'heading' ];
	}

	function currentForSelection( sel ) {
		var ai = window.stybleAi;
		if ( ! sel || ! sel.leafClientId ) {
			return {};
		}
		if ( sel.leafName === 'styble/info-box' && ai && ai.getInfoBoxSnapshot ) {
			return ai.getInfoBoxSnapshot( sel.leafClientId );
		}
		var be = wp.data.select( 'core/block-editor' );
		var block = be.getBlock( sel.leafClientId );
		if ( block && block.name === 'styble/advanced-text' && block.attributes ) {
			var out = {
				heading: block.attributes.advancedTextContent || '',
			};
			if ( block.attributes.subHeading ) {
				out.subHeading = block.attributes.subHeadingContent || '';
			}
			return out;
		}
		return {};
	}

	function StatusChip( props ) {
		var status = props.status;
		var loading = props.loading;
		if ( loading && ! status ) {
			return el( 'span', { className: 'sai-chip sai-chip--muted' }, __( 'Checking…', 'styble-ai' ) );
		}
		if ( ! status ) {
			return el( 'span', { className: 'sai-chip sai-chip--err' }, __( 'Offline', 'styble-ai' ) );
		}
		if ( ! status.configured ) {
			return el( 'span', { className: 'sai-chip sai-chip--warn' }, __( 'Setup needed', 'styble-ai' ) );
		}
		var label = status.mock
			? __( 'Mock ready', 'styble-ai' )
			: ( status.provider || 'BYOK' ) + ( status.model ? ' · ' + status.model : '' );
		return el( 'span', { className: 'sai-chip sai-chip--ok' }, label );
	}

	function IntentTabs( props ) {
		return el(
			'div',
			{ className: 'sai-intents', role: 'tablist' },
			INTENTS.map( function ( item ) {
				var active = props.value === item.id;
				return el(
					'button',
					{
						key: item.id,
						type: 'button',
						role: 'tab',
						'aria-selected': active,
						className: 'sai-intent' + ( active ? ' is-active' : '' ),
						title: item.hint,
						onClick: function () {
							props.onChange( item.id );
						},
					},
					item.label
				);
			} )
		);
	}

	function ChipRow( props ) {
		return el(
			'div',
			{ className: 'sai-chips' },
			( props.items || [] ).map( function ( item ) {
				var active = props.value === item.id;
				return el(
					'button',
					{
						key: item.id || item.label,
						type: 'button',
						className: 'sai-chip-btn' + ( active ? ' is-active' : '' ),
						onClick: function () {
							props.onSelect( item );
						},
					},
					item.label
				);
			} )
		);
	}

	function AiSidebar() {
		var ai = window.stybleAi;
		var boot =
			typeof window !== 'undefined' && window.stybleAiEditor && window.stybleAiEditor.status
				? window.stybleAiEditor.status
				: null;

		var statusState = useState( boot );
		var status = statusState[ 0 ];
		var setStatus = statusState[ 1 ];
		var loadingState = useState( ! boot );
		var loading = loadingState[ 0 ];
		var setLoading = loadingState[ 1 ];
		var errorState = useState( null );
		var error = errorState[ 0 ];
		var setError = errorState[ 1 ];
		var noticeState = useState( null );
		var notice = noticeState[ 0 ];
		var setNotice = noticeState[ 1 ];
		var busyState = useState( false );
		var busy = busyState[ 0 ];
		var setBusy = busyState[ 1 ];

		var promptState = useState(
			__( 'One short sentence about FIFA World Cup 2026', 'styble-ai' )
		);
		var prompt = promptState[ 0 ];
		var setPrompt = promptState[ 1 ];
		var intentState = useState( 'content' );
		var intent = intentState[ 0 ];
		var setIntent = intentState[ 1 ];
		var applyState = useState( 'auto' );
		var applyMode = applyState[ 0 ];
		var setApplyMode = applyState[ 1 ];
		var designState = useState( '' );
		var design = designState[ 0 ];
		var setDesign = designState[ 1 ];
		var toneState = useState( 'professional' );
		var tone = toneState[ 0 ];
		var setTone = toneState[ 1 ];
		var previewState = useState( null );
		var preview = previewState[ 0 ];
		var setPreview = previewState[ 1 ];
		var examplesState = useState( EXAMPLE_PROMPTS );
		var examples = examplesState[ 0 ];
		var setExamples = examplesState[ 1 ];
		var designsState = useState( DESIGN_STYLES );
		var designs = designsState[ 0 ];
		var setDesigns = designsState[ 1 ];
		var tipsState = useState( PROMPT_TIPS );
		var tips = tipsState[ 0 ];
		var setTips = tipsState[ 1 ];
		var tipState = useState( '' );
		var activeTip = tipState[ 0 ];
		var setActiveTip = tipState[ 1 ];

		var selectedId = useSelect( function ( select ) {
			return select( 'core/block-editor' ).getSelectedBlockClientId();
		}, [] );

		var selection = ai && ai.resolveSelection ? ai.resolveSelection() : null;
		void selectedId;

		var resolvedIntent = intent === 'auto' ? guessIntent( selection ) : intent;
		var resolvedApply =
			applyMode === 'auto' ? guessApplyMode( selection, resolvedIntent ) : applyMode;

		var refresh = useCallback( function () {
			setLoading( true );
			setError( null );
			return fetchStatus()
				.then( function ( data ) {
					setStatus( data );
					return data;
				} )
				.catch( function ( err ) {
					setError( ( err && err.message ) || String( err ) );
					return null;
				} )
				.finally( function () {
					setLoading( false );
				} );
		}, [] );

		useEffect(
			function () {
				refresh();
			},
			[ refresh ]
		);

		useEffect(
			function () {
				apiFetch( { path: '/' + NS + '/schema' } )
					.then( function ( schema ) {
						if ( schema && schema.examplePrompts && schema.examplePrompts.length ) {
							setExamples( schema.examplePrompts );
						}
						if ( schema && schema.designStyles && schema.designStyles.length ) {
							setDesigns( schema.designStyles );
						}
						if ( schema && schema.promptTips ) {
							setTips(
								Object.assign( {}, PROMPT_TIPS, schema.promptTips )
							);
						}
					} )
					.catch( function () {} );
			},
			[]
		);

		useEffect(
			function () {
				function syncPending() {
					var pending = window.stybleAi && window.stybleAi.pendingPrompt;
					if ( ! pending ) {
						return;
					}
					setPrompt( pending );
					if ( window.stybleAi.pendingIntent ) {
						setIntent( window.stybleAi.pendingIntent );
					}
					window.stybleAi.pendingPrompt = null;
					window.stybleAi.pendingIntent = null;
				}
				syncPending();
				window.addEventListener( 'styble-ai-sync-prompt', syncPending );
				return function () {
					window.removeEventListener( 'styble-ai-sync-prompt', syncPending );
				};
			},
			[]
		);

		function runContent( fullPrompt ) {
			var plan =
				ai && ai.planFromPrompt
					? ai.planFromPrompt( fullPrompt )
					: { target: 'advanced-text', fields: [ 'heading' ], enableSubHeading: false };
			var blockName =
				selection && selection.leafName === 'styble/info-box'
					? 'info-box'
					: plan.target === 'info-box'
						? 'info-box'
						: 'advanced-text';
			// When updating an existing Advanced Text that already has subHeading on, keep that field.
			var fields = plan.fields.slice();
			if (
				selection &&
				selection.leafName === 'styble/advanced-text' &&
				selection.leafClientId
			) {
				var be = wp.data.select( 'core/block-editor' );
				var blk = be.getBlock( selection.leafClientId );
				if ( blk && blk.attributes && blk.attributes.subHeading && fields.indexOf( 'subHeading' ) === -1 ) {
					// Only if user already enabled it on the block — still don't invent unless rewriting.
				}
			}
			if ( selection && selection.leafName === 'styble/info-box' ) {
				fields = [ 'title', 'description', 'cta' ];
				blockName = 'info-box';
			}
			return apiFetch( {
				path: '/' + NS + '/content',
				method: 'POST',
				data: {
					action: 'generate',
					tone: tone,
					prompt: fullPrompt,
					locale: 'en',
					context: {
						block: blockName,
						fields: fields,
						current: currentForSelection( selection ),
					},
				},
			} ).then( function ( data ) {
				setPreview( { type: 'content', data: data, plan: plan } );
				if ( ! ai || ! ai.applyContent ) {
					return { ok: false };
				}
				var preferUpdate =
					resolvedApply === 'update' ||
					( resolvedApply === 'auto' &&
						selection &&
						( selection.leafName === 'styble/advanced-text' ||
							selection.leafName === 'styble/info-box' ) );
				// Inserting a new Info Box should not force-update a random text selection.
				if ( plan.target === 'info-box' && !( selection && selection.leafName === 'styble/info-box' ) ) {
					preferUpdate = false;
				}
				var result = ai.applyContent( data, preferUpdate ? 'update' : 'insert', {
					clientId: selection && selection.leafClientId,
					blockName: selection && selection.leafName,
					plan: plan,
					prompt: fullPrompt,
				} );
				if ( result && result.ok === false && result.reason === 'no-target' ) {
					result = ai.applyContent( data, 'insert', { plan: plan, prompt: fullPrompt } );
				}
				if ( result && result.ok ) {
					result.previewHeading =
						data.heading || data.title || ( result.applied && result.applied.advancedTextContent ) || '';
					result.plan = plan;
				}
				return result;
			} );
		}

		function runLayout( fullPrompt ) {
			return apiFetch( {
				path: '/' + NS + '/layout',
				method: 'POST',
				data: { prompt: fullPrompt, tone: tone },
			} ).then( function ( layout ) {
				setPreview( { type: 'layout', data: layout } );
				if ( ! ai ) {
					return { ok: false };
				}
				if ( resolvedApply === 'update' ) {
					var sectionId = selection && selection.sectionClientId;
					var result = ai.updateLayout( layout, {
						sectionClientId: sectionId,
						force: sectionId && selection && ! selection.hasInnerBlocks,
					} );
					if ( result && result.reason === 'needs-confirm' ) {
						if ( ! ai.confirmReplaceSection() ) {
							return { cancelled: true };
						}
						result = ai.updateLayout( layout, {
							sectionClientId: sectionId,
							confirmed: true,
						} );
					}
					return result;
				}
				return {
					ok: true,
					clientId: ai.insertLayout( layout, 'after-selection' ),
				};
			} );
		}

		function runStyle( fullPrompt ) {
			var preset = design && design !== '' ? design : '';
			var body = {};
			if ( preset ) {
				body.preset = preset;
			}
			if ( fullPrompt ) {
				body.prompt = fullPrompt;
			}
			if ( ! body.preset && ! body.prompt ) {
				body.preset = 'soft';
			}
			return apiFetch( {
				path: '/' + NS + '/style',
				method: 'POST',
				data: body,
			} ).then( function ( style ) {
				setPreview( { type: 'style', data: style } );
				if ( ! ai || ! ai.applyStyle ) {
					return { ok: false };
				}
				var clientId =
					( selection && selection.sectionClientId ) ||
					( selection && selection.leafClientId );
				return ai.applyStyle( style, { clientId: clientId } );
			} );
		}

		function runPage( fullPrompt ) {
			var template = 'landing';
			var p = fullPrompt.toLowerCase();
			if ( /pric(e|ing)|plan|tier/.test( p ) ) {
				template = 'pricing';
			} else if ( /about|team|story|company/.test( p ) ) {
				template = 'about';
			}
			return apiFetch( {
				path: '/' + NS + '/page',
				method: 'POST',
				data: { prompt: fullPrompt, template: template, tone: tone },
			} ).then( function ( page ) {
				setPreview( { type: 'page', data: page } );
				if ( ! ai || ! ai.insertPage ) {
					return { ok: false };
				}
				if ( resolvedApply === 'update' && selection && selection.sectionClientId ) {
					var first =
						page.sections && page.sections[ 0 ] ? page.sections[ 0 ].id : null;
					if ( ! first ) {
						return { ok: false, reason: 'no-sections' };
					}
					var result = ai.updatePageSection( page, {
						outlineId: first,
						sectionClientId: selection.sectionClientId,
					} );
					if ( result && result.reason === 'needs-confirm' ) {
						if ( ! ai.confirmReplaceSection() ) {
							return { cancelled: true };
						}
						result = ai.updatePageSection( page, {
							outlineId: first,
							sectionClientId: selection.sectionClientId,
							confirmed: true,
						} );
					}
					return result;
				}
				return ai.insertPage( page, { placement: 'end' } );
			} );
		}

		function onGenerate() {
			var userPrompt = String( prompt || '' ).trim();
			var hasLook = !!( design && design !== '' );
			if ( ! userPrompt && ! ( resolvedIntent === 'style' && hasLook ) ) {
				setError(
					resolvedIntent === 'style'
						? __( 'Choose a Look or describe background, color, or border.', 'styble-ai' )
						: __( 'Describe what you want in the prompt.', 'styble-ai' )
				);
				return;
			}
			if ( ! ( status && status.configured ) ) {
				setError( __( 'Configure Styble AI in Settings (Mock works without a key).', 'styble-ai' ) );
				return;
			}

			// Content: prompt only. Style: Look + optional prompt (no design suffix).
			// Layout/page: optional Look suffix.
			var fullPrompt =
				resolvedIntent === 'content' || resolvedIntent === 'style'
					? userPrompt
					: withDesign( userPrompt, design, designs );

			setBusy( true );
			setError( null );
			setNotice( null );

			var useLayout =
				resolvedIntent === 'layout' ||
				( ai &&
					ai.looksLikeMultiColumnLayout &&
					ai.looksLikeMultiColumnLayout( userPrompt ) );

			var runner =
				! useLayout && resolvedIntent === 'content'
					? function () {
							return runContent( userPrompt );
					  }
					: useLayout || resolvedIntent === 'layout'
						? function () {
								return runLayout( fullPrompt );
						  }
						: resolvedIntent === 'style'
							? function () {
									return runStyle( userPrompt );
							  }
							: function () {
									return runPage( fullPrompt );
							  };

			runner()
				.then( function ( result ) {
					if ( result && result.cancelled ) {
						return;
					}
					if ( result && result.ok === false ) {
						if ( result.reason === 'no-section' ) {
							setError( __( 'Select a Styble Container to update.', 'styble-ai' ) );
							return;
						}
						if ( result.reason === 'no-target' ) {
							setError(
								__(
									'Select an Advanced Text or Info Box to update, or switch Apply to Insert new.',
									'styble-ai'
								)
							);
							return;
						}
						setError( __( 'Could not apply result. Try Insert mode or another target.', 'styble-ai' ) );
						return;
					}
					setNotice(
						result && result.columnCount
							? __( 'Updated section with ', 'styble-ai' ) +
									result.columnCount +
									' ' +
									__( 'columns.', 'styble-ai' )
							: result && result.plan && result.plan.target === 'info-box'
							? __( 'Inserted Info Box from text + subheading + CTA.', 'styble-ai' )
							: result && result.previewHeading
								? __( 'Applied to Advanced Text (Text): ', 'styble-ai' ) +
									'“' +
									result.previewHeading +
									'”'
								: resolvedApply === 'update'
									? __( 'Updated from your prompt.', 'styble-ai' )
									: __( 'Inserted from your prompt.', 'styble-ai' )
					);
				} )
				.catch( function ( err ) {
					setError( ( err && err.message ) || String( err ) );
				} )
				.finally( function () {
					setBusy( false );
				} );
		}

		var configured = !!( status && status.configured );

		return el(
			Fragment,
			null,
			el(
				PluginSidebarMoreMenuItem,
				{ target: 'styble-ai-sidebar', icon: 'superhero' },
				__( 'Styble AI', 'styble-ai' )
			),
			el(
				PluginSidebar,
				{
					name: 'styble-ai-sidebar',
					title: __( 'Styble AI', 'styble-ai' ),
					icon: 'superhero',
					className: 'sai-plugin-sidebar',
				},
				el(
					'div',
					{ className: 'sai-copilot' },
					el(
						'div',
						{ className: 'sai-hero' },
						el( 'div', { className: 'sai-hero__brand' }, 'Styble AI' ),
						el(
							'p',
							{ className: 'sai-hero__tag' },
							__( 'Prompt → Styble blocks. Insert or update selection.', 'styble-ai' )
						),
						el( StatusChip, { status: status, loading: loading } )
					),

					el(
						'div',
						{ className: 'sai-target' },
						el( 'span', { className: 'sai-target__dot' } ),
						selectionLabel( selection, resolvedIntent, resolvedApply )
					),

					( error || notice ) &&
						el(
							Notice,
							{
								status: error ? 'error' : 'success',
								isDismissible: true,
								onRemove: function () {
									setError( null );
									setNotice( null );
								},
							},
							error || notice
						),

					el(
						'section',
						{ className: 'sai-panel' },
						el( 'label', { className: 'sai-label' }, __( 'What should AI do?', 'styble-ai' ) ),
						el( IntentTabs, {
							value: intent,
							onChange: function ( next ) {
								setIntent( next );
								setActiveTip( '' );
							},
						} )
					),

					el(
						'section',
						{ className: 'sai-panel' },
						el( 'label', { className: 'sai-label' }, __( 'Your prompt', 'styble-ai' ) ),
						el(
							'p',
							{ className: 'sai-tip' },
							( tips && tips[ resolvedIntent ] ) || ( tips && tips.general ) || PROMPT_TIPS.general
						),
						el( TextareaControl, {
							value: prompt,
							onChange: function ( value ) {
								setPrompt( value );
								setActiveTip( '' );
							},
							rows: 4,
							className: 'sai-prompt',
							placeholder: __(
								'e.g. One short sentence about FIFA World Cup 2026',
								'styble-ai'
							),
							help: __(
								'Keep it short. Styble builds real blocks from your words.',
								'styble-ai'
							),
						} ),
						el(
							'div',
							{ className: 'sai-examples' },
							el(
								'span',
								{ className: 'sai-label sai-label--inline' },
								__( 'Try an example', 'styble-ai' )
							),
							el( ChipRow, {
								items: examplesForIntent( examples, intent, resolvedIntent ),
								value: null,
								onSelect: function ( item ) {
									setPrompt( item.prompt );
									if ( item.intent ) {
										setIntent( item.intent );
									}
									setActiveTip( item.tip || '' );
									setPreview( null );
								},
							} ),
							activeTip &&
								el( 'p', { className: 'sai-tip sai-tip--chip' }, activeTip )
						)
					),

					el(
						'section',
						{ className: 'sai-panel' },
						el( 'label', { className: 'sai-label' }, __( 'Look (optional)', 'styble-ai' ) ),
						el( ChipRow, {
							items: designs,
							value: design,
							onSelect: function ( item ) {
								setDesign( item.id );
							},
						} )
					),

					el(
						'section',
						{ className: 'sai-panel sai-panel--row' },
						el( SelectControl, {
							label: __( 'Apply', 'styble-ai' ),
							value: applyMode,
							options: [
								{ label: __( 'Auto (smart)', 'styble-ai' ), value: 'auto' },
								{ label: __( 'Insert new', 'styble-ai' ), value: 'insert' },
								{ label: __( 'Update selected', 'styble-ai' ), value: 'update' },
							],
							onChange: setApplyMode,
						} ),
						el( SelectControl, {
							label: __( 'Tone', 'styble-ai' ),
							value: tone,
							options: [
								{ label: __( 'Professional', 'styble-ai' ), value: 'professional' },
								{ label: __( 'Casual', 'styble-ai' ), value: 'casual' },
								{ label: __( 'Bold', 'styble-ai' ), value: 'bold' },
								{ label: __( 'Friendly', 'styble-ai' ), value: 'friendly' },
							],
							onChange: setTone,
						} )
					),

					el(
						'div',
						{ className: 'sai-actions' },
						el(
							Button,
							{
								className: 'sai-generate',
								variant: 'primary',
								disabled: busy || ! configured || ! String( prompt || '' ).trim(),
								onClick: onGenerate,
							},
							busy
								? el( Fragment, null, el( Spinner ), ' ', __( 'Generating…', 'styble-ai' ) )
								: __( 'Generate with prompt', 'styble-ai' )
						),
						el(
							'div',
							{ className: 'sai-actions__secondary' },
							el(
								Button,
								{
									variant: 'tertiary',
									isSmall: true,
									onClick: refresh,
									disabled: loading,
								},
								__( 'Refresh', 'styble-ai' )
							),
							status &&
								status.settingsUrl &&
								el(
									Button,
									{
										variant: 'tertiary',
										isSmall: true,
										href: status.settingsUrl,
									},
									__( 'Settings', 'styble-ai' )
								),
							el(
								Button,
								{
									variant: 'tertiary',
									isSmall: true,
									disabled: ! configured,
									onClick: function () {
										if ( window.stybleAi && window.stybleAi.openPageModal ) {
											window.stybleAi.openPageModal( {
												mode: 'insert-page',
												prompt: prompt,
												template: 'landing',
											} );
										}
									},
								},
								__( 'Page outline…', 'styble-ai' )
							),
							el(
								Button,
								{
									variant: 'tertiary',
									isSmall: true,
									disabled: ! configured,
									onClick: function () {
										var sel = ai && ai.resolveSelection ? ai.resolveSelection() : {};
										if ( window.stybleAi && window.stybleAi.openLayoutModal ) {
											window.stybleAi.openLayoutModal( {
												mode: resolvedApply === 'update' ? 'update' : 'insert',
												clientId: sel.sectionClientId || null,
												empty: sel.sectionClientId && ! sel.hasInnerBlocks,
												prompt: prompt,
											} );
										}
									},
								},
								__( 'Section details…', 'styble-ai' )
							)
						)
					),

					preview &&
						el(
							'div',
							{ className: 'sai-preview' },
							el(
								'div',
								{ className: 'sai-preview__head' },
								el( 'strong', null, __( 'Last result', 'styble-ai' ) ),
								el( 'span', { className: 'sai-chip sai-chip--muted' }, preview.type )
							),
							el(
								'pre',
								{ className: 'sai-preview__body' },
								JSON.stringify( preview.data, null, 2 )
							)
						)
				)
			)
		);
	}

	registerPlugin( 'styble-ai', {
		render: AiSidebar,
		icon: 'superhero',
	} );
} )( window.wp, window );
