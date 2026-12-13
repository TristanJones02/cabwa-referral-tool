/**
 * A small searchable dropdown in the spirit of Select2, with no jQuery:
 * type to filter, grouped options, ticks for what is chosen.
 * Keyboard: Down/Up move, Enter picks, Escape closes, Backspace in an empty
 * box removes the last tag. ARIA combobox + listbox pattern.
 *
 * combo( host, {
 *   label, placeholder, multiple,
 *   countLabel: ( n ) => '5 details',  // field text when several are chosen
 *   oneEach,                 // multiple, but one choice per group
 *   groups: () => [ { key, label, options: [ { value, label, tag, count, places } ] } ],
 *   (places: [ { key, label } ] inside the option, e.g. a region's suburbs.
 *   Typing one lists the matching places under the option, each choosable
 *   as "value@key".)
 *   onChange: ( values ) => {},
 * } ) => { set( values ), values(), open() }
 */
import { esc, icon } from 'cabwa-render';

let uid = 0;

export function combo( host, opts ) {
	const id = `cab-combo-${ ++uid }`;
	let values = [];
	let open = false;
	let active = -1; // index into the visible options
	let visible = [];

	host.classList.add( 'cab-combo' );
	host.classList.toggle( 'is-multi', !! opts.multiple );
	host.innerHTML = `
		<label class="cab-combo__label" for="${ id }-in">${ esc( opts.label ) }</label>
		<div class="cab-combo__field">
			<ul class="cab-combo__tags" aria-label="Chosen"></ul>
			<input id="${ id }-in" class="cab-combo__input" type="text" role="combobox" autocomplete="off" spellcheck="false"
				aria-expanded="false" aria-controls="${ id }-list" aria-autocomplete="list" placeholder="${ esc( opts.placeholder || '' ) }">
			<span class="cab-combo__chev" aria-hidden="true"></span>
		</div>
		<ul class="cab-combo__list" id="${ id }-list" role="listbox"${ opts.multiple ? ' aria-multiselectable="true"' : '' } aria-label="${ esc( opts.label ) }" hidden></ul>`;
	const field = host.querySelector( '.cab-combo__field' );
	const tags = host.querySelector( '.cab-combo__tags' );
	const input = host.querySelector( 'input' );
	const list = host.querySelector( '.cab-combo__list' );

	const all = () => opts.groups().flatMap( ( g ) => g.options.map( ( o ) => ( { ...o, group: g.key } ) ) );
	// A place inside an option is chosen as "option@place", e.g. "perth-metro@mundaring".
	const find = ( v ) => {
		const hit = all().find( ( o ) => o.value === v );
		if ( hit || ! v.includes( '@' ) ) return hit;
		const [ pv, pk ] = v.split( '@' );
		const parent = all().find( ( o ) => o.value === pv );
		const place = parent?.places?.find( ( p ) => p.key === pk );
		return place && { value: v, label: place.label, tag: `${ place.label }, ${ ( parent.tag || parent.label ).replace( /\s*\(.*\)$/, '' ) }` };
	};

	/**
	 * The field always stays one line high: one choice shows as its value,
	 * several as a count ("5 details"), with one button to clear them. The
	 * open list ticks every choice, and the page can spell them out elsewhere.
	 */
	function renderTags() {
		const tagOf = ( v ) => {
			const o = find( v );
			return o ? o.tag || o.label : v;
		};
		const n = values.length;
		const text = ! n ? '' : n === 1 ? tagOf( values[ 0 ] ) : ( opts.countLabel || ( ( k ) => `${ k } chosen` ) )( n );
		tags.innerHTML = text ? `<li><button type="button" class="cab-combo__clear" data-remove="*" aria-label="Clear ${ esc( n === 1 ? text : values.map( tagOf ).join( ', ' ) ) }">${ icon( 'close' ) }</button></li>` : '';
		input.placeholder = text || opts.placeholder || '';
		host.classList.toggle( 'has-value', !! text );
	}

	function renderList() {
		const q = input.value.trim().toLowerCase();
		visible = [];
		let html = '';
		for ( const g of opts.groups() ) {
			const groupHit = q && g.label.toLowerCase().includes( q );
			const hits = new Map();
			const options = g.options.filter( ( o ) => {
				const found = q ? placesMatching( o.places, q ) : [];
				if ( found.length ) hits.set( o.value, found );
				return ! q || groupHit || o.label.toLowerCase().includes( q ) || found.length > 0;
			} ).flatMap( ( o ) => [ o, ...( hits.get( o.value ) || [] ).slice( 0, 6 ).map( ( p ) => ( { value: `${ o.value }@${ p.key }`, label: p.label, count: o.count, indent: true } ) ) ] );
			if ( ! options.length ) continue;
			if ( g.label ) html += `<li class="cab-combo__group" role="presentation">${ esc( g.label ) }</li>`;
			for ( const o of options ) {
				const i = visible.push( { ...o, group: g.key } ) - 1;
				const sel = values.includes( o.value );
				const none = o.count === 0 && ! sel;
				html += `<li id="${ id }-o${ i }" class="cab-combo__opt${ i === active ? ' is-active' : '' }${ none ? ' is-none' : '' }${ o.indent ? ' is-indent' : '' }" role="option" aria-selected="${ sel }" data-i="${ i }">
					<span class="cab-combo__tick" aria-hidden="true">${ sel ? icon( 'check' ) : '' }</span>
					<span class="cab-combo__text">${ esc( o.label ) }${ hits.get( o.value )?.length > 6 ? `<span class="cab-combo__sub">${ hits.get( o.value ).length } places match, the first 6 are below</span>` : '' }</span>
					${ o.count !== undefined ? `<span class="cab-combo__count">${ o.count }</span>` : '' }
				</li>`;
			}
		}
		list.innerHTML = html || `<li class="cab-combo__empty" role="presentation">Nothing matches "${ esc( input.value ) }"</li>`;
		if ( active >= 0 && visible[ active ] ) input.setAttribute( 'aria-activedescendant', `${ id }-o${ active }` );
		else input.removeAttribute( 'aria-activedescendant' );
	}

	/** Names that start with what was typed, or have a word that does. Exact matches first. */
	function placesMatching( places, q ) {
		if ( ! places || q.length < 2 ) return [];
		const exact = ( p ) => ( p.key === q || p.label.toLowerCase() === q ? -1 : 0 );
		return places
			.filter( ( p ) => {
				const l = p.label.toLowerCase();
				return l.startsWith( q ) || l.includes( ' ' + q );
			} )
			.sort( ( a, b ) => exact( a ) - exact( b ) || a.label.length - b.label.length );
	}

	function setOpen( next ) {
		if ( open === next ) return;
		open = next;
		list.hidden = ! open;
		input.setAttribute( 'aria-expanded', String( open ) );
		host.classList.toggle( 'is-open', open );
		if ( open ) {
			active = -1;
			renderList();
		} else {
			input.value = '';
			input.removeAttribute( 'aria-activedescendant' );
		}
	}

	function choose( o ) {
		if ( ! o ) return;
		if ( ! opts.multiple ) {
			values = values[ 0 ] === o.value ? [] : [ o.value ];
			commit();
			setOpen( false );
			return;
		}
		if ( values.includes( o.value ) ) values = values.filter( ( v ) => v !== o.value );
		else {
			if ( opts.oneEach ) values = values.filter( ( v ) => find( v )?.group !== o.group );
			values = [ ...values, o.value ];
		}
		input.value = '';
		commit();
		renderList();
	}

	function commit() {
		renderTags();
		opts.onChange( [ ...values ] );
	}

	function move( d ) {
		if ( ! open ) return setOpen( true );
		if ( ! visible.length ) return;
		active = ( active + d + visible.length ) % visible.length;
		renderList();
		list.querySelector( '.is-active' )?.scrollIntoView( { block: 'nearest' } );
	}

	field.addEventListener( 'mousedown', ( e ) => {
		if ( e.target.closest( '[data-remove]' ) ) return;
		e.preventDefault();
		input.focus();
		setOpen( ! open );
	} );
	tags.addEventListener( 'click', ( e ) => {
		const b = e.target.closest( '[data-remove]' );
		if ( ! b ) return;
		values = b.dataset.remove === '*' ? [] : values.filter( ( v ) => v !== b.dataset.remove );
		commit();
		input.focus();
	} );
	list.addEventListener( 'mousedown', ( e ) => e.preventDefault() ); // keep focus in the input
	list.addEventListener( 'click', ( e ) => {
		const li = e.target.closest( '[data-i]' );
		if ( li ) choose( visible[ +li.dataset.i ] );
	} );
	input.addEventListener( 'input', () => {
		setOpen( true ); // opening resets the highlight, so set it after
		active = 0;
		renderList();
	} );
	input.addEventListener( 'keydown', ( e ) => {
		if ( e.key === 'ArrowDown' ) { e.preventDefault(); move( 1 ); }
		else if ( e.key === 'ArrowUp' ) { e.preventDefault(); move( -1 ); }
		else if ( e.key === 'Enter' ) {
			if ( open ) { e.preventDefault(); choose( visible[ active ] ); }
		} else if ( e.key === 'Escape' ) {
			if ( open ) { e.preventDefault(); e.stopPropagation(); setOpen( false ); }
		} else if ( e.key === 'Backspace' && ! input.value && values.length ) {
			values = values.slice( 0, -1 );
			commit();
			if ( open ) renderList();
		}
	} );
	input.addEventListener( 'blur', () => setOpen( false ) );

	renderTags();
	return {
		set( next ) {
			values = [ ...next ];
			renderTags();
			if ( open ) renderList();
		},
		values: () => [ ...values ],
	};
}
