import { buildPatch, hunks } from '../../app/lib/patch';
import { versionDirection } from '../../app/lib/format';
import type { FileEntry } from '../../app/types';

// A small `patch`: applies unified hunks to a text and returns the result.
function apply( oldText: string, lines: string[] ): string {
	const src = oldText === '' ? [] : oldText.split( '\n' );
	const endsWithNewline = oldText.endsWith( '\n' );
	if ( endsWithNewline ) {
		src.pop();
	}
	const out: string[] = [];
	let at = 0;
	let newline = true;
	for ( let i = 0; i < lines.length; i++ ) {
		const line = lines[ i ];
		const head = line.match( /^@@ -(\d+),(\d+) \+\d+,\d+ @@$/ );
		if ( head ) {
			const start =
				Number( head[ 2 ] ) === 0
					? Number( head[ 1 ] )
					: Number( head[ 1 ] ) - 1;
			while ( at < start ) {
				out.push( src[ at++ ] );
			}
			continue;
		}
		if ( line.startsWith( '\\' ) ) {
			continue;
		}
		const noNewline = lines[ i + 1 ]?.startsWith( '\\' ) ?? false;
		if ( line[ 0 ] === '-' ) {
			expect( src[ at ] ).toBe( line.slice( 1 ) );
			at++;
		} else if ( line[ 0 ] === '+' ) {
			out.push( line.slice( 1 ) );
			newline = ! noNewline;
		} else {
			expect( src[ at ] ).toBe( line.slice( 1 ) );
			out.push( src[ at++ ] );
			newline = ! noNewline || endsWithNewline;
		}
	}
	const copiedTail = at < src.length;
	while ( at < src.length ) {
		out.push( src[ at++ ] );
	}
	if ( copiedTail ) {
		newline = endsWithNewline;
	}
	return out.length ? out.join( '\n' ) + ( newline ? '\n' : '' ) : '';
}

const cases: Array< [ string, string, string ] > = [
	[
		'a change in the middle',
		'a\nb\nc\nd\ne\nf\ng\nh\ni\nj\n',
		'a\nb\nc\nd\nE\nf\ng\nh\ni\nj\n',
	],
	[
		'two distant changes',
		Array.from( { length: 60 }, ( _, i ) => `l${ i }` ).join( '\n' ) + '\n',
		Array.from( { length: 60 }, ( _, i ) =>
			i === 4 || i === 50 ? `L${ i }` : `l${ i }`
		).join( '\n' ) + '\n',
	],
	[ 'a new file', '', 'one\ntwo\n' ],
	[ 'a removed file', 'one\ntwo\n', '' ],
	[ 'lines added at the start and the end', 'b\nc\n', 'a\nb\nc\nd\n' ],
	[ 'a final newline that is added', 'a\nb', 'a\nb\n' ],
	[ 'a final newline that is removed', 'a\nb\n', 'a\nB' ],
	[ 'Windows line endings kept', 'a\r\nb\r\nc\r\n', 'a\r\nB\r\nc\r\n' ],
];

describe( 'hunks', () => {
	it.each( cases )( 'applies cleanly: %s', ( _name, before, after ) => {
		expect( apply( before, hunks( before, after ) ) ).toBe( after );
	} );

	it( 'writes git hunk headers', () => {
		expect( hunks( 'a\nb\nc\n', 'a\nB\nc\n' ) ).toEqual( [
			'@@ -1,3 +1,3 @@',
			' a',
			'-b',
			'+B',
			' c',
		] );
		expect( hunks( '', 'x\n' )[ 0 ] ).toBe( '@@ -0,0 +1,1 @@' );
	} );
} );

describe( 'buildPatch', () => {
	const file = ( over: Partial< FileEntry > ): FileEntry => ( {
		path: 'a.php',
		status: 'modified',
		oldPath: 'a.php',
		oldSize: 1,
		newSize: 1,
		kind: 'text',
		...over,
	} );

	it( 'writes git headers for modified, added, removed and renamed files', () => {
		const patch = buildPatch( [
			file( { old: 'a\n', new: 'b\n' } ),
			file( {
				path: 'new.php',
				status: 'added',
				oldPath: null,
				old: '',
				new: 'x\n',
			} ),
			file( {
				path: 'gone.php',
				status: 'removed',
				oldPath: 'gone.php',
				old: 'x\n',
				new: '',
			} ),
			file( { path: 'to.php', status: 'renamed', oldPath: 'from.php' } ),
		] );
		expect( patch ).toContain( 'diff --git a/a.php b/a.php\n' );
		expect( patch ).toContain( '--- /dev/null\n+++ b/new.php\n' );
		expect( patch ).toContain( '--- a/gone.php\n+++ /dev/null\n' );
		expect( patch ).toContain( 'rename from from.php\nrename to to.php\n' );
		expect( patch.endsWith( '\n' ) ).toBe( true );
	} );

	it( 'lists files it cannot include instead of dropping them silently', () => {
		const patch = buildPatch( [
			file( { path: 'logo.png', kind: 'image' } ),
			file( { path: 'big.js', note: 'large' } ),
		] );
		expect( patch ).toContain( 'logo.png' );
		expect( patch ).toContain( 'big.js' );
		expect( patch ).not.toContain( 'diff --git' );
	} );
} );

describe( 'versionDirection', () => {
	it( 'compares version numbers by their parts', () => {
		expect( versionDirection( '1.9.0', '1.10.0' ) ).toBe( 1 );
		expect( versionDirection( '2.0', '1.9.9' ) ).toBe( -1 );
		expect( versionDirection( '1.2', '1.2.0' ) ).toBe( 0 );
		expect( versionDirection( '', '1.0' ) ).toBe( 0 );
	} );
} );
