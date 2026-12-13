/**
 * HTML builders for an organisation, shared by the finder, the workspace and
 * the printout, so a result looks the same everywhere.
 */

export const esc = ( s ) =>
	String( s ?? '' ).replace( /[&<>"']/g, ( c ) => ( { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ] ) );

const ICONS = {
	person: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
	phone: '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
	web: '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
	mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
	pin: '<path d="M12 21s-7-6.2-7-12a7 7 0 0 1 14 0c0 5.8-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/>',
	clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
	check: '<path d="m5 12 5 5 9-10"/>',
	info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
	alert: '<path d="M12 3 2 20h20zM12 10v4M12 17h.01"/>',
	doc: '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
	form: '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13 7l4 4"/>',
	lock: '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
	key: '<circle cx="8" cy="15" r="4"/><path d="M10.8 12.2 20 3M16 7l3 3M14 9l2 2"/>',
	back: '<path d="M15 18l-6-6 6-6"/>',
	next: '<path d="M9 18l6-6-6-6"/>',
	print: '<path d="M7 9V3h10v6M7 17H5a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/><rect x="7" y="14" width="10" height="7"/>',
	plus: '<path d="M12 5v14M5 12h14"/>',
	minus: '<path d="M5 12h14"/>',
	filter: '<path d="M4 6h16M7 12h10M10 18h4"/>',
	search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
	list: '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
	grid: '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
	edit: '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
	down: '<path d="m6 9 6 6 6-6"/>',
	up: '<path d="m6 15 6-6 6 6"/>',
	download: '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
	out: '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>',
	close: '<path d="M6 6l12 12M18 6 6 18"/>',
	building: '<path d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16M16 9h2a2 2 0 0 1 2 2v10M8 7h4M8 11h4M8 15h4M3 21h18"/>',
	restart: '<path d="M4 12a8 8 0 1 0 2.4-5.7L4 8.6"/><path d="M4 4v4.6h4.6"/>',
	grip: '<circle cx="9" cy="6" r="1"/><circle cx="15" cy="6" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="9" cy="18" r="1"/><circle cx="15" cy="18" r="1"/>',
};

export const icon = ( name ) =>
	`<svg class="cab-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">${ ICONS[ name ] || '' }</svg>`;

const lines = ( s ) => String( s || '' ).split( /\r?\n/ ).map( ( l ) => l.trim() ).filter( Boolean );

/**
 * One organisation, from the card the server rendered into a <template>
 * (inc/render.php). Only the "why it fits" line, the eligibility checks and
 * the action buttons are added here.
 * opts.variant: 'best' | 'card' | 'row' | 'sheet' (CSS decides what shows)
 * opts.elig: result of eligibility()
 */
/** A service's logo, small and square, or a plain building when it has none, so names line up. */
export const orgLogo = ( org ) =>
	org.logo
		? `<img class="cab-logo" src="${ esc( org.logo ) }" alt="" width="128" height="128" loading="lazy" decoding="async">`
		: `<span class="cab-logo is-none" aria-hidden="true">${ icon( 'building' ) }</span>`;

export function orgCard( org, opts = {} ) {
	const { variant = 'card', elig = null, why = '', actions = '', logo = false } = opts; // logo: the staff workspace's small logos
	const tpl = document.getElementById( 'cab-org-' + org.id );
	if ( ! tpl ) return '';
	let fit = why ? `<p class="cab-org__why">${ icon( 'check' ) }${ esc( why ) }</p>` : '';
	let check = '';
	if ( elig && elig.state === 'no' ) {
		fit = `<p class="cab-unmet">${ esc( elig.unmet.join( '. ' ) ) }.</p>`;
	} else if ( elig && elig.state === 'maybe' && elig.unsure.length ) {
		check = `<div class="cab-check">${ icon( 'info' ) }<div><strong>Check you can use this service</strong><ul>${ elig.unsure.map( ( u ) => `<li>${ esc( u ) }</li>` ).join( '' ) }</ul></div></div>`;
	}
	return tpl.innerHTML
		.replace( 'class="cab-org"', `class="cab-org cab-org--${ esc( variant ) }${ logo ? ' has-logo' : '' }"` )
		.replace( '<header class="cab-org__head">', `<header class="cab-org__head">${ logo ? orgLogo( org ) : '' }` )
		.replace( 'data-slot="fit"></div>', `data-slot="fit">${ fit }</div>` )
		.replace( 'data-slot="check"></div>', `data-slot="check">${ check }</div>` )
		.replace( 'data-slot="actions"></div>', `data-slot="actions">${ actions }</div>` );
}

export function resourceItem( r ) {
	return `<li class="cab-resource">${ icon( 'doc' ) }<div><a href="${ esc( r.url ) }" target="_blank" rel="noopener">${ esc( r.title ) }<span class="screen-reader-text"> (opens in a new tab)</span></a>${ r.publisher ? `<span class="cab-resource__by">${ esc( r.publisher ) }</span>` : '' }${ r.summary ? `<p>${ esc( r.summary ) }</p>` : '' }</div></li>`;
}

export { lines };
