/* Detail page gallery: prev/next buttons, thumbnails, arrow keys. */
document.querySelectorAll( '[data-bsdimmo-gallery]' ).forEach( ( gallery ) => {
	const slides = gallery.querySelectorAll( '.bsdimmo-gallery__slide' );
	const thumbs = gallery.querySelectorAll( '[data-index]' );
	const counter = gallery.querySelector( '[data-current]' );
	let current = 0;

	const show = ( index ) => {
		current = ( index + slides.length ) % slides.length;
		slides.forEach( ( slide, i ) => ( slide.hidden = i !== current ) );
		thumbs.forEach( ( thumb, i ) => thumb.setAttribute( 'aria-current', String( i === current ) ) );
		thumbs[ current ]?.scrollIntoView( { block: 'nearest', inline: 'nearest' } );
		if ( counter ) {
			counter.textContent = current + 1;
		}
	};

	gallery.querySelectorAll( '[data-step]' ).forEach( ( button ) =>
		button.addEventListener( 'click', () => show( current + Number( button.dataset.step ) ) )
	);
	thumbs.forEach( ( thumb ) => thumb.addEventListener( 'click', () => show( Number( thumb.dataset.index ) ) ) );
	gallery.addEventListener( 'keydown', ( event ) => {
		if ( event.key === 'ArrowLeft' || event.key === 'ArrowRight' ) {
			show( current + ( event.key === 'ArrowRight' ? 1 : -1 ) );
		}
	} );
} );
