/**
 * Phase 3 — Layout AI on styble/container (empty CTA + toolbar).
 */
( function ( wp, window ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var createHigherOrderComponent = wp.compose.createHigherOrderComponent;
	var addFilter = wp.hooks.addFilter;
	var BlockControls = wp.blockEditor.BlockControls;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var ToolbarGroup = wp.components.ToolbarGroup;
	var ToolbarButton = wp.components.ToolbarButton;
	var PanelBody = wp.components.PanelBody;
	var Button = wp.components.Button;
	var __ = wp.i18n.__;
	var useSelect = wp.data.useSelect;

	function isConfigured() {
		var boot = window.stybleAiEditor && window.stybleAiEditor.status;
		return !!( boot && boot.configured );
	}

	function openModal( opts ) {
		if ( window.stybleAi && window.stybleAi.openLayoutModal ) {
			window.stybleAi.openLayoutModal( opts );
		}
	}

	function ContainerLayoutAi( props ) {
		var name = props.name;
		var clientId = props.clientId;
		var attributes = props.attributes || {};

		if ( name !== 'styble/container' || ! isConfigured() ) {
			return null;
		}

		var innerCount = useSelect(
			function ( select ) {
				var b = select( 'core/block-editor' ).getBlock( clientId );
				return b && b.innerBlocks ? b.innerBlocks.length : 0;
			},
			[ clientId ]
		);

		var isEmpty = ! attributes.layoutSelected && innerCount === 0;
		var hasContent = innerCount > 0;

		return el(
			Fragment,
			null,
			el(
				BlockControls,
				{ group: 'other' },
				el(
					ToolbarGroup,
					null,
					el( ToolbarButton, {
						icon: 'superhero',
						label: __( 'Styble AI layout', 'styble-ai' ),
						onClick: function () {
							openModal( {
								mode: isEmpty ? 'update' : 'update',
								clientId: clientId,
								empty: isEmpty,
								prompt: isEmpty
									? 'Hero with heading, subtext, Advanced Buttons, and image on the right'
									: '',
							} );
						},
					} )
				)
			),
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Styble AI layout', 'styble-ai' ), initialOpen: isEmpty },
					isEmpty &&
						el(
							'p',
							{ className: 'styble-ai-sidebar__help' },
							__( 'Generate a layout for this empty Container with AI.', 'styble-ai' )
						),
					el(
						'div',
						{ className: 'styble-ai-inspector-actions' },
						el(
							Button,
							{
								variant: 'primary',
								onClick: function () {
									openModal( {
										mode: 'update',
										clientId: clientId,
										empty: isEmpty,
										prompt:
											'Hero with heading, subtext, Advanced Buttons, and image on the right',
									} );
								},
							},
							isEmpty
								? __( 'Generate layout with AI', 'styble-ai' )
								: __( 'Update this section with AI', 'styble-ai' )
						),
						el(
							Button,
							{
								variant: 'secondary',
								onClick: function () {
									openModal( {
										mode: 'insert-below',
										clientId: clientId,
										prompt: 'Three equal feature columns with title and short description',
									} );
								},
							},
							__( 'Insert section below', 'styble-ai' )
						)
					),
					hasContent &&
						el(
							'p',
							{ className: 'styble-ai-sidebar__help' },
							__( 'Updating a filled section asks for confirmation before replacing content.', 'styble-ai' )
						)
				)
			)
		);
	}

	var withContainerLayoutAi = createHigherOrderComponent( function ( BlockEdit ) {
		return function ( props ) {
			return el(
				Fragment,
				null,
				el( BlockEdit, props ),
				el( ContainerLayoutAi, props )
			);
		};
	}, 'withStybleAiContainerLayout' );

	addFilter( 'editor.BlockEdit', 'styble-ai/container-layout', withContainerLayoutAi );
} )( window.wp, window );
