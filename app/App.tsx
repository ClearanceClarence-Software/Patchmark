import apiFetch from '@wordpress/api-fetch';
import { useCallback, useMemo, useRef, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import type { KeyboardEvent } from 'react';

import Actions from './components/Actions';
import ApiChanges, { apiCount } from './components/ApiChanges';
import Changelog from './components/Changelog';
import ErrorBoundary from './components/ErrorBoundary';
import Files from './components/Files';
import Findings from './components/Findings';
import TopBar from './components/TopBar';
import Tour from './components/Tour';
import { Dashicon } from './components/ui';
import { Labels } from './lib/context';
import { useTheme } from './lib/theme';
import { bytes, num, sizeChange, versionDirection } from './lib/format';
import type { CorePage } from './lib/page';
import type { Report } from './types';

type Tab = 'review' | 'files' | 'changelog' | 'api';

export interface Target {
	path: string;
	line?: number;
	// Changes on every jump, so jumping to the same line twice still scrolls.
	seq: number;
}

const RANK = { danger: 0, warn: 1, info: 2 };

export default function App( {
	report: initial,
	page,
	startTour = false,
}: {
	report: Report;
	page: CorePage;
	startTour?: boolean;
} ) {
	const [ touring, setTouring ] = useState( startTour );
	// Findings can be set aside for this plugin, which changes what counts as serious here.
	const [ findings, setFindings ] = useState( initial.findings );
	const report = useMemo(
		() => ( { ...initial, findings } ),
		[ initial, findings ]
	);
	const canIgnore =
		initial.type === 'plugin' &&
		! initial.demo &&
		initial.mode !== 'integrity' &&
		!! initial.plugin.folder &&
		!! window.patchmarkConfig?.rest;

	const setIgnored = useCallback(
		async ( id: string, ignored: boolean ) => {
			await apiFetch( {
				path: '/patchmark/v1/ignore',
				method: 'POST',
				data: { plugin: initial.plugin.folder, id, ignored },
			} );
			setFindings( ( prev ) =>
				prev
					.map( ( f, i ) => {
						if ( f.id !== id ) {
							return { f, i };
						}
						return {
							i,
							f: ignored
								? {
										...f,
										ignored: true,
										was: f.severity,
										severity: 'info' as const,
									}
								: {
										...f,
										ignored: false,
										severity: f.was ?? f.severity,
									},
						};
					} )
					.sort(
						( a, b ) =>
							RANK[ a.f.severity ] - RANK[ b.f.severity ] ||
							a.i - b.i
					)
					.map( ( x ) => x.f )
			);
		},
		[ initial.plugin.folder ]
	);
	const guide = window.patchmarkConfig?.guide ?? '';
	const c = report.counts;
	const changed = c.added + c.removed + c.renamed + c.modified + c.whitespace;
	const danger = report.findings.filter(
		( f ) => f.severity === 'danger'
	).length;
	const warn = report.findings.filter(
		( f ) => f.severity === 'warn'
	).length;
	const api = apiCount( report.api );
	const changelogCount = report.changelog?.entries.length ?? 0;

	const [ tab, setTab ] = useState< Tab >(
		danger + warn > 0 || ! changed ? 'review' : 'files'
	);
	const [ target, setTarget ] = useState< Target | null >( null );
	const seq = useRef( 0 );

	const open = useCallback( ( path: string, line?: number ) => {
		setTarget( { path, line, seq: ++seq.current } );
		setTab( 'files' );
	}, [] );

	// "Next finding": every place a serious finding or one to check points at, in order.
	const stops = useMemo(
		() =>
			findings
				.filter( ( f ) => f.severity !== 'info' )
				.flatMap( ( f ) =>
					f.refs
						.filter( ( r ) => r.path )
						.map( ( r ) => ( {
							path: r.path,
							line: r.lines?.[ 0 ],
						} ) )
				),
		[ findings ]
	);
	const [ stop, setStop ] = useState( 0 );
	const nextStop = useCallback( () => {
		if ( ! stops.length ) {
			return;
		}
		const at = stop % stops.length;
		open( stops[ at ].path, stops[ at ].line );
		setStop( at + 1 );
	}, [ stops, stop, open ] );

	const { plugin } = report;
	const direction = versionDirection( plugin.oldVersion, plugin.newVersion );

	const tabs = useMemo(
		() =>
			[
				{
					id: 'review' as const,
					label: __( 'Review', 'patchmark' ),
					count: report.findings.length,
					tone: danger ? 'danger' : warn ? 'warn' : '',
				},
				{
					id: 'files' as const,
					label: __( 'Files', 'patchmark' ),
					count: changed,
					tone: '',
				},
				{
					id: 'changelog' as const,
					label: __( 'Changelog', 'patchmark' ),
					count: changelogCount,
					tone: '',
				},
				{
					id: 'api' as const,
					label: __( 'API changes', 'patchmark' ),
					count: api.total,
					tone: api.removed ? 'warn' : '',
				},
			].filter(
				// The integrity check compares one version with itself: no changelog to show.
				( t ) => t.id !== 'changelog' || report.changelog !== null
			),
		[
			report.findings.length,
			danger,
			warn,
			changed,
			changelogCount,
			api,
			report.changelog,
		]
	);

	const onTabKey = ( e: KeyboardEvent< HTMLDivElement > ) => {
		const i = tabs.findIndex( ( t ) => t.id === tab );
		let next = -1;
		if ( e.key === 'ArrowRight' ) {
			next = ( i + 1 ) % tabs.length;
		} else if ( e.key === 'ArrowLeft' ) {
			next = ( i - 1 + tabs.length ) % tabs.length;
		} else if ( e.key === 'Home' ) {
			next = 0;
		} else if ( e.key === 'End' ) {
			next = tabs.length - 1;
		}
		if ( next >= 0 ) {
			e.preventDefault();
			setTab( tabs[ next ].id );
			document.getElementById( `pmk-tab-${ tabs[ next ].id }` )?.focus();
		}
	};

	const { theme } = useTheme();
	const isTheme = report.type === 'theme';

	let note;
	if ( report.demo ) {
		note = __(
			'A sample review of a made-up plugin. Nothing is installed or changed.',
			'patchmark'
		);
	} else if ( report.mode === 'update' ) {
		note = __(
			'What the update from WordPress.org changes, before you install it',
			'patchmark'
		);
	} else if ( report.mode === 'versions' ) {
		note = __(
			'What this update changed: both versions, downloaded again from WordPress.org',
			'patchmark'
		);
	} else if ( report.mode === 'integrity' ) {
		note = __(
			'Your installed copy, compared with WordPress.org’s original of the same version',
			'patchmark'
		);
	} else if ( page.zip ) {
		note = (
			<>
				{ __( 'Reviewing', 'patchmark' ) } <code>{ page.zip }</code>
			</>
		);
	} else {
		note = __(
			'What the upload changes, before it replaces the installed copy',
			'patchmark'
		);
	}

	let verdict;
	if ( danger ) {
		verdict = (
			<span className="pmk-verdict is-danger">
				<Dashicon name="warning" />
				{ sprintf(
					/* translators: %d: number of serious findings */
					_n(
						'%d serious finding',
						'%d serious findings',
						danger,
						'patchmark'
					),
					danger
				) }
			</span>
		);
	} else if ( warn ) {
		verdict = (
			<span className="pmk-verdict is-warn">
				<Dashicon name="flag" />
				{ sprintf(
					/* translators: %d: number of findings to check */
					_n(
						'%d thing to check',
						'%d things to check',
						warn,
						'patchmark'
					),
					warn
				) }
			</span>
		);
	} else {
		verdict = (
			<span className="pmk-verdict is-ok">
				<Dashicon name="yes-alt" />
				{ report.mode === 'integrity' && ! changed
					? __( 'Matches WordPress.org’s copy', 'patchmark' )
					: __( 'Nothing unusual found', 'patchmark' ) }
			</span>
		);
	}

	return (
		<Labels.Provider value={ report.labels }>
			<div className={ `pmk${ theme === 'dark' ? ' is-dark' : '' }` }>
				<TopBar
					version={ report.version }
					note={ note }
					report={ report }
					onTour={ () => setTouring( true ) }
				>
					<Actions
						page={ page }
						serious={ danger }
						mode={ report.mode }
						demo={ !! report.demo }
					/>
				</TopBar>

				{ page.blocked.length > 0 && (
					<div className="pmk-blocked" role="alert">
						<Dashicon name="dismiss" />
						<div>
							<strong>
								{ isTheme
									? __(
											'WordPress won’t replace the theme:',
											'patchmark'
										)
									: __(
											'WordPress won’t replace the plugin:',
											'patchmark'
										) }
							</strong>
							<ul>
								{ page.blocked.map( ( reason ) => (
									<li key={ reason }>{ reason }</li>
								) ) }
							</ul>
						</div>
					</div>
				) }
				<header className="pmk-head">
					<div className="pmk-headline">
						<div>
							<h2 className="pmk-title">{ plugin.name }</h2>
							<p className="pmk-sub">
								<span className="pmk-version">
									{ plugin.oldVersion || '?' }
								</span>
								<Dashicon name="arrow-right-alt" />
								<span
									className={ `pmk-version is-${
										direction > 0
											? 'up'
											: direction < 0
												? 'down'
												: 'same'
									}` }
								>
									{ plugin.newVersion || '?' }
								</span>
								<span className="pmk-direction">
									{ direction > 0 &&
										__( 'upgrade', 'patchmark' ) }
									{ direction < 0 &&
										__( 'downgrade', 'patchmark' ) }
									{ direction === 0 &&
										__( 'same version', 'patchmark' ) }
								</span>
							</p>
						</div>
					</div>
					{ verdict }
					<dl className="pmk-stats">
						<div>
							<dt>{ __( 'Files changed', 'patchmark' ) }</dt>
							<dd>
								{ num( changed ) }
								<span className="pmk-muted">
									{ ' ' }
									{ sprintf(
										/* translators: %s: number of unchanged files */
										__( 'of %s', 'patchmark' ),
										num( changed + c.unchanged )
									) }
								</span>
							</dd>
						</div>
						<div>
							<dt>{ __( 'Breakdown', 'patchmark' ) }</dt>
							<dd className="pmk-breakdown">
								<span className="is-added">
									+{ num( c.added ) }
								</span>
								<span className="is-modified">
									~{ num( c.modified + c.whitespace ) }
								</span>
								<span className="is-removed">
									−{ num( c.removed ) }
								</span>
								{ c.renamed > 0 && (
									<span className="is-renamed">
										↷{ num( c.renamed ) }
									</span>
								) }
							</dd>
						</div>
						<div>
							<dt>{ __( 'Size', 'patchmark' ) }</dt>
							<dd>
								{ bytes( report.bytes.new ) }
								<span className="pmk-muted">
									{ ' ' }
									(
									{ sizeChange(
										report.bytes.old,
										report.bytes.new
									) }
									)
								</span>
							</dd>
						</div>
					</dl>
				</header>

				{ /* eslint-disable-next-line jsx-a11y/interactive-supports-focus */ }
				<div
					className="pmk-tabs"
					role="tablist"
					aria-label={ __( 'Review', 'patchmark' ) }
					onKeyDown={ onTabKey }
				>
					{ tabs.map( ( t ) => (
						<button
							key={ t.id }
							id={ `pmk-tab-${ t.id }` }
							type="button"
							role="tab"
							aria-selected={ tab === t.id }
							aria-controls={ `pmk-panel-${ t.id }` }
							tabIndex={ tab === t.id ? 0 : -1 }
							className={ `pmk-tab${ tab === t.id ? ' is-active' : '' }` }
							onClick={ () => setTab( t.id ) }
						>
							{ t.label }
							<span
								className={ `pmk-count${ t.tone ? ` is-${ t.tone }` : '' }` }
							>
								{ num( t.count ) }
							</span>
						</button>
					) ) }
				</div>

				<div
					className="pmk-panel"
					role="tabpanel"
					id={ `pmk-panel-${ tab }` }
					aria-labelledby={ `pmk-tab-${ tab }` }
				>
					{ tab === 'review' && (
						<Findings
							report={ report }
							onOpen={ open }
							onIgnore={ canIgnore ? setIgnored : undefined }
						/>
					) }
					{ tab === 'review' && page.notice && (
						<p className="pmk-backup">
							<Dashicon name="backup" />
							{ page.notice.link ? (
								<span>
									{
										page.notice.text.split(
											page.notice.link.label
										)[ 0 ]
									}
									<a href={ page.notice.link.href }>
										{ page.notice.link.label }
									</a>
									{ page.notice.text.split(
										page.notice.link.label
									)[ 1 ] ?? '' }
								</span>
							) : (
								page.notice.text
							) }
						</p>
					) }
					<ErrorBoundary
						what={ __(
							'This tab could not be shown.',
							'patchmark'
						) }
						resetKey={ tab }
					>
						{ tab === 'files' && (
							<Files
								report={ report }
								target={ target }
								finding={ {
									at: stop,
									total: stops.length,
									next: nextStop,
								} }
							/>
						) }
						{ tab === 'changelog' && (
							<Changelog report={ report } />
						) }
						{ tab === 'api' && <ApiChanges api={ report.api } /> }
					</ErrorBoundary>
				</div>

				<p className="pmk-foot">
					{ sprintf(
						/* translators: 1: milliseconds, 2: plugin or theme folder */
						__(
							'Compared in %1$s ms. Folder: %2$s. This review is not stored; leaving the page discards it.',
							'patchmark'
						),
						num( report.ms ),
						plugin.folder
					) }
				</p>
				{ touring && (
					<Tour
						onClose={ () => setTouring( false ) }
						isDemo={ !! report.demo }
						guide={ guide }
					/>
				) }
			</div>
		</Labels.Provider>
	);
}
