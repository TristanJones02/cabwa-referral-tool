/**
 * Edit-screen rows for the structured contact fields (inc/fields.php types
 * "hours" and "locations"). Each editor keeps its hidden input's JSON up to
 * date; the server cleans it again on save (cabwa_clean_locations()).
 * Typing never redraws, so focus stays put; adding, removing and moving do.
 */
( () => {
	const esc = ( s ) => String( s ?? '' ).replace( /[&<>"]/g, ( c ) => ( { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ c ] ) );
	const blankHours = () => ( { label: '', days: '', times: '' } );
	const blankPhone = () => ( { label: '', number: '' } );
	const blankLoc = ( kind ) => ( { kind, name: '', street: '', town: '', postcode: '', note: '', phones: kind === 'office' ? [ blankPhone() ] : [], hours: [] } );

	const input = ( path, value, label, opts = {} ) => {
		const tag = opts.multi
			? `<textarea data-path="${ path }" rows="2">${ esc( value ) }</textarea>`
			: `<input type="text" data-path="${ path }" value="${ esc( value ) }"${ opts.size ? ` size="${ opts.size }"` : '' }${ opts.placeholder ? ` placeholder="${ esc( opts.placeholder ) }"` : '' }>`;
		return `<label class="cabwa-rows__f${ opts.cls ? ' ' + opts.cls : '' }"><span>${ esc( label ) }</span>${ tag }</label>`;
	};
	const btn = ( act, path, text, cls = '' ) => `<button type="button" class="button ${ cls }" data-act="${ act }" data-path="${ path }">${ esc( text ) }</button>`;

	const hoursRows = ( rows, path ) => `
		<div class="cabwa-rows__grid">
			${ rows.map( ( r, i ) => `<div class="cabwa-rows__line">
				${ input( `${ path }.${ i }.label`, r.label, 'Label', { placeholder: 'Optional, e.g. Appointments' } ) }
				${ input( `${ path }.${ i }.days`, r.days, 'Days', { placeholder: 'Mon-Fri' } ) }
				${ input( `${ path }.${ i }.times`, r.times, 'Times', { placeholder: '9am-4pm' } ) }
				${ btn( 'remove', `${ path }.${ i }`, 'Remove', 'button-link-delete' ) }
			</div>` ).join( '' ) }
			<p>${ btn( 'add-hours', path, rows.length ? 'Add hours' : 'Add opening hours' ) }</p>
		</div>`;

	const phoneRows = ( rows, path ) => `
		<div class="cabwa-rows__grid">
			${ rows.map( ( r, i ) => `<div class="cabwa-rows__line cabwa-rows__line--phone">
				${ input( `${ path }.${ i }.label`, r.label, 'Label', { placeholder: 'Optional, e.g. Freecall' } ) }
				${ input( `${ path }.${ i }.number`, r.number, 'Number', { placeholder: '9221 5711' } ) }
				${ btn( 'remove', `${ path }.${ i }`, 'Remove', 'button-link-delete' ) }
			</div>` ).join( '' ) }
			<p>${ btn( 'add-phone', path, 'Add a phone number' ) }</p>
		</div>`;

	const locationCards = ( rows ) => `
		${ rows.map( ( l, i ) => `<fieldset class="cabwa-loc">
			<legend>${ l.kind === 'office' ? 'Office' : 'Place they visit' }${ l.name ? ': ' + esc( l.name ) : '' }</legend>
			<div class="cabwa-loc__tools">
				<label>Kind <select data-path="${ i }.kind"><option value="office"${ l.kind === 'office' ? ' selected' : '' }>Office</option><option value="outreach"${ l.kind === 'outreach' ? ' selected' : '' }>Place they visit</option></select></label>
				${ i ? btn( 'up', String( i ), 'Move up' ) : '' }
				${ btn( 'remove', String( i ), 'Remove', 'button-link-delete' ) }
			</div>
			<div class="cabwa-loc__cols">
				${ input( `${ i }.name`, l.name, 'Name', { placeholder: 'Usually the town, e.g. Broome' } ) }
				${ input( `${ i }.town`, l.town, 'Town or suburb', { placeholder: 'For finding nearby services' } ) }
				${ input( `${ i }.postcode`, l.postcode, 'Postcode', { size: 6, cls: 'is-short' } ) }
			</div>
			${ input( `${ i }.street`, l.street, 'Street address, without the town line', { multi: true } ) }
			${ input( `${ i }.note`, l.note, 'Note', { placeholder: 'e.g. No walk-ins, appointments only' } ) }
			<h4>Phone numbers</h4>${ phoneRows( l.phones, `${ i }.phones` ) }
			<h4>Hours</h4>${ hoursRows( l.hours, `${ i }.hours` ) }
		</fieldset>` ).join( '' ) }
		<p>${ btn( 'add-office', '', 'Add an office' ) } ${ btn( 'add-visit', '', 'Add a place they visit' ) }</p>`;

	// "2.phones.0" -> [ parent array, index ] in the state.
	const at = ( state, path ) => {
		const keys = path.split( '.' );
		const last = keys.pop();
		const parent = keys.reduce( ( o, k ) => o[ k ], state );
		return [ parent, last ];
	};

	document.querySelectorAll( '[data-cabwa-rows]' ).forEach( ( box ) => {
		const hidden = document.getElementById( box.dataset.for );
		const kind = box.dataset.cabwaRows;
		let state;
		try {
			state = JSON.parse( hidden.value || '[]' );
		} catch {
			state = [];
		}
		if ( ! Array.isArray( state ) ) state = [];
		const save = () => ( hidden.value = JSON.stringify( state ) );
		const draw = () => {
			box.innerHTML = kind === 'hours' ? hoursRows( state, '' ).replaceAll( 'data-path=".', 'data-path="' ) : locationCards( state );
			save();
		};

		box.addEventListener( 'input', ( e ) => {
			const path = e.target.dataset.path;
			if ( ! path ) return;
			const [ obj, key ] = at( state, path );
			obj[ key ] = e.target.value;
			save();
			if ( key === 'kind' || key === 'name' ) {
				const legend = e.target.closest( 'fieldset' )?.querySelector( 'legend' );
				const l = obj;
				if ( legend ) legend.textContent = ( l.kind === 'office' ? 'Office' : 'Place they visit' ) + ( l.name ? ': ' + l.name : '' );
			}
		} );
		box.addEventListener( 'click', ( e ) => {
			const b = e.target.closest( 'button[data-act]' );
			if ( ! b ) return;
			const path = b.dataset.path;
			const list = path ? path.split( '.' ).reduce( ( o, k ) => o[ k ], state ) : state;
			switch ( b.dataset.act ) {
				case 'add-hours': list.push( blankHours() ); break;
				case 'add-phone': list.push( blankPhone() ); break;
				case 'add-office': state.push( blankLoc( 'office' ) ); break;
				case 'add-visit': state.push( blankLoc( 'outreach' ) ); break;
				case 'remove': {
					const [ parent, i ] = at( state, path );
					parent.splice( Number( i ), 1 );
					break;
				}
				case 'up': {
					const i = Number( path );
					[ state[ i - 1 ], state[ i ] ] = [ state[ i ], state[ i - 1 ] ];
					break;
				}
			}
			draw();
		} );
		draw();
	} );
} )();

/**
 * Edit-screen tabs (inc/fields.php cabwa_render_tabs). The open tab survives
 * saving; a tab with unsaved changes shows a dot; a field the browser rejects
 * on submit opens its tab so the message can show.
 */
( () => {
	const tabs = [ ...document.querySelectorAll( '[data-cabwa-tab]' ) ];
	if ( ! tabs.length ) return;
	const key = 'cabwa-tab-' + ( document.getElementById( 'post_ID' )?.value || 'new' );
	const show = ( group ) => {
		for ( const t of tabs ) {
			const on = t.dataset.cabwaTab === group;
			t.classList.toggle( 'nav-tab-active', on );
			t.setAttribute( 'aria-selected', on );
			document.getElementById( 'cabwa-tab-' + t.dataset.cabwaTab ).hidden = ! on;
		}
		sessionStorage.setItem( key, group );
	};
	const saved = sessionStorage.getItem( key );
	show( tabs.some( ( t ) => t.dataset.cabwaTab === saved ) ? saved : tabs[ 0 ].dataset.cabwaTab );
	for ( const t of tabs ) {
		t.addEventListener( 'click', ( e ) => {
			e.preventDefault();
			show( t.dataset.cabwaTab );
		} );
	}
	const panelOf = ( el ) => el.closest( '.cabwa-tab' )?.id.replace( 'cabwa-tab-', '' );
	const mark = ( e ) => {
		const g = panelOf( e.target );
		if ( g ) tabs.find( ( t ) => t.dataset.cabwaTab === g )?.classList.add( 'is-changed' );
	};
	document.addEventListener( 'input', mark );
	document.addEventListener( 'change', mark );
	document.addEventListener( 'invalid', ( e ) => {
		const g = panelOf( e.target );
		if ( g ) show( g );
	}, true );
} )();

/** Different rules for one legal area: Edit, Remove and Add (inc/fields.php cabwa_render_area_rules). */
document.addEventListener( 'click', ( e ) => {
	const b = e.target.closest( '[data-ar]' );
	if ( ! b ) return;
	const row = b.closest( '[data-cabwa-ar]' );
	const fields = row.querySelector( 'fieldset' );
	if ( b.dataset.ar === 'remove' ) {
		row.querySelector( '[data-ar-area]' ).value = '';
		row.querySelector( '.cabwa-ar__sum' ).innerHTML = '<em>Removed when you save.</em>';
		fields.hidden = true;
		row.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		return;
	}
	fields.hidden = false;
	b.closest( 'p' ).hidden = b.dataset.ar === 'add';
	if ( b.dataset.ar === 'edit' ) b.remove();
	fields.querySelector( 'select' ).focus();
} );
