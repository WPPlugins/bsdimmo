/**
 * Editor side of the BSDimmo blocks (registered in PHP, rendered on the server).
 * Plain JS, no build step: sidebar settings + live preview via ServerSideRender.
 */
( function ( wp ) {
	const el = wp.element.createElement;
	const { __ } = wp.i18n;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, SelectControl, RangeControl, ToggleControl, Disabled } = wp.components;
	const ServerSideRender = wp.serverSideRender;
	const terms = window.bsdimmoTerms || {};
	const filterLabels = {
		vermarktungsart: __( 'Marketing Type', 'bsdimmo' ),
		objektart: __( 'Property Type', 'bsdimmo' ),
		ort: __( 'Location', 'bsdimmo' ),
	};

	const filterControls = ( { attributes, setAttributes } ) =>
		Object.keys( filterLabels ).map( ( param ) =>
			el( SelectControl, {
				key: param,
				label: filterLabels[ param ],
				value: attributes[ param ],
				options: [ { label: __( 'All', 'bsdimmo' ), value: '' } ].concat( terms[ param ] || [] ),
				onChange: ( value ) => setAttributes( { [ param ]: value } ),
				__nextHasNoMarginBottom: true,
			} )
		);

	const countControl = ( label, max ) => ( { attributes, setAttributes } ) =>
		el( RangeControl, {
			key: 'anzahl',
			label,
			min: 1,
			max,
			value: attributes.anzahl,
			onChange: ( anzahl ) => setAttributes( { anzahl } ),
			__nextHasNoMarginBottom: true,
		} );

	const edit = ( name, controls ) => ( props ) =>
		el(
			'div',
			useBlockProps(),
			controls.length > 0 &&
				el( InspectorControls, null, el( PanelBody, { title: __( 'Settings', 'bsdimmo' ) }, controls.flatMap( ( control ) => control( props ) ) ) ),
			// Disabled: links and the form in the preview must not navigate away from the editor.
			el( Disabled, null, el( ServerSideRender, { block: name, attributes: props.attributes } ) )
		);

	wp.blocks.registerBlockType( 'bsdimmo/liste', {
		edit: edit( 'bsdimmo/liste', [
			filterControls,
			countControl( __( 'Properties per page', 'bsdimmo' ), 48 ),
			( { attributes, setAttributes } ) =>
				el( ToggleControl, {
					key: 'suche',
					label: __( 'Show search form', 'bsdimmo' ),
					checked: attributes.suche,
					onChange: ( suche ) => setAttributes( { suche } ),
					__nextHasNoMarginBottom: true,
				} ),
		] ),
		save: () => null,
	} );

	wp.blocks.registerBlockType( 'bsdimmo/teaser', {
		edit: edit( 'bsdimmo/teaser', [ filterControls, countControl( __( 'Number of properties', 'bsdimmo' ), 12 ) ] ),
		save: () => null,
	} );

	wp.blocks.registerBlockType( 'bsdimmo/suche', {
		edit: edit( 'bsdimmo/suche', [] ),
		save: () => null,
	} );
} )( window.wp );
