/**
 * The staff workspace (design direction D): a navy sidebar, search and filters,
 * results as a list or cards, a preview sheet beside the list, and a printout
 * the client takes away. Partner staff and CABWA volunteers see the staff-only
 * lines and notes; the public never gets this data.
 *
 * The printout list, its notes and marked words live in sessionStorage, so
 * they survive a reload but not closing the tab on a shared computer.
 */
import { rank, eligibility, textMatch, questionsFor, placeName, makeNear, addRules, setAgeBands } from 'cabwa-match';
import { esc, icon, orgCard, orgLogo } from 'cabwa-render';
import { combo } from 'cabwa-combo';
import { makeUnderstander } from 'cabwa-understand';
import { modal } from 'cabwa-modal';
import { pdfBlob, printoutDoc, printoutHtml, chartPdf } from 'cabwa-pdf';
import { record, newVisit } from 'cabwa-events';
import { storeGet, storeSet } from 'cabwa-store';
import { finder } from 'cabwa-find';

const host = document.querySelector( '[data-cab-workspace]' );
if ( host ) init( host );

function init( host ) {
	const data = JSON.parse( host.querySelector( '#cab-ws-data' ).textContent );
	// A one-off notice (password email sent): drop it from the address so a reload does not repeat it.
	if ( data.notice ) {
		const u = new URL( location.href );
		u.searchParams.delete( 'password' );
		history.replaceState( history.state, '', u );
	}
	const app = host.querySelector( '[data-cab-app]' );
	const byId = Object.fromEntries( data.orgs.map( ( o ) => [ o.id, o ] ) );
	addRules( data.criteria );
	setAgeBands( data.ageBands );
	const QUESTION_KEYS = Object.keys( data.questions );

	// The office this person is at: one of their organisation's (CABWA's branches for CABWA staff).
	// Kept on this computer, so a shared desk asks once. With one office there is nothing to ask.
	const offices = data.offices || [];
	const officeKey = `cab-ws-office-${ data.officeOrg }`;
	const savedOffice = localStorage.getItem( officeKey );
	const state = {
		q: '', // what is typed in the search box
		qFilter: '', // the part that filters by name and text: empty when the box holds a sentence about the client
		picks: [], // suggestions read from the typed words
		dropped: new Set(), // suggestions staff turned down, as "key=value"
		area: '',
		topic: '',
		answers: {},
		hideNo: true, // staff start with only the services the client can use
		place: '', // suburb or postcode the client lives in (data/postcodes.json key), for nearest first
		skipped: [], // questions staff chose not to ask for this search
		view: localStorage.getItem( 'cab-ws-view' ) || 'list',
		office: offices.length === 1 ? offices[ 0 ] : offices.includes( savedOffice ) ? savedOffice : '',
		// In person or on the phone, for CABWA's statistical returns. Kept on this
		// computer between clients, since a desk or a phone shift is usually one or the other.
		channel: data.askChannel ? localStorage.getItem( 'cab-ws-channel' ) || '' : '',
		open: null, // org id in the preview sheet
		printout: JSON.parse( sessionStorage.getItem( 'cab-ws-printout' ) || '[]' ).filter( ( id ) => byId[ id ] ),
		note: sessionStorage.getItem( 'cab-ws-note' ) || '',
		notes: JSON.parse( sessionStorage.getItem( 'cab-ws-notes' ) || '{}' ), // a note per service, by id
		marks: JSON.parse( sessionStorage.getItem( 'cab-ws-marks' ) || '{}' ), // by id: [ { text, s: hl | b | u } ]
		poView: 'edit', // the printout's right side: the page to edit, or the PDF's pages
		noteOpen: false, // the printout's own notes box is showing
		large: false,
	};
	const understand = data.understand
		? makeUnderstander( { u: data.understand, postcodes: data.postcodes, areas: data.areas, regions: data.regions, questions: data.questions } )
		: () => [];
	// Postcodes and suburbs a region matches when typed, from data/postcodes.json if loaded.
	// Each region's suburbs, towns and postcodes (ABS list) for the region box to search and show.
	const regionPlaces = {};
	for ( const [ k, r ] of Object.entries( data.postcodes || {} ) ) ( regionPlaces[ r ] ||= [] ).push( { key: k, label: placeName( k ) } );

	const nearTo = makeNear( data.sa2, data.orgs );
	const near = ( o ) => nearTo( state.place )?.( o ) ?? 0;
	const save = () => {
		sessionStorage.setItem( 'cab-ws-printout', JSON.stringify( state.printout ) );
		sessionStorage.setItem( 'cab-ws-note', state.note );
		sessionStorage.setItem( 'cab-ws-notes', JSON.stringify( state.notes ) );
		sessionStorage.setItem( 'cab-ws-marks', JSON.stringify( state.marks ) );
	};

	app.innerHTML = shell();
	const $ = ( sel ) => app.querySelector( sel );

	// The account menu opens next to the profile button: above it in the sidebar, below it in the top bar.
	const meMenu = $( '#cab-ws-me' );
	meMenu.addEventListener( 'toggle', ( e ) => {
		if ( e.newState !== 'open' ) return;
		const r = $( '.cab-ws__who' ).getBoundingClientRect();
		const above = r.top > innerHeight / 2;
		meMenu.dataset.side = above ? 'above' : 'below'; // which way it grows in from
		meMenu.style.width = `${ Math.max( 280, r.width ) }px`;
		Object.assign( meMenu.style, {
			left: `${ Math.max( 8, Math.min( r.left, innerWidth - meMenu.offsetWidth - 8 ) ) }px`,
			top: above ? 'auto' : `${ r.bottom + 8 }px`,
			bottom: above ? `${ innerHeight - r.top + 8 }px` : 'auto',
		} );
	} );
	const list = $( '[data-list]' );
	const sheet = $( '[data-sheet]' );
	const po = modal( app, {
		title: 'Printout for the client',
		size: 'lg',
		actions: `<button type="button" class="cab-btn cab-modal__btn cab-modal__btn--line" data-act="po-print">${ icon( 'print' ) }Print</button><button type="button" class="cab-btn cab-btn--yellow cab-modal__btn" data-act="po-download">${ icon( 'download' ) }Download PDF</button>`,
	} );
	const dialog = po.el;
	const chart = modal( app, {
		title: 'CLC chart',
		// The find bar sits in the header, beside Download, like a browser's.
		actions: `<div class="cab-find" role="search">
				<div class="cab-find__box">
					${ icon( 'search' ) }
					<input type="search" class="cab-find__input" placeholder="Find in the chart" aria-label="Find in the chart" autocomplete="off" spellcheck="false">
					<span class="cab-find__count" aria-live="polite"></span>
				</div>
				<button type="button" class="cab-find__btn" data-find="prev" aria-label="Previous match" disabled>${ icon( 'up' ) }</button>
				<button type="button" class="cab-find__btn" data-find="next" aria-label="Next match" disabled>${ icon( 'down' ) }</button>
			</div>
			<button type="button" class="cab-btn cab-btn--yellow cab-modal__btn" data-act="chart-download" aria-label="Download PDF">${ icon( 'download' ) }<span class="cab-modal__btn-long">Download </span>PDF</button>`,
	} );
	const fresh = modal( app, { title: 'Start again for the next client?', size: 'sm' } );

	/** Asks first: it says what will go, so nobody clears a printout they still need. */
	function askNextClient() {
		const n = state.printout.length;
		const lost = [
			state.q && 'the search',
			( state.area || state.topic || state.place || Object.keys( state.answers ).length ) && 'what you know about the client',
			n ? `the printout (${ n } ${ n === 1 ? 'service' : 'services' }${ Object.keys( state.notes ).length || state.note || Object.keys( state.marks ).length ? ', with its notes and marked words' : '' })` : '',
		].filter( Boolean );
		fresh.body.innerHTML = `<div class="cab-confirm">
			<p>${ lost.length ? `This clears ${ esc( lost.length > 1 ? lost.slice( 0, -1 ).join( ', ' ) + ' and ' + lost.at( -1 ) : lost[ 0 ] ) }. It can't be undone.` : 'There is nothing to clear yet.' }</p>
			<div class="cab-confirm__actions">
				<button type="button" class="cab-btn cab-btn--secondary" data-act="next-client-cancel">Cancel</button>
				<button type="button" class="cab-btn cab-btn--primary" data-act="next-client-go">Clear everything</button>
			</div>
		</div>`;
		fresh.open();
		fresh.body.querySelector( '[data-act="next-client-cancel"]' ).focus(); // the safe choice has focus
	}

	/**
	 * Anonymous counts: a printout printed or downloaded is the referral given.
	 * Moving to the next client without one, after choosing a legal area, counts as no referral.
	 */
	let referred = false;
	function trackReferral( orgs ) {
		const topic = state.topic === 'any' ? '' : state.topic;
		record( data.events, { source: 'workspace', area: state.area, topic, region: state.answers.region || '', channel: state.channel, office: state.office, ...( orgs.length ? { result: 'org', orgs } : { result: 'none' } ) } );
		if ( orgs.length ) referred = true;
	}

	/** Everything back to how the workspace opens: search, client details, preview and printout. */
	function nextClient() {
		if ( ! referred && state.area ) trackReferral( [] );
		referred = false;
		newVisit( 'workspace' );
		state.q = '';
		state.dropped.clear();
		state.open = null;
		state.printout = [];
		state.note = '';
		state.notes = {};
		state.marks = {};
		state.noteOpen = false;
		save();
		$( '#cab-ws-q' ).value = '';
		readSearch();
		clearAll(); // area, topic, client answers, filters; renders the lot
		renderPicked();
		renderCounts();
		fresh.close();
		scrollTo( { top: 0 } );
		$( '#cab-ws-q' ).focus();
	}

	/*
	 * ---------- CLC chart ----------
	 * Shown as a table you can search like a web page. The chart, and its PDF
	 * once made, are kept on this device and used again until a listing
	 * changes (data.chartVersion), so the PDF is only ever made once per change.
	 */
	chart.body.innerHTML = '<div class="cab-chart cab-chart--window" data-chart-table><p class="cab-chart__status">Loading the chart</p></div>';
	const chartTable = chart.body.querySelector( '[data-chart-table]' );
	const chartInput = chart.el.querySelector( '.cab-find__input' );
	const chartFind = finder( chartTable, {
		input: chartInput,
		count: chart.el.querySelector( '.cab-find__count' ),
		prev: chart.el.querySelector( '[data-find="prev"]' ),
		next: chart.el.querySelector( '[data-find="next"]' ),
	} );
	// Ctrl+F (Cmd+F on a Mac) finds in the chart, and Ctrl+G or F3 moves between matches, as in a browser.
	chart.el.addEventListener( 'keydown', ( e ) => {
		const mod = e.ctrlKey || e.metaKey;
		if ( mod && e.key.toLowerCase() === 'f' ) {
			e.preventDefault();
			chartInput.focus();
			chartInput.select();
		} else if ( ( mod && e.key.toLowerCase() === 'g' ) || e.key === 'F3' ) {
			e.preventDefault();
			chartFind.step( e.shiftKey ? -1 : 1 );
		}
	} );

	let chartLoad = null; // the chart: { version, title, date, columns, rows, html, pdf? }
	function loadChart() {
		chartLoad ||= ( async () => {
			const saved = await storeGet( 'chart' );
			if ( saved?.version === data.chartVersion ) return saved;
			const res = await fetch( data.chart + '?format=json', { credentials: 'same-origin' } );
			if ( ! res.ok ) throw new Error( 'Chart ' + res.status );
			const c = await res.json();
			storeSet( 'chart', c );
			return c;
		} )().then(
			( c ) => {
				chartTable.innerHTML = c.html;
				if ( chartInput.value.trim() ) chartFind.run( chartInput.value );
				return c;
			},
			( err ) => {
				chartLoad = null; // try again next time it is opened
				chartTable.innerHTML = '<p class="cab-chart__status">The chart could not be loaded. Close this and try again, or reload the page.</p>';
				throw err;
			}
		);
		return chartLoad;
	}

	let chartPdfMaking = null;
	async function downloadChart( btn ) {
		const c = await loadChart();
		if ( ! c.pdf ) {
			if ( ! chartPdfMaking ) {
				// The first time only: the button says what is happening without changing size.
				const label = btn.innerHTML;
				btn.style.minWidth = btn.offsetWidth + 'px';
				btn.disabled = true;
				btn.setAttribute( 'aria-busy', 'true' );
				btn.innerHTML = `${ icon( 'download' ) }Making PDF`;
				chartPdfMaking = chartPdf( data.pdf, c ) // laid out twice to keep rows whole
					.then( ( blob ) => {
						c.pdf = blob;
						storeSet( 'chart', c );
					} )
					.finally( () => {
						chartPdfMaking = null;
						btn.innerHTML = label;
						btn.disabled = false;
						btn.removeAttribute( 'aria-busy' );
						btn.style.minWidth = '';
					} );
			}
			await chartPdfMaking;
		}
		saveFile( c.pdf, `${ c.title || 'CLC chart' }.pdf` );
	}

	/* ---------- PDFs (assets/pdf.js): the preview shows the real file ---------- */

	const pdfToday = () => new Date().toLocaleDateString( 'en-AU', { timeZone: 'Australia/Perth', day: '2-digit', month: '2-digit', year: 'numeric' } );
	const pdfs = {}; // name -> { blob, url, pending }

	/** Makes a PDF and shows it in the frame inside `host`; a newer request wins. */
	function showPdf( name, host, makeDoc ) {
		const job = ( pdfs[ name ] ||= {} );
		const token = ( job.token = ( job.token || 0 ) + 1 );
		const status = host.querySelector( '[data-pdf-status]' );
		if ( status ) {
			status.textContent = 'Making the PDF';
			status.hidden = false;
		}
		job.pending = Promise.resolve()
			.then( makeDoc )
			.then( ( doc ) => ( doc instanceof Blob ? doc : pdfBlob( data.pdf, doc ) ) ) // the chart comes back already made
			.then( ( blob ) => {
				if ( token !== job.token ) return job.blob;
				if ( job.url ) URL.revokeObjectURL( job.url );
				job.blob = blob;
				job.url = URL.createObjectURL( blob );
				const frame = host.querySelector( 'iframe' );
				if ( frame ) frame.src = job.url + '#toolbar=0&navpanes=0&view=FitH';
				if ( status ) status.hidden = true;
				return blob;
			} )
			.catch( ( err ) => {
				if ( status ) status.textContent = 'The PDF could not be made. Try again, or reload the page.';
				throw err;
			} );
		return job.pending;
	}

	/** Prints the PDF in the preview frame, once it is made. */
	async function printPdf( name, host ) {
		if ( ! ( await pdfs[ name ]?.pending ) ) return;
		const frame = host.querySelector( 'iframe' );
		try {
			frame.contentWindow.focus();
			frame.contentWindow.print();
		} catch {
			// A browser that will not print a PDF inside a frame: open it on its own to print from there.
			open( pdfs[ name ].url, '_blank', 'noopener' );
		}
	}

	/** Saves a file to the device's downloads. */
	function saveFile( blob, filename ) {
		const a = document.createElement( 'a' );
		a.href = URL.createObjectURL( blob );
		a.download = filename;
		a.click();
		setTimeout( () => URL.revokeObjectURL( a.href ), 2000 );
	}

	/** One click: saves the PDF that is showing (or about to be). */
	async function downloadPdf( name, filename ) {
		const blob = await pdfs[ name ]?.pending;
		if ( blob ) saveFile( blob, filename );
	}

	function shell() {
		return `
		<aside class="cab-ws__side is-dark" aria-label="Workspace">
			<div class="cab-ws__brand"><img src="${ esc( data.logo || '' ) }" alt="" width="40" height="40"><span>Referral workspace<small>Citizens Advice Bureau of WA</small></span></div>
			<nav class="cab-ws__nav">
				<a href="#" class="is-on" aria-current="page">${ icon( 'search' ) }Find a service</a>
				<button type="button" data-act="chart-open">${ icon( 'doc' ) }CLC chart</button>
				<button type="button" data-act="next-client">${ icon( 'restart' ) }Next client</button>
			</nav>
			${ data.askChannel ? `<div class="cab-ws__channel">
				<p id="cab-ws-channel-l">Helping the client</p>
				<div class="cab-seg cab-seg--dark" role="group" aria-labelledby="cab-ws-channel-l">
					<button type="button" data-act="channel" data-channel="interview" aria-pressed="${ state.channel === 'interview' }">${ icon( 'person' ) }In person</button>
					<button type="button" data-act="channel" data-channel="phone" aria-pressed="${ state.channel === 'phone' }">${ icon( 'phone' ) }Phone</button>
				</div>
			</div>` : '' }
			<section class="cab-tray" data-tray aria-label="Printout">
				<h2 class="cab-tray__head">${ icon( 'print' ) }Printout <span class="cab-ws__count" data-count>0</span></h2>
				<p class="cab-tray__drop" aria-hidden="true">Drop here to add it</p>
				<p class="cab-tray__empty" data-tray-empty>Tick a service, or drag it here.</p>
				<ul class="cab-tray__list" data-tray-list></ul>
				<button type="button" class="cab-tray__open" data-act="printout-open">Open printout</button>
			</section>
			${ offices.length > 1 ? `<label class="cab-ws__office">
				<span>Your office</span>
				<select data-act="office">
					${ state.office ? '' : '<option value="" selected disabled>Choose</option>' }
					${ offices.map( ( o ) => `<option${ o === state.office ? ' selected' : '' }>${ esc( o ) }</option>` ).join( '' ) }
				</select>
			</label>` : '' }
			<div class="cab-ws__me">
				<button type="button" class="cab-ws__who" popovertarget="cab-ws-me" aria-label="Your account: ${ esc( data.user.name ) }">
					${ avatar() }
					<span class="cab-ws__who-text"><b>${ esc( data.user.name ) }</b>${ esc( data.user.org ) }</span>
					${ icon( 'down' ) }
				</button>
				<div class="cab-ws__menu" id="cab-ws-me" popover>
					<div class="cab-me__head">
						${ avatar( 'cab-me__avatar' ) }
						<div class="cab-me__who">
							<b>${ esc( data.user.name ) }</b>
							${ data.user.email ? `<span>${ esc( data.user.email ) }</span>` : '' }
						</div>
					</div>
					<div class="cab-me__session">
						<span class="cab-me__org">${ icon( 'building' ) }${ esc( data.user.org ) }</span>
						${ data.user.since ? `<span class="cab-me__since">${ icon( 'lock' ) }Signed in at ${ esc( data.user.since ) }</span>` : '' }
					</div>
					<div class="cab-me__items">
						${ data.admin ? `<a class="cab-ws__menu-item" href="${ esc( data.admin ) }"><span class="cab-me__ic">${ icon( 'edit' ) }</span><span>Edit listings<small>Services, hours and status</small></span></a>` : '' }
						<a class="cab-ws__menu-item" href="${ esc( data.password ) }"><span class="cab-me__ic">${ icon( 'key' ) }</span><span>Change password<small>We email you a link to set a new one</small></span></a>
						<a class="cab-ws__menu-item cab-me__out" href="${ esc( data.logout ) }"><span class="cab-me__ic">${ icon( 'out' ) }</span><span>Sign out<small>Do this before you leave a shared computer</small></span></a>
					</div>
				</div>
			</div>
		</aside>
		<main class="cab-ws__main" id="main">
			<div class="cab-ws__top">
				<h1 class="screen-reader-text">Find a service</h1>
				${ data.notice ? `<p class="cab-notice" role="status">${ esc( data.notice ) }</p>` : '' }
				<form class="cab-ws__search" role="search" data-act="search">
					<label class="screen-reader-text" for="cab-ws-q">Search</label>
					<div class="cab-ws__search-box">${ icon( 'search' ) }<input id="cab-ws-q" type="search" placeholder="Type what the client says, or a service or suburb" autocomplete="off"></div>
				</form>
				<div class="cab-picked" data-picked aria-live="polite"></div>
				<div class="cab-ws__dropdowns">
					<div data-combo="area"></div>
					<div data-combo="region"></div>
					<div data-combo="client"></div>
				</div>
				<div class="cab-ask" data-ask></div>
			</div>
			<div class="cab-ws__stick" data-stick>
				<div class="cab-ws__bar" data-bar aria-hidden="true" inert>
					<p class="cab-ws__bar-text"><b data-bar-count></b><span class="cab-ws__bar-picks" data-bar-picks></span></p>
					<button type="button" class="cab-btn cab-btn--quiet cab-ws__bar-btn" data-act="change">${ icon( 'search' ) }Change</button>
					<label class="cab-check-label cab-ws__hide"><input type="checkbox" data-act="hide-no"> Hide ones the client can't use</label>
					<div class="cab-seg" role="group" aria-label="Show results as">
						<button type="button" data-view="list" aria-pressed="false">${ icon( 'list' ) }List</button>
						<button type="button" data-view="cards" aria-pressed="false">${ icon( 'grid' ) }Cards</button>
					</div>
				</div>
			</div>
			<div class="cab-ws__results-head" data-results-head>
				<div class="cab-ws__head-left">
					<p data-summary aria-live="polite"></p>
					<button type="button" class="cab-link" data-act="clear-all" data-clear-all hidden>Clear filters</button>
				</div>
				<label class="cab-check-label cab-ws__hide"><input type="checkbox" data-act="hide-no"> Hide ones the client can't use</label>
				<div class="cab-seg" role="group" aria-label="Show results as">
					<button type="button" data-view="list" aria-pressed="false">${ icon( 'list' ) }List</button>
					<button type="button" data-view="cards" aria-pressed="false">${ icon( 'grid' ) }Cards</button>
				</div>
			</div>
			<p class="cab-ws__client" data-client hidden></p>
			<div class="cab-ws__body">
				<div class="cab-ws__list" data-list></div>
				<aside class="cab-ws__sheet" data-sheet hidden aria-label="Preview"></aside>
			</div>
			<div class="cab-ws__gate" data-gate hidden>
				<div class="cab-ws__gate-card" role="group" aria-labelledby="cab-ws-gate-h">
					<h2 id="cab-ws-gate-h">Which office are you at?</h2>
					<div class="cab-ws__gate-list">
						${ offices.map( ( o ) => `<button type="button" class="cab-btn cab-btn--quiet" data-act="office-pick" data-office="${ esc( o ) }">${ icon( 'pin' ) }${ esc( o ) }</button>` ).join( '' ) }
					</div>
				</div>
			</div>
		</main>
`;
	}

	/** The person's initials. */
	function avatar( cls = '' ) {
		return `<span class="cab-ws__avatar${ cls ? ' ' + cls : '' }" aria-hidden="true">${ esc( initials( data.user.name ) ) }</span>`;
	}

	function initials( n ) {
		return String( n || '?' ).split( /\s+/ ).map( ( w ) => w[ 0 ] ).slice( 0, 2 ).join( '' ).toUpperCase();
	}

	const answered = () => Object.keys( state.answers ).length;

	/**
	 * Organisations left after the search and area filters. A topic does
	 * not filter: the chart seldom names topics, so a centre that does eviction
	 * work may only say "Tenancy". Topic matches are listed first instead.
	 */
	function pool( { area = state.area } = {} ) {
		return data.orgs.filter( ( o ) => textMatch( o, state.qFilter ) && ( ! area || o.areas.includes( area ) ) );
	}

	// Picking the family violence area already answers that question.
	const withArea = ( a ) => ( state.area === 'family-violence' && ! ( 'family_violence' in a ) ? { ...a, family_violence: 'yes' } : a );
	const fitsClient = ( o, answers = state.answers ) => eligibility( o, withArea( answers ), data.regions ).state !== 'no';

	let hiddenCount = 0; // services the client can't use, left out by the hide toggle

	function results() {
		const r = rank( pool(), { area: state.area, topic: state.topic, answers: withArea( state.answers ), regionLabels: data.regions, near: state.place ? near : null } );
		hiddenCount = state.hideNo ? r.notForYou.length : 0;
		let all = [ r.best, ...r.others, ...( state.hideNo ? [] : r.notForYou ) ].filter( Boolean );
		// Nothing to rank by yet: plain A to Z is easier to scan.
		if ( ! state.area && ! answered() ) all.sort( ( a, b ) => a.org.name.localeCompare( b.org.name ) );
		if ( state.topic ) all = [ ...all.filter( ( x ) => x.org.areas.includes( state.topic ) ), ...all.filter( ( x ) => ! x.org.areas.includes( state.topic ) ) ];
		return all;
	}

	/* ---------- Filters: three searchable dropdowns ---------- */

	// A count only helps when it narrows things: hide it when it equals the total.
	const narrows = ( n, total ) => ( n === total ? undefined : n );
	const visibleCount = ( list ) => ( state.hideNo ? list.filter( ( o ) => fitsClient( o ) ) : list ).length;
	const filtersOn = () => !! ( state.area || answered() || ! state.hideNo );

	const areaBox = combo( $( '[data-combo="area"]' ), {
		label: 'Legal area or topic',
		placeholder: 'Any area',
		groups: () => {
			const base = pool( { area: '' } );
			return data.areas.map( ( a ) => {
				const inArea = base.filter( ( o ) => o.areas.includes( a.slug ) );
				return {
					key: a.slug,
					label: a.label,
					options: [
						{ value: a.slug, label: `All of ${ a.label.toLowerCase() }`, tag: a.label, count: visibleCount( inArea ) },
						...a.topics.map( ( t ) => ( { value: `${ a.slug }|${ t.slug }`, label: t.label, tag: t.label, count: visibleCount( inArea.filter( ( o ) => o.areas.includes( t.slug ) ) ), indent: true } ) ),
					],
				};
			} );
		},
		onChange: ( [ v = '' ] ) => {
			[ state.area, state.topic = '' ] = v.split( '|' );
			state.skipped = [];
			renderAll();
		},
	} );

	const regionBox = combo( $( '[data-combo="region"]' ), {
		label: 'Where they live',
		placeholder: Object.keys( regionPlaces ).length ? 'Region, postcode or suburb' : 'Any region',
		groups: () => [ {
			key: 'region',
			label: '',
			options: Object.entries( data.regions ).map( ( [ k, l ] ) => ( { value: k, label: l, count: narrows( pool().filter( ( o ) => fitsClient( o, { ...state.answers, region: k } ) ).length, pool().length ), places: regionPlaces[ k ] } ) ),
		} ],
		onChange: ( [ v ] ) => {
			const [ region, place = '' ] = ( v || '' ).split( '@' );
			if ( region ) state.answers.region = region;
			else delete state.answers.region;
			state.place = place;
			renderAll();
		},
	} );

	const tagFor = ( k, v, l ) => {
		const short = data.questions[ k ].short || data.questions[ k ].label;
		if ( v === 'yes' ) return short;
		if ( v === 'no' ) return `Not: ${ /^Aboriginal/.test( short ) ? short : short[ 0 ].toLowerCase() + short.slice( 1 ) }`;
		return l;
	};
	const clientBox = combo( $( '[data-combo="client"]' ), {
		label: 'About the client',
		placeholder: 'Add details',
		multiple: true,
		oneEach: true,
		countLabel: ( n ) => `${ n } details`,
		groups: () => QUESTION_KEYS.filter( ( k ) => k !== 'region' ).map( ( k ) => ( {
			key: k,
			label: data.questions[ k ].short || data.questions[ k ].label,
			options: Object.entries( data.questions[ k ].options ).filter( ( [ v ] ) => v !== 'skip' ).map( ( [ v, l ] ) => ( {
				value: `${ k }=${ v }`, label: l, tag: tagFor( k, v, l ),
				count: narrows( pool().filter( ( o ) => fitsClient( o, { ...state.answers, [ k ]: v } ) ).length, pool().filter( ( o ) => fitsClient( o ) ).length ),
			} ) ),
		} ) ),
		onChange: ( vals ) => {
			const region = state.answers.region;
			state.answers = Object.fromEntries( vals.map( ( x ) => x.split( '=' ) ) );
			if ( region ) state.answers.region = region;
			renderAll();
		},
	} );

	/* ---------- Ask next: one question at a time ---------- */

	/**
	 * The unanswered question that would narrow the list the most, counting
	 * only the services still shown. Null when no answer changes anything.
	 */
	function nextQuestion() {
		if ( ! state.area ) return null;
		const shown = pool().filter( ( o ) => fitsClient( o ) );
		let best = null;
		for ( const k of questionsFor( shown ) ) {
			if ( k in withArea( state.answers ) || state.skipped.includes( k ) ) continue;
			const opts = Object.keys( data.questions[ k ].options ).filter( ( v ) => v !== 'skip' );
			// Average number of services each answer would rule out.
			const cut = opts.reduce( ( n, v ) => n + shown.filter( ( o ) => ! fitsClient( o, { ...state.answers, [ k ]: v } ) ).length, 0 ) / opts.length;
			if ( cut > 0 && ( ! best || cut > best.cut ) ) best = { k, cut };
		}
		return best && best.k;
	}

	function renderAsk() {
		const box = $( '[data-ask]' );
		const k = nextQuestion();
		// The box is always there, one line high, so the list below never jumps.
		if ( ! k ) {
			const done = state.area && ( answered() || state.skipped.length );
			box.className = done ? 'cab-ask is-done' : 'cab-ask is-idle';
			box.innerHTML = done
				? `${ icon( 'check' ) }<span>That's everything that changes these results.</span>`
				: state.area ? `<span>No questions change these results.</span>` : `<span>Pick a legal area and the most useful question to ask the client shows here.</span>`;
			return;
		}
		const q = data.questions[ k ];
		const opts = Object.entries( q.options ).filter( ( [ v ] ) => v !== 'skip' );
		// Long answer lists (regions) go in a select, not a wall of buttons.
		const answers = opts.length > 4
			? `<select data-act="answer-select" data-k="${ esc( k ) }" aria-label="${ esc( q.ask || q.label ) }"><option value="">Choose</option>${ opts.map( ( [ v, l ] ) => `<option value="${ esc( v ) }">${ esc( l ) }</option>` ).join( '' ) }</select>`
			: opts.map( ( [ v, l ] ) => `<button type="button" class="cab-btn cab-btn--secondary cab-btn--sm" data-act="answer" data-k="${ esc( k ) }" data-v="${ esc( v ) }">${ esc( l ) }</button>` ).join( '' );
		box.className = 'cab-ask';
		box.innerHTML = `<p class="cab-ask__q"><span class="cab-ask__lead">Ask next:</span> ${ esc( q.ask || q.label ) }</p>
			<div class="cab-ask__opts" role="group" aria-label="${ esc( q.ask || q.label ) }">
				${ answers }
				<button type="button" class="cab-btn cab-btn--quiet cab-btn--sm" data-act="skip-q" data-k="${ esc( k ) }">Skip</button>
			</div>`;
	}

	/** Puts the answers back into the dropdowns after the strip changes them. */
	function syncBoxes() {
		if ( state.place && data.postcodes?.[ state.place ] !== state.answers.region ) state.place = '';
		regionBox.set( state.answers.region ? [ state.place ? `${ state.answers.region }@${ state.place }` : state.answers.region ] : [] );
		clientBox.set( Object.entries( state.answers ).filter( ( [ k ] ) => k !== 'region' ).map( ( [ k, v ] ) => `${ k }=${ v }` ) );
	}

	function clearAll() {
		state.area = '';
		state.topic = '';
		state.answers = {};
		state.place = '';
		state.hideNo = true;
		state.skipped = [];
		[ areaBox, regionBox, clientBox ].forEach( ( b ) => b.set( [] ) );
		renderAll();
	}

	function onPrintout( id ) {
		return state.printout.includes( id );
	}

	function pickButton( id ) {
		const on = onPrintout( id );
		return `<button type="button" class="cab-btn ${ on ? 'cab-btn--on' : 'cab-btn--secondary' } cab-btn--sm" data-act="pick" data-id="${ id }" aria-pressed="${ on }">${ icon( on ? 'check' : 'plus' ) }${ on ? 'On printout' : 'Add to printout' }</button>`;
	}

	/**
	 * Row subline: where the offices are, who it covers and who it is for,
	 * from the listing's own address and rules. Short, so it never wraps much.
	 */
	const FOR = { aboriginal: 'Aboriginal people', women: 'women', men: 'men', family_violence: 'family violence', low_income: 'low income', disability: 'disability',
		...Object.fromEntries( Object.entries( data.criteria || {} ).map( ( [ k, c ] ) => [ k, c.short ] ) ) };
	function rowSub( o ) {
		const towns = [ ...new Set( o.locations.filter( ( l ) => l.kind === 'office' ).map( ( l ) => l.town || l.name ) ) ];
		const r = o.rules || {};
		const regions = ( r.regions || [] ).includes( 'statewide' ) ? [ 'Statewide' ] : ( r.regions || [] ).map( ( k ) => data.regions[ k ]?.replace( / \(.*\)$/, '' ) ).filter( Boolean );
		const who = Object.keys( FOR ).filter( ( k ) => r[ k ] ).map( ( k ) => FOR[ k ] );
		if ( r.ageMin || r.ageMax ) who.push( r.ageMax ? `aged ${ r.ageMin || 0 } to ${ r.ageMax }` : `aged ${ r.ageMin }+` );
		return [ towns.length > 3 ? `${ towns[ 0 ] } and ${ towns.length - 1 } other offices` : towns.join( ', ' ), regions.length ? `Covers ${ regions.join( ', ' ) }` : '', who.length ? `For ${ who.join( ', ' ) }` : '' ].filter( Boolean ).join( ' · ' );
	}

	function row( x ) {
		const o = x.org;
		const phone = o.lead;
		const flag = x.elig.state === 'no' ? `<span class="cab-badge" data-tone="none">Does not fit</span>` : ''; // "Check eligibility" on every row was noise: the preview lists what to check.
		const status = o.status.key !== 'open' ? `<span class="cab-badge" data-tone="warn">${ esc( o.status.label ) }</span>` : '';
		return `<div draggable="true" class="cab-row${ state.open === o.id ? ' is-open' : '' }${ x.elig.state === 'no' ? ' is-dim' : '' }" data-id="${ o.id }">
			<label class="cab-row__pick"><input type="checkbox" data-act="pick-box" data-id="${ o.id }"${ onPrintout( o.id ) ? ' checked' : '' }><span class="screen-reader-text">Add ${ esc( o.name ) } to the printout</span></label>
			<button type="button" class="cab-row__main" data-act="open" data-id="${ o.id }">
				${ orgLogo( o ) }
				<span class="cab-row__text"><span class="cab-row__name">${ esc( o.name ) }</span>
				<span class="cab-row__sub">${ esc( rowSub( o ) ) }</span></span>
			</button>
			<span class="cab-row__phone">${ phone ? esc( phone.number ) : '' }</span>
			<span class="cab-row__badges">${ status }${ flag }</span>
		</div>`;
	}

	function renderList() {
		const rs = results();
		const topic = state.topic && data.areas.flatMap( ( a ) => a.topics ).find( ( t ) => t.slug === state.topic );
		const onTopic = topic ? rs.filter( ( x ) => x.org.areas.includes( topic.slug ) ).length : 0;
		const divider = topic && onTopic < rs.length
			? `<p class="cab-ws__divider">${ onTopic ? 'Also' : 'None list' } ${ onTopic ? `cover ${ esc( data.areas.find( ( a ) => a.slug === state.area ).label.toLowerCase() ) } generally` : `${ esc( topic.label.toLowerCase() ) } by name. These cover ${ esc( data.areas.find( ( a ) => a.slug === state.area ).label.toLowerCase() ) } generally` }</p>`
			: '';
		const about = aboutClient();
		const client = $( '[data-client]' );
		client.hidden = ! about.length;
		client.textContent = about.length ? `Client: ${ about.join( ', ' ) }` : '';
		$( '[data-summary]' ).textContent = `${ rs.length } service${ rs.length === 1 ? '' : 's' }${ state.area ? ' for ' + ( data.areas.find( ( a ) => a.slug === state.area )?.label || '' ) : '' }${ state.qFilter ? ` matching "${ state.qFilter }"` : '' }${ answered() ? ', best fit for the client first' : '' }${ hiddenCount ? `. ${ hiddenCount } hidden that the client can't use` : '' }`;
		renderBar( rs.length, about );
		if ( ! rs.length ) {
			list.innerHTML = `<div class="cab-empty"><p>No services match all of these filters. Remove one above, or call CABWA on ${ esc( data.cabwa.phone ) } to talk it through.</p></div>`;
			return;
		}
		list.dataset.view = state.view;
		list.innerHTML = state.view === 'cards'
			? [ rs.slice( 0, onTopic ), rs.slice( onTopic ) ].map( ( g, i ) => g.length ? `${ i ? divider : '' }<div class="cab-cards">${ g.map( ( x ) => orgCard( x.org, { variant: 'card', elig: answered() ? x.elig : null, actions: pickButton( x.org.id ), logo: true } ) ).join( '' ) }</div>` : '' ).join( '' )
			: [ rs.slice( 0, onTopic ), rs.slice( onTopic ) ].map( ( g, i ) => g.length ? `${ i ? divider : '' }<div class="cab-rows" role="list">${ g.map( row ).join( '' ) }</div>` : '' ).join( '' );
		list.querySelectorAll( '.cab-org' ).forEach( ( c ) => ( c.draggable = true ) ); // cards can go on the tray too
	}

	/** The client's answers in words, since the dropdown only shows a count. */
	function aboutClient() {
		return Object.entries( state.answers ).map( ( [ k, v ] ) => ( k === 'region' ? ( state.place ? `${ placeName( state.place ) }, ` : '' ) + data.regions[ v ] : tagFor( k, v, data.questions[ k ]?.options[ v ] ) ) ).filter( Boolean );
	}

	/* ---------- The summary bar: one line, once the filters scroll away ---------- */

	const bar = $( '[data-bar]' );

	function renderBar( count, about ) {
		const area = state.topic
			? data.areas.flatMap( ( a ) => a.topics ).find( ( t ) => t.slug === state.topic )?.label
			: data.areas.find( ( a ) => a.slug === state.area )?.label;
		const picks = [ state.qFilter && `"${ state.qFilter }"`, area, ...about ].filter( Boolean );
		$( '[data-bar-count]' ).textContent = `${ count } service${ count === 1 ? '' : 's' }`;
		const el = $( '[data-bar-picks]' );
		el.dataset.full = picks.join( ', ' );
		el.dataset.short = picks.length ? `${ picks.length } filter${ picks.length === 1 ? '' : 's' }` : '';
		fitBar();
	}

	/** The picks in full when they fit on the line, otherwise how many there are. Never cut off. */
	function fitBar() {
		const el = $( '[data-bar-picks]' );
		el.textContent = el.dataset.full || '';
		if ( el.scrollWidth > el.clientWidth ) el.textContent = el.dataset.short;
	}

	// Shown once the results heading has scrolled up out of view.
	new IntersectionObserver( ( [ e ] ) => {
		const on = ! e.isIntersecting && e.boundingClientRect.top < 0;
		app.classList.toggle( 'is-stuck', on );
		bar.inert = ! on;
		bar.setAttribute( 'aria-hidden', String( ! on ) );
		if ( on ) fitBar();
	} ).observe( $( '[data-results-head]' ) );
	addEventListener( 'resize', () => app.classList.contains( 'is-stuck' ) && fitBar() );

	function renderSheet() {
		if ( ! state.open || ! byId[ state.open ] ) {
			sheet.hidden = true;
			app.classList.remove( 'has-sheet' );
			return;
		}
		const o = byId[ state.open ];
		const elig = Object.keys( state.answers ).length ? eligibility( o, withArea( state.answers ), data.regions ) : null;
		sheet.hidden = false;
		app.classList.add( 'has-sheet' );
		sheet.innerHTML = `<div class="cab-sheet__bar">
				<button type="button" class="cab-icon-btn" data-act="step" data-dir="-1" aria-label="Previous service">${ icon( 'back' ) }</button>
				<button type="button" class="cab-icon-btn" data-act="step" data-dir="1" aria-label="Next service">${ icon( 'next' ) }</button>
				<span class="cab-sheet__hint">Up and Down to move, P to add</span>
				<button type="button" class="cab-icon-btn" data-act="close" aria-label="Close preview">${ icon( 'close' ) }</button>
			</div>
			${ orgCard( o, { variant: 'sheet', elig, actions: pickButton( o.id ), logo: true } ) }`;
		// Staff want what a service does before the fine print: lift it under the summary.
		const card = sheet.querySelector( '.cab-org' );
		const services = card?.querySelector( '.cab-services' );
		if ( services ) card.querySelector( '.cab-org__check' ).before( services );
	}

	function renderCounts() {
		const items = state.printout.map( ( id ) => byId[ id ] ).filter( Boolean );
		app.querySelectorAll( '[data-count]' ).forEach( ( el ) => ( el.textContent = items.length ) );
		$( '[data-tray-empty]' ).hidden = !! items.length;
		$( '[data-tray-list]' ).innerHTML = items.map( ( o ) => `<li data-id="${ o.id }" draggable="true">
			<button type="button" class="cab-tray__name" data-act="open" data-id="${ o.id }">${ orgLogo( o ) }<span>${ esc( o.name ) }</span></button>
			<button type="button" class="cab-tray__x" data-act="pick" data-id="${ o.id }" aria-label="Take ${ esc( o.name ) } off the printout">${ icon( 'close' ) }</button>
		</li>` ).join( '' );
	}

	/* ---------- Drag a service onto the tray ---------- */

	const tray = $( '[data-tray]' );
	const dragId = ( el ) => el?.closest( '.cab-row, .cab-org' ) && ( el.closest( '.cab-row' )?.dataset.id || el.closest( '.cab-org' )?.dataset.org );
	list.addEventListener( 'dragstart', ( e ) => {
		const id = dragId( e.target );
		if ( ! id ) return;
		e.dataTransfer.setData( 'application/x-cab-org', id );
		e.dataTransfer.effectAllowed = 'copy';
		app.classList.add( 'is-dragging' );
	} );
	list.addEventListener( 'dragend', () => app.classList.remove( 'is-dragging' ) );
	tray.addEventListener( 'dragover', ( e ) => {
		if ( ! e.dataTransfer.types.includes( 'application/x-cab-org' ) ) return;
		e.preventDefault();
		e.dataTransfer.dropEffect = 'copy';
		tray.classList.add( 'is-over' );
	} );
	tray.addEventListener( 'dragleave', ( e ) => ! tray.contains( e.relatedTarget ) && tray.classList.remove( 'is-over' ) );
	tray.addEventListener( 'drop', ( e ) => {
		e.preventDefault();
		tray.classList.remove( 'is-over' );
		app.classList.remove( 'is-dragging' );
		const id = +e.dataTransfer.getData( 'application/x-cab-org' );
		if ( id && ! onPrintout( id ) ) togglePick( id );
	} );

	/**
	 * Reads the search box. A sentence about the client ("landlord's kicking
	 * me out, on Centrelink") gives suggestions and stops filtering by text,
	 * which it would never match; a name like "Circle Green" still filters.
	 */
	function readSearch() {
		const all = understand( state.q );
		const hits = state.q ? data.orgs.some( ( o ) => textMatch( o, state.q ) ) : false;
		state.qFilter = hits || ! all.length ? state.q : '';
		state.picks = all.filter( ( p ) => ! state.dropped.has( `${ p.key }=${ p.value }` ) && ! ( p.key === 'area'
			? p.value === ( state.topic ? `${ state.area }|${ state.topic }` : state.area )
			: state.answers[ p.key ] === p.value ) );
	}

	const pickLabel = ( p ) => ( p.key === 'area' ? p.label : p.key === 'region' ? data.regions[ p.value ] : tagFor( p.key, p.value, p.label ) );

	function renderPicked() {
		const el = $( '[data-picked]' );
		if ( ! state.picks.length ) {
			el.classList.add( 'is-idle' );
			el.innerHTML = state.q && ! state.qFilter
				? '<span>Everything picked up from the search is already in the filters.</span>'
				: '';
			return;
		}
		el.classList.remove( 'is-idle' );
		el.innerHTML = `<span class="cab-picked__lead">Picked up</span>
			<ul class="cab-picked__list">${ state.picks.map( ( p ) => `<li class="cab-picked__chip"><span><b>${ esc( pickLabel( p ) ) }</b> <span class="cab-picked__word">from "${ esc( p.word ) }"</span></span><button type="button" data-act="pick-drop" data-k="${ esc( p.key ) }" data-v="${ esc( p.value ) }" aria-label="Leave out ${ esc( pickLabel( p ) ) }">${ icon( 'close' ) }</button></li>` ).join( '' ) }</ul>
			<button type="button" class="cab-btn cab-btn--primary cab-picked__use" data-act="pick-use">Use ${ state.picks.length === 1 ? 'this' : 'these' }</button>`;
	}

	function usePicks() {
		for ( const p of state.picks ) {
			if ( p.key === 'area' ) {
				[ state.area, state.topic = '' ] = p.value.split( '|' );
				areaBox.set( [ p.value ] );
			} else {
				state.answers[ p.key ] = p.value;
				if ( p.key === 'region' ) state.place = p.place || '';
			}
		}
		state.skipped = [];
		// The sentence has done its job: clear it so it does not filter.
		if ( ! state.qFilter ) {
			state.q = '';
			$( '#cab-ws-q' ).value = '';
		}
		state.dropped.clear();
		syncBoxes();
		renderAll();
	}

	function renderAll() {
		readSearch();
		renderPicked();
		renderAsk();
		app.querySelectorAll( '[data-clear-all]' ).forEach( ( b ) => ( b.hidden = ! filtersOn() ) );
		app.querySelectorAll( '[data-act="hide-no"]' ).forEach( ( c ) => ( c.checked = state.hideNo ) );
		app.querySelectorAll( '[data-view]' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', String( b.dataset.view === state.view ) ) );
		renderList();
		renderSheet();
		renderCounts();
	}

	function togglePick( id ) {
		id = +id;
		state.printout = onPrintout( id ) ? state.printout.filter( ( x ) => x !== id ) : [ ...state.printout, id ];
		save();
		renderAll();
	}

	/* ---------- Printout ---------- */

	function renderPrintout() {
		const items = state.printout.map( ( id ) => byId[ id ] ).filter( Boolean );
		po.actions.querySelectorAll( '[data-act^="po-"]' ).forEach( ( b ) => ( b.disabled = ! items.length ) );
		po.body.innerHTML = `
			<div class="cab-po__body">
				<div class="cab-po__controls">
					${ items.length ? `<ol class="cab-po__order" data-sort>${ items.map( ( o, i ) => `<li data-id="${ o.id }">
						<div class="cab-po__row">
							<span class="cab-po__grip" data-grip title="Drag to move">${ icon( 'grip' ) }</span>
							<span class="cab-po__name">${ esc( o.name ) }</span>
							<button type="button" class="cab-icon-btn" data-act="move" data-id="${ o.id }" data-dir="-1" aria-label="Move ${ esc( o.name ) } up"${ i === 0 ? ' disabled' : '' }>${ icon( 'back' ) }</button>
							<button type="button" class="cab-icon-btn" data-act="move" data-id="${ o.id }" data-dir="1" aria-label="Move ${ esc( o.name ) } down"${ i === items.length - 1 ? ' disabled' : '' }>${ icon( 'next' ) }</button>
							<button type="button" class="cab-icon-btn" data-act="pick" data-id="${ o.id }" aria-label="Remove ${ esc( o.name ) }">${ icon( 'close' ) }</button>
						</div>
					</li>` ).join( '' ) }</ol>` : '<p>Nothing added yet. Use Add to printout on a service.</p>' }
					<label class="cab-check-label"><input type="checkbox" data-act="large"${ state.large ? ' checked' : '' }> Large print</label>
					<button type="button" class="cab-btn cab-btn--quiet cab-po__clear" data-act="clear-printout"${ items.length ? '' : ' disabled' }>Clear the printout</button>
				</div>
				<div class="cab-po__scroll">
					${ items.length ? `<div class="cab-po__views">
						<div class="cab-seg" role="group" aria-label="Show">
							<button type="button" data-act="po-view" data-v="edit" aria-pressed="${ state.poView === 'edit' }">${ icon( 'edit' ) }Edit</button>
							<button type="button" data-act="po-view" data-v="pdf" aria-pressed="${ state.poView === 'pdf' }">${ icon( 'doc' ) }PDF pages</button>
						</div>
						<p class="cab-po__hint" ${ state.poView === 'edit' ? '' : 'hidden' }>Drag a service by its handle to move it. Select words to highlight, bold or underline them.</p>
					</div>
					<div class="cab-pdf${ state.poView === 'pdf' ? '' : ' is-off' }" data-po-preview${ state.poView === 'pdf' ? '' : ' aria-hidden="true"' }><iframe class="cab-pdf__frame" title="The printout PDF"${ state.poView === 'pdf' ? '' : ' tabindex="-1"' }></iframe><p class="cab-pdf__status" data-pdf-status>Making the PDF</p></div>
					<div class="cab-mark" data-mark ${ state.poView === 'edit' ? '' : 'hidden' }>
						<div class="cab-mark__page" data-mark-page></div>
						<div class="cab-mark__bar" data-mark-bar role="toolbar" aria-label="Mark the selected words" hidden>
							<button type="button" data-act="mark" data-s="hl"><span class="hl">Highlight</span></button>
							<button type="button" data-act="mark" data-s="b"><b>Bold</b></button>
							<button type="button" data-act="mark" data-s="u"><u>Underline</u></button>
							<button type="button" data-act="mark" data-s="clear">Clear</button>
						</div>
					</div>` : '<p class="cab-po__empty">The printout shows here once you add a service.</p>' }
				</div>
			</div>`;
		renderPrintoutPdf();
	}

	const printoutSpec = ( edit = false ) => printoutDoc( {
		edit,
		orgs: state.printout.map( ( id ) => byId[ id ] ).filter( Boolean ),
		note: state.note,
		notes: state.notes,
		marks: state.marks,
		large: state.large,
		logo: data.pdf.logo,
		cabwa: data.cabwa,
		date: pdfToday(),
	} );

	/** A note box on the page: a service's note, or ('all') the printout's own notes. */
	function noteSlot( id, text ) {
		const all = id === 'all';
		if ( ! ( all ? state.noteOpen || text : state.notes[ id ] !== undefined ) ) {
			return `<button type="button" class="cab-paper__add" data-act="add-note" data-id="${ id }">${ icon( 'plus' ) }${ all ? 'Add notes for the client' : 'Add a note' }</button>`;
		}
		const name = all ? 'Notes for the client' : `Note for ${ byId[ id ]?.name || 'this service' }`;
		return `<div class="cab-paper__note${ all ? ' is-all' : '' }">
			<label for="cab-po-n${ id }"${ all ? '' : ' class="screen-reader-text"' }>${ all ? 'Notes' : esc( name ) }</label>${ all ? '' : '<b aria-hidden="true">Note:</b>' }
			<textarea id="cab-po-n${ id }" rows="1" data-act="${ all ? 'note' : 'svc-note' }" data-id="${ id }" placeholder="${ all ? 'For example: take your lease and any notices' : 'For example: ask for the duty lawyer' }">${ esc( text ) }</textarea>
		</div>`;
	}

	/** Draws the page to edit: the printout as it prints, with handles and note boxes. */
	function renderPaper() {
		const page = dialog.querySelector( '[data-mark-page]' );
		if ( ! page ) return;
		page.classList.toggle( 'is-large', state.large );
		page.innerHTML = printoutHtml( printoutSpec( true ), { slot: noteSlot } );
		page.querySelectorAll( 'section[data-id]' ).forEach( ( sec ) => {
			const name = byId[ sec.dataset.id ]?.name || '';
			sec.insertAdjacentHTML( 'afterbegin', `<span class="cab-paper__grip" data-grip title="Drag to move ${ esc( name ) }">${ icon( 'grip' ) }</span>` );
		} );
		const bar = dialog.querySelector( '[data-mark-bar]' );
		if ( bar ) bar.hidden = true;
		fitPaper();
	}

	/** Scales the A4 page down to fit the pane, so lines break where they do in the PDF. */
	function fitPaper() {
		const page = dialog.querySelector( '[data-mark-page]' );
		const pane = dialog.querySelector( '[data-mark]' );
		if ( ! page || ! pane?.clientWidth ) return;
		page.style.zoom = Math.min( 1, ( pane.clientWidth - 48 ) / 840 ); // .cab-mark__page is 840px: A4 at 4px a millimetre
	}
	new ResizeObserver( fitPaper ).observe( po.body );

	/** Remakes the PDF (for Print, Download and PDF pages). */
	function refreshPdf() {
		const box = dialog.querySelector( '[data-po-preview]' );
		if ( box ) showPdf( 'printout', box, () => printoutSpec() ).catch( () => {} );
	}

	/** After any change to the printout: the page and the PDF. */
	function renderPrintoutPdf() {
		renderPaper();
		refreshPdf();
	}

	/* ---------- Marking words ---------- */

	let picked = null; // { id, text } of the words selected in the mark view

	/** The selected words, when they sit inside one piece of one service's text. */
	function readSelection() {
		const sel = getSelection();
		const page = dialog.querySelector( '[data-mark-page]' );
		if ( ! sel || sel.isCollapsed || ! page?.contains( sel.anchorNode ) ) return null;
		const at = ( n ) => ( n.nodeType === 1 ? n : n.parentElement );
		const piece = at( sel.anchorNode ).closest( '.t' );
		if ( ! piece || piece !== at( sel.focusNode ).closest( '.t' ) ) return null;
		const text = sel.toString().replace( /\r/g, '' ).trim();
		const org = piece.closest( '[data-org]' );
		return text && org ? { id: +org.dataset.org, text, rect: sel.getRangeAt( 0 ).getBoundingClientRect() } : null;
	}

	function showMarkBar() {
		const bar = dialog.querySelector( '[data-mark-bar]' );
		if ( ! bar ) return;
		picked = readSelection();
		bar.hidden = ! picked;
		if ( ! picked ) return;
		const box = dialog.querySelector( '[data-mark]' ).getBoundingClientRect();
		const scroll = dialog.querySelector( '[data-mark]' );
		bar.style.left = `${ Math.max( 8, Math.min( picked.rect.left - box.left, box.width - bar.offsetWidth - 8 ) ) }px`;
		bar.style.top = `${ picked.rect.top - box.top + scroll.scrollTop - bar.offsetHeight - 8 }px`;
	}

	/** Toggles one style on the picked words; Clear takes every mark off them. */
	function markPicked( s ) {
		if ( ! picked ) return;
		const { id, text } = picked;
		const list = state.marks[ id ] || [];
		const overlaps = ( m ) => m.text.includes( text ) || text.includes( m.text );
		const has = list.some( ( m ) => m.text === text && m.s === s );
		state.marks[ id ] = s === 'clear' ? list.filter( ( m ) => ! overlaps( m ) ) : has ? list.filter( ( m ) => ! ( m.text === text && m.s === s ) ) : [ ...list, { text, s } ];
		if ( ! state.marks[ id ].length ) delete state.marks[ id ];
		save();
		getSelection().removeAllRanges();
		picked = null;
		renderPrintoutPdf();
	}

	/* ---------- Drag to reorder: the printout list and the tray ---------- */

	function movePrintout( id, targetId, after ) {
		if ( id === targetId ) return;
		const list = state.printout.filter( ( x ) => x !== id );
		const at = list.indexOf( targetId );
		if ( at < 0 ) return;
		list.splice( at + ( after ? 1 : 0 ), 0, id );
		state.printout = list;
		save();
		renderCounts();
		if ( dialog.open ) renderPrintout();
	}

	/** Lets the li[data-id] in `root` be dragged into a new order. `handle` limits where a drag may start. */
	function sortable( root, handle = null, item = 'li[data-id]' ) {
		const T = 'application/x-cab-order';
		const clear = () => root.querySelectorAll( '.is-before, .is-after, .is-moving' ).forEach( ( li ) => li.classList.remove( 'is-before', 'is-after', 'is-moving' ) );
		if ( handle ) {
			// Only the grip starts a drag, so a note can still be typed and selected.
			root.addEventListener( 'pointerdown', ( e ) => {
				const li = e.target.closest( item );
				if ( li ) li.draggable = !! e.target.closest( handle );
			} );
		}
		root.addEventListener( 'dragstart', ( e ) => {
			const li = e.target.closest?.( item );
			if ( ! li || ! root.contains( li ) ) return;
			e.stopPropagation();
			e.dataTransfer.setData( T, li.dataset.id );
			e.dataTransfer.effectAllowed = 'move';
			li.classList.add( 'is-moving' );
		} );
		root.addEventListener( 'dragover', ( e ) => {
			if ( ! e.dataTransfer.types.includes( T ) ) return;
			const li = e.target.closest( item );
			if ( ! li ) return;
			e.preventDefault();
			e.stopPropagation();
			const r = li.getBoundingClientRect();
			root.querySelectorAll( '.is-before, .is-after' ).forEach( ( x ) => x.classList.remove( 'is-before', 'is-after' ) );
			li.classList.add( e.clientY > r.top + r.height / 2 ? 'is-after' : 'is-before' );
		} );
		root.addEventListener( 'drop', ( e ) => {
			if ( ! e.dataTransfer.types.includes( T ) ) return;
			const li = e.target.closest( item );
			e.preventDefault();
			e.stopPropagation();
			const after = li?.classList.contains( 'is-after' );
			clear();
			if ( li ) movePrintout( +e.dataTransfer.getData( T ), +li.dataset.id, after );
		} );
		root.addEventListener( 'dragend', () => {
			clear();
			root.querySelectorAll( '[draggable]' ).forEach( ( li ) => handle && ( li.draggable = false ) );
		} );
	}

	let noteTimer;

	sortable( po.body, '[data-grip]', 'li[data-id], section[data-id]' ); // the list and the page
	sortable( $( '[data-tray-list]' ) );
	po.body.addEventListener( 'mouseup', () => setTimeout( showMarkBar ) );
	po.body.addEventListener( 'keyup', ( e ) => e.shiftKey && showMarkBar() );
	// Keep the selection when a toolbar button is pressed.
	po.body.addEventListener( 'mousedown', ( e ) => e.target.closest( '[data-mark-bar]' ) && e.preventDefault() );

	/* ---------- Events ---------- */

	app.addEventListener( 'click', ( e ) => {
		const el = e.target.closest( '[data-act], [data-view]' );
		if ( ! el ) return;
		if ( el.dataset.view && ! el.dataset.act ) {
			state.view = el.dataset.view;
			localStorage.setItem( 'cab-ws-view', state.view );
			return renderAll();
		}
		switch ( el.dataset.act ) {
			case 'open':
				state.open = +el.dataset.id;
				renderAll();
				sheet.querySelector( '.cab-org__name a' )?.focus();
				return;
			case 'close':
				state.open = null;
				return renderAll();
			case 'step': return step( +el.dataset.dir );
			case 'pick': {
				e.preventDefault();
				togglePick( el.dataset.id );
				if ( dialog.open ) renderPrintout();
				return;
			}
			case 'clear-all':
				return clearAll();
			case 'change': {
				const q = $( '#cab-ws-q' );
				q.focus( { preventScroll: true } );
				return $( '.cab-ws__top' ).scrollIntoView( { behavior: matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
			}
			case 'pick-use':
				return usePicks();
			case 'pick-drop':
				state.dropped.add( `${ el.dataset.k }=${ el.dataset.v }` );
				readSearch();
				renderPicked();
				return ( $( '[data-act="pick-drop"]' ) || $( '#cab-ws-q' ) ).focus();
			case 'answer':
				state.answers[ el.dataset.k ] = el.dataset.v;
				syncBoxes();
				renderAll();
				return $( '[data-ask] button, [data-ask] select' )?.focus();
			case 'skip-q':
				state.skipped.push( el.dataset.k );
				renderAll();
				return $( '[data-ask] button, [data-ask] select' )?.focus();
			case 'next-client':
				return askNextClient();
			case 'office-pick':
				setOffice( el.dataset.office );
				return $( '#cab-ws-q' ).focus();
			case 'channel':
				state.channel = el.dataset.channel;
				localStorage.setItem( 'cab-ws-channel', state.channel );
				return app.querySelectorAll( '[data-channel]' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', String( b.dataset.channel === state.channel ) ) );
			case 'next-client-cancel':
				return fresh.close();
			case 'next-client-go':
				return nextClient();
			case 'printout-open':
				renderPrintout();
				return po.open();
			case 'chart-open':
				chart.open();
				chartInput.focus();
				return loadChart().catch( () => {} );
			case 'chart-download': return downloadChart( el ).catch( () => {} );
			case 'move': {
				const id = +el.dataset.id;
				const i = state.printout.indexOf( id );
				const j = i + +el.dataset.dir;
				if ( j < 0 || j >= state.printout.length ) return;
				[ state.printout[ i ], state.printout[ j ] ] = [ state.printout[ j ], state.printout[ i ] ];
				save();
				renderPrintout();
				dialog.querySelector( `[data-act="move"][data-id="${ id }"][data-dir="${ el.dataset.dir }"]` )?.focus();
				return;
			}
			case 'large':
				state.large = el.checked;
				return renderPrintoutPdf();
			case 'po-print':
				trackReferral( state.printout );
				return printPdf( 'printout', dialog.querySelector( '[data-po-preview]' ) );
			case 'po-download':
				trackReferral( state.printout );
				return downloadPdf( 'printout', `Where to get help ${ pdfToday().replaceAll( '/', '-' ) }.pdf` );
			case 'po-view':
				state.poView = el.dataset.v;
				return renderPrintout();

			case 'mark':
				return markPicked( el.dataset.s );
			case 'add-note': {
				if ( el.dataset.id === 'all' ) state.noteOpen = true;
				else state.notes[ el.dataset.id ] = '';
				renderPaper();
				return dialog.querySelector( `#cab-po-n${ el.dataset.id }` )?.focus();
			}
			case 'clear-printout':
				state.printout = [];
				state.note = '';
				state.notes = {};
				state.marks = {};
				state.noteOpen = false;
				save();
				renderPrintout();
				return renderAll();
		}
	} );

	app.addEventListener( 'change', ( e ) => {
		if ( e.target.matches( '[data-act="office"]' ) ) return setOffice( e.target.value );
		if ( e.target.matches( '[data-act="pick-box"]' ) ) return togglePick( e.target.dataset.id );
		if ( e.target.matches( '[data-act="answer-select"]' ) && e.target.value ) {
			state.answers[ e.target.dataset.k ] = e.target.value;
			syncBoxes();
			renderAll();
			return $( '[data-ask] button, [data-ask] select' )?.focus();
		}
		if ( e.target.matches( '[data-act="hide-no"]' ) ) {
			state.hideNo = e.target.checked;
			return renderAll();
		}
	} );

	app.addEventListener( 'input', ( e ) => {
		if ( e.target.id === 'cab-ws-q' ) {
			state.q = e.target.value.trim();
			state.dropped.clear();
			readSearch();
			renderPicked();
			renderList();
		}
		if ( e.target.matches( '[data-act="svc-note"]' ) ) {
			state.notes[ e.target.dataset.id ] = e.target.value;
			save();
			clearTimeout( noteTimer );
			noteTimer = setTimeout( refreshPdf, 500 ); // the page already shows what was typed
		}
		if ( e.target.matches( '[data-act="note"]' ) ) {
			state.note = e.target.value;
			save();
			clearTimeout( noteTimer );
			noteTimer = setTimeout( refreshPdf, 500 );
		}
	} );
	app.addEventListener( 'focusout', ( e ) => {
		const t = e.target;
		if ( ! t.matches?.( '[data-act="svc-note"], [data-act="note"]' ) || t.value.trim() ) return;
		if ( t.dataset.act === 'note' ) state.noteOpen = false;
		else delete state.notes[ t.dataset.id ];
		save();
		setTimeout( renderPaper ); // after the click that moved focus has landed
	} );
	app.addEventListener( 'submit', ( e ) => e.preventDefault() );

	app.addEventListener( 'keydown', ( e ) => {
		if ( e.target.closest( 'input, textarea, select' ) || po.isOpen || chart.isOpen ) return;
		if ( ! state.open ) return;
		if ( e.key === 'ArrowDown' ) { e.preventDefault(); step( 1 ); }
		else if ( e.key === 'ArrowUp' ) { e.preventDefault(); step( -1 ); }
		else if ( e.key === 'p' || e.key === 'P' ) togglePick( state.open );
		else if ( e.key === 'Escape' ) { state.open = null; renderAll(); }
	} );

	function step( dir ) {
		const ids = results().map( ( x ) => x.org.id );
		const i = ids.indexOf( state.open );
		const next = ids[ Math.min( ids.length - 1, Math.max( 0, i + dir ) ) ];
		if ( next ) {
			state.open = next;
			renderAll();
			list.querySelector( `[data-id="${ next }"]` )?.scrollIntoView( { block: 'nearest' } );
		}
	}

	/** Until an office is chosen on this computer, the search side is greyed and asks for one. */
	function gate() {
		const shut = offices.length > 1 && ! state.office;
		const g = $( '[data-gate]' );
		g.hidden = ! shut;
		for ( const el of $( '.cab-ws__main' ).children ) if ( el !== g ) el.inert = shut;
		if ( shut ) g.querySelector( 'button' )?.focus();
	}

	function setOffice( name ) {
		if ( ! offices.includes( name ) ) return;
		state.office = name;
		localStorage.setItem( officeKey, name );
		const sel = $( '[data-act="office"]' );
		if ( sel ) {
			sel.querySelector( 'option[value=""]' )?.remove();
			sel.value = name;
		}
		gate();
	}

	renderAll();
	gate();
}
