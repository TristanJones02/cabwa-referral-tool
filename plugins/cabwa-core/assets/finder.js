/**
 * The public finder: what the problem is, narrow it, information or a
 * referral, a few eligibility questions, then the best place to start.
 *
 * All state lives in the address (?area=&topic=&path=&region=...), so Back
 * works, a result can be shared, and a reload keeps your place.
 */
import { rank, questionsFor, eligibility, relevance, placeName, makeNear, addRules, setAgeBands } from 'cabwa-match';
import { esc, icon, orgCard, resourceItem } from 'cabwa-render';
import { record } from 'cabwa-events';

const root = document.querySelector( '[data-cab-finder]' );
if ( root ) init( root );

function init( root ) {
	const data = JSON.parse( root.querySelector( '#cab-finder-data' ).textContent );
	const body = root.querySelector( '[data-cab-body]' );
	const progress = root.querySelector( '[data-cab-progress]' );
	addRules( data.criteria );
	setAgeBands( data.ageBands );
	const QUESTION_KEYS = Object.keys( data.questions );
	const areaBySlug = Object.fromEntries( data.areas.map( ( a ) => [ a.slug, a ] ) );
	const topicLabel = {};
	data.areas.forEach( ( a ) => a.topics.forEach( ( t ) => ( topicLabel[ t.slug ] = t.label ) ) );

	const read = () => {
		const p = new URLSearchParams( location.search );
		const answers = {};
		// An answer that is no longer offered (e.g. an old age group in a saved link) counts as not answered.
		QUESTION_KEYS.forEach( ( k ) => data.questions[ k ].options[ p.get( k ) ] && ( answers[ k ] = p.get( k ) ) );
		const place = p.get( 'place' ) || '';
		return { area: p.get( 'area' ) || '', topic: p.get( 'topic' ) || '', path: p.get( 'path' ) || '', asked: p.get( 'asked' ) === '1', answers, place: data.postcodes?.[ place ] && data.postcodes[ place ] === answers.region ? place : '' };
	};
	const write = ( s, replace = false ) => {
		const p = new URLSearchParams();
		if ( s.area ) p.set( 'area', s.area );
		if ( s.topic ) p.set( 'topic', s.topic );
		if ( s.path ) p.set( 'path', s.path );
		if ( s.asked ) p.set( 'asked', '1' );
		Object.entries( s.answers || {} ).forEach( ( [ k, v ] ) => v && p.set( k, v ) );
		if ( s.place ) p.set( 'place', s.place );
		const url = location.pathname + ( p.toString() ? '?' + p : '' );
		history[ replace ? 'replaceState' : 'pushState' ]( null, '', url );
		render( true );
	};

	// Organisations that cover the chosen area (or topic, when it narrows anything).
	const candidates = ( s ) => data.orgs.filter( ( o ) => relevance( o, s.area, s.topic ) > 0 );

	// Topics no service in the CLC Chart takes on (every tenancy service is for tenants), so they go straight to reading.
	const NO_SERVICE = new Set( [ 'landlord' ] );

	function stepOf( s ) {
		if ( ! s.area ) return 'area';
		const area = areaBySlug[ s.area ];
		if ( area && area.topics.length && ! s.topic ) return 'topic';
		if ( NO_SERVICE.has( s.topic ) ) return 'info';
		if ( ! s.path ) return 'path';
		if ( s.path === 'info' ) return 'info';
		if ( ! s.asked && questionsFor( candidates( s ) ).size ) return 'questions';
		return 'results';
	}

	const STEP_ORDER = [ 'area', 'topic', 'path', 'questions', 'info', 'results' ];
	let lastStep = '';

	/**
	 * Draws the current step. A new step slides in (from the right going
	 * forward, the left going back) while the card eases to its new height,
	 * using the browser's view transitions; without them, or with reduced
	 * motion, it simply swaps. Answering within a step never animates.
	 */
	function render( moveFocus ) {
		const s = read();
		const step = stepOf( s );
		const views = { area: viewArea, topic: viewTopic, path: viewPath, questions: viewQuestions, results: viewResults, info: viewInfo };
		const swap = () => {
			root.dataset.step = step;
			body.innerHTML = `<div class="cab-step">${ backLink( s ) }${ views[ step ]( s ) }</div>`;
			progress.innerHTML = viewProgress( s, step );
			wirePlace();
		};
		const reduce = matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		const changed = lastStep && step !== lastStep;
		document.documentElement.style.setProperty( '--cab-dir', STEP_ORDER.indexOf( step ) < STEP_ORDER.indexOf( lastStep ) ? '-1' : '1' );
		lastStep = step;
		let done;
		if ( changed && ! reduce && document.startViewTransition ) {
			const vt = document.startViewTransition( swap );
			// A skipped transition (hidden tab, a second click mid-way) rejects these; the new step is still drawn.
			vt.ready.catch( () => {} );
			vt.finished.catch( () => {} );
			done = vt.updateCallbackDone.catch( () => {} );
		} else {
			swap();
			done = Promise.resolve();
		}
		if ( ! moveFocus ) return;
		done.then( () => {
			const h = body.querySelector( 'h2' );
			if ( ! h ) return;
			h.setAttribute( 'tabindex', '-1' );
			h.focus( { preventScroll: true } );
			// Only scroll when the top of the card is out of view, e.g. after a long list.
			if ( root.getBoundingClientRect().top < 0 ) root.scrollIntoView( { block: 'start', behavior: reduce ? 'auto' : 'smooth' } );
		} );
	}

	function viewProgress( s, step ) {
		const order = [ 'area', 'topic', 'path', 'questions', 'results' ];
		const names = { area: 'Your problem', topic: 'Narrow it down', path: 'What would help', questions: 'About you', results: 'Where to go' };
		const at = step === 'info' ? 4 : order.indexOf( step );
		// A finished step is a button back to it.
		// Reading about it skips the questions, so "About you" is not shown as done.
		const skipped = ( k ) => step === 'info' && ( k === 'questions' || ( k === 'path' && NO_SERVICE.has( s.topic ) ) );
		return `<ol class="cab-progress">${ order.map( ( k, i ) => i < at && ! skipped( k )
			? `<li class="is-done"><button type="button" data-act="jump" data-step="${ k }" aria-label="Go back to step ${ i + 1 }, ${ names[ k ] }"><span>${ i + 1 }</span>${ names[ k ] }</button></li>`
			: `<li${ i === at ? ' aria-current="step"' : '' }><span>${ i + 1 }</span>${ names[ k ] }</li>` ).join( '' ) }</ol>`;
	}

	/**
	 * The step before this one, worked out from the answers rather than the
	 * browser's history: someone who opened a shared link still goes back a
	 * step, not off the site.
	 */
	function previous( s, step = stepOf( s ) ) {
		const toPath = { to: { area: s.area, topic: s.topic }, label: 'Back to what would help' };
		const toArea = { to: {}, label: 'Choose a different problem' };
		switch ( step ) {
			case 'topic': return toArea;
			case 'path': return areaBySlug[ s.area ]?.topics.length ? { to: { area: s.area }, label: 'Choose a different topic' } : toArea;
			case 'results': return s.asked ? { to: { ...s, asked: false }, label: 'Change my answers' } : toPath;
			case 'info': return NO_SERVICE.has( s.topic ) ? { to: { area: s.area }, label: 'Choose a different topic' } : toPath;
			case 'questions': return toPath;
			default: return null;
		}
	}

	const backButton = ( s ) => {
		const p = previous( s );
		return p ? `<button type="button" class="cab-btn cab-btn--quiet" data-act="back">${ icon( 'back' ) }${ esc( p.label ) }</button>` : '';
	};
	/** The same, small, above the step's heading, so going back never needs a scroll. */
	const backLink = ( s ) => {
		const p = previous( s );
		return p ? `<button type="button" class="cab-back" data-act="back" data-print-hide>${ icon( 'back' ) }${ esc( p.label ) }</button>` : '';
	};

	function viewArea() {
		return `<h2>What do you need help with?</h2>
			<p class="cab-lead">Choose the closest match. You can change it later.</p>
			<div class="cab-choices cab-choices--areas">${ data.areas.map( ( a ) => `
				<button type="button" class="cab-choice" data-act="area" data-value="${ esc( a.slug ) }">
					<span class="cab-choice__title">${ esc( a.label ) }</span>
					${ a.hint ? `<span class="cab-choice__hint">${ esc( a.hint ) }</span>` : '' }
				</button>` ).join( '' ) }</div>`;
	}

	function viewTopic( s ) {
		const area = areaBySlug[ s.area ];
		return `<h2>${ esc( area.label ) }: what best describes it?</h2>
			<div class="cab-choices">${ area.topics.map( ( t ) => `
				<button type="button" class="cab-choice cab-choice--row" data-act="topic" data-value="${ esc( t.slug ) }"><span class="cab-choice__title">${ esc( t.label ) }</span>${ icon( 'next' ) }</button>` ).join( '' ) }
				<button type="button" class="cab-choice cab-choice--row" data-act="topic" data-value="any"><span class="cab-choice__title">Something else, or not sure</span>${ icon( 'next' ) }</button>
			</div>
			<div class="cab-nav">${ backButton( s ) }</div>`;
	}

	function viewPath( s ) {
		return `<h2>What would help most?</h2>
			<div class="cab-choices cab-choices--two">
				<button type="button" class="cab-choice cab-choice--big" data-act="path" data-value="refer">
					${ icon( 'phone' ) }<span class="cab-choice__title">Find someone to help me</span>
					<span class="cab-choice__hint">The service that fits your situation, with how to contact them.</span>
				</button>
				<button type="button" class="cab-choice cab-choice--big" data-act="path" data-value="info">
					${ icon( 'doc' ) }<span class="cab-choice__title">Read about it myself</span>
					<span class="cab-choice__hint">Fact sheets and trusted guides you can read now.</span>
				</button>
			</div>
			<div class="cab-nav">${ backButton( s ) }</div>`;
	}

	const nearTo = makeNear( data.sa2, data.orgs );

	/**
	 * Where do you live, as a suburb, town or postcode rather than a list of
	 * regions most people would have to guess at. The place picks the region
	 * (for who serves you) and puts the nearest services first.
	 */
	const PLACES = Object.keys( data.postcodes || {} ).map( ( key ) => ( { key, label: placeName( key ), find: key.toLowerCase() } ) );
	const regionShort = ( r ) => ( data.regions[ r ] || '' ).replace( / \(.*\)$/, '' );

	function placeQuestion( s, q ) {
		const skip = s.answers.region === 'skip';
		return `<fieldset class="cab-q cab-where"><legend id="cab-place-q">${ esc( q.label ) }</legend>
			<div class="cab-where__row">
				<div class="cab-where__box">
					${ icon( 'search' ) }
					<input id="cab-place-in" class="cab-where__input" type="text" inputmode="search" autocomplete="off" spellcheck="false" placeholder="Suburb, town or postcode" aria-label="Suburb, town or postcode" role="combobox" aria-expanded="false" aria-controls="cab-place-list" aria-autocomplete="list" aria-describedby="cab-place-msg" value="${ esc( s.place ? placeName( s.place ) : '' ) }">
					<ul id="cab-place-list" class="cab-where__list" role="listbox" aria-label="Matching places" hidden></ul>
				</div>
				<label class="cab-radio"><input type="radio" name="region" value="skip"${ skip ? ' checked' : '' }><span>${ esc( q.options.skip ) }</span></label>
			</div>
			<input type="hidden" name="place" value="${ esc( s.place ) }">
			<p id="cab-place-msg" class="cab-where__msg" aria-live="polite"></p>
		</fieldset>`;
	}

	/** Places whose name or postcode starts with what was typed, then ones with a word that does. */
	function placesFor( text ) {
		const t = text.toLowerCase().trim().replace( /^postcode\s*/, '' );
		if ( t.length < 2 ) return [];
		const starts = PLACES.filter( ( p ) => p.find.startsWith( t ) );
		const words = PLACES.filter( ( p ) => ! p.find.startsWith( t ) && p.find.includes( ' ' + t ) );
		return [ ...starts.sort( ( a, b ) => a.find.length - b.find.length || a.find.localeCompare( b.find ) ), ...words ].slice( 0, 8 );
	}
	const exactPlace = ( text ) => {
		const t = text.toLowerCase().trim().replace( /^postcode\s*/, '' );
		return data.postcodes?.[ t ] ? t : '';
	};

	function wirePlace() {
		const input = body.querySelector( '#cab-place-in' );
		if ( ! input ) return;
		const list = body.querySelector( '#cab-place-list' );
		const hidden = body.querySelector( 'input[name=place]' );
		const skip = body.querySelector( 'input[name=region][value=skip]' );
		const msg = body.querySelector( '#cab-place-msg' );
		let shown = [];
		let active = -1;
		const close = () => {
			list.hidden = true;
			input.setAttribute( 'aria-expanded', 'false' );
			input.removeAttribute( 'aria-activedescendant' );
			active = -1;
		};
		const draw = () => {
			list.innerHTML = shown.map( ( p, i ) => `<li id="cab-place-${ i }" role="option" aria-selected="${ i === active }" data-place="${ esc( p.key ) }"><span>${ esc( p.label ) }</span><span class="cab-where__region">${ esc( regionShort( data.postcodes[ p.key ] ) ) }</span></li>` ).join( '' );
			list.hidden = ! shown.length;
			input.setAttribute( 'aria-expanded', String( !! shown.length ) );
			if ( active >= 0 ) input.setAttribute( 'aria-activedescendant', `cab-place-${ active }` );
			else input.removeAttribute( 'aria-activedescendant' );
		};
		const pick = ( key ) => {
			hidden.value = key;
			input.value = placeName( key );
			skip.checked = false;
			msg.textContent = '';
			close();
		};
		input.addEventListener( 'input', () => {
			hidden.value = '';
			msg.textContent = '';
			if ( input.value.trim() ) skip.checked = false;
			shown = placesFor( input.value );
			active = -1;
			draw();
		} );
		input.addEventListener( 'keydown', ( e ) => {
			if ( list.hidden ) return;
			if ( e.key === 'ArrowDown' || e.key === 'ArrowUp' ) {
				e.preventDefault();
				active = ( active + ( e.key === 'ArrowDown' ? 1 : -1 ) + shown.length ) % shown.length;
				draw();
			} else if ( e.key === 'Enter' && active >= 0 ) {
				e.preventDefault();
				pick( shown[ active ].key );
			} else if ( e.key === 'Escape' ) {
				close();
			}
		} );
		// Coming back to the box means they want to answer after all.
		input.addEventListener( 'focus', () => ( skip.checked = false ) );
		input.addEventListener( 'blur', () => setTimeout( close, 150 ) );
		// mousedown, so the pick lands before the input's blur closes the list.
		list.addEventListener( 'mousedown', ( e ) => {
			const li = e.target.closest( '[data-place]' );
			if ( li ) {
				e.preventDefault();
				pick( li.dataset.place );
			}
		} );
		skip.addEventListener( 'change', () => {
			if ( skip.checked ) {
				input.value = '';
				hidden.value = '';
				msg.textContent = '';
				close();
			}
		} );
	}

	function viewQuestions( s ) {
		const need = questionsFor( candidates( s ) );
		const qs = QUESTION_KEYS.filter( ( k ) => need.has( k ) );
		return `<h2>A few questions about you</h2>
			<p class="cab-lead">Some services only help certain people. Your answers just pick the right ones and are not saved or sent anywhere. Every question has a way not to answer.</p>
			<form class="cab-questions" data-act="questions">
				${ qs.map( ( k ) => {
					const q = data.questions[ k ];
					if ( k === 'region' && data.postcodes ) return placeQuestion( s, q );
					return `<fieldset class="cab-q"><legend>${ esc( q.label ) }</legend><div class="cab-q__opts">${ Object.entries( q.options ).map( ( [ v, label ] ) => `
						<label class="cab-radio"><input type="radio" name="${ esc( k ) }" value="${ esc( v ) }"${ s.answers[ k ] === v ? ' checked' : '' }><span>${ esc( label ) }</span></label>` ).join( '' ) }</div></fieldset>`;
				} ).join( '' ) }
				<div class="cab-nav">${ backButton( s ) }<button type="submit" class="cab-btn cab-btn--primary">Show where to go ${ icon( 'next' ) }</button></div>
			</form>`;
	}

	// Short names for the answers recap, in the person's own voice (the staff labels say "they").
	const ANSWER_NAMES = { region: 'Where you live', disability: 'Living with disability', low_income: 'Low income or Centrelink' };

	/**
	 * What the person has told us so far, one tile per answer. Each tile goes
	 * back to the step that asked it, keeping every other answer.
	 */
	function summaryLine( s ) {
		const area = areaBySlug[ s.area ];
		const items = [ { name: 'Your problem', value: area?.label, step: 'area' } ];
		if ( area?.topics.length ) items.push( { name: 'Narrowed to', value: s.topic === 'any' ? 'Something else, or not sure' : topicLabel[ s.topic ], step: 'topic' } );
		if ( ! NO_SERVICE.has( s.topic ) ) items.push( { name: 'What would help', value: s.path === 'info' ? 'Read about it myself' : 'Find someone to help me', step: 'path' } );
		if ( s.path === 'refer' ) {
			const asked = questionsFor( candidates( s ) );
			QUESTION_KEYS.filter( ( k ) => asked.has( k ) ).forEach( ( k ) => {
				const v = s.answers[ k ];
				const q = data.questions[ k ];
				const value = k === 'region' && s.place ? placeName( s.place ) : q.options[ v ];
				if ( v && q.options[ v ] ) items.push( { name: ANSWER_NAMES[ k ] || q.short || q.label, value, step: 'questions', labelled: true } );
			} );
		}
		const chips = items.filter( ( i ) => i.value ).map( ( i ) => `
			<li><button type="button" class="cab-answer" data-act="jump" data-step="${ i.step }" title="${ esc( i.name ) }: change" aria-label="Change ${ esc( i.name.toLowerCase() ) }: ${ esc( i.value ) }">${ i.labelled ? `<span class="cab-answer__name">${ esc( i.name ) }</span> ` : '' }${ esc( i.value ) }</button></li>` ).join( '' );
		return `<ul class="cab-answers" aria-label="Your answers">${ chips }
			<li data-print-hide><button type="button" class="cab-link cab-answers__restart" data-act="restart">Start again</button></li></ul>`;
	}

	function actions() {
		return `<div class="cab-actions" data-print-hide>
			<button type="button" class="cab-btn cab-btn--primary" data-act="print">${ icon( 'print' ) }Print or save as PDF</button>
			<button type="button" class="cab-btn cab-btn--secondary" data-act="email-open">${ icon( 'mail' ) }Email this to me</button>
		</div>
		<form class="cab-email" data-act="email" hidden>
			<label for="cab-email-to">Your email address</label>
			<div class="cab-email__row"><input id="cab-email-to" type="email" name="email" required autocomplete="email"><button type="submit" class="cab-btn cab-btn--primary">Send</button></div>
			<p class="cab-hint">We send this page to you once and do not keep your address.</p>
			<p class="cab-email__msg" role="status"></p>
		</form>`;
	}

	function whyLine( org, s ) {
		if ( s.topic && s.topic !== 'any' && org.areas.includes( s.topic ) ) return 'Helps with ' + ( topicLabel[ s.topic ] || '' ).toLowerCase();
		return 'Helps with ' + ( areaBySlug[ s.area ]?.label || '' ).toLowerCase();
	}

	// Anonymous counts: the problem, the region (never the suburb) and where the person was sent.
	function track( s, outcome ) {
		record( data.events, { source: 'finder', area: s.area, topic: s.topic === 'any' ? '' : s.topic, region: s.answers.region || '', ...outcome } );
	}

	function viewResults( s ) {
		const topic = s.topic === 'any' ? '' : s.topic;
		const r = rank( data.orgs, { area: s.area, topic, answers: s.answers, regionLabels: data.regions, near: nearTo( s.place ) } );
		const asked = questionsFor( candidates( s ) ).size > 0;
		track( s, r.best ? { result: 'org', orgs: [ r.best.org.id ] } : { result: 'none' } );
		let html = `<h2>Where to go</h2>${ summaryLine( s ) }`;

		if ( ! r.best ) {
			html += `<div class="cab-empty"><p>We could not find a service in our list that fits your answers.</p>
				<p>Call the Citizens Advice Bureau on <a href="tel:${ esc( data.cabwa.tel ) }">${ esc( data.cabwa.phone ) }</a> (${ esc( data.cabwa.hours ) }). A volunteer will help you find the right place.</p></div>`;
		} else {
			html += `<section class="cab-best" aria-labelledby="cab-best-h"><h3 id="cab-best-h" class="cab-section-title">Best place to start</h3>
				${ orgCard( r.best.org, { variant: 'best', elig: r.best.elig, why: whyLine( r.best.org, s ) } ) }</section>`;
			if ( r.others.length ) {
				html += `<section class="cab-others" aria-labelledby="cab-others-h">
					<h3 id="cab-others-h" class="cab-section-title">Other places that may help <span class="cab-count">${ r.others.length }</span></h3>
					<div class="cab-cards">${ r.others.slice( 0, 3 ).map( ( x ) => orgCard( x.org, { variant: 'card', elig: x.elig, why: whyLine( x.org, s ) } ) ).join( '' ) }</div>
					${ r.others.length > 3 ? `<button type="button" class="cab-disclosure" aria-expanded="false" data-act="toggle" aria-controls="cab-more-list" data-print-hide><span class="cab-pm" aria-hidden="true"></span>Show ${ r.others.length - 3 } more</button>
					<div id="cab-more-list" class="cab-cards" hidden>${ r.others.slice( 3 ).map( ( x ) => orgCard( x.org, { variant: 'card', elig: x.elig, why: whyLine( x.org, s ) } ) ).join( '' ) }</div>` : '' }</section>`;
			}
		}
		if ( r.notForYou.length ) {
			html += `<section class="cab-not" data-print-hide>
				<button type="button" class="cab-disclosure" aria-expanded="false" data-act="toggle" aria-controls="cab-not-list"><span class="cab-pm" aria-hidden="true"></span>Services that do not fit your answers (${ r.notForYou.length })</button>
				<div id="cab-not-list" class="cab-cards" hidden>${ r.notForYou.map( ( x ) => orgCard( x.org, { variant: 'card', elig: x.elig } ) ).join( '' ) }</div></section>`;
		}
		const res = resourcesFor( s );
		if ( res.length ) {
			html += `<section class="cab-info-also"><h3 class="cab-section-title">Read more about it</h3><ul class="cab-resources">${ res.slice( 0, 4 ).map( resourceItem ).join( '' ) }</ul></section>`;
		}
		html += actions();
		html += `<div class="cab-nav" data-print-hide>${ backButton( s ) }</div>`;
		return html;
	}

	function resourcesFor( s ) {
		const topic = s.topic === 'any' ? '' : s.topic;
		return data.resources
			.map( ( r ) => ( { r, rel: topic && r.areas.includes( topic ) ? 2 : r.areas.includes( s.area ) && ! NO_SERVICE.has( topic ) ? 1 : 0 } ) )
			.filter( ( x ) => x.rel > 0 )
			.sort( ( a, b ) => b.rel - a.rel || a.r.title.localeCompare( b.r.title ) )
			.map( ( x ) => x.r );
	}

	function viewInfo( s ) {
		const res = resourcesFor( s );
		track( s, { result: 'info' } );
		let html = `<h2>Read about it</h2>${ summaryLine( s ) }`;
		html += res.length
			? `<ul class="cab-resources">${ res.map( resourceItem ).join( '' ) }</ul>`
			: `<div class="cab-empty"><p>We do not have a fact sheet on this yet.</p></div>`;
		html += NO_SERVICE.has( s.topic )
			? `<p class="cab-switch">Community legal centres in WA help tenants, not landlords.</p>`
			: `<div class="cab-switch" data-print-hide><p>Would you rather talk to someone?</p><button type="button" class="cab-btn cab-btn--secondary" data-act="path" data-value="refer">Find someone to help me</button></div>`;
		html += actions();
		html += `<div class="cab-nav" data-print-hide>${ backButton( s ) }</div>`;
		return html;
	}

	// Which results are on screen, for the email.
	function shown() {
		return {
			orgs: [ ...body.querySelectorAll( '.cab-best [data-org], .cab-others > .cab-cards:not([hidden]) [data-org]' ) ].map( ( el ) => +el.dataset.org ),
			resources: [ ...body.querySelectorAll( '.cab-resource a' ) ].map( ( a ) => a.getAttribute( 'href' ) ),
		};
	}

	root.addEventListener( 'click', ( e ) => {
		const el = e.target.closest( '[data-act]' );
		if ( ! el || el.tagName === 'FORM' ) return;
		const s = read();
		switch ( el.dataset.act ) {
			case 'area': return write( { area: el.dataset.value } );
			case 'topic': return write( { ...s, topic: el.dataset.value } );
			case 'path': return write( { ...s, path: el.dataset.value } );
			case 'back': {
				const p = previous( s );
				return p ? write( p.to ) : null;
			}
			case 'jump': {
				// Answers about the person still hold after changing the problem, so they are kept and filled in again.
				const keep = { answers: s.answers, place: s.place };
				const to = { area: keep, topic: { ...keep, area: s.area }, path: { ...keep, area: s.area, topic: s.topic }, questions: { ...s, path: 'refer', asked: false } }[ el.dataset.step ];
				return to ? write( to ) : null;
			}
			case 'restart': return write( {} );
			case 'print': return window.print();
			case 'email-open': {
				const f = body.querySelector( '.cab-email' );
				f.hidden = false;
				f.querySelector( 'input' ).focus();
				return;
			}
			case 'toggle': {
				const open = el.getAttribute( 'aria-expanded' ) !== 'true';
				el.setAttribute( 'aria-expanded', String( open ) );
				document.getElementById( el.getAttribute( 'aria-controls' ) ).hidden = ! open;
			}
		}
	} );

	root.addEventListener( 'submit', async ( e ) => {
		const form = e.target;
		e.preventDefault();
		const s = read();
		if ( form.dataset.act === 'questions' ) {
			const fd = new FormData( form );
			const answers = {};
			QUESTION_KEYS.forEach( ( k ) => fd.get( k ) && ( answers[ k ] = fd.get( k ) ) );
			let place = '';
			const typed = form.querySelector( '#cab-place-in' );
			if ( typed ) {
				place = fd.get( 'place' ) || exactPlace( typed.value );
				if ( typed.value.trim() && ! place ) {
					form.querySelector( '#cab-place-msg' ).textContent = 'We could not find that place in WA. Check the spelling and pick it from the list, or choose Prefer not to say.';
					typed.focus();
					return;
				}
				if ( place ) answers.region = data.postcodes[ place ];
			}
			return write( { ...s, asked: true, answers, place } );
		}
		if ( form.dataset.act === 'email' ) {
			const msg = form.querySelector( '.cab-email__msg' );
			const btn = form.querySelector( 'button' );
			btn.disabled = true;
			msg.textContent = 'Sending...';
			try {
				const res = await fetch( data.emailEndpoint, {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify( { email: form.email.value, ...shown(), link: location.href } ),
				} );
				const out = await res.json();
				msg.textContent = res.ok ? 'Sent. Check your inbox (and junk folder) in a few minutes.' : out.message || 'That did not send. Please try again.';
				if ( res.ok ) form.reset();
			} catch {
				msg.textContent = 'That did not send. Please check your connection and try again.';
			}
			btn.disabled = false;
		}
	} );

	window.addEventListener( 'popstate', () => render( true ) );
	render( false );
	root.classList.add( 'is-ready' );
}
