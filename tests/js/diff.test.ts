import {
	diffLines,
	diffWords,
	fold,
	splitLines,
	stats,
} from '../../app/lib/diff';

const text = ( lines: string[] ) => lines.join( '\n' ) + '\n';

describe( 'splitLines', () => {
	it( 'does not count a final newline as a line', () => {
		expect( splitLines( 'a\nb\n' ) ).toEqual( [ 'a', 'b' ] );
		expect( splitLines( 'a\nb' ) ).toEqual( [ 'a', 'b' ] );
		expect( splitLines( '' ) ).toEqual( [] );
	} );

	it( 'normalizes line endings unless asked for the raw lines', () => {
		expect( splitLines( 'a\r\nb\rc\n' ) ).toEqual( [ 'a', 'b', 'c' ] );
		expect( splitLines( 'a\r\nb\n', true ) ).toEqual( [ 'a\r', 'b' ] );
	} );
} );

describe( 'diffLines', () => {
	it( 'finds one changed line and numbers both sides', () => {
		const rows = diffLines(
			text( [ 'a', 'b', 'c' ] ),
			text( [ 'a', 'B', 'c' ] )
		);
		expect(
			rows.map( ( r ) => [ r.type, r.oldNo, r.newNo, r.text ] )
		).toEqual( [
			[ 'equal', 1, 1, 'a' ],
			[ 'del', 2, 0, 'b' ],
			[ 'add', 0, 2, 'B' ],
			[ 'equal', 3, 3, 'c' ],
		] );
		expect( stats( rows ) ).toEqual( { added: 1, removed: 1 } );
	} );

	it( 'handles empty sides', () => {
		expect(
			diffLines( '', text( [ 'a', 'b' ] ) ).map( ( r ) => r.type )
		).toEqual( [ 'add', 'add' ] );
		expect(
			diffLines( text( [ 'a' ] ), '' ).map( ( r ) => r.type )
		).toEqual( [ 'del' ] );
		expect( diffLines( '', '' ) ).toEqual( [] );
	} );

	it( 'can ignore whitespace changes', () => {
		const a = text( [ 'if (x) {', '  y();', '}' ] );
		const b = text( [ 'if (x) {', '\t\ty( );', '}' ] );
		expect( stats( diffLines( a, b ) ).added ).toBe( 1 );
		expect(
			stats( diffLines( a, b.replace( 'y( )', 'y()' ), true ) )
		).toEqual( { added: 0, removed: 0 } );
	} );

	it( 'rebuilds both files from the rows, also past the edit limit', () => {
		const a: string[] = [];
		const b: string[] = [];
		for ( let i = 0; i < 6000; i++ ) {
			a.push( `old ${ i }` );
			b.push( i % 2 ? `new ${ i }` : `old ${ i }` );
		}
		const rows = diffLines( text( a ), text( b ) );
		expect(
			rows.filter( ( r ) => r.type !== 'add' ).map( ( r ) => r.text )
		).toEqual( a );
		expect(
			rows.filter( ( r ) => r.type !== 'del' ).map( ( r ) => r.text )
		).toEqual( b );
	} );
} );

describe( 'diffWords', () => {
	it( 'marks only the words that changed', () => {
		const result = diffWords(
			'return get_option( "a" );',
			'return get_site_option( "a" );'
		);
		expect( result ).not.toBeNull();
		const [ before, after ] = result!;
		expect(
			before.filter( ( p ) => p.changed ).map( ( p ) => p.text )
		).toEqual( [ 'get_option' ] );
		expect(
			after.filter( ( p ) => p.changed ).map( ( p ) => p.text )
		).toEqual( [ 'get_site_option' ] );
		expect( before.map( ( p ) => p.text ).join( '' ) ).toBe(
			'return get_option( "a" );'
		);
	} );

	it( 'gives up on lines with nothing in common', () => {
		expect(
			diffWords( 'alpha beta gamma delta', '1 + 2 * 3 / 4 - 5' )
		).toBeNull();
	} );
} );

describe( 'fold', () => {
	const lines = Array.from( { length: 40 }, ( _, i ) => `line ${ i }` );
	const changed = [ ...lines ];
	changed[ 20 ] = 'changed';
	const rows = diffLines( text( lines ), text( changed ) );

	it( 'folds long unchanged runs and keeps context around a change', () => {
		const blocks = fold( rows, 3, new Set() );
		expect( blocks.map( ( b ) => b.kind ) ).toEqual( [
			'gap',
			'rows',
			'gap',
		] );
		expect( blocks[ 0 ] ).toEqual( { kind: 'gap', from: 0, count: 17 } );
		expect( blocks[ 1 ].kind === 'rows' && blocks[ 1 ].rows.length ).toBe(
			8
		);
	} );

	it( 'opens a gap the reader expanded, or one holding a line to reveal', () => {
		expect( fold( rows, 3, new Set( [ 0 ] ) )[ 0 ].kind ).toBe( 'rows' );
		expect( fold( rows, 3, new Set(), 5 )[ 0 ].kind ).toBe( 'rows' );
	} );
} );
