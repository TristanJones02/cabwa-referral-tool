/**
 * Matching rules, shared by the public finder and the staff workspace.
 * The only place that decides whether an organisation fits a person.
 *
 * An answer of "skip" (prefer not to say) or no answer never rules anyone
 * out: it turns a "yes" into a "maybe", so people are never hidden from a
 * service because they kept something private.
 */

const FLAG_RULES = {
	aboriginal: { question: 'aboriginal', match: [ 'yes' ], label: 'Aboriginal and Torres Strait Islander people only' },
	women: { question: 'gender', match: [ 'female' ], label: 'Women only' },
	men: { question: 'gender', match: [ 'male' ], label: 'Men only' },
	family_violence: { question: 'family_violence', match: [ 'yes' ], label: 'People who have experienced family violence or sexual assault' },
	disability: { question: 'disability', match: [ 'yes' ], label: 'People living with disability' },
	low_income: { question: 'low_income', match: [ 'yes' ], label: 'People on a low income' },
};

/** Adds the yes/no rules CABWA set up in wp-admin (data.criteria). Call once at start. */
/**
 * Topics no service in the CLC Chart takes on, with the line to show instead
 * of services. Every tenancy service is for tenants, so landlords get reading only.
 */
export const NO_SERVICE = {
	landlord: 'Community legal centres in WA help tenants, not landlords.',
};

export function addRules( extra = {} ) {
	Object.assign( FLAG_RULES, extra );
}

let AGE_BANDS = {}; // group => [ min, max ], from data.ageBands (set on the Eligibility screen)

/** Sets the age groups from data.ageBands. Call once at start. */
export function setAgeBands( bands = {} ) {
	AGE_BANDS = bands;
}
const STATUS_ORDER = { open: 0, limited: 1, full: 2, closed: 3 };

const known = ( v ) => v !== undefined && v !== '' && v !== 'skip';

/** Does the organisation cover this area or topic? 2 = topic, 1 = area, 0 = no. */
export function relevance( org, area, topic ) {
	if ( topic && org.areas.includes( topic ) ) return 2;
	if ( area && org.areas.includes( area ) ) return 1;
	return 0;
}

/**
 * The organisation's rules for this legal area or topic. A listing can set
 * different rules for one area (org.areaRules): its areas replace the
 * organisation's, its ages replace theirs, and its yes/no rules are added on
 * top. A topic's own rules apply after its area's.
 */
export function rulesFor( org, area = '', topic = '' ) {
	const extra = ( org.areaRules || [] ).filter( ( x ) => x.area && ( x.area === area || x.area === topic ) )
		.sort( ( a, b ) => ( a.area === topic ) - ( b.area === topic ) );
	if ( ! extra.length ) return org.rules;
	const rules = { ...org.rules };
	for ( const x of extra ) {
		if ( x.regions.length ) rules.regions = x.regions;
		if ( x.ageMin !== null || x.ageMax !== null ) [ rules.ageMin, rules.ageMax ] = [ x.ageMin, x.ageMax ];
		x.flags.forEach( ( f ) => ( rules[ f ] = true ) );
		if ( x.note ) rules.other = [ rules.other, x.note ].filter( Boolean ).join( ' ' );
	}
	return rules;
}

function regionApplies( rules ) {
	return rules.regions.length > 0 && ! rules.regions.includes( 'statewide' );
}

function ageApplies( rules ) {
	return rules.ageMin !== null || rules.ageMax !== null;
}

/**
 * Checks every rule against the answers.
 * @return {{state:'yes'|'maybe'|'no', unmet:string[], unsure:string[], fits:number}}
 */
export function eligibility( org, answers, regionLabels = {}, area = '', topic = '' ) {
	const rules = rulesFor( org, area, topic );
	const unmet = [];
	const unsure = [];
	let fits = 0;

	if ( regionApplies( rules ) ) {
		const where = rules.regions.map( ( k ) => regionLabels[ k ] || k ).join( ', ' );
		if ( ! known( answers.region ) ) unsure.push( 'Covers ' + where );
		else if ( rules.regions.includes( answers.region ) ) fits++;
		else unmet.push( 'Only covers ' + where );
	}
	for ( const [ rule, def ] of Object.entries( FLAG_RULES ) ) {
		if ( ! rules[ rule ] ) continue;
		const a = answers[ def.question ];
		if ( ! known( a ) ) unsure.push( def.label );
		else if ( def.match.includes( a ) ) fits++;
		else unmet.push( def.label );
	}
	if ( ageApplies( rules ) ) {
		const min = rules.ageMin ?? 0;
		const max = rules.ageMax ?? 120;
		const label = rules.ageMax !== null && rules.ageMin !== null
			? `Ages ${ min } to ${ max }`
			: rules.ageMax !== null ? `Up to age ${ max }` : `Age ${ min } and over`;
		const band = AGE_BANDS[ answers.age ];
		if ( ! band ) unsure.push( label );
		else if ( band[ 1 ] >= min && band[ 0 ] <= max ) fits++;
		else unmet.push( label );
	}
	if ( rules.other ) unsure.push( rules.other );

	const state = unmet.length ? 'no' : unsure.length ? 'maybe' : 'yes';
	return { state, unmet, unsure, fits };
}

/** Which questions could change these results. */
export function questionsFor( orgs, area = '', topic = '' ) {
	const need = new Set();
	for ( const org of orgs ) {
		const rules = rulesFor( org, area, topic );
		if ( regionApplies( rules ) ) need.add( 'region' );
		if ( ageApplies( rules ) ) need.add( 'age' );
		for ( const [ rule, def ] of Object.entries( FLAG_RULES ) ) {
			if ( rules[ rule ] ) need.add( def.question );
		}
	}
	return need;
}

/**
 * Orders organisations for a person: ones that fit first, then the closest
 * subject match, then the more targeted service, then capacity.
 * Returns { best, others, notForYou }.
 */
export function rank( orgs, { area, topic, answers, regionLabels, near = null } ) {
	const scored = orgs
		.map( ( org ) => ( { org, rel: relevance( org, area, topic ), elig: eligibility( org, answers, regionLabels, area, topic ) } ) )
		.filter( ( s ) => s.rel > 0 || ( ! area && ! topic ) );

	const stateOrder = { yes: 0, maybe: 1, no: 2 };
	// Ones the client can't use go last. Nearness then beats "check first":
	// most local centres have a rule to check, and a statewide service with
	// none should not jump ahead of the centre down the road.
	scored.sort( ( a, b ) =>
		( a.elig.state === 'no' ) - ( b.elig.state === 'no' ) ||
		( STATUS_ORDER[ a.org.status.key ] > 1 ) - ( STATUS_ORDER[ b.org.status.key ] > 1 ) ||
		b.rel - a.rel ||
		( near ? near( b.org ) - near( a.org ) : 0 ) || // closer to where the client lives
		stateOrder[ a.elig.state ] - stateOrder[ b.elig.state ] ||
		b.elig.fits - a.elig.fits ||
		STATUS_ORDER[ a.org.status.key ] - STATUS_ORDER[ b.org.status.key ] ||
		a.org.name.localeCompare( b.org.name )
	);

	const possible = scored.filter( ( s ) => s.elig.state !== 'no' );
	const notForYou = scored.filter( ( s ) => s.elig.state === 'no' );
	return { best: possible[ 0 ] || null, others: possible.slice( 1 ), notForYou };
}

/** A place key from data/postcodes.json as people write it: "Postcode 6056", "Mount Hawthorn". */
export const placeName = ( k ) => ( /^\d+$/.test( k ) ? `Postcode ${ k }` : String( k ).replace( /\b[a-z]/g, ( c ) => c.toUpperCase() ) );

/**
 * How near each service is to a place, from ABS statistical areas
 * (data/areas.json: suburb or postcode -> SA2 code; the first 5 digits are
 * the SA3, the first 3 the SA4). Returns ( place ) => ( org ) => 3 same SA2,
 * 2 same SA3, 1 same SA4, 0 otherwise. A service's places are its office
 * postcode and town and the towns it visits.
 */
export function makeNear( sa2, orgs ) {
	const code = ( k ) => sa2?.[ String( k ).toLowerCase().trim() ];
	const orgCodes = {};
	for ( const o of orgs ) orgCodes[ o.id ] = o.locations.flatMap( ( l ) => [ l.postcode, l.town ] ).filter( Boolean ).map( code ).filter( Boolean );
	return ( place ) => {
		const c = place && code( place );
		if ( ! c ) return null;
		return ( o ) => Math.max( 0, ...( orgCodes[ o.id ] || [] ).map( ( x ) => ( x === c ? 3 : x.slice( 0, 5 ) === c.slice( 0, 5 ) ? 2 : x.slice( 0, 3 ) === c.slice( 0, 3 ) ? 1 : 0 ) ) );
	};
}

/** Simple text search across the fields staff look at. */
export function textMatch( org, q ) {
	if ( ! q ) return true;
	const hay = [
		org.name, org.formerly, org.summary, org.eligibility, org.comments,
		...org.services.flatMap( ( g ) => [ g.heading, ...g.items ] ),
		...org.locations.flatMap( ( l ) => [ l.name, l.town, l.street, l.postcode, l.note ] ), org.contactNote,
	].join( ' ' ).toLowerCase();
	return q.toLowerCase().split( /\s+/ ).filter( Boolean ).every( ( w ) => hay.includes( w ) );
}

