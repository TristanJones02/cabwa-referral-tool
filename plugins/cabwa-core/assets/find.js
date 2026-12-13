/**
 * Find in page, like a browser's: type to highlight every match inside
 * `scope`, "3 of 12", Enter or the arrows for the next match, Shift+Enter
 * for the previous one. Matches ignore case and the kind of apostrophe.
 *
 *   const f = finder( scope, { input, count, prev, next } );
 *   f.run( 'tenancy' );  f.step( 1 );  f.clear();
 */
const fold = ( s ) => s.toLowerCase().replace( /[‘’ʼ]/g, "'" ).replace( /[“”]/g, '"' );

export function finder( scope, { input, count, prev, next } ) {
	let hits = [];
	let at = -1;
	let searched = ''; // the text the current matches are for

	function clear() {
		for ( const m of scope.querySelectorAll( 'mark.cab-find__hit' ) ) {
			m.replaceWith( ...m.childNodes );
		}
		scope.normalize();
		hits = [];
		at = -1;
	}

	function show() {
		hits.forEach( ( h, i ) => h.classList.toggle( 'is-current', i === at ) );
		const q = input.value.trim();
		count.textContent = ! q ? '' : hits.length ? `${ at + 1 } of ${ hits.length }` : 'No matches';
		count.dataset.none = String( !! q && ! hits.length );
		prev.disabled = next.disabled = hits.length < 2;
		hits[ at ]?.scrollIntoView( { block: 'center', inline: 'nearest' } );
	}

	function run( raw ) {
		searched = raw;
		clear();
		const q = fold( raw.trim() );
		if ( q.length ) {
			const walker = document.createTreeWalker( scope, NodeFilter.SHOW_TEXT );
			const nodes = [];
			while ( walker.nextNode() ) nodes.push( walker.currentNode );
			for ( const node of nodes ) {
				const text = fold( node.nodeValue );
				let i = text.indexOf( q );
				if ( i < 0 ) continue;
				// Split from the end so earlier offsets stay right.
				const spots = [];
				while ( i >= 0 ) {
					spots.push( i );
					i = text.indexOf( q, i + q.length );
				}
				let rest = node;
				const made = [];
				for ( const s of spots.reverse() ) {
					const after = rest.splitText( s );
					after.splitText( q.length );
					const mark = document.createElement( 'mark' );
					mark.className = 'cab-find__hit';
					after.replaceWith( mark );
					mark.append( after );
					made.unshift( mark );
				}
				hits.push( ...made );
			}
			at = hits.length ? 0 : -1;
		}
		show();
	}

	function step( dir ) {
		if ( ! hits.length ) return;
		at = ( at + dir + hits.length ) % hits.length;
		show();
	}

	let timer = 0;
	input.addEventListener( 'input', () => {
		clearTimeout( timer );
		timer = setTimeout( () => {
			timer = 0;
			run( input.value );
		}, 120 );
	} );
	input.addEventListener( 'keydown', ( e ) => {
		if ( e.key === 'Enter' ) {
			e.preventDefault();
			if ( timer || input.value !== searched ) {
				// Typed and pressed Enter straight away: search now, starting at the first match.
				clearTimeout( timer );
				timer = 0;
				run( input.value );
			} else {
				step( e.shiftKey ? -1 : 1 );
			}
		} else if ( e.key === 'Escape' && input.value ) {
			// First Escape clears the search; the next one closes the window as usual.
			e.preventDefault();
			input.value = '';
			run( '' );
		}
	} );
	prev.addEventListener( 'click', () => step( -1 ) );
	next.addEventListener( 'click', () => step( 1 ) );

	return { run, step, clear, get size() { return hits.length; } };
}
