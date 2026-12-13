/**
 * The workspace's one modal. A native <dialog> with a navy bar (title, the
 * modal's own actions, close) and a body that fills the rest and scrolls on
 * its own. Escape, the close button or a click on the dark backdrop closes it,
 * and focus goes back to whatever opened it.
 *
 *   const m = modal( host, { title: 'CLC chart', size: 'xl', actions: '<button ...>' } );
 *   m.body.innerHTML = '...';
 *   m.open();
 *
 * Sizes: 'sm' 480px and 'md' 640px wide, as tall as their content; 'lg'
 * 1120 by 820px; 'xl' the window less 24px. All shrink to fit small screens.
 */
import { esc, icon } from 'cabwa-render';

let n = 0;

export function modal( host, { title, size = 'xl', actions = '', onClose } = {} ) {
	const id = `cab-modal-${ ++n }`;
	const el = document.createElement( 'dialog' );
	el.className = `cab-modal cab-modal--${ size }`;
	el.setAttribute( 'aria-labelledby', `${ id }-h` );
	el.innerHTML = `<div class="cab-modal__bar">
			<h2 id="${ id }-h">${ esc( title ) }</h2>
			<div class="cab-modal__actions">${ actions }</div>
			<button type="button" class="cab-modal__close" aria-label="Close">${ icon( 'close' ) }</button>
		</div>
		<div class="cab-modal__body"></div>`;
	host.append( el );

	let opener = null;
	el.querySelector( '.cab-modal__close' ).addEventListener( 'click', () => el.close() );

	// A click that starts and ends on the backdrop closes. Checking the press
	// as well stops a text selection dragged out of the modal from closing it.
	let downOnBackdrop = false;
	el.addEventListener( 'pointerdown', ( e ) => ( downOnBackdrop = e.target === el ) );
	el.addEventListener( 'click', ( e ) => {
		if ( e.target === el && downOnBackdrop ) el.close();
	} );

	el.addEventListener( 'close', () => {
		onClose?.();
		opener?.focus?.();
	} );

	return {
		el,
		body: el.querySelector( '.cab-modal__body' ),
		actions: el.querySelector( '.cab-modal__actions' ),
		get isOpen() {
			return el.open;
		},
		open() {
			opener = document.activeElement;
			el.showModal();
		},
		close: () => el.close(),
	};
}
