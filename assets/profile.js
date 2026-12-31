/* Photo picker on the profile screen. */
( function () {
	const field = document.getElementById( 'phx-aeo-image' );
	const preview = document.getElementById( 'phx-aeo-image-preview' );
	const choose = document.getElementById( 'phx-aeo-image-choose' );
	const remove = document.getElementById( 'phx-aeo-image-remove' );
	if ( ! field || ! choose || ! remove ) {
		return;
	}
	const show = ( url ) => {
		preview.textContent = '';
		if ( url ) {
			const image = document.createElement( 'img' );
			image.src = url;
			image.alt = '';
			image.width = 96;
			preview.append( image );
		}
		remove.hidden = field.value === '0';
	};
	let frame;
	choose.addEventListener( 'click', () => {
		frame = frame || wp.media( { title: wp.i18n.__( 'Choose photo', 'aeo-essentials' ), library: { type: 'image' }, multiple: false } );
		frame.off( 'select' ).on( 'select', () => {
			const image = frame.state().get( 'selection' ).first().toJSON();
			field.value = String( image.id );
			show( image.sizes?.thumbnail?.url || image.url );
		} );
		frame.open();
	} );
	remove.addEventListener( 'click', () => {
		field.value = '0';
		show( '' );
		choose.focus();
	} );
	remove.hidden = field.value === '0';
} )();
