/**
 * The Organisations list in wp-admin (inc/admin-preview.php, inc/admin.php).
 *
 *  - "Preview": fills the one pop-up from the row's <template> and opens it.
 *    Escape, the close button or a click on the dark backdrop closes it, and
 *    focus goes back to the Preview link.
 *  - Topic tooltips: shown by CSS on hover and focus; Escape hides the one
 *    showing until the pointer or focus leaves it.
 */
( () => {
	const dialog = document.querySelector( '.cabwa-modal' );

	if ( dialog ) {
		const body = dialog.querySelector( '.cabwa-modal__body' );
		const title = dialog.querySelector( '#cabwa-preview-h' );
		const edit = dialog.querySelector( '[data-cabwa-preview-edit]' );
		const view = dialog.querySelector( '[data-cabwa-preview-view]' );
		let opener = null;

		document.addEventListener( 'click', ( e ) => {
			const btn = e.target.closest( '[data-cabwa-preview]' );
			if ( ! btn ) return;
			const tpl = document.getElementById( 'cabwa-preview-' + btn.dataset.cabwaPreview );
			if ( ! tpl ) return;
			body.replaceChildren( tpl.content.cloneNode( true ) );
			body.scrollTop = 0;
			edit.href = tpl.dataset.edit;
			view.href = tpl.dataset.view;
			title.textContent = tpl.dataset.title;
			opener = btn;
			dialog.showModal();
		} );

		dialog.querySelector( '.cabwa-modal__close' ).addEventListener( 'click', () => dialog.close() );
		// A click that starts and ends on the backdrop closes; a text selection dragged out does not.
		let downOnBackdrop = false;
		dialog.addEventListener( 'pointerdown', ( e ) => ( downOnBackdrop = e.target === dialog ) );
		dialog.addEventListener( 'click', ( e ) => {
			if ( e.target === dialog && downOnBackdrop ) dialog.close();
		} );
		dialog.addEventListener( 'close', () => opener?.focus() );
	}

	// Escape hides a topic tooltip without moving anything.
	document.addEventListener( 'keydown', ( e ) => {
		if ( e.key !== 'Escape' ) return;
		for ( const el of document.querySelectorAll( '.cabwa-area.has-tip:hover, .cabwa-area.has-tip:focus' ) ) {
			el.classList.add( 'is-quiet' );
		}
	} );
	const wake = ( e ) => e.target.closest?.( '.cabwa-area.has-tip' )?.classList.remove( 'is-quiet' );
	document.addEventListener( 'mouseout', wake );
	document.addEventListener( 'focusout', wake );
} )();
