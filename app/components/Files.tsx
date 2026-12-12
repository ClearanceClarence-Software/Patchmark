import { useEffect, useMemo, useRef, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';

import type { Target } from '../App';
import { diffLines, stats, type DiffStats } from '../lib/diff';
import { isBuilt, summarize, type FileGroup } from '../lib/files';
import { num } from '../lib/format';
import type { FileEntry, Report, Status } from '../types';
import DiffView, { type ViewMode } from './DiffView';
import ErrorBoundary from './ErrorBoundary';
import { Dashicon, Empty, STATUS_LABELS, StatusBadge } from './ui';

const ORDER: Status[] = [
	'modified',
	'added',
	'removed',
	'renamed',
	'whitespace',
];

interface Folder {
	name: string;
	path: string;
	folders: Folder[];
	files: FileEntry[];
}

function readPref< T extends string >(
	key: string,
	fallback: T,
	allowed: T[]
): T {
	try {
		const v = window.localStorage.getItem( `pmk-${ key }` ) as T | null;
		return v && allowed.includes( v ) ? v : fallback;
	} catch {
		return fallback;
	}
}

function writePref( key: string, value: string ) {
	try {
		window.localStorage.setItem( `pmk-${ key }`, value );
	} catch {
		// Private windows: the choice just isn't remembered.
	}
}

// The summary in words: "4 with code changes, 1 style, …".
function groupText( group: FileGroup, n: number ) {
	const count = num( n );
	switch ( group ) {
		case 'code':
			return sprintf(
				/* translators: %s: number of files */
				__( '%s with code changes', 'patchmark' ),
				count
			);
		case 'style':
			return sprintf(
				/* translators: %s: number of files */
				_n( '%s style', '%s styles', n, 'patchmark' ),
				count
			);
		case 'image':
			return sprintf(
				/* translators: %s: number of files */
				_n( '%s image', '%s images', n, 'patchmark' ),
				count
			);
		case 'text':
			return sprintf(
				/* translators: %s: number of files */
				__( '%s text or data', 'patchmark' ),
				count
			);
		case 'built':
			return sprintf(
				/* translators: %s: number of files */
				__( '%s built or bundled', 'patchmark' ),
				count
			);
		default:
			return sprintf(
				/* translators: %s: number of files */
				__( '%s other', 'patchmark' ),
				count
			);
	}
}

function readViewed( key: string ): Set< string > {
	try {
		const raw = window.sessionStorage.getItem( key );
		const list = raw ? JSON.parse( raw ) : [];
		return new Set( Array.isArray( list ) ? list.map( String ) : [] );
	} catch {
		return new Set();
	}
}

export default function Files( {
	report,
	target,
	finding,
}: {
	report: Report;
	target: Target | null;
	// "Next finding": where we are among the places the findings point at.
	finding?: { at: number; total: number; next: () => void };
} ) {
	const files = report.files;
	const built = useMemo(
		() => files.filter( ( f ) => isBuilt( f.path ) ).length,
		[ files ]
	);
	const groups = useMemo( () => summarize( files ), [ files ] );
	// Built files are folded away unless they are all there is.
	const [ hideBuilt, setHideBuilt ] = useState(
		built > 0 && built < files.length
	);
	const viewedKey = `pmk-viewed:${ report.plugin.folder }:${ report.plugin.oldVersion }:${ report.plugin.newVersion }`;
	const [ viewed, setViewed ] = useState< Set< string > >( () =>
		readViewed( viewedKey )
	);
	const [ query, setQuery ] = useState( '' );
	const [ inContents, setInContents ] = useState( false );
	const [ statuses, setStatuses ] = useState< Set< Status > >( new Set() );
	const [ mode, setMode ] = useState< ViewMode >(
		readPref< ViewMode >( 'mode', 'split', [ 'split', 'unified' ] )
	);
	const [ ignoreWs, setIgnoreWs ] = useState(
		readPref< 'on' | 'off' >( 'ws', 'off', [ 'on', 'off' ] ) === 'on'
	);
	const [ selected, setSelected ] = useState< string >(
		target?.path ?? firstChanged( files )?.path ?? ''
	);
	const [ collapsed, setCollapsed ] = useState< Set< string > >( new Set() );
	const [ fileStats, setFileStats ] = useState< Map< string, DiffStats > >(
		new Map()
	);
	const treeRef = useRef< HTMLDivElement >( null );

	useEffect( () => {
		if ( target ) {
			setSelected( target.path );
			setQuery( '' );
			setStatuses( new Set() );
			if ( isBuilt( target.path ) ) {
				setHideBuilt( false );
			}
		}
	}, [ target ] );

	// Line counts for the tree, worked out a few files at a time so the page stays responsive.
	useEffect( () => {
		let cancelled = false;
		const queue = files.filter(
			( f ) => f.old !== undefined && f.new !== undefined
		);
		const result = new Map< string, DiffStats >();
		let i = 0;
		const step = () => {
			const until = performance.now() + 12;
			while ( i < queue.length && performance.now() < until ) {
				const f = queue[ i++ ];
				result.set(
					f.path,
					stats( diffLines( f.old ?? '', f.new ?? '', ignoreWs ) )
				);
			}
			if ( cancelled ) {
				return;
			}
			setFileStats( new Map( result ) );
			if ( i < queue.length ) {
				window.setTimeout( step, 0 );
			}
		};
		step();
		return () => {
			cancelled = true;
		};
	}, [ files, ignoreWs ] );

	const q = query.trim().toLowerCase();
	const visible = useMemo(
		() =>
			files.filter( ( f ) => {
				if ( hideBuilt && isBuilt( f.path ) ) {
					return false;
				}
				if ( statuses.size && ! statuses.has( f.status ) ) {
					return false;
				}
				if ( ! q ) {
					return true;
				}
				if (
					f.path.toLowerCase().includes( q ) ||
					f.oldPath?.toLowerCase().includes( q )
				) {
					return true;
				}
				return (
					inContents &&
					( ( f.new ?? '' ).toLowerCase().includes( q ) ||
						( f.old ?? '' ).toLowerCase().includes( q ) )
				);
			} ),
		[ files, statuses, q, inContents, hideBuilt ]
	);

	const tree = useMemo( () => buildTree( visible ), [ visible ] );
	const order = useMemo(
		() => flatten( tree, collapsed ),
		[ tree, collapsed ]
	);
	const current = files.find( ( f ) => f.path === selected ) ?? null;

	const counts = useMemo( () => {
		const c: Partial< Record< Status, number > > = {};
		files.forEach(
			( f ) => ( c[ f.status ] = ( c[ f.status ] ?? 0 ) + 1 )
		);
		return c;
	}, [ files ] );

	// j / k (or the arrow keys in the tree) move between files.
	useEffect( () => {
		const onKey = ( e: KeyboardEvent ) => {
			const el = e.target as HTMLElement;
			if (
				[ 'INPUT', 'TEXTAREA', 'SELECT' ].includes( el.tagName ) ||
				e.metaKey ||
				e.ctrlKey ||
				e.altKey
			) {
				return;
			}
			const inTree = treeRef.current?.contains( el );
			const next = e.key === 'j' || ( inTree && e.key === 'ArrowDown' );
			const prev = e.key === 'k' || ( inTree && e.key === 'ArrowUp' );
			if ( ! next && ! prev ) {
				return;
			}
			const paths = order.map( ( f ) => f.path );
			const i = paths.indexOf( selected );
			const to =
				paths[
					next
						? Math.min( paths.length - 1, i + 1 )
						: Math.max( 0, i - 1 )
				];
			if ( to ) {
				e.preventDefault();
				setSelected( to );
				treeRef.current
					?.querySelector< HTMLButtonElement >(
						`[data-path="${ CSS.escape( to ) }"]`
					)
					?.focus();
			}
		};
		document.addEventListener( 'keydown', onKey );
		return () => document.removeEventListener( 'keydown', onKey );
	}, [ order, selected ] );

	const toggleViewed = ( path: string ) => {
		const next = new Set( viewed );
		const marking = ! next.has( path );
		if ( marking ) {
			next.add( path );
		} else {
			next.delete( path );
		}
		setViewed( next );
		try {
			window.sessionStorage.setItem(
				viewedKey,
				JSON.stringify( [ ...next ] )
			);
		} catch {
			// Private windows: the marks last until the page is left.
		}
		// On to the next file that hasn't been looked at.
		if ( marking ) {
			const paths = order.map( ( f ) => f.path );
			const from = paths.indexOf( path );
			const to = [
				...paths.slice( from + 1 ),
				...paths.slice( 0, Math.max( 0, from ) ),
			].find( ( p ) => ! next.has( p ) );
			if ( to ) {
				setSelected( to );
			}
		}
	};
	const viewedCount = visible.filter( ( f ) => viewed.has( f.path ) ).length;

	const toggleStatus = ( s: Status ) =>
		setStatuses( ( prev ) => {
			const next = new Set( prev );
			if ( next.has( s ) ) {
				next.delete( s );
			} else {
				next.add( s );
			}
			return next;
		} );

	if ( files.length === 0 ) {
		return (
			<Empty
				icon="yes-alt"
				title={ __(
					'The upload is identical to the installed copy.',
					'patchmark'
				) }
			>
				{ sprintf(
					/* translators: %s: number of files */
					__( 'All %s files have the same contents.', 'patchmark' ),
					num( report.counts.unchanged )
				) }
			</Empty>
		);
	}

	return (
		<div className="pmk-files">
			<div className="pmk-files-top">
				<p className="pmk-files-summary">
					<strong>
						{ sprintf(
							/* translators: %s: number of files */
							_n(
								'%s file changed:',
								'%s files changed:',
								files.length,
								'patchmark'
							),
							num( files.length )
						) }
					</strong>{ ' ' }
					{ (
						[
							'code',
							'style',
							'image',
							'text',
							'other',
							'built',
						] as FileGroup[]
					 )
						.filter( ( g ) => groups[ g ] > 0 )
						.map( ( g ) => groupText( g, groups[ g ] ) )
						.join( ', ' ) }
					.
					{ groups.code > 0 && groups.code < files.length && (
						<>
							{ ' ' }
							{ __(
								'The files with code changes are the ones worth reading.',
								'patchmark'
							) }
						</>
					) }
				</p>
				{ built > 0 && built < files.length && (
					<label className="pmk-check" htmlFor="pmk-built">
						<input
							id="pmk-built"
							type="checkbox"
							checked={ hideBuilt }
							onChange={ ( e ) =>
								setHideBuilt( e.target.checked )
							}
						/>
						{ sprintf(
							/* translators: %s: number of files */
							__( 'Hide built files (%s)', 'patchmark' ),
							num( built )
						) }
					</label>
				) }
			</div>
			<div className="pmk-toolbar">
				<label className="pmk-search" htmlFor="pmk-filter">
					<Dashicon name="search" />
					<span className="screen-reader-text">
						{ __( 'Filter files', 'patchmark' ) }
					</span>
					<input
						id="pmk-filter"
						type="search"
						value={ query }
						placeholder={ __( 'Filter files', 'patchmark' ) }
						onChange={ ( e ) => setQuery( e.target.value ) }
					/>
				</label>
				<label className="pmk-check" htmlFor="pmk-contents">
					<input
						id="pmk-contents"
						type="checkbox"
						checked={ inContents }
						onChange={ ( e ) => setInContents( e.target.checked ) }
					/>
					{ __( 'Search contents', 'patchmark' ) }
				</label>
				<div
					className="pmk-chips"
					role="group"
					aria-label={ __( 'Show', 'patchmark' ) }
				>
					{ ORDER.filter( ( s ) => counts[ s ] ).map( ( s ) => (
						<button
							key={ s }
							type="button"
							aria-pressed={ statuses.has( s ) }
							className={ `pmk-chip is-${ s }` }
							onClick={ () => toggleStatus( s ) }
						>
							<StatusBadge status={ s } short />
							{ s === 'whitespace'
								? // Short, so the filters fit on one line.
									__( 'Whitespace', 'patchmark' )
								: STATUS_LABELS[ s ] }
							<span className="pmk-chip-count">
								{ num( counts[ s ] ?? 0 ) }
							</span>
						</button>
					) ) }
				</div>
				<span className="pmk-spacer" />
				<label className="pmk-check" htmlFor="pmk-ws">
					<input
						id="pmk-ws"
						type="checkbox"
						checked={ ignoreWs }
						onChange={ ( e ) => {
							setIgnoreWs( e.target.checked );
							writePref( 'ws', e.target.checked ? 'on' : 'off' );
						} }
					/>
					{ __( 'Ignore whitespace', 'patchmark' ) }
				</label>
				<div
					className="pmk-seg"
					role="group"
					aria-label={ __( 'Layout', 'patchmark' ) }
				>
					{ (
						[
							[ 'split', __( 'Split', 'patchmark' ) ],
							[ 'unified', __( 'Unified', 'patchmark' ) ],
						] as Array< [ ViewMode, string ] >
					 ).map( ( [ m, label ] ) => (
						<button
							key={ m }
							type="button"
							aria-pressed={ mode === m }
							onClick={ () => {
								setMode( m );
								writePref( 'mode', m );
							} }
						>
							{ label }
						</button>
					) ) }
				</div>
			</div>

			<div className="pmk-browser">
				<div
					className="pmk-tree"
					ref={ treeRef }
					aria-label={ __( 'Changed files', 'patchmark' ) }
					role="navigation"
				>
					{ visible.length === 0 ? (
						<p className="pmk-muted pmk-tree-empty">
							{ __( 'No files match.', 'patchmark' ) }
						</p>
					) : (
						<TreeLevel
							folder={ tree }
							depth={ 0 }
							selected={ selected }
							onSelect={ setSelected }
							collapsed={ collapsed }
							onToggle={ ( path ) =>
								setCollapsed( ( prev ) => {
									const next = new Set( prev );
									if ( next.has( path ) ) {
										next.delete( path );
									} else {
										next.add( path );
									}
									return next;
								} )
							}
							stats={ fileStats }
							viewed={ viewed }
						/>
					) }
					<p className="pmk-tree-foot pmk-muted">
						{ sprintf(
							/* translators: 1: files looked at, 2: files in the list */
							__( '%1$s of %2$s viewed', 'patchmark' ),
							num( viewedCount ),
							num( visible.length )
						) }
						<span className="pmk-progress" role="presentation">
							<span
								style={ {
									width: `${
										visible.length
											? Math.round(
													( viewedCount /
														visible.length ) *
														100
												)
											: 0
									}%`,
								} }
							/>
						</span>
					</p>
					<p className="pmk-tree-foot pmk-muted">
						{ sprintf(
							/* translators: %s: number of files */
							_n(
								'%s file',
								'%s files',
								visible.length,
								'patchmark'
							),
							num( visible.length )
						) }{ ' ' }
						· <kbd>j</kbd>/<kbd>k</kbd>
					</p>
				</div>
				<div className="pmk-view">
					{ current && (
						<div className="pmk-viewed">
							{ finding && finding.total > 0 && (
								<button
									type="button"
									className="button pmk-next-finding"
									onClick={ finding.next }
								>
									{ finding.at > 0
										? sprintf(
												/* translators: 1: position, 2: total */
												__(
													'Next finding (%1$s of %2$s)',
													'patchmark'
												),
												num( finding.at ),
												num( finding.total )
											)
										: sprintf(
												/* translators: %s: number of places */
												__(
													'Go to findings (%s)',
													'patchmark'
												),
												num( finding.total )
											) }
								</button>
							) }
							<span className="pmk-spacer" />
							<label className="pmk-check" htmlFor="pmk-viewed">
								<input
									id="pmk-viewed"
									type="checkbox"
									checked={ viewed.has( current.path ) }
									onChange={ () =>
										toggleViewed( current.path )
									}
								/>
								{ __(
									'Viewed. Go to the next file.',
									'patchmark'
								) }
							</label>
						</div>
					) }
					{ current ? (
						<ErrorBoundary
							what={ __(
								'This file could not be shown.',
								'patchmark'
							) }
							resetKey={ `${ current.path }|${ mode }|${ ignoreWs }` }
						>
							<DiffView
								file={ current }
								mode={ mode }
								ignoreWhitespace={ ignoreWs }
								line={
									target?.path === current.path
										? target.line
										: undefined
								}
								jump={ target?.seq ?? 0 }
							/>
						</ErrorBoundary>
					) : (
						<Empty
							icon="media-code"
							title={ __(
								'Pick a file to see its changes.',
								'patchmark'
							) }
						/>
					) }
				</div>
			</div>
		</div>
	);
}

function firstChanged( files: FileEntry[] ) {
	return files.find( ( f ) => f.status === 'modified' ) ?? files[ 0 ];
}

function buildTree( files: FileEntry[] ): Folder {
	const root: Folder = { name: '', path: '', folders: [], files: [] };
	for ( const f of files ) {
		const parts = f.path.split( '/' );
		let node = root;
		for ( let i = 0; i < parts.length - 1; i++ ) {
			const path = parts.slice( 0, i + 1 ).join( '/' );
			let child = node.folders.find( ( x ) => x.path === path );
			if ( ! child ) {
				child = { name: parts[ i ], path, folders: [], files: [] };
				node.folders.push( child );
			}
			node = child;
		}
		node.files.push( f );
	}
	// "src/Admin" instead of "src" holding only "Admin".
	const compact = ( node: Folder ): Folder => {
		node.folders = node.folders.map( compact );
		if (
			node.path &&
			node.folders.length === 1 &&
			node.files.length === 0
		) {
			const only = node.folders[ 0 ];
			return { ...only, name: `${ node.name }/${ only.name }` };
		}
		return node;
	};
	return compact( root );
}

// Files in the order the tree shows them, skipping collapsed folders.
function flatten( node: Folder, collapsed: Set< string > ): FileEntry[] {
	if ( node.path && collapsed.has( node.path ) ) {
		return [];
	}
	return [
		...node.folders.flatMap( ( f ) => flatten( f, collapsed ) ),
		...node.files,
	];
}

function TreeLevel( {
	folder,
	depth,
	selected,
	onSelect,
	collapsed,
	onToggle,
	stats: fileStats,
	viewed,
}: {
	folder: Folder;
	depth: number;
	selected: string;
	onSelect: ( path: string ) => void;
	collapsed: Set< string >;
	onToggle: ( path: string ) => void;
	stats: Map< string, DiffStats >;
	viewed: Set< string >;
} ) {
	return (
		<ul className="pmk-tree-level">
			{ folder.folders.map( ( f ) => {
				const open = ! collapsed.has( f.path );
				return (
					<li key={ f.path }>
						<button
							type="button"
							className="pmk-tree-folder"
							style={ { paddingLeft: 8 + depth * 14 } }
							aria-expanded={ open }
							onClick={ () => onToggle( f.path ) }
						>
							<Dashicon
								name={
									open
										? 'arrow-down-alt2'
										: 'arrow-right-alt2'
								}
							/>
							<span className="pmk-tree-name">{ f.name }</span>
							<span className="pmk-muted">
								{ countFiles( f ) }
							</span>
						</button>
						{ open && (
							<TreeLevel
								folder={ f }
								depth={ depth + 1 }
								selected={ selected }
								onSelect={ onSelect }
								collapsed={ collapsed }
								onToggle={ onToggle }
								stats={ fileStats }
								viewed={ viewed }
							/>
						) }
					</li>
				);
			} ) }
			{ folder.files.map( ( f ) => {
				const s = fileStats.get( f.path );
				return (
					<li key={ f.path }>
						<button
							type="button"
							data-path={ f.path }
							className={ `pmk-tree-file${
								f.path === selected ? ' is-selected' : ''
							}${ viewed.has( f.path ) ? ' is-viewed' : '' }` }
							style={ { paddingLeft: 8 + depth * 14 + 18 } }
							aria-current={
								f.path === selected ? 'true' : undefined
							}
							onClick={ () => onSelect( f.path ) }
							title={
								f.oldPath && f.oldPath !== f.path
									? `${ f.oldPath } → ${ f.path }`
									: f.path
							}
						>
							<StatusBadge status={ f.status } short />
							<span className="pmk-tree-name">
								{ f.path.split( '/' ).pop() }
							</span>
							{ viewed.has( f.path ) && (
								<Dashicon
									name="yes"
									label={ __( 'Viewed', 'patchmark' ) }
								/>
							) }
							{ s && ( s.added > 0 || s.removed > 0 ) && (
								<span className="pmk-tree-stats">
									{ s.added > 0 && (
										<span className="is-added">
											+{ s.added }
										</span>
									) }
									{ s.removed > 0 && (
										<span className="is-removed">
											−{ s.removed }
										</span>
									) }
								</span>
							) }
						</button>
					</li>
				);
			} ) }
		</ul>
	);
}

function countFiles( f: Folder ): number {
	return (
		f.files.length + f.folders.reduce( ( n, x ) => n + countFiles( x ), 0 )
	);
}
