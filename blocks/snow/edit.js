( function ( blocks, element, blockEditor, components, i18n ) {
	var el = element.createElement;
	var __ = i18n.__;
	var useBlockProps = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var InnerBlocks = blockEditor.InnerBlocks;

	blocks.registerBlockType( 'krivoshein-snow/snow', {
		edit: function ( props ) {
			return el(
				'div',
				useBlockProps( { className: 'krivoshein-snow-block' } ),
				el(
					InspectorControls,
					{},
					el(
						components.PanelBody,
						{ title: __( 'Snow', 'krivoshein-falling-snow' ), initialOpen: true },
						el( components.SelectControl, {
							label: __( 'Density', 'krivoshein-falling-snow' ),
							value: props.attributes.density || 'normal',
							options: [
								{ label: __( 'Low', 'krivoshein-falling-snow' ), value: 'low' },
								{ label: __( 'Normal', 'krivoshein-falling-snow' ), value: 'normal' },
								{ label: __( 'High', 'krivoshein-falling-snow' ), value: 'high' }
							],
							onChange: function ( value ) {
								props.setAttributes( { density: value } );
							}
						} ),
						el(
							'p',
							{ className: 'krivoshein-snow-editor-note' },
							__( 'On the site, this area uses the same snow settings as the plugin.', 'krivoshein-falling-snow' )
						)
					)
				),
				el( 'div', { className: 'krivoshein-snow-block__frame' }, __( 'Snow in a block', 'krivoshein-falling-snow' ) ),
				el( 'div', { className: 'krivoshein-snow-block__content' }, el( InnerBlocks ) )
			);
		},
		save: function () {
			return el( InnerBlocks.Content );
		}
	} );
}( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n ) );
