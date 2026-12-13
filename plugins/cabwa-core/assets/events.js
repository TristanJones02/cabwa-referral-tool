/**
 * Anonymous usage counts (inc/analytics.php). A visit is a random id kept
 * only in this tab, never an IP address or cookie; newVisit() starts a fresh
 * one for the next client. Sending never blocks or breaks the page.
 */
// The finder and the workspace keep separate visits, even in the same tab.
const key = ( source ) => 'cab-visit-' + source;

const makeId = () => [ ...crypto.getRandomValues( new Uint8Array( 8 ) ) ].map( ( b ) => b.toString( 16 ).padStart( 2, '0' ) ).join( '' );

export function visitId( source ) {
	let id = sessionStorage.getItem( key( source ) );
	if ( ! /^[a-f0-9]{16}$/.test( id || '' ) ) {
		id = makeId();
		sessionStorage.setItem( key( source ), id );
	}
	return id;
}

export function newVisit( source ) {
	sessionStorage.setItem( key( source ), makeId() );
}

let last = '';

/**
 * Records one outcome: { source, area, topic, region, result: 'org'|'info'|'none', orgs }.
 * The same outcome twice in a row (a re-render) is sent once.
 */
export function record( endpoint, event ) {
	if ( ! endpoint?.url ) return;
	const body = JSON.stringify( { visit: visitId( event.source ), ...event } );
	if ( body === last ) return;
	last = body;
	const headers = { 'Content-Type': 'application/json' };
	if ( endpoint.nonce ) headers[ 'X-WP-Nonce' ] = endpoint.nonce;
	fetch( endpoint.url, { method: 'POST', headers, body, credentials: 'same-origin', keepalive: true } ).catch( () => {} );
}
