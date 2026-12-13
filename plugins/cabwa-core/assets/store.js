/**
 * A tiny key-value store on the device (IndexedDB), for things that are slow
 * to make and safe to keep, such as the CLC chart and its PDF. Only public
 * listing details go in here, never client details. Every call fails quietly:
 * without storage the workspace just makes things again.
 */
const DB = 'cabwa';
const STORE = 'kv';

let opening;
function db() {
	opening ||= new Promise( ( resolve, reject ) => {
		const req = indexedDB.open( DB, 1 );
		req.onupgradeneeded = () => req.result.createObjectStore( STORE );
		req.onsuccess = () => resolve( req.result );
		req.onerror = () => reject( req.error );
	} );
	return opening;
}

function run( mode, fn ) {
	return db().then( ( d ) => new Promise( ( resolve, reject ) => {
		const tx = d.transaction( STORE, mode );
		const req = fn( tx.objectStore( STORE ) );
		tx.oncomplete = () => resolve( req?.result );
		tx.onerror = tx.onabort = () => reject( tx.error );
	} ) );
}

export const storeGet = ( key ) => run( 'readonly', ( s ) => s.get( key ) ).catch( () => undefined );
export const storeSet = ( key, value ) => run( 'readwrite', ( s ) => s.put( value, key ) ).catch( () => {} );
