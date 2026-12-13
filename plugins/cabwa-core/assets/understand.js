/**
 * Plain-words search: reads what a volunteer typed ("landlord's kicking me
 * out, I'm 17, on Centrelink, live in Bunbury") and suggests a legal area or
 * topic, a region and client details. No AI and nothing leaves the browser:
 * phrase lists (inc/phrases.php), word stems, one-letter typos on longer
 * words, negation ("no DV") and the ABS suburb and postcode list.
 *
 * Suggestions only. The workspace shows them and staff choose to use them.
 */

const NEGATORS = new Set( [ 'no', 'not', 'never', 'isnt', 'arent', 'wasnt', 'werent', 'dont', 'doesnt', 'didnt', 'hasnt', 'havent', 'without', 'nil', 'none', 'neither', 'nor', 'denies', 'deny' ] );
const MAX_GAP = 2; // other words allowed between a phrase's words

/** Lower case, straight apostrophes dropped ("won't" = "wont"), hyphens as spaces. */
export function normalise( s ) {
	return String( s ).toLowerCase().replace( /[’'`]/g, '' ).replace( /[-‐–—/]/g, ' ' );
}

/** Words with their place in the original text. */
function tokens( text ) {
	const out = [];
	for ( const m of String( text ).toLowerCase().matchAll( /[a-z0-9]+(?:['’`][a-z0-9]+)*/g ) ) {
		const w = m[ 0 ].replace( /['’`]/g, '' );
		out.push( { w, s: stem( w ), at: m.index, len: m[ 0 ].length } );
	}
	return out;
}

/** A comma or full stop between two words ends a phrase and a "no". */
const BREAK = /[,.;:!?()]/;
const broken = ( text, a, b ) => BREAK.test( text.slice( a.at + a.len, b.at ) );

/** Light suffix stripping so "evicted", "eviction" and "evicting" meet. */
export function stem( w ) {
	if ( w.length <= 3 || /\d/.test( w ) ) return w;
	for ( const [ suf, rep ] of [ [ 'ations', '' ], [ 'ation', '' ], [ 'ments', '' ], [ 'ment', '' ], [ 'ions', '' ], [ 'ion', '' ], [ 'ings', '' ], [ 'ing', '' ], [ 'ies', 'y' ], [ 'ied', 'y' ], [ 'ed', '' ], [ 'es', '' ], [ 's', '' ] ] ) {
		if ( w.endsWith( suf ) && w.length - suf.length >= 3 ) {
			w = w.slice( 0, -suf.length ) + rep;
			break;
		}
	}
	if ( w.length > 4 && w.endsWith( 'e' ) ) w = w.slice( 0, -1 );
	if ( w.length > 4 && /([b-df-hj-np-tv-z])\1$/.test( w ) && ! w.endsWith( 'ss' ) && ! w.endsWith( 'll' ) ) w = w.slice( 0, -1 ); // "stopped" -> "stop"
	return w;
}

/** True when a and b differ by at most one letter (added, dropped, changed or swapped). */
function nearly( a, b ) {
	if ( a === b ) return true;
	const la = a.length, lb = b.length;
	if ( Math.abs( la - lb ) > 1 ) return false;
	let i = 0;
	while ( i < la && i < lb && a[ i ] === b[ i ] ) i++;
	if ( la === lb ) return a.slice( i + 1 ) === b.slice( i + 1 ) || ( a[ i ] === b[ i + 1 ] && a[ i + 1 ] === b[ i ] && a.slice( i + 2 ) === b.slice( i + 2 ) );
	return la > lb ? a.slice( i + 1 ) === b.slice( i ) : a.slice( i ) === b.slice( i + 1 );
}

/** Does a typed word match a phrase word? Exact stem, or one typo on words of 5+ letters. */
function same( tok, pw ) {
	if ( tok.s === pw.s ) return true;
	return pw.w.length >= 6 && tok.w.length >= 6 && tok.w[ 0 ] === pw.w[ 0 ] && ! /\d/.test( tok.w ) && ( nearly( tok.w, pw.w ) || nearly( tok.s, pw.s ) );
}

/** Compile phrases once: [{ words, tag, len }]. */
function compile( entries ) {
	const out = [];
	for ( const [ tag, list ] of entries ) {
		for ( const p of list ) {
			const words = tokens( p ).map( ( { w, s } ) => ( { w, s } ) );
			if ( words.length ) out.push( { words, tag, len: words.length, text: p } );
		}
	}
	return out;
}

/** Every place a phrase occurs: first word anywhere, later words within MAX_GAP. */
function findAll( text, toks, phrases ) {
	const hits = [];
	for ( const ph of phrases ) {
		for ( let i = 0; i < toks.length; i++ ) {
			if ( ! same( toks[ i ], ph.words[ 0 ] ) ) continue;
			const used = [ i ];
			let j = i;
			for ( let k = 1; k < ph.words.length; k++ ) {
				let found = -1;
				for ( let g = j + 1; g <= j + 1 + MAX_GAP && g < toks.length; g++ ) {
					if ( broken( text, toks[ g - 1 ], toks[ g ] ) ) break;
					if ( same( toks[ g ], ph.words[ k ] ) ) { found = g; break; }
				}
				if ( found < 0 ) { j = -1; break; }
				used.push( found );
				j = found;
			}
			if ( j < 0 ) continue;
			const gaps = used[ used.length - 1 ] - i + 1 - used.length;
			hits.push( { ph, start: i, end: used[ used.length - 1 ], used, score: ph.len * 2 - gaps } );
		}
	}
	return hits;
}

/** Longest first; drop any hit that shares a word with a better one. */
function bestNonOverlapping( hits ) {
	const taken = new Set();
	const out = [];
	for ( const h of hits.sort( ( a, b ) => b.score - a.score || a.start - b.start ) ) {
		if ( h.used.some( ( u ) => taken.has( u ) ) ) continue;
		h.used.forEach( ( u ) => taken.add( u ) );
		out.push( h );
	}
	return out;
}

function negated( text, toks, h ) {
	for ( let i = h.start - 1; i >= Math.max( 0, h.start - 3 ); i-- ) {
		if ( broken( text, toks[ i ], toks[ i + 1 ] ) ) return false;
		if ( NEGATORS.has( toks[ i ].w ) ) return true;
	}
	return false;
}
const wordsOf = ( text, toks, h ) => text.slice( toks[ h.start ].at, toks[ h.end ].at + toks[ h.end ].len );

/**
 * @param {object} cfg  data.understand from the page plus postcodes, areas, regions, questions.
 * @return {(text:string)=>Array<{kind:string,key:string,value:string,label:string,word:string}>}
 */
export function makeUnderstander( cfg ) {
	const areaOf = {};
	const labelOf = {};
	for ( const a of cfg.areas ) {
		areaOf[ a.slug ] = a.slug;
		labelOf[ a.slug ] = a.label;
		for ( const t of a.topics ) {
			areaOf[ t.slug ] = a.slug;
			labelOf[ t.slug ] = t.label;
		}
	}
	const topicPhrases = compile( Object.entries( cfg.u.topics ).filter( ( [ slug ] ) => areaOf[ slug ] ) );
	const factPhrases = {};
	for ( const [ k, byValue ] of Object.entries( cfg.u.facts ) ) factPhrases[ k ] = compile( Object.entries( byValue ) );
	const agePhrases = compile( Object.entries( cfg.u.ages ) );

	// Places: ABS suburbs and towns, plus everyday region names. Keys are normalised.
	const places = new Map();
	const placeKey = new Map(); // normalised name -> ABS list key, for finding nearby services
	for ( const [ k, r ] of Object.entries( cfg.postcodes || {} ) ) {
		if ( /^\d+$/.test( k ) ) continue;
		const norm = tokens( k ).map( ( t ) => t.w ).join( ' ' );
		places.set( norm, r );
		placeKey.set( norm, k );
	}
	for ( const [ k, r ] of Object.entries( cfg.u.regionPhrases ) ) places.set( tokens( k ).map( ( t ) => t.w ).join( ' ' ), r );
	const common = new Set( cfg.u.commonPlaces );
	const allowed = new Set( cfg.u.allowedPlaces );
	const longPlaces = [ ...places.keys() ].filter( ( k ) => ! k.includes( ' ' ) && k.length >= 7 && ! common.has( k ) );

	function findRegion( text, toks ) {
		const found = [];
		for ( const m of text.matchAll( /\b(6\d{3})\b/g ) ) {
			const r = cfg.postcodes?.[ m[ 1 ] ];
			if ( r ) found.push( { r, word: m[ 1 ], at: m.index, place: m[ 1 ] } );
		}
		const taken = new Set();
		for ( let n = 4; n >= 1; n-- ) {
			for ( let i = 0; i + n <= toks.length; i++ ) {
				if ( toks.slice( i, i + n ).some( ( t, d ) => taken.has( i + d ) || ( d && broken( text, toks[ i + d - 1 ], t ) ) ) ) continue;
				const key = toks.slice( i, i + n ).map( ( t ) => t.w ).join( ' ' );
				let r = places.get( key );
				const raw = text.slice( toks[ i ].at, toks[ i + n - 1 ].at + toks[ i + n - 1 ].len );
				if ( r && common.has( key ) && ! ( allowed.has( key ) && /^[A-Z]/.test( raw ) ) ) r = null;
				if ( ! r && n === 1 && toks[ i ].w.length >= 7 && /^[a-z]/i.test( toks[ i ].w ) ) {
					const near = longPlaces.find( ( p ) => nearly( p, toks[ i ].w ) );
					if ( near ) r = places.get( near );
				}
				if ( ! r ) continue;
				for ( let d = 0; d < n; d++ ) taken.add( i + d );
				found.push( { r, word: raw, at: toks[ i ].at, i, place: placeKey.get( key ) || ( n === 1 && placeKey.get( longPlaces.find( ( p ) => nearly( p, toks[ i ].w ) ) ) ) || '' } );
			}
		}
		if ( ! found.length ) return null;
		// Where they live beats a place mentioned in passing.
		const lives = found.find( ( f ) => /\b(?:live|lives|living|staying|stay|based|from|reside|resides|home is|house is)\s+(?:\w+\s+){0,2}$/i.test( text.slice( Math.max( 0, f.at - 40 ), f.at ) ) );
		return lives || found.sort( ( a, b ) => a.at - b.at )[ 0 ];
	}

	function findAge( text ) {
		const t = text.toLowerCase();
		const pats = [
			/\b(\d{1,3})\s*(?:yo|y\.o\.?|y\/o|yrs?|years?)(?:\s*old|\s+of\s+age)?\b/,
			/\b(?:im|i'm|i’m|i am|aged?|age is|he is|hes|he's|she is|shes|she's|they are|theyre|they're|client is|turned|turning|just turned)\s+(\d{1,3})\b(?!\s*(?:kids|children|days|weeks|months|dollars|k\b|%|am|pm))/,
		];
		for ( const p of pats ) {
			const m = t.match( p );
			if ( ! m ) continue;
			const n = Number( m[ 1 ] );
			if ( n < 1 || n > 110 ) continue;
			const band = Object.entries( cfg.u.ageBands ).find( ( [ , [ lo, hi ] ] ) => n >= lo && n <= hi );
			if ( band ) return { v: band[ 0 ], word: m[ 0 ].trim() };
		}
		return null;
	}

	return function understand( text ) {
		const out = [];
		if ( ! text || text.trim().length < 3 ) return out;
		const toks = tokens( text );

		// Legal area and topic: phrase scores add up per topic and per area.
		const hits = bestNonOverlapping( findAll( text, toks, topicPhrases ) ).filter( ( h ) => ! negated( text, toks, h ) );
		if ( hits.length ) {
			const areaScore = {}, topicScore = {}, best = {};
			for ( const h of hits ) {
				const slug = h.ph.tag, area = areaOf[ slug ];
				areaScore[ area ] = ( areaScore[ area ] || 0 ) + h.score;
				if ( slug !== area ) topicScore[ slug ] = ( topicScore[ slug ] || 0 ) + h.score;
				if ( ! best[ slug ] || h.score > best[ slug ].score ) best[ slug ] = h;
			}
			const area = Object.keys( areaScore ).sort( ( a, b ) => areaScore[ b ] - areaScore[ a ] )[ 0 ];
			const topic = Object.keys( topicScore ).filter( ( t ) => areaOf[ t ] === area ).sort( ( a, b ) => topicScore[ b ] - topicScore[ a ] )[ 0 ];
			const why = best[ topic || area ] || Object.values( best ).filter( ( h ) => areaOf[ h.ph.tag ] === area ).sort( ( a, b ) => b.score - a.score )[ 0 ];
			out.push( {
				kind: 'area',
				key: 'area',
				value: topic ? `${ area }|${ topic }` : area,
				label: topic ? labelOf[ topic ] : labelOf[ area ],
				word: wordsOf( text, toks, why ),
			} );
		}

		const region = findRegion( text, toks );
		if ( region ) out.push( { kind: 'answer', key: 'region', value: region.r, place: region.place, label: cfg.regions[ region.r ], word: region.word } );

		// Client details. A negated cue ("no DV", "not Aboriginal") answers No.
		for ( const [ k, phrases ] of Object.entries( factPhrases ) ) {
			const h = bestNonOverlapping( findAll( text, toks, phrases ) )[ 0 ];
			if ( ! h ) continue;
			let v = h.ph.tag;
			if ( negated( text, toks, h ) ) {
				if ( v !== 'yes' || ! cfg.questions[ k ]?.options.no ) continue;
				v = 'no';
			}
			out.push( { kind: 'answer', key: k, value: v, label: cfg.questions[ k ].options[ v ], word: wordsOf( text, toks, h ) } );
		}

		const age = findAge( text ) || ( () => {
			const h = bestNonOverlapping( findAll( text, toks, agePhrases ) ).find( ( x ) => ! negated( text, toks, x ) );
			return h && { v: h.ph.tag, word: wordsOf( text, toks, h ) };
		} )();
		if ( age ) out.push( { kind: 'answer', key: 'age', value: age.v, label: cfg.questions.age.options[ age.v ], word: age.word } );

		return out;
	};
}
