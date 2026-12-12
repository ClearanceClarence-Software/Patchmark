import apiFetch from '@wordpress/api-fetch';
import { Fragment, useEffect, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';

import { num } from '../lib/format';
import { useTheme } from '../lib/theme';
import type { Config, LogDetail, LogEntry, LogPage, Severity } from '../types';
import TopBar from './TopBar';
import { Dashicon, SEVERITY_ICONS, StatusBadge } from './ui';

const PER_PAGE = 20;

const SOURCES: Record< LogEntry[ 'source' ], string > = {
	auto: __( 'Automatic', 'patchmark' ),
	manual: __( 'By hand', 'patchmark' ),
	cli: __( 'WP-CLI', 'patchmark' ),
	upload: __( 'Uploaded zip', 'patchmark' ),
};

const SEVERITY_WORDS: Record< Severity, string > = {
	danger: __( 'Serious', 'patchmark' ),
	warn: __( 'Check', 'patchmark' ),
	info: __( 'Note', 'patchmark' ),
};

function errorText( err: unknown ) {
	return err && typeof err === 'object' && 'message' in err
		? String( ( err as { message: string } ).message )
		: __( 'That didn’t work. Reload the page and try again.', 'patchmark' );
}

// The browser's own date format, in the reader's time zone.
function when( iso: string ) {
	const date = new Date( iso );
	return Number.isNaN( date.getTime() )
		? iso
		: date.toLocaleString( undefined, {
				dateStyle: 'medium',
				timeStyle: 'short',
			} );
}

// Tools › Patchmark › Update log: every update, compared as it was installed.
export default function History( {
	config,
	first,
}: {
	config: Config;
	first: LogPage;
} ) {
	const { theme } = useTheme();
	const [ items, setItems ] = useState< LogEntry[] >( first.items );
	const [ counts, setCounts ] = useState( {
		total: first.total,
		serious: first.serious,
		auto: first.auto,
	} );
	const { total, serious, auto: automatic } = counts;
	const [ open, setOpen ] = useState< number | null >( config.entry || null );
	const [ details, setDetails ] = useState<
		Record< number, LogDetail | string >
	>( {} );
	const [ busy, setBusy ] = useState( false );
	const [ armed, setArmed ] = useState( false );
	const [ error, setError ] = useState( '' );

	// A record opens when its row is expanded, or when the email's link names it.
	useEffect( () => {
		if ( open === null || details[ open ] !== undefined ) {
			return;
		}
		const id = open;
		apiFetch< LogEntry & { detail: LogDetail } >( {
			path: `/patchmark/v1/log/${ id }`,
		} )
			.then( ( entry ) => {
				setDetails( ( prev ) => ( { ...prev, [ id ]: entry.detail } ) );
				// Linked from an email, the record may be older than the first page.
				setItems( ( prev ) =>
					prev.some( ( item ) => item.id === id )
						? prev
						: [ entry, ...prev ]
				);
			} )
			.catch( ( err ) =>
				setDetails( ( prev ) => ( {
					...prev,
					[ id ]: errorText( err ),
				} ) )
			);
	}, [ open, details ] );

	const more = async () => {
		setBusy( true );
		try {
			const page = await apiFetch< LogPage >( {
				path: `/patchmark/v1/log?per_page=${ PER_PAGE }&page=${
					Math.floor( items.length / PER_PAGE ) + 1
				}`,
			} );
			setItems( ( prev ) => {
				const seen = new Set( prev.map( ( item ) => item.id ) );
				return [
					...prev,
					...page.items.filter( ( item ) => ! seen.has( item.id ) ),
				];
			} );
			setCounts( page );
		} catch ( err ) {
			setError( errorText( err ) );
		}
		setBusy( false );
	};

	const clear = async () => {
		if ( ! armed ) {
			setArmed( true );
			return;
		}
		setArmed( false );
		try {
			const page = await apiFetch< LogPage >( {
				path: '/patchmark/v1/log',
				method: 'DELETE',
			} );
			setItems( page.items );
			setCounts( page );
			setOpen( null );
		} catch ( err ) {
			setError( errorText( err ) );
		}
	};

	const diffUrl = ( id: number ) => {
		const url = new URL( config.base ?? window.location.href );
		url.searchParams.set( 'review', 'entry' );
		url.searchParams.set( 'entry', String( id ) );
		return url.toString();
	};

	return (
		<div
			className={ `pmk pmk-integrity pmk-history${
				theme === 'dark' ? ' is-dark' : ''
			}` }
		>
			<TopBar
				version={ config.version }
				note={ __(
					'Every update, compared as it was installed',
					'patchmark'
				) }
			/>

			<header className="pmk-head">
				<div className="pmk-headline">
					<div>
						<h2 className="pmk-title">
							{ __( 'Update log', 'patchmark' ) }
						</h2>
						<p className="pmk-sub pmk-lede">
							{ __(
								'Most updates install automatically or with one click, with nobody reading them first. So Patchmark compares every plugin and theme update with the copy it replaces, in the moment it is installed, and keeps what it found here: the findings, the changelog and the list of changed files.',
								'patchmark'
							) }
						</p>
					</div>
				</div>
				<dl className="pmk-stats">
					<div>
						<dt>{ __( 'Updates', 'patchmark' ) }</dt>
						<dd>{ num( total ) }</dd>
					</div>
					<div>
						<dt>{ __( 'With serious findings', 'patchmark' ) }</dt>
						<dd className={ serious ? 'is-danger' : '' }>
							{ num( serious ) }
						</dd>
					</div>
					<div>
						<dt>{ __( 'Automatic', 'patchmark' ) }</dt>
						<dd>{ num( automatic ) }</dd>
					</div>
				</dl>
			</header>

			{ error && (
				<div className="pmk-callout is-warn" role="alert">
					<Dashicon name="warning" />
					<div>{ error }</div>
				</div>
			) }

			<div className="pmk-panel">
				{ items.length === 0 ? (
					<div className="pmk-history-empty">
						<Dashicon name="backup" />
						<p>
							<strong>
								{ __(
									'No updates recorded yet.',
									'patchmark'
								) }
							</strong>
						</p>
						<p>
							{ __(
								'There is nothing to set up. The next time a plugin or theme is updated, automatically or by you, it shows up here.',
								'patchmark'
							) }
						</p>
					</div>
				) : (
					<table className="pmk-table pmk-integrity-table pmk-history-table">
						<thead>
							<tr>
								<th scope="col">
									{ __( 'Updated', 'patchmark' ) }
								</th>
								<th scope="col">
									{ __( 'Plugin or theme', 'patchmark' ) }
								</th>
								<th scope="col">
									{ __( 'How', 'patchmark' ) }
								</th>
								<th scope="col">
									{ __( 'Found', 'patchmark' ) }
								</th>
								<th scope="col">
									<span className="screen-reader-text">
										{ __( 'Actions', 'patchmark' ) }
									</span>
								</th>
							</tr>
						</thead>
						<tbody>
							{ items.map( ( item ) => (
								<Row
									key={ item.id }
									item={ item }
									open={ open === item.id }
									detail={ details[ item.id ] }
									diffUrl={ diffUrl( item.id ) }
									onToggle={ () =>
										setOpen(
											open === item.id ? null : item.id
										)
									}
								/>
							) ) }
						</tbody>
					</table>
				) }
				{ items.length < total && (
					<p className="pmk-history-more">
						<button
							type="button"
							className="button"
							onClick={ more }
							disabled={ busy }
						>
							{ sprintf(
								/* translators: %d: number of updates not shown yet */
								__(
									'Show older updates (%d more)',
									'patchmark'
								),
								total - items.length
							) }
						</button>
					</p>
				) }
			</div>

			<div className="pmk-history-settings">
				<span className="pmk-muted">
					{ __(
						'Emails and the background check are under Settings.',
						'patchmark'
					) }
				</span>
				{ items.length > 0 && (
					<button
						type="button"
						className={ `button${ armed ? ' pmk-danger-btn' : '' }` }
						onClick={ clear }
						onBlur={ () => setArmed( false ) }
					>
						{ armed
							? __( 'Click again to empty the log', 'patchmark' )
							: __( 'Empty the log', 'patchmark' ) }
					</button>
				) }
			</div>

			<p className="pmk-foot">
				{ __(
					'The log is stored in this site’s database: the newest 500 updates, never the contents of files. It is removed when you delete Patchmark.',
					'patchmark'
				) }
			</p>
		</div>
	);
}

function Found( { item }: { item: LogEntry } ) {
	if ( ! item.danger && ! item.warn && ! item.info ) {
		return (
			<span className="pmk-state is-ok">
				<Dashicon name="yes-alt" />
				{ __( 'Nothing unusual', 'patchmark' ) }
			</span>
		);
	}
	return (
		<span className="pmk-history-found">
			{ ( [ 'danger', 'warn', 'info' ] as const ).map(
				( severity ) =>
					item[ severity ] > 0 && (
						<span
							key={ severity }
							className={ `pmk-history-count is-${ severity }` }
						>
							<Dashicon name={ SEVERITY_ICONS[ severity ] } />
							{ num( item[ severity ] ) }{ ' ' }
							{ SEVERITY_WORDS[ severity ].toLowerCase() }
						</span>
					)
			) }
		</span>
	);
}

function Row( {
	item,
	open,
	detail,
	diffUrl,
	onToggle,
}: {
	item: LogEntry;
	open: boolean;
	detail: LogDetail | string | undefined;
	diffUrl: string;
	onToggle: () => void;
} ) {
	return (
		<>
			<tr className={ item.danger ? 'is-changed' : '' }>
				<td className="pmk-history-when">{ when( item.created ) }</td>
				<td>
					<strong>{ item.name }</strong>
					{ item.type === 'theme' && (
						<span className="pmk-tag">
							{ __( 'Theme', 'patchmark' ) }
						</span>
					) }
					<br />
					<span className="pmk-muted pmk-mono">
						{ item.oldVersion || '?' } → { item.newVersion || '?' }
					</span>
				</td>
				<td>
					{ SOURCES[ item.source ] ?? item.source }
					{ item.user && (
						<>
							<br />
							<span className="pmk-muted">{ item.user }</span>
						</>
					) }
				</td>
				<td>
					<Found item={ item } />
					<br />
					<span className="pmk-muted">
						{ sprintf(
							/* translators: %s: number of files */
							_n(
								'%s file changed',
								'%s files changed',
								item.files,
								'patchmark'
							),
							num( item.files )
						) }
					</span>
				</td>
				<td className="pmk-row-actions">
					<button
						type="button"
						className="button"
						aria-expanded={ open }
						onClick={ onToggle }
					>
						{ open
							? __( 'Hide details', 'patchmark' )
							: __( 'Details', 'patchmark' ) }
					</button>
				</td>
			</tr>
			{ open && (
				<tr className="pmk-integrity-detail pmk-history-detail">
					<td colSpan={ 5 }>
						{ detail === undefined && (
							<p className="pmk-muted" aria-live="polite">
								<span className="pmk-spinner" />{ ' ' }
								{ __( 'Loading…', 'patchmark' ) }
							</p>
						) }
						{ typeof detail === 'string' && (
							<p className="pmk-muted">{ detail }</p>
						) }
						{ detail && typeof detail === 'object' && (
							<Detail
								item={ item }
								detail={ detail }
								diffUrl={ diffUrl }
							/>
						) }
					</td>
				</tr>
			) }
		</>
	);
}

function Detail( {
	item,
	detail,
	diffUrl,
}: {
	item: LogEntry;
	detail: LogDetail;
	diffUrl: string;
} ) {
	const canDiff =
		item.type === 'plugin' &&
		!! detail.org &&
		!! item.oldVersion &&
		!! item.newVersion;

	return (
		<div className="pmk-history-body">
			<section>
				<h4>{ __( 'Findings', 'patchmark' ) }</h4>
				{ detail.findings.length === 0 ? (
					<p className="pmk-muted">
						{ __(
							'Nothing unusual in the header, the file names or the new code.',
							'patchmark'
						) }
					</p>
				) : (
					<ul className="pmk-finding-list">
						{ detail.findings.map( ( f, i ) => (
							<li
								key={ `${ f.id }:${ i }` }
								className={ `pmk-finding is-${ f.severity }` }
							>
								<span className="pmk-finding-icon">
									<Dashicon
										name={ SEVERITY_ICONS[ f.severity ] }
										label={ SEVERITY_WORDS[ f.severity ] }
									/>
								</span>
								<div className="pmk-finding-body">
									<p className="pmk-finding-title">
										{ f.title }
									</p>
									{ f.detail && (
										<p className="pmk-finding-detail">
											{ f.detail }
										</p>
									) }
									{ f.advice && (
										<p className="pmk-finding-advice">
											<strong>
												{ __(
													'What to do:',
													'patchmark'
												) }
											</strong>{ ' ' }
											{ f.advice }
										</p>
									) }
									{ f.refs.length > 0 && (
										<ul className="pmk-refs">
											{ f.refs.map( ( r, n ) => (
												<li key={ n }>
													{ r.label && (
														<span className="pmk-ref-label">
															{ r.label }
														</span>
													) }
													{ r.path && (
														<code className="pmk-history-ref">
															{ r.path }
															{ r.lines.length >
																0 &&
																`:${ r.lines.join(
																	', '
																) }` }
														</code>
													) }
												</li>
											) ) }
											{ f.more > 0 && (
												<li className="pmk-muted">
													{ sprintf(
														/* translators: %d: number of more items */
														__(
															'and %d more',
															'patchmark'
														),
														f.more
													) }
												</li>
											) }
										</ul>
									) }
								</div>
							</li>
						) ) }
					</ul>
				) }
			</section>

			{ detail.changelog && (
				<section>
					<h4>{ __( 'Changelog', 'patchmark' ) }</h4>
					{ detail.changelog.notice && (
						<p className="pmk-history-notice">
							{ detail.changelog.notice }
						</p>
					) }
					{ detail.changelog.entries.map( ( entry ) => (
						<Fragment key={ entry.version }>
							<p className="pmk-mono pmk-history-version">
								{ entry.version }
							</p>
							<ul className="pmk-history-lines">
								{ entry.lines.map( ( line, n ) => (
									<li key={ n }>{ line }</li>
								) ) }
							</ul>
						</Fragment>
					) ) }
				</section>
			) }

			<section>
				<h4>
					{ sprintf(
						/* translators: %s: number of files */
						__( 'Changed files (%s)', 'patchmark' ),
						num( item.files )
					) }
				</h4>
				{ detail.files.length === 0 ? (
					<p className="pmk-muted">
						{ __( 'No file was changed.', 'patchmark' ) }
					</p>
				) : (
					<ul className="pmk-history-files">
						{ detail.files.map( ( file ) => (
							<li key={ file.path }>
								<StatusBadge status={ file.status } short />
								<code>{ file.path }</code>
							</li>
						) ) }
					</ul>
				) }
				{ detail.filesMore > 0 && (
					<p className="pmk-muted">
						{ sprintf(
							/* translators: %d: number of files */
							__( '…and %d more.', 'patchmark' ),
							detail.filesMore
						) }
					</p>
				) }
				{ detail.truncated && (
					<p className="pmk-muted">
						{ __(
							'This plugin has more files than Patchmark compares, so the list is not complete.',
							'patchmark'
						) }
					</p>
				) }
			</section>

			<p className="pmk-history-diff">
				{ canDiff ? (
					<>
						<a className="button button-primary" href={ diffUrl }>
							{ __( 'See the full diff', 'patchmark' ) }
						</a>
						<span className="pmk-muted">
							{ __(
								'Downloads both versions from WordPress.org and compares them.',
								'patchmark'
							) }
						</span>
					</>
				) : (
					<span className="pmk-muted">
						{ __(
							'The old files are gone, so a line-by-line diff is only available for plugins from WordPress.org, where both versions can be downloaded again.',
							'patchmark'
						) }
					</span>
				) }
			</p>
		</div>
	);
}
