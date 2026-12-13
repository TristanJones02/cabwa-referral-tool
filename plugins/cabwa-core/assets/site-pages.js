/**
 * "Find a page on cabwa.com.au" on the Information link edit screen
 * (inc/site-pages.php). Picking a result fills Link, the title when empty,
 * and Published by when empty.
 */
( () => {
	const q = document.getElementById( 'cabwa-site-q' );
	if ( ! q ) return;
	const list = document.getElementById( 'cabwa-site-list' );
	const status = q.parentElement.querySelector( '.cabwa-site__status' );
	const PUBLISHER = 'Citizens Advice Bureau of WA';
	let timer;
	let last = '';
	let results = [];

	const esc = ( s ) => String( s ).replace( /[&<>"]/g, ( c ) => ( { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ c ] ) );
	const show = ( rows ) => {
		results = rows;
		list.innerHTML = rows.map( ( r, i ) => `<li><button type="button" data-i="${ i }"><span class="cabwa-site__title">${ esc( r.title ) }</span><span class="cabwa-site__url">${ esc( r.kind ) }, ${ esc( r.url ) }</span></button></li>` ).join( '' );
	};

	const search = async ( term ) => {
		status.textContent = 'Searching…';
		try {
			const rows = await wp.apiFetch( { path: `/cabwa/v1/site-pages?q=${ encodeURIComponent( term ) }` } );
			if ( term !== last ) return;
			show( rows );
			status.textContent = rows.length ? '' : 'No pages found.';
		} catch {
			if ( term !== last ) return;
			show( [] );
			status.textContent = 'Could not reach cabwa.com.au.';
		}
	};

	q.addEventListener( 'input', () => {
		clearTimeout( timer );
		last = q.value.trim();
		if ( last.length < 2 ) {
			show( [] );
			status.textContent = '';
			return;
		}
		timer = setTimeout( () => search( last ), 300 );
	} );
	// Enter in the box must not submit the post form.
	q.addEventListener( 'keydown', ( e ) => {
		if ( e.key === 'Enter' ) e.preventDefault();
	} );

	list.addEventListener( 'click', ( e ) => {
		const r = results[ e.target.closest( 'button' )?.dataset.i ];
		if ( ! r ) return;
		const set = ( id, value, onlyEmpty ) => {
			const el = document.getElementById( id );
			if ( el && ( ! onlyEmpty || ! el.value.trim() ) ) {
				el.value = value;
				el.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			}
		};
		set( 'cabwa_url', r.url, false );
		set( 'title', r.title, true );
		set( 'cabwa_publisher', PUBLISHER, true );
		document.getElementById( 'title-prompt-text' )?.classList.add( 'screen-reader-text' );
		show( [] );
		q.value = '';
		status.textContent = `Link set to ${ r.title }.`;
	} );
} )();
