import { useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';

import { num, versionDirection } from '../lib/format';
import type { Finding, Report } from '../types';
import { Dashicon, SEVERITY_ICONS } from './ui';
import { useLabels } from '../lib/context';

const SEVERITY_LABELS = {
	danger: __( 'Serious', 'patchmark' ),
	warn: __( 'Check', 'patchmark' ),
	info: __( 'Note', 'patchmark' ),
};

export default function Findings( {
	report,
	onOpen,
	onIgnore,
}: {
	report: Report;
	onOpen: ( path: string, line?: number ) => void;
	// Sets a finding aside for this plugin, or flags it again. Absent where that makes no sense.
	onIgnore?: ( id: string, ignored: boolean ) => Promise< void >;
} ) {
	const labels = useLabels();
	const { findings } = report;

	return (
		<div className="pmk-findings">
			{ report.mode !== 'integrity' && <Verdict report={ report } /> }
			{ findings.length === 0 && report.mode === 'integrity' && (
				<div className="pmk-callout is-ok">
					<Dashicon name="yes-alt" />
					<div>
						<strong>
							{ __( 'Nothing unusual found.', 'patchmark' ) }
						</strong>{ ' ' }
						{ __(
							'The header (name, author, version, update source, requirements, main file), file names and locations, and the changed code (eval, shell commands, decoding, request input, new web addresses, user and login changes) were checked. A clean review is not a guarantee: only install code from sources you trust.',
							'patchmark'
						) }
					</div>
				</div>
			) }

			{ findings.length > 0 && (
				<ul className="pmk-finding-list">
					{ findings.map( ( f ) => (
						<FindingItem
							key={ f.id }
							finding={ f }
							onOpen={ onOpen }
							onIgnore={ onIgnore }
						/>
					) ) }
				</ul>
			) }

			{ report.headers && report.headers.length > 0 && (
				<HeaderCompare
					headers={ report.headers }
					title={
						report.type === 'theme'
							? __( 'Theme header', 'patchmark' )
							: __( 'Plugin header', 'patchmark' )
					}
					labels={ labels }
				/>
			) }

			{ ( report.truncated || report.omitted > 0 ) && (
				<p className="pmk-note">
					{ report.truncated &&
						__(
							'One of the packages has more than 20,000 files; the rest were not compared.',
							'patchmark'
						) }{ ' ' }
					{ report.omitted > 0 &&
						sprintf(
							/* translators: %s: number of files */
							_n(
								'The contents of %s file were left out of the viewer to keep the page light. It is still listed and was still checked.',
								'The contents of %s files were left out of the viewer to keep the page light. They are still listed and were still checked.',
								report.omitted,
								'patchmark'
							),
							num( report.omitted )
						) }
				</p>
			) }
		</div>
	);
}

// The answer most people came for, before any detail: update, look first, or ask someone.
function Verdict( { report }: { report: Report } ) {
	const danger = report.findings.filter(
		( f ) => f.severity === 'danger'
	).length;
	const warn = report.findings.filter(
		( f ) => f.severity === 'warn'
	).length;
	// From the update log the update is already installed, so the wording looks back.
	const past = report.mode === 'versions';

	let level: 'ask' | 'look' | 'ok' = 'ok';
	let icon = 'yes-alt';
	let headline: string = past
		? __( 'This looked like a normal update', 'patchmark' )
		: __( 'Looks like a normal update', 'patchmark' );
	let text: string = __(
		'Nothing unusual in the header, the file names or the new code. The Changelog tab says what the author changed. A clean review is not a guarantee: only install code from sources you trust.',
		'patchmark'
	);
	if ( danger > 0 ) {
		level = 'ask';
		icon = 'warning';
		headline = past
			? __( 'This update deserved a developer’s eye', 'patchmark' )
			: __( 'Ask a developer before updating', 'patchmark' );
		text = sprintf(
			/* translators: %s: number of findings */
			_n(
				'%s finding is of the kind that shows up in hacked or hijacked plugins. That does not mean this update is bad, and many plugins have good reasons. But someone who reads code should look at it before it runs on your site.',
				'%s findings are of the kind that shows up in hacked or hijacked plugins. That does not mean this update is bad, and many plugins have good reasons. But someone who reads code should look at them before they run on your site.',
				danger,
				'patchmark'
			),
			num( danger )
		);
	} else if ( warn > 0 ) {
		level = 'look';
		icon = 'flag';
		headline = past
			? __( 'This update was worth a look', 'patchmark' )
			: __( 'Worth a look before updating', 'patchmark' );
		text = sprintf(
			/* translators: %s: number of findings */
			_n(
				'Nothing here is alarming, but %s thing is unusual enough to read. It says when it is normal and what to do.',
				'Nothing here is alarming, but %s things are unusual enough to read. Each one says when it is normal and what to do.',
				warn,
				'patchmark'
			),
			num( warn )
		);
	}

	return (
		<div className={ `pmk-verdict-box is-${ level }` }>
			<Dashicon name={ icon } />
			<div>
				<p className="pmk-verdict-headline">{ headline }</p>
				<p className="pmk-verdict-text">{ text }</p>
				{ level !== 'ok' && report.plugin.support && (
					<p className="pmk-verdict-text">
						{ __( 'Not sure what to make of it?', 'patchmark' ) }{ ' ' }
						<a
							href={ report.plugin.support }
							target="_blank"
							rel="noreferrer"
						>
							{ __(
								'Ask the plugin’s author in its support forum',
								'patchmark'
							) }
						</a>
						{ '. ' }
						{ __(
							'Export › Markdown gives you the findings to paste.',
							'patchmark'
						) }
					</p>
				) }
			</div>
		</div>
	);
}

function FindingItem( {
	finding: f,
	onOpen,
	onIgnore,
}: {
	finding: Finding;
	onOpen: ( path: string, line?: number ) => void;
	onIgnore?: ( id: string, ignored: boolean ) => Promise< void >;
} ) {
	const [ busy, setBusy ] = useState( false );
	const [ failed, setFailed ] = useState( false );
	const toggle = async () => {
		if ( ! onIgnore ) {
			return;
		}
		setBusy( true );
		setFailed( false );
		try {
			await onIgnore( f.id, ! f.ignored );
		} catch {
			setFailed( true );
		}
		setBusy( false );
	};

	return (
		<li
			className={ `pmk-finding is-${ f.severity }${
				f.ignored ? ' is-ignored' : ''
			}` }
		>
			<span className="pmk-finding-icon">
				<Dashicon
					name={ SEVERITY_ICONS[ f.severity ] }
					label={ SEVERITY_LABELS[ f.severity ] }
				/>
			</span>
			<div className="pmk-finding-body">
				<p className="pmk-finding-title">{ f.title }</p>
				{ f.detail && (
					<p className="pmk-finding-detail">{ f.detail }</p>
				) }
				{ f.advice && (
					<p className="pmk-finding-advice">
						<strong>{ __( 'What to do:', 'patchmark' ) }</strong>{ ' ' }
						{ f.advice }
					</p>
				) }
				{ f.refs.length > 0 && (
					<ul className="pmk-refs">
						{ f.refs.map( ( r, i ) => (
							<li key={ `${ r.path }:${ r.label ?? '' }:${ i }` }>
								{ r.label && (
									<span className="pmk-ref-label">
										{ r.label }
									</span>
								) }
								<button
									type="button"
									className="pmk-ref"
									onClick={ () =>
										onOpen( r.path, r.lines?.[ 0 ] )
									}
								>
									{ r.path }
									{ r.lines?.length ? (
										<span className="pmk-ref-line">
											:{ r.lines.join( ', ' ) }
										</span>
									) : null }
								</button>
								{ r.count &&
								r.count > ( r.lines?.length ?? 0 ) ? (
									<span className="pmk-muted">
										{ sprintf(
											/* translators: %d: number of places */
											__( '%d places', 'patchmark' ),
											r.count
										) }
									</span>
								) : null }
							</li>
						) ) }
						{ f.more > 0 && (
							<li className="pmk-muted">
								{ sprintf(
									/* translators: %d: number of more items */
									__( 'and %d more', 'patchmark' ),
									f.more
								) }
							</li>
						) }
					</ul>
				) }
				{ onIgnore && f.ignorable && (
					<p className="pmk-finding-ignore">
						{ f.ignored && (
							<span className="pmk-muted">
								{ __(
									'You set this aside for this plugin, so it no longer counts as a warning.',
									'patchmark'
								) }
							</span>
						) }
						<button
							type="button"
							className="button-link"
							onClick={ toggle }
							disabled={ busy }
						>
							{ f.ignored
								? __( 'Flag it again', 'patchmark' )
								: __(
										'Don’t flag this again for this plugin',
										'patchmark'
									) }
						</button>
						{ failed && (
							<span className="pmk-muted" role="alert">
								{ __(
									'That didn’t save. Try again.',
									'patchmark'
								) }
							</span>
						) }
					</p>
				) }
			</div>
		</li>
	);
}

type HeaderRow = NonNullable< Report[ 'headers' ] >[ number ];

// Fields where a higher value is a requirement, not an upgrade.
const REQUIREMENTS = [ 'RequiresWP', 'RequiresPHP' ];

function change( h: HeaderRow ): { tag: string; tone: string } | null {
	if ( h.current === h.uploaded ) {
		return null;
	}
	if ( ! h.current ) {
		return { tag: __( 'Added', 'patchmark' ), tone: 'is-info' };
	}
	if ( ! h.uploaded ) {
		return { tag: __( 'Removed', 'patchmark' ), tone: 'is-danger' };
	}
	const dir = versionDirection( h.current, h.uploaded );
	if ( h.key === 'Version' && dir !== 0 ) {
		return dir > 0
			? { tag: __( 'Upgrade', 'patchmark' ), tone: 'is-ok' }
			: { tag: __( 'Downgrade', 'patchmark' ), tone: 'is-danger' };
	}
	if ( REQUIREMENTS.includes( h.key ) && dir !== 0 ) {
		return dir > 0
			? { tag: __( 'Raised', 'patchmark' ), tone: 'is-warn' }
			: { tag: __( 'Lowered', 'patchmark' ), tone: 'is-muted' };
	}
	return { tag: __( 'Changed', 'patchmark' ), tone: 'is-warn' };
}

// The plugin or theme header, side by side: what changed first, old and new next to each
// other, and the fields that stayed the same folded away.
function HeaderCompare( {
	headers,
	title,
	labels,
}: {
	headers: HeaderRow[];
	title: string;
	labels: { old: string; new: string };
} ) {
	const changed = headers.filter( ( h ) => h.current !== h.uploaded );
	const same = headers.filter( ( h ) => h.current === h.uploaded );
	const [ showSame, setShowSame ] = useState( changed.length === 0 );

	return (
		<section className="pmk-headers">
			<div className="pmk-headers-head">
				<h3>{ title }</h3>
				<span className="pmk-muted">
					{ changed.length
						? sprintf(
								/* translators: 1: changed fields, 2: all fields */
								_n(
									'%1$d of %2$d field changed',
									'%1$d of %2$d fields changed',
									headers.length,
									'patchmark'
								),
								changed.length,
								headers.length
							)
						: __( 'Nothing in the header changed', 'patchmark' ) }
				</span>
			</div>
			<table className="pmk-header-table">
				<thead>
					<tr>
						<th scope="col">
							<span className="screen-reader-text">
								{ __( 'Field', 'patchmark' ) }
							</span>
						</th>
						<th scope="col">{ labels.old }</th>
						<th scope="col" className="pmk-hc-arrow">
							<span className="screen-reader-text">
								{ __( 'becomes', 'patchmark' ) }
							</span>
						</th>
						<th scope="col">{ labels.new }</th>
						<th scope="col" className="pmk-hc-tag">
							<span className="screen-reader-text">
								{ __( 'Change', 'patchmark' ) }
							</span>
						</th>
					</tr>
				</thead>
				<tbody>
					{ changed.map( ( h ) => {
						const c = change( h );
						return (
							<tr key={ h.key } className="is-changed">
								<th scope="row">{ h.label }</th>
								<td>
									{ h.current ? (
										<span className="pmk-hc-old">
											{ h.current }
										</span>
									) : (
										<span className="pmk-hc-none">—</span>
									) }
								</td>
								<td className="pmk-hc-arrow" aria-hidden="true">
									→
								</td>
								<td>
									{ h.uploaded ? (
										<span className="pmk-hc-new">
											{ h.uploaded }
										</span>
									) : (
										<span className="pmk-hc-none">—</span>
									) }
								</td>
								<td className="pmk-hc-tag">
									{ c && (
										<span
											className={ `pmk-hc-badge ${ c.tone }` }
										>
											{ c.tag }
										</span>
									) }
								</td>
							</tr>
						);
					} ) }
					{ same.length > 0 && changed.length > 0 && (
						<tr className="pmk-hc-toggle">
							<td colSpan={ 5 }>
								<button
									type="button"
									className="pmk-link-btn"
									aria-expanded={ showSame }
									onClick={ () => setShowSame( ! showSame ) }
								>
									<Dashicon
										name={
											showSame
												? 'arrow-up-alt2'
												: 'arrow-down-alt2'
										}
									/>
									{ showSame
										? __(
												'Hide unchanged fields',
												'patchmark'
											)
										: sprintf(
												/* translators: %d: number of fields */
												_n(
													'Show %d unchanged field',
													'Show %d unchanged fields',
													same.length,
													'patchmark'
												),
												same.length
											) }
								</button>
							</td>
						</tr>
					) }
					{ showSame &&
						same.map( ( h ) => (
							<tr key={ h.key } className="is-same">
								<th scope="row">{ h.label }</th>
								<td colSpan={ 3 }>{ h.current || '—' }</td>
								<td className="pmk-hc-tag">
									<span className="pmk-hc-badge is-muted">
										{ __( 'Same', 'patchmark' ) }
									</span>
								</td>
							</tr>
						) ) }
				</tbody>
			</table>
		</section>
	);
}
