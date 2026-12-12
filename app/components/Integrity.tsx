import apiFetch from '@wordpress/api-fetch';
import { useRef, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';

import { num } from '../lib/format';
import { useTheme } from '../lib/theme';
import type { Config, IntegrityPlugin, IntegrityResult } from '../types';
import TopBar from './TopBar';
import { Dashicon } from './ui';

type State =
	| { s: 'idle' }
	| { s: 'busy' }
	| { s: 'done'; r: IntegrityResult }
	| { s: 'error'; message: string };

// What the background check found in the update on offer, as a tooltip on its button.
function flagText( flag: IntegrityPlugin[ 'flag' ] ) {
	if ( ! flag ) {
		return undefined;
	}
	if ( flag.state === 'danger' ) {
		return sprintf(
			/* translators: %d: number of findings */
			_n(
				'Patchmark found %d serious thing to read in this update.',
				'Patchmark found %d serious things to read in this update.',
				flag.danger,
				'patchmark'
			),
			flag.danger
		);
	}
	if ( flag.state === 'warn' ) {
		return sprintf(
			/* translators: %d: number of findings */
			_n(
				'Patchmark found %d thing to check in this update.',
				'Patchmark found %d things to check in this update.',
				flag.warn,
				'patchmark'
			),
			flag.warn
		);
	}
	if ( flag.state === 'clean' ) {
		return __(
			'Patchmark checked this update and found nothing unusual.',
			'patchmark'
		);
	}
	return undefined;
}

function errorText( err: unknown ) {
	return err && typeof err === 'object' && 'message' in err
		? String( ( err as { message: string } ).message )
		: __( 'The check failed.', 'patchmark' );
}

// Tools › Patchmark: every installed plugin against WordPress.org's checksums.
export default function Integrity( {
	config,
	plugins,
}: {
	config: Config;
	plugins: IntegrityPlugin[];
} ) {
	const { theme } = useTheme();
	const [ states, setStates ] = useState< Record< string, State > >( {} );
	const [ running, setRunning ] = useState( false );
	const [ open, setOpen ] = useState< string | null >( null );
	const stop = useRef( false );

	const set = ( file: string, st: State ) =>
		setStates( ( prev ) => ( { ...prev, [ file ]: st } ) );

	const check = async ( file: string ) => {
		set( file, { s: 'busy' } );
		try {
			const r = await apiFetch< IntegrityResult >( {
				path: '/patchmark/v1/integrity',
				method: 'POST',
				data: { plugin: file },
			} );
			set( file, { s: 'done', r } );
			if ( r.status === 'changed' ) {
				setOpen( ( cur ) => cur ?? file );
			}
		} catch ( err ) {
			set( file, { s: 'error', message: errorText( err ) } );
		}
	};

	const checkAll = async () => {
		setRunning( true );
		stop.current = false;
		// One at a time, so WordPress.org and this server aren't flooded.
		for ( const p of plugins ) {
			if ( stop.current ) {
				break;
			}
			await check( p.file );
		}
		setRunning( false );
	};

	const results = Object.values( states );
	const done = results.filter( ( x ) => x.s === 'done' || x.s === 'error' );
	const changed = results.filter(
		( x ) => x.s === 'done' && x.r.status === 'changed'
	).length;
	const ok = results.filter(
		( x ) => x.s === 'done' && x.r.status === 'ok'
	).length;
	const unknown = results.filter(
		( x ) => x.s === 'done' && x.r.status === 'unknown'
	).length;

	const reviewUrl = ( file: string, source: 'update' | 'original' ) => {
		const url = new URL( config.base ?? window.location.href );
		url.searchParams.set( 'review', source );
		url.searchParams.set( 'plugin', file );
		return url.toString();
	};

	return (
		<div
			className={ `pmk pmk-integrity${ theme === 'dark' ? ' is-dark' : '' }` }
		>
			<TopBar
				version={ config.version }
				note={ __(
					'Installed plugins, checked against WordPress.org',
					'patchmark'
				) }
			>
				<div className="pmk-actions">
					{ config.demo && (
						<a className="button" href={ config.demo }>
							{ __( 'See a sample review', 'patchmark' ) }
						</a>
					) }
					{ running ? (
						<button
							type="button"
							className="button"
							onClick={ () => ( stop.current = true ) }
						>
							{ __( 'Stop', 'patchmark' ) }
						</button>
					) : (
						<button
							type="button"
							className="button button-primary"
							onClick={ checkAll }
							disabled={ ! plugins.length }
						>
							{ __( 'Check all plugins', 'patchmark' ) }
						</button>
					) }
				</div>
			</TopBar>

			<header className="pmk-head">
				<div className="pmk-headline">
					<div>
						<h2 className="pmk-title">
							{ __( 'Plugin integrity', 'patchmark' ) }
						</h2>
						<p className="pmk-sub pmk-lede">
							{ __(
								'WordPress.org publishes a checksum for every file of every plugin version it hosts. A file that doesn’t match was changed after it was installed: by you, by another plugin, or by an attacker. Plugins from elsewhere can’t be checked this way; review their updates by uploading the zip.',
								'patchmark'
							) }
						</p>
					</div>
				</div>
				{ done.length > 0 && (
					<p
						className={ `pmk-verdict ${
							changed ? 'is-danger' : 'is-ok'
						}` }
						aria-live="polite"
					>
						<Dashicon name={ changed ? 'warning' : 'yes-alt' } />
						{ changed
							? sprintf(
									/* translators: %d: number of plugins */
									_n(
										'%d plugin was changed',
										'%d plugins were changed',
										changed,
										'patchmark'
									),
									changed
								)
							: sprintf(
									/* translators: 1: checked, 2: total */
									__(
										'%1$d of %2$d checked, nothing changed',
										'patchmark'
									),
									done.length,
									plugins.length
								) }
					</p>
				) }
				<dl className="pmk-stats">
					<div>
						<dt>{ __( 'Matches', 'patchmark' ) }</dt>
						<dd className="is-ok">{ num( ok ) }</dd>
					</div>
					<div>
						<dt>{ __( 'Changed', 'patchmark' ) }</dt>
						<dd className={ changed ? 'is-danger' : '' }>
							{ num( changed ) }
						</dd>
					</div>
					<div>
						<dt>{ __( 'Can’t check', 'patchmark' ) }</dt>
						<dd>{ num( unknown ) }</dd>
					</div>
				</dl>
			</header>

			<div className="pmk-panel">
				<table className="pmk-table pmk-integrity-table">
					<thead>
						<tr>
							<th scope="col">{ __( 'Plugin', 'patchmark' ) }</th>
							<th scope="col">{ __( 'Result', 'patchmark' ) }</th>
							<th scope="col">
								<span className="screen-reader-text">
									{ __( 'Actions', 'patchmark' ) }
								</span>
							</th>
						</tr>
					</thead>
					<tbody>
						{ plugins.map( ( p ) => {
							const st = states[ p.file ] ?? { s: 'idle' };
							const r = st.s === 'done' ? st.r : null;
							const isOpen =
								open === p.file && r?.status === 'changed';
							return (
								<Row
									key={ p.file }
									plugin={ p }
									state={ st }
									open={ isOpen }
									onToggle={ () =>
										setOpen( isOpen ? null : p.file )
									}
									onCheck={ () => check( p.file ) }
									busy={ running }
									originalUrl={ reviewUrl(
										p.file,
										'original'
									) }
									updateUrl={ reviewUrl( p.file, 'update' ) }
								/>
							);
						} ) }
					</tbody>
				</table>
			</div>

			<p className="pmk-foot">
				{ __(
					'Checksums are downloaded from downloads.wordpress.org when you run a check. The results are not stored.',
					'patchmark'
				) }
			</p>
		</div>
	);
}

function Row( {
	plugin,
	state,
	open,
	onToggle,
	onCheck,
	busy,
	originalUrl,
	updateUrl,
}: {
	plugin: IntegrityPlugin;
	state: State;
	open: boolean;
	onToggle: () => void;
	onCheck: () => void;
	busy: boolean;
	originalUrl: string;
	updateUrl: string;
} ) {
	const r = state.s === 'done' ? state.r : null;
	let result;
	if ( state.s === 'busy' ) {
		result = (
			<span className="pmk-state">
				<span className="pmk-spinner" />
				{ __( 'Checking…', 'patchmark' ) }
			</span>
		);
	} else if ( state.s === 'error' ) {
		result = (
			<span className="pmk-state is-warn">
				<Dashicon name="warning" />
				{ state.message }
			</span>
		);
	} else if ( r?.status === 'ok' ) {
		result = (
			<span className="pmk-state is-ok">
				<Dashicon name="yes-alt" />
				{ sprintf(
					/* translators: %s: number of files */
					__( 'All %s files match', 'patchmark' ),
					num( r.checked )
				) }
			</span>
		);
	} else if ( r?.status === 'changed' ) {
		const parts = [
			r.modified.length &&
				sprintf(
					/* translators: %d: number of files */
					_n(
						'%d modified',
						'%d modified',
						r.modified.length,
						'patchmark'
					),
					r.modified.length
				),
			r.added.length &&
				sprintf(
					/* translators: %d: number of files */
					_n( '%d added', '%d added', r.added.length, 'patchmark' ),
					r.added.length
				),
			r.missing.length &&
				sprintf(
					/* translators: %d: number of files */
					_n(
						'%d missing',
						'%d missing',
						r.missing.length,
						'patchmark'
					),
					r.missing.length
				),
		].filter( Boolean );
		result = (
			<button
				type="button"
				className="pmk-state is-danger pmk-link-btn"
				aria-expanded={ open }
				onClick={ onToggle }
			>
				<Dashicon name="warning" />
				{ __( 'Changed:', 'patchmark' ) } { parts.join( ', ' ) }
				<Dashicon name={ open ? 'arrow-up-alt2' : 'arrow-down-alt2' } />
			</button>
		);
	} else if ( r?.status === 'unknown' ) {
		result = <span className="pmk-state is-muted">{ r.message }</span>;
	} else {
		result = (
			<span className="pmk-state is-muted">
				{ __( 'Not checked yet', 'patchmark' ) }
			</span>
		);
	}

	return (
		<>
			<tr className={ r?.status === 'changed' ? 'is-changed' : '' }>
				<td>
					<strong>{ plugin.name }</strong>{ ' ' }
					<span className="pmk-muted pmk-mono">
						{ plugin.version }
					</span>
					{ plugin.active && (
						<span className="pmk-tag">
							{ __( 'Active', 'patchmark' ) }
						</span>
					) }
				</td>
				<td>{ result }</td>
				<td className="pmk-row-actions">
					{ r?.status === 'changed' && (
						<a
							className="button button-primary"
							href={ originalUrl }
						>
							{ __( 'See what changed', 'patchmark' ) }
						</a>
					) }
					{ plugin.update && (
						<a
							className={ `button${
								plugin.flag?.state === 'danger'
									? ' pmk-flagged is-danger'
									: ''
							}${
								plugin.flag?.state === 'warn'
									? ' pmk-flagged is-warn'
									: ''
							}` }
							href={ updateUrl }
							title={ flagText( plugin.flag ) }
						>
							{ ( plugin.flag?.state === 'danger' ||
								plugin.flag?.state === 'warn' ) && (
								<Dashicon
									name={
										plugin.flag.state === 'danger'
											? 'warning'
											: 'flag'
									}
								/>
							) }
							{ sprintf(
								/* translators: %s: version */
								__( 'Review update to %s', 'patchmark' ),
								plugin.update
							) }
						</a>
					) }
					<button
						type="button"
						className="button"
						onClick={ onCheck }
						disabled={ busy || state.s === 'busy' }
					>
						{ state.s === 'idle'
							? __( 'Check', 'patchmark' )
							: __( 'Check again', 'patchmark' ) }
					</button>
				</td>
			</tr>
			{ open && r && (
				<tr className="pmk-integrity-detail">
					<td colSpan={ 3 }>
						{ (
							[
								[ 'modified', __( 'Modified', 'patchmark' ) ],
								[
									'added',
									__(
										'Not in WordPress.org’s copy',
										'patchmark'
									),
								],
								[ 'missing', __( 'Missing', 'patchmark' ) ],
							] as const
						 ).map(
							( [ key, label ] ) =>
								r[ key ].length > 0 && (
									<div
										key={ key }
										className="pmk-integrity-group"
									>
										<h4>{ label }</h4>
										<ul>
											{ r[ key ].map( ( path ) => (
												<li key={ path }>
													<code>{ path }</code>
												</li>
											) ) }
										</ul>
									</div>
								)
						) }
						{ r.more > 0 && (
							<p className="pmk-muted">
								{ sprintf(
									/* translators: %d: number of files */
									__( '…and %d more.', 'patchmark' ),
									r.more
								) }
							</p>
						) }
					</td>
				</tr>
			) }
		</>
	);
}
