/**
 * The client printout, the CLC chart and Reports as real PDFs, made in the browser
 * with pdfmake (assets/vendor/pdfmake, loaded the first time a PDF is made).
 *
 * Page breaks: a service moves whole to the next page if it does not fit.
 * A long one (many offices) starts where it is instead, its top part kept
 * together and its office table running on, one whole office per row, with
 * the headings repeated. Chart rows run on across pages, as they did in the
 * Word chart, with the headings repeated.
 *
 * pdfmake may only fetch from this site (fonts and the logo): see load().
 */

const MM = 72 / 25.4;
let ready = null;

/** Loads pdfmake once, with the theme fonts, and limits it to this site. */
function load( cfg ) {
	ready ||= new Promise( ( resolve, reject ) => {
		const s = document.createElement( 'script' );
		s.src = cfg.lib;
		s.onload = () => {
			const pm = window.pdfMake;
			pm.setUrlAccessPolicy( ( url ) => new URL( url, location.href ).origin === location.origin );
			pm.addFonts( {
				Atkinson: { normal: cfg.fonts.regular, bold: cfg.fonts.bold, italics: cfg.fonts.regular, bolditalics: cfg.fonts.bold },
				Poppins: { normal: cfg.fonts.heading, bold: cfg.fonts.heading, italics: cfg.fonts.heading, bolditalics: cfg.fonts.heading },
			} );
			resolve( pm );
		};
		s.onerror = () => {
			ready = null;
			reject( new Error( 'The PDF maker did not load.' ) );
		};
		document.head.append( s );
	} );
	return ready;
}

/** A PDF as a Blob, for the preview and the download. */
export async function pdfBlob( cfg, doc ) {
	const pm = await load( cfg );
	return pm.createPdf( doc ).getBlob();
}

/* ---------- Shared bits ---------- */

/** A stack without the empty parts: an empty string would still take a line. */
const stack = ( ...parts ) => ( { stack: parts.flat().filter( Boolean ) } );

const RULE = { hLineWidth: () => 0.5, vLineWidth: () => 0, hLineColor: () => '#999999', paddingLeft: () => 0, paddingRight: ( i, node ) => ( i === node.table.widths.length - 1 ? 0 : 10 ), paddingTop: () => 4, paddingBottom: () => 4 };
const TIGHT = { hLineWidth: () => 0, vLineWidth: () => 0, paddingLeft: () => 0, paddingRight: () => 8, paddingTop: () => 0, paddingBottom: () => 1 };

const addressLines = ( l ) => {
	const lines = String( l.street || '' ).split( /\r?\n/ ).map( ( s ) => s.trim() ).filter( Boolean );
	if ( lines.length && l.town ) lines.push( `${ l.town }${ l.postcode ? ' WA ' + l.postcode : '' }` );
	return lines;
};

/** Opening hours as a small table. Large print puts each label on its own line, so the days and times have room. */
function hoursTable( rows, large = false ) {
	if ( ! rows.length ) return null;
	const labels = rows.some( ( r ) => r.label );
	const when = ( r ) => [ { text: r.days, noWrap: true }, { text: r.times, noWrap: true } ];
	if ( large ) {
		return stack( rows.map( ( r ) => stack( r.label && { text: r.label, bold: true }, [ r.days, r.times ].filter( Boolean ).join( '  ' ) ) ) );
	}
	return {
		table: {
			widths: labels ? [ 'auto', 'auto', 'auto' ] : [ 'auto', 'auto' ],
			body: rows.map( ( r ) => [ ...( labels ? [ { text: r.label, bold: true } ] : [] ), ...when( r ) ] ),
		},
		layout: TIGHT,
	};
}

const phoneLines = ( phones ) => phones.map( ( p ) => ( { text: [ p.label ? { text: p.label + '  ', color: '#444444' } : '', { text: p.number, bold: true, noWrap: true } ] } ) );

/* ---------- Client printout ---------- */

/**
 * @param {object}  o     org data (helpers.php cabwa_org_data)
 * @param {boolean} large large print: 16pt, offices in two columns
 */
function service( o, large, staffNote = '', marks = [], edit = false ) {
	const offices = o.locations.filter( ( l ) => l.kind === 'office' );
	const visits = o.locations.filter( ( l ) => l.kind === 'outreach' );
	const one = offices.length === 1 ? offices[ 0 ] : null;
	const top = [ ...o.phones, ...( one ? one.phones : [] ) ];
	const hours = [ ...o.hours, ...( one ? one.hours : [] ) ];
	const visitDetail = visits.some( ( v ) => v.street || v.phones.length || v.hours.length );
	const name = { text: o.name, style: 'name' };
	// The logo, when there is one, sits beside the name at about the name's height.
	const out = [ o.logo ? { columns: [ { image: 'org' + o.id, width: ( large ? 9 : 7 ) * MM, height: ( large ? 9 : 7 ) * MM }, { ...name, margin: [ 0, ( large ? 2 : 1.4 ) * MM, 0, 1 ] } ], columnGap: 2.5 * MM, margin: [ 0, 0, 0, 1 * MM ] } : name ];

	if ( o.formerly ) out.push( { text: o.formerly, color: '#444444' } );
	if ( o.status.key !== 'open' ) out.push( box( [ { text: o.status.label, bold: true }, o.status.note ? ' ' + o.status.note : '' ] ) );
	if ( o.referralOnly ) out.push( box( { text: o.referralOnly, bold: true } ) );
	if ( edit ) out.push( { noteSlot: o.id, note: staffNote } ); // printoutHtml() draws a note box to type in
	else if ( staffNote.trim() ) out.push( { ...box( [ { text: 'Note: ', bold: true }, staffNote.trim() ] ), margin: [ 0, 2, 0, 2 ] } );

	if ( top.length ) {
		const [ lead, ...rest ] = top;
		out.push( { ...stack( lead.label && { text: lead.label, color: '#444444' }, { text: lead.number, style: 'lead' } ), margin: [ 0, 2, 0, 0 ] } );
		if ( rest.length ) out.push( large ? { stack: phoneLines( rest ) } : { columns: [ { stack: phoneLines( rest.filter( ( _, i ) => i % 2 === 0 ) ) }, { stack: phoneLines( rest.filter( ( _, i ) => i % 2 === 1 ) ) } ], columnGap: 8 * MM } );
	}
	const links = [ ...o.websites, ...o.emails, ...( o.intakeForm ? [ 'Online form: ' + o.intakeForm ] : [] ) ];
	if ( links.length ) out.push( { text: links.join( '    ' ) } );
	if ( o.contactNote ) out.push( { text: o.contactNote } );

	const facts = [];
	if ( o.fees ) facts.push( [ 'Cost', o.fees ] );
	if ( one && ( addressLines( one ).length || one.note ) ) facts.push( [ 'Address', stack( addressLines( one ).join( '\n' ), one.note && { text: one.note, color: '#444444' } ) ] );
	if ( hours.length ) facts.push( [ 'Hours', hoursTable( hours, large ) ] );
	if ( visits.length && ! visitDetail ) facts.push( [ 'Also visits', visits.map( ( v ) => v.name + ( v.note ? ` (${ v.note })` : '' ) ).join( ', ' ) ] );
	if ( facts.length ) {
		out.push( { table: { widths: [ ( large ? 36 : 22 ) * MM, '*' ], body: facts.map( ( [ k, v ] ) => [ { text: k, bold: true }, v ] ) }, layout: TIGHT, margin: [ 0, 2, 0, 0 ] } );
	}
	const tables = [
		offices.length > 1 && places( 'Offices', 'Office', offices, large ),
		visitDetail && places( 'Other locations', 'Where', visits, large ),
	].filter( Boolean );
	const note = o.excludes.length && { text: [ { text: 'Please note: ', bold: true }, o.excludes.join( ' ' ) ] };
	const rule = { canvas: [ { type: 'line', x1: 0, y1: 0, x2: ( large ? 186 : 180 ) * MM, y2: 0, lineWidth: 1.2 } ], margin: [ 0, 0, 0, 3 * MM ] };

	// A service that fits on a page moves whole to the next one. A long one
	// (many offices) starts where it is: its top part stays together and
	// its office table runs on, one whole office per row, headings repeated.
	const rows = offices.length + ( visitDetail ? visits.length : 0 );
	const node = rows <= ( large ? 5 : 7 )
		? { unbreakable: true, margin: [ 0, 0, 0, 5 * MM ], style: 'body', ...stack( rule, out, tables, note ) }
		: { margin: [ 0, 0, 0, 5 * MM ], style: 'body', ...stack( { unbreakable: true, ...stack( rule, out ) }, tables, note ) };
	return { ...markNode( node, marks ), org: o.id }; // org: read by printoutHtml(), ignored by pdfmake
}

/* ---------- Marks: highlight, bold, underline on chosen words ---------- */

const MARK = { hl: { background: '#fde047' }, b: { bold: true }, u: { decoration: 'underline' } };

/** Splits one run of text around each marked phrase, styling the phrase. */
function markRuns( runs, marks ) {
	for ( const m of marks ) {
		if ( ! m.text || ! MARK[ m.s ] ) continue;
		runs = runs.flatMap( ( r ) => {
			const parts = r.text.split( m.text );
			if ( parts.length === 1 ) return [ r ];
			return parts.flatMap( ( p, i ) => [ ...( i ? [ { ...r, ...MARK[ m.s ], text: m.text } ] : [] ), ...( p ? [ { ...r, text: p } ] : [] ) ] );
		} );
	}
	return runs;
}

/** Applies marks to every piece of text in a pdfmake node, however deep. */
function markNode( node, marks ) {
	if ( ! marks.length || node == null ) return node;
	if ( typeof node === 'string' ) {
		const runs = markRuns( [ { text: node } ], marks );
		return runs.length === 1 && runs[ 0 ].text === node && Object.keys( runs[ 0 ] ).length === 1 ? node : { text: runs };
	}
	if ( Array.isArray( node ) ) return node.map( ( n ) => markNode( n, marks ) );
	if ( typeof node !== 'object' ) return node;
	const n = { ...node };
	if ( typeof n.text === 'string' ) {
		const { text, ...style } = n;
		const runs = markRuns( [ { text } ], marks );
		if ( runs.length > 1 || Object.keys( runs[ 0 ] ).length > 1 ) n.text = runs.map( ( r ) => ( { ...style, ...r } ) );
	} else if ( Array.isArray( n.text ) ) {
		n.text = n.text.flatMap( ( part ) => ( typeof part === 'string' ? markRuns( [ { text: part } ], marks ) : typeof part?.text === 'string' ? markRuns( [ part ], marks ) : [ part ] ) );
	}
	for ( const k of [ 'stack', 'columns', 'ul' ] ) if ( n[ k ] ) n[ k ] = markNode( n[ k ], marks );
	if ( n.table ) n.table = { ...n.table, body: n.table.body.map( ( row ) => row.map( ( c ) => markNode( c, marks ) ) ) };
	return n;
}

/* ---------- The printout as an HTML page, edited on screen ---------- */

const html = ( s ) => String( s ).replace( /[&<>"]/g, ( c ) => ( { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ c ] ) ).replace( /\n/g, '<br>' );
const PX = 1.41; // px per pt, with the page drawn 4px to the millimetre

/**
 * Draws a printout (printoutDoc with edit: true) as HTML that looks like the
 * PDF: same text, sizes and order. Every piece of text becomes a [data-p] span
 * holding exactly that text, inside a .t block and a [data-org] section, so a
 * phrase chosen here is found again in the PDF.
 *
 * @param {object} doc  printoutDoc( { ..., edit: true } )
 * @param {object} opts { slot( id, text ) } returns the HTML for a note slot
 */
export function printoutHtml( doc, opts = {} ) {
	const sizeOf = ( st ) => st.fontSize || doc.styles?.[ st.style ]?.fontSize;
	const run = ( r, base = {} ) => {
		const st = { ...base, ...( typeof r === 'object' ? r : {} ) };
		const cls = [ st.bold && 'b', st.background && 'hl', st.decoration === 'underline' && 'u', st.font === 'Poppins' && 'head' ].filter( Boolean ).join( ' ' );
		const css = [ typeof r === 'object' && r.fontSize && `font-size:${ r.fontSize * PX }px`, typeof r === 'object' && r.color && `color:${ r.color }` ].filter( Boolean ).join( ';' );
		return `<span data-p${ cls ? ` class="${ cls }"` : '' }${ css ? ` style="${ css }"` : '' }>${ html( typeof r === 'string' ? r : r.text ) }</span>`;
	};
	const block = ( n, inner ) => {
		const fs = typeof n === 'object' && sizeOf( n );
		const font = n.font || doc.styles?.[ n.style ]?.font;
		const css = [ fs && `font-size:${ fs * PX }px`, n.color && `color:${ n.color }`, font === 'Poppins' && 'font-family:var(--f-head);font-weight:600', n.alignment && `text-align:${ n.alignment }` ].filter( Boolean ).join( ';' );
		return `<div class="t"${ css ? ` style="${ css }"` : '' }>${ inner }</div>`;
	};
	const empty = ( c ) => c && typeof c === 'object' && ! Array.isArray( c ) && ! Object.keys( c ).length;
	const walk = ( n ) => {
		if ( n == null || n === '' || n === false ) return '';
		if ( typeof n === 'string' ) return block( {}, run( n ) );
		if ( Array.isArray( n ) ) return n.map( walk ).join( '' );
		const style = { ...n };
		delete style.fontSize; // the block carries the size
		delete style.color;
		let out = '';
		if ( n.noteSlot !== undefined ) out = opts.slot ? opts.slot( n.noteSlot, n.note ) : '';
		else if ( typeof n.text === 'string' ) out = block( n, run( n.text, { ...style, font: undefined } ) );
		else if ( Array.isArray( n.text ) ) out = block( n, n.text.map( ( r ) => run( r, { ...style, font: undefined } ) ).join( '' ) );
		else if ( n.stack ) out = `<div>${ walk( n.stack ) }</div>`;
		else if ( n.columns ) out = `<div class="cols">${ n.columns.map( ( c ) => `<div${ c.width && typeof c.width === 'number' ? ` style="flex:0 0 ${ c.width / 72 * 25.4 * 4 }px"` : '' }>${ walk( c ) }</div>` ).join( '' ) }</div>`;
		else if ( n.ul ) out = `<ul>${ n.ul.map( ( li ) => `<li>${ walk( li ) }</li>` ).join( '' ) }</ul>`;
		else if ( n.image ) out = `<img src="${ html( doc.images?.[ n.image ] || '' ) }" alt="" style="width:${ ( n.width || 48 ) / 72 * 25.4 * 4 }px">`;
		else if ( n.table ) {
			const boxed = n.table.body.length === 1 && n.table.body[ 0 ].length === 1;
			out = `<table${ boxed ? ' class="box"' : '' }>${ n.table.body.map( ( row ) => `<tr>${ row.filter( ( c ) => ! empty( c ) ).map( ( c ) => `<td${ c?.colSpan ? ` colspan="${ c.colSpan }"` : '' }>${ walk( c ) }</td>` ).join( '' ) }</tr>` ).join( '' ) }</table>`;
		} else if ( n.canvas ) out = '<hr>';
		if ( n.org ) return `<section data-org="${ n.org }" data-id="${ n.org }">${ out }</section>`;
		return Array.isArray( n.margin ) ? `<div style="margin:${ n.margin.map( ( m ) => `${ m * PX }px` ).join( ' ' ).replace( /^(\S+) (\S+) (\S+) (\S+)$/, '$2 $3 $4 $1' ) }">${ out }</div>` : out;
	};
	const base = doc.defaultStyle?.fontSize || 10.5;
	return `<div class="cab-paper__in" style="font-size:${ base * PX }px">${ walk( doc.content ) }</div>`;
}

function box( text ) {
	return { table: { widths: [ '*' ], body: [ [ { text } ] ] }, layout: { hLineWidth: () => 0.7, vLineWidth: () => 0.7, paddingLeft: () => 6, paddingRight: () => 6, paddingTop: () => 4, paddingBottom: () => 4 } };
}

/** Offices or visited places: a table with a heading row that repeats on a new page; rows never split. */
function places( title, first, locs, large ) {
	const where = ( l ) => stack( { text: l.name, bold: true }, addressLines( l ).join( '\n' ), l.note && { text: l.note, color: '#444444' } );
	const head = ( cols ) => cols.map( ( t ) => ( { text: t, bold: true, color: '#444444' } ) );
	// Large print has no room for three columns: the phone numbers go under the address.
	const body = large
		? [ head( [ first, 'Hours' ] ), ...locs.map( ( l ) => [ stack( where( l ), phoneLines( l.phones ) ), hoursTable( l.hours, true ) || { text: '' } ] ) ]
		: [ head( [ first, 'Phone', 'Hours' ] ), ...locs.map( ( l ) => [ where( l ), stack( phoneLines( l.phones ) ), hoursTable( l.hours ) || { text: '' } ] ) ];
	// The title is the table's first row, so it never sits alone at the foot of a page and repeats on the next.
	const cols = body[ 0 ].length;
	body.unshift( [ { text: title, bold: true, colSpan: cols, color: '#000000' }, ...Array( cols - 1 ).fill( {} ) ] );
	return {
		margin: [ 0, 4, 0, 0 ],
		table: { headerRows: 2, keepWithHeaderRows: 1, dontBreakRows: true, widths: large ? [ '*', '*' ] : [ '*', 'auto', '*' ], body },
		layout: { ...RULE, hLineWidth: ( i ) => ( i === 0 ? 0 : 0.5 ) },
	};
}

/**
 * @param {object} p { orgs, note, notes: { id: text }, marks: { id: [ { text, s } ] }, large, logo, cabwa: { phone, hours }, date,
 *                   edit: true for printoutHtml(), which then gets note slots in place of the note boxes }
 */
export function printoutDoc( p ) {
	const base = p.large ? 16 : 10.5; // large print guidance starts at 16pt
	const side = ( p.large ? 12 : 15 ) * MM;
	return {
		pageSize: 'A4',
		pageMargins: [ side, 14 * MM, side, 16 * MM ],
		info: { title: 'Where to get help', author: 'Citizens Advice Bureau of WA' },
		// Fetched by URL, this site only: CABWA's logo and each service's.
		images: Object.fromEntries( [ [ 'logo', p.logo ], ...p.orgs.map( ( o ) => [ 'org' + o.id, o.logo ] ) ].filter( ( [ , url ] ) => url ) ),
		defaultStyle: { font: 'Atkinson', fontSize: base, lineHeight: 1.2 },
		styles: {
			name: { font: 'Poppins', fontSize: base + ( p.large ? 4 : 2.5 ), margin: [ 0, 0, 0, 1 ] },
			lead: { font: 'Poppins', fontSize: base + ( p.large ? 6 : 4.5 ) },
			body: { lineHeight: 1.25 },
		},
		footer: ( page, pages ) => ( { text: `Page ${ page } of ${ pages }`, alignment: 'right', fontSize: p.large ? 12 : 8.5, color: '#444444', margin: [ side, 5 * MM, side, 0 ] } ),
		content: [
			{
				columns: [
					...( p.logo ? [ { image: 'logo', width: ( p.large ? 20 : 17 ) * MM } ] : [] ),
					{ stack: [ { text: 'Citizens Advice Bureau of WA', font: 'Poppins', fontSize: p.large ? 22 : 16 }, `Where to get help. Printed ${ p.date }.` ], margin: [ 0, 2 * MM, 0, 0 ] },
				],
				columnGap: 4 * MM,
				margin: [ 0, 0, 0, 6 * MM ],
			},
			...p.orgs.map( ( o ) => service( o, p.large, p.notes?.[ o.id ] || '', p.marks?.[ o.id ] || [], p.edit ) ),
			p.edit ? { noteSlot: 'all', note: p.note || '' } : p.note ? { unbreakable: true, stack: [ { text: 'Notes', bold: true }, p.note ], margin: [ 0, 2 * MM, 0, 4 * MM ] } : '',
			{ text: `Not sure where to go? Call the Citizens Advice Bureau on ${ p.cabwa.phone }, ${ p.cabwa.hours }. Details can change: check with the service before you visit.`, fontSize: base - 1, color: '#444444' },
		],
	};
}

/* ---------- CLC chart ---------- */

/** A chart cell's blocks (chart.php cabwa_chart_rows) as pdfmake content. */
function chartCell( blocks ) {
	const out = [];
	let list = null;
	for ( const b of blocks ) {
		if ( b.t === 'li' ) {
			if ( ! list ) out.push( ( list = { ul: [], margin: [ 0, 0, 0, 2 ] } ) );
			list.ul.push( b.text );
			continue;
		}
		list = null;
		out.push(
			b.t === 'name' ? { text: b.text, bold: true }
			: b.t === 'sub' ? { text: b.text, italics: true, color: '#444444' }
			: b.t === 'em' ? { text: b.text, bold: true, color: '#9a3412' }
			: b.t === 'h' ? { text: b.text, bold: true, margin: [ 0, 2, 0, 0 ] }
			: b.t === 'x' ? { text: b.text, color: '#9a3412' }
			: { text: b.text, margin: [ 0, 0, 0, 2 ] }
		);
	}
	return { stack: out };
}

/** @param {object} c { title, date, columns, rows } from /chart/?format=json */
/**
 * The chart's pdfmake document.
 *
 * @param {object} c      { title, date, columns, rows } from /chart/?format=json
 * @param {number[]} breaks row numbers (1 = the first service) that start a new page
 */
export function chartDoc( c, breaks = [] ) {
	const head = c.columns.map( ( t ) => ( { text: t, bold: true, fillColor: '#0b2a3f', color: '#ffffff' } ) );
	const rows = c.rows.map( ( row, i ) => {
		const cells = row.map( chartCell );
		cells[ 0 ] = { stack: [ cells[ 0 ] ], id: 'chart-row-' + ( i + 1 ) }; // where the row starts: read by chartPdf()
		return cells;
	} );
	// One table per run of rows between breaks; each starts with the heading row.
	const cuts = [ 0, ...breaks.filter( ( b ) => b > 1 && b <= rows.length ).map( ( b ) => b - 1 ), rows.length ];
	const tables = cuts.slice( 1 ).map( ( end, i ) => ( {
		...( i ? { pageBreak: 'before' } : {} ),
		table: {
			headerRows: 1, // repeated on every page
			widths: [ '11%', '17%', '22%', '8%', '14%', '15%', '13%' ],
			body: [ i ? head.map( ( h ) => ( { ...h } ) ) : head.map( ( h, j ) => ( j ? h : { ...h, id: 'chart-head' } ) ), ...rows.slice( cuts[ i ], end ) ],
		},
		layout: { hLineWidth: () => 0.5, vLineWidth: () => 0.5, hLineColor: () => '#888888', vLineColor: () => '#888888', paddingLeft: () => 4, paddingRight: () => 4, paddingTop: () => 3, paddingBottom: () => 3 },
	} ) );
	return {
		pageSize: 'A4',
		pageOrientation: 'landscape',
		pageMargins: [ 10 * MM, 12 * MM, 10 * MM, 12 * MM ],
		info: { title: c.title, author: 'Citizens Advice Bureau of WA' },
		defaultStyle: { font: 'Atkinson', fontSize: 7.5, lineHeight: 1.15 },
		footer: ( page, pages ) => ( { columns: [ `Built from the listings on ${ c.date }.`, { text: `Page ${ page } of ${ pages }`, alignment: 'right' } ], fontSize: 7, color: '#444444', margin: [ 10 * MM, 4 * MM, 10 * MM, 0 ] } ),
		content: [ { text: c.title, font: 'Poppins', fontSize: 14, margin: [ 0, 0, 0, 3 * MM ] }, ...tables ],
	};
}

/** Where each row starts, as pdfmake laid it out: { id: { page, top } }. */
export async function layoutOf( cfg, doc ) {
	const at = {};
	doc.pageBreakBefore = ( node ) => {
		if ( node.id && ! at[ node.id ] ) at[ node.id ] = { page: node.startPosition.pageNumber, top: node.startPosition.top };
		return false;
	};
	await pdfBlob( cfg, doc );
	return at;
}

/**
 * The chart as a PDF, laid out twice. The first pass measures every row; the
 * second moves a row to the next page whole when it would otherwise be cut,
 * so a service's name is never left on its own at the foot of a page. A row
 * only runs over a page break when it is taller than a page, or when moving it
 * would leave more than half a page empty.
 */
export async function chartPdf( cfg, c ) {
	return pdfBlob( cfg, chartDoc( c, await chartBreaks( cfg, c ) ) );
}

/** The rows that should start a new page (see chartPdf). */
export async function chartBreaks( cfg, c ) {
	const at = await layoutOf( cfg, chartDoc( c ) );
	const n = c.rows.length;
	const H = 595.28; // A4 landscape, in points
	const bottom = H - 12 * MM;
	const head = at[ 'chart-row-1' ].top - at[ 'chart-head' ].top; // the heading row's height
	const top = 12 * MM + head; // where rows start on every page after the first
	const page = bottom - top;
	// Row heights from where each row starts, taking out the page breaks it ran over.
	const start = ( i ) => at[ 'chart-row-' + i ];
	const heights = [];
	for ( let i = 1; i <= n; i++ ) {
		const a = start( i );
		const b = i < n ? start( i + 1 ) : null;
		if ( ! a || ! b ) {
			heights.push( null ); // the last row: its height does not matter, nothing follows it
			continue;
		}
		const pages = b.page - a.page;
		heights.push( pages ? ( bottom - a.top ) + ( pages - 1 ) * page + ( b.top - top ) : b.top - a.top );
	}
	const breaks = [];
	let y = start( 1 ).top;
	heights.forEach( ( h, k ) => {
		if ( h == null ) return;
		const room = bottom - y;
		if ( h <= room ) {
			y += h;
		} else if ( h <= page && room < page / 2 ) {
			breaks.push( k + 1 ); // fits on a page of its own: move it there whole
			y = top + h;
		} else {
			let rest = h - room; // runs over: as little as possible on the page after
			while ( rest > page ) rest -= page;
			y = top + rest;
		}
	} );
	return breaks;
}

/* ---------- Reports (inc/reports.php) ---------- */

const NAVY = '#0b2a3f';
const BLUE = '#0069a4';
const GREY = '#5b6670';
const n = ( v ) => Number( v ).toLocaleString( 'en-AU' );

/** A ranked table: label, count, share of the total. Long ones end in "Everything else", so the total still adds up. */
function reportTable( t, limit = 15 ) {
	const total = t.rows.reduce( ( a, [ , v ] ) => a + v, 0 ) || 1;
	const rest = t.rows.slice( limit - 1 );
	const rows = t.rows.length > limit ? [ ...t.rows.slice( 0, limit - 1 ), [ `Everything else (${ rest.length })`, rest.reduce( ( a, [ , v ] ) => a + v, 0 ) ] ] : t.rows;
	return {
		margin: [ 0, 0, 0, 5 * MM ],
		stack: [
			{ text: t.title, font: 'Poppins', fontSize: 11, margin: [ 0, 0, 0, 1.5 * MM ] },
			{
				table: {
					headerRows: 0,
					widths: [ '*', 'auto', 'auto' ],
					body: [
						...rows.map( ( [ label, v ] ) => [ label, { text: n( v ), alignment: 'right' }, { text: Math.round( ( 100 * v ) / total ) + '%', alignment: 'right', color: GREY } ] ),
						[ { text: 'Total', bold: true }, { text: n( total ), bold: true, alignment: 'right' }, '' ],
					],
				},
				layout: RULE,
			},
		],
	};
}

/** Bars drawn as shapes, with every few labelled. */
function reportChart( c, width ) {
	const h = 38 * MM;
	const bars = c.bars;
	const max = Math.max( 1, ...bars.map( ( b ) => b[ 1 ] ) );
	const step = width / Math.max( 1, bars.length );
	const every = Math.max( 1, Math.ceil( bars.length / 12 ) );
	const gap = Math.min( 3, step * 0.25 );
	return {
		unbreakable: true,
		margin: [ 0, 0, 0, 6 * MM ],
		stack: [
			{ text: c.title, font: 'Poppins', fontSize: 11, margin: [ 0, 0, 0, 2 * MM ] },
			{
				canvas: [
					{ type: 'line', x1: 0, y1: h, x2: width, y2: h, lineWidth: 0.5, lineColor: '#999999' },
					...bars.filter( ( b ) => b[ 1 ] ).map( ( [ , v ], i, all ) => {
						const at = bars.indexOf( all[ i ] );
						const bh = Math.max( 0.8, ( h * v ) / max );
						return { type: 'rect', x: at * step + gap / 2, y: h - bh, w: step - gap, h: bh, color: BLUE };
					} ),
				],
			},
			{
				columns: bars.map( ( [ label ], i ) => ( { text: i % every ? '' : label, width: step, fontSize: 6.5, color: GREY, noWrap: true } ) ),
				columnGap: 0,
				margin: [ 0, 1, 0, 0 ],
			},
			{ text: `Highest: ${ n( max ) }. Total: ${ n( bars.reduce( ( a, b ) => a + b[ 1 ], 0 ) ) }.`, fontSize: 8, color: GREY, margin: [ 0, 1.5 * MM, 0, 0 ] },
		],
	};
}

/** The Group by (and Split by) table: a row per group, numbers right-aligned. */
function groupedTable( g ) {
	const cell = ( v, i, strong ) => ( {
		text: typeof v === 'number' ? n( v ) : String( v ),
		alignment: i ? 'right' : 'left',
		bold: strong,
		color: v === 0 && ! strong ? '#9aa3ab' : typeof v === 'string' && i && /^[+-]/.test( v ) ? ( v[ 0 ] === '+' ? '#166534' : '#9a3412' ) : '#000000',
	} );
	const head = [ g.by, ...g.cols ].map( ( t, i ) => ( { text: t, bold: true, color: '#ffffff', fillColor: NAVY, alignment: i ? 'right' : 'left' } ) );
	const wide = g.cols.length > 7;
	return stack(
		{ text: g.title, font: 'Poppins', fontSize: 11, margin: [ 0, 0, 0, 2 * MM ] },
		{
			table: {
				headerRows: 1,
				dontBreakRows: true,
				widths: [ '*', ...g.cols.map( () => ( wide ? 'auto' : 50 ) ) ],
				body: [ head, ...g.rows.map( ( r ) => r.cells.map( ( v, i ) => cell( v, i, false ) ) ), g.total.map( ( v, i ) => cell( v, i, true ) ) ],
			},
			fontSize: wide ? 7.5 : 9,
			layout: {
				hLineWidth: ( i, node ) => ( i === node.table.body.length - 1 ? 1.2 : 0.5 ),
				vLineWidth: () => 0,
				hLineColor: ( i, node ) => ( i === node.table.body.length - 1 ? '#000000' : '#d5dadf' ),
				paddingLeft: () => 4,
				paddingRight: () => 4,
				paddingTop: () => 2.5,
				paddingBottom: () => 2.5,
			},
		},
		g.many ? { text: 'One person can be in more than one group, so the groups can add up to more than the total.', fontSize: 8, color: GREY, margin: [ 0, 1.5 * MM, 0, 0 ] } : '',
		{ text: '', margin: [ 0, 0, 0, 6 * MM ] }
	);
}

/** The Statistical returns table, laid out like the annual report's. */
function returnsTable( r ) {
	const row = ( x ) => {
		const strong = x.kind === 'cat' || x.kind === 'total';
		return [
			{ text: x.label, bold: strong, margin: [ strong ? 0 : 4 * MM, x.kind === 'cat' ? 3 : 0, 0, 0 ] },
			...x.nums.map( ( v ) => ( { text: n( v ), alignment: 'right', bold: strong, color: v || strong ? '#000000' : '#9aa3ab', margin: [ 0, x.kind === 'cat' ? 3 : 0, 0, 0 ] } ) ),
			{ text: n( x.total ), alignment: 'right', bold: true, margin: [ 0, x.kind === 'cat' ? 3 : 0, 0, 0 ] },
		];
	};
	const head = [ 'Category', ...r.cols, 'Total' ].map( ( t, i ) => ( { text: t, bold: true, color: '#ffffff', fillColor: NAVY, alignment: i ? 'right' : 'left' } ) );
	return {
		table: {
			headerRows: 1, // repeated on every page
			dontBreakRows: true,
			widths: [ '*', ...r.cols.map( () => 52 ), 44 ],
			body: [ head, ...r.groups.flat().map( row ), row( r.total ) ],
		},
		layout: {
			hLineWidth: ( i, node ) => ( i === node.table.body.length - 1 ? 1.2 : 0.5 ),
			vLineWidth: () => 0,
			hLineColor: ( i, node ) => ( i === node.table.body.length - 1 ? '#000000' : '#d5dadf' ),
			paddingLeft: () => 5,
			paddingRight: () => 5,
			paddingTop: () => 2.5,
			paddingBottom: () => 2.5,
		},
	};
}

/**
 * A Reports page as a PDF: what is on screen, A4 portrait.
 *
 * @param {object} r from the page (inc/reports.php, #cabwa-report-pdf)
 */
export function reportDoc( r ) {
	const side = 15 * MM;
	const width = 595.28 - 2 * side;
	const tiles = r.tiles.map( ( [ label, value, change ] ) => ( {
		stack: [
			{ text: label, fontSize: 8.5, color: GREY },
			{ text: value, font: 'Poppins', fontSize: 18, color: NAVY, margin: [ 0, 1, 0, 0 ] },
			change ? { text: change + ' on the earlier period', fontSize: 8, color: change.startsWith( '-' ) ? '#9a3412' : change.startsWith( '+' ) ? '#166534' : GREY } : '',
		].filter( Boolean ),
	} ) );
	// Ranked tables two to a row, so short ones sit side by side.
	const pairs = [];
	for ( let i = 0; i < r.tables.length; i += 2 ) {
		pairs.push( { unbreakable: true, columns: [ reportTable( r.tables[ i ] ), r.tables[ i + 1 ] ? reportTable( r.tables[ i + 1 ] ) : { text: '' } ], columnGap: 8 * MM } );
	}
	return {
		pageSize: 'A4',
		pageMargins: [ side, 14 * MM, side, 16 * MM ],
		info: { title: r.file, author: 'Citizens Advice Bureau of WA' },
		images: r.pdf.logo ? { logo: r.pdf.logo } : {},
		defaultStyle: { font: 'Atkinson', fontSize: 9, lineHeight: 1.15 },
		footer: ( page, pages ) => ( { columns: [ `Printed ${ r.printed } from the CABWA referral tool.`, { text: `Page ${ page } of ${ pages }`, alignment: 'right' } ], fontSize: 7.5, color: GREY, margin: [ side, 5 * MM, side, 0 ] } ),
		content: [
			{
				columns: [
					...( r.pdf.logo ? [ { image: 'logo', width: 15 * MM } ] : [] ),
					{ stack: [ { text: 'Citizens Advice Bureau of WA', font: 'Poppins', fontSize: 15, color: NAVY }, 'Referral tool report' ], margin: [ 0, 1.5 * MM, 0, 0 ] },
				],
				columnGap: 4 * MM,
				margin: [ 0, 0, 0, 6 * MM ],
			},
			{ text: r.title, font: 'Poppins', fontSize: 13 },
			{ text: r.period, color: GREY, margin: [ 0, 1, 0, 5 * MM ] },
			{ columns: tiles, columnGap: 6 * MM, margin: [ 0, 0, 0, 6 * MM ] },
			r.grouped ? groupedTable( r.grouped ) : '',
			reportChart( r.chart, width ),
			...pairs,
			{ text: 'Statistical returns', font: 'Poppins', fontSize: 11, pageBreak: 'before', margin: [ 0, 0, 0, 1 * MM ] },
			{ text: 'Grouped as in the annual report. Each person counts once per problem.', color: GREY, margin: [ 0, 0, 0, 3 * MM ] },
			returnsTable( r.returns ),
			{ text: r.note, fontSize: 8, color: GREY, margin: [ 0, 5 * MM, 0, 0 ] },
			{ text: 'No names, IP addresses or suburbs are kept.', fontSize: 8, color: GREY },
		],
	};
}
