import { groupOf, isBuilt, summarize } from '../../app/lib/files';

describe( 'isBuilt', () => {
	it.each( [
		'build/index.js',
		'assets/dist/app.css',
		'vendor/composer/installed.json',
		'js/app.min.js',
		'css/style.min.css',
		'js/app.js.map',
		'build/index.asset.php',
		'composer.lock',
		'package-lock.json',
	] )( 'treats %s as built', ( path ) => {
		expect( isBuilt( path ) ).toBe( true );
	} );

	it.each( [
		'src/cart.php',
		'builder/panel.php',
		'assets/app.js',
		'distribution.php',
		'readme.txt',
	] )( 'treats %s as written by hand', ( path ) => {
		expect( isBuilt( path ) ).toBe( false );
	} );
} );

describe( 'summarize', () => {
	it( 'counts files by what kind of change they are', () => {
		const files = [
			{ path: 'plugin.php', kind: 'text' as const },
			{ path: 'src/a.js', kind: 'text' as const },
			{ path: 'style.css', kind: 'text' as const },
			{ path: 'logo.png', kind: 'image' as const },
			{ path: 'readme.txt', kind: 'text' as const },
			{ path: 'build/index.js', kind: 'text' as const },
			{ path: '.htaccess', kind: 'text' as const },
		];
		expect( summarize( files ) ).toEqual( {
			code: 2,
			style: 1,
			image: 1,
			text: 1,
			built: 1,
			other: 1,
		} );
		expect( groupOf( { path: 'vendor/x/y.php', kind: 'text' } ) ).toBe(
			'built'
		);
	} );
} );
