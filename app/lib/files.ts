import type { FileEntry } from '../types';

// What kind of change a file is, for the summary in words and for hiding built files.
export type FileGroup = 'code' | 'style' | 'image' | 'text' | 'built' | 'other';

const CODE = [ 'php', 'phtml', 'inc', 'js', 'mjs', 'cjs', 'jsx', 'ts', 'tsx' ];
const STYLE = [ 'css', 'scss', 'sass', 'less' ];
const IMAGE = [ 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'avif', 'ico' ];
const TEXT = [ 'txt', 'md', 'markdown', 'pot', 'po', 'mo', 'json', 'html' ];

function ext( path: string ) {
	const name = path.split( '/' ).pop() ?? '';
	const dot = name.lastIndexOf( '.' );
	return dot > 0 ? name.slice( dot + 1 ).toLowerCase() : '';
}

// Files a build step or a package manager wrote: nobody reads these line by line.
export function isBuilt( path: string ) {
	const p = path.toLowerCase();
	return (
		/(^|\/)(build|dist|vendor|node_modules|bower_components)\//.test( p ) ||
		/\.min\.(js|css)$/.test( p ) ||
		/\.(map|lock)$/.test( p ) ||
		/\.asset\.php$/.test( p ) ||
		/(^|\/)(package-lock\.json|composer\.lock|yarn\.lock)$/.test( p )
	);
}

export function groupOf( file: Pick< FileEntry, 'path' | 'kind' > ): FileGroup {
	if ( isBuilt( file.path ) ) {
		return 'built';
	}
	const e = ext( file.path );
	if ( CODE.includes( e ) ) {
		return 'code';
	}
	if ( STYLE.includes( e ) ) {
		return 'style';
	}
	if ( file.kind === 'image' || IMAGE.includes( e ) ) {
		return 'image';
	}
	if ( TEXT.includes( e ) ) {
		return 'text';
	}
	return 'other';
}

export function summarize(
	files: Array< Pick< FileEntry, 'path' | 'kind' > >
): Record< FileGroup, number > {
	const out: Record< FileGroup, number > = {
		code: 0,
		style: 0,
		image: 0,
		text: 0,
		built: 0,
		other: 0,
	};
	files.forEach( ( f ) => out[ groupOf( f ) ]++ );
	return out;
}
