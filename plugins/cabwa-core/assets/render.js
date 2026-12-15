/**
 * HTML builders for an organisation, shared by the finder, the workspace and
 * the printout, so a result looks the same everywhere.
 */

export const esc = ( s ) =>
	String( s ?? '' ).replace( /[&<>"']/g, ( c ) => ( { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ] ) );

/**
 * An icon from the sprite the server prints once per page (cabwa_icon_sprite()
 * in inc/helpers.php), so the shapes live in one place.
 */
export const icon = ( name ) =>
	`<svg class="cab-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><use href="#cab-i-${ name }"></use></svg>`;

/** A service's logo, small and square, or a plain building when it has none, so names line up. */
export const orgLogo = ( org ) =>
	org.logo
		? `<img class="cab-logo" src="${ esc( org.logo ) }" alt="" width="128" height="128" loading="lazy" decoding="async">`
		: `<span class="cab-logo is-none" aria-hidden="true">${ icon( 'building' ) }</span>`;

/**
 * One organisation, from the card the server rendered into a <template>
 * (inc/render.php). Only the "why it fits" line, the eligibility checks and
 * the action buttons are added here.
 * opts.variant: 'best' | 'card' | 'row' | 'sheet' (CSS decides what shows)
 * opts.elig: result of eligibility()
 */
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
	return `<li class="cab-resource">${ icon( 'doc' ) }<div><a href="${ esc( r.url ) }" target="_blank" rel="noopener">${ esc( r.title ) }<span class="cab-resource__ext">${ icon( 'external' ) }</span><span class="screen-reader-text"> (opens in a new tab)</span></a>${ r.publisher ? `<span class="cab-resource__by">${ esc( r.publisher ) }</span>` : '' }${ r.summary ? `<p>${ esc( r.summary ) }</p>` : '' }</div></li>`;
}
