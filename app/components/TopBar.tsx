import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';

import { download, fileName, toHtml, toMarkdown } from '../lib/export';
import { buildPatch } from '../lib/patch';
import { useTheme } from '../lib/theme';
import type { Report } from '../types';
import { Mark } from './ui';

export default function TopBar( {
	version,
	note,
	report,
	onTour,
	guide,
	children,
}: {
	version: string;
	note: ReactNode;
	report?: Report;
	// Starts the guided tour of the review.
	onTour?: () => void;
	// Link to the guide, on screens without a tour.
	guide?: string;
	children?: ReactNode;
} ) {
	const config = window.patchmarkConfig;
	// Patchmark's own screens share a row of tabs. A review has "Back" in its place.
	const nav =
		config && config.view !== 'review' && config.nav?.length
			? config.nav
			: null;

	return (
		<>
			<div className="pmk-topbar">
				<span className="pmk-brand">
					<Mark size={ 26 } />
					<span className="pmk-brand-name">
						Patch<em>mark</em>
					</span>
					<span className="pmk-brand-version">{ version }</span>
				</span>
				<span className="pmk-topbar-note">{ note }</span>
				<div className="pmk-topbar-tools">
					{ report && <ExportMenu report={ report } /> }
					{ onTour && (
						<button
							type="button"
							className="button pmk-tool-btn pmk-help-btn"
							onClick={ onTour }
							title={ __(
								'Take a tour of this screen',
								'patchmark'
							) }
						>
							<HelpIcon />
							<span className="screen-reader-text">
								{ __( 'Tour', 'patchmark' ) }
							</span>
						</button>
					) }
					{ ! onTour && guide && (
						<a
							className="button pmk-tool-btn pmk-help-btn"
							href={ guide }
							title={ __( 'How Patchmark works', 'patchmark' ) }
						>
							<HelpIcon />
							<span className="screen-reader-text">
								{ __( 'Guide', 'patchmark' ) }
							</span>
						</a>
					) }
					<ThemeToggle />
				</div>
				{ children }
			</div>
			{ nav && (
				<nav
					className="pmk-nav"
					aria-label={ __( 'Patchmark', 'patchmark' ) }
				>
					{ nav.map( ( item ) => (
						<a
							key={ item.id }
							href={ item.url }
							className={ `pmk-nav-link${
								item.id === config?.view ? ' is-current' : ''
							}` }
							aria-current={
								item.id === config?.view ? 'page' : undefined
							}
						>
							{ item.label }
						</a>
					) ) }
				</nav>
			) }
		</>
	);
}

function ThemeToggle() {
	const { theme, toggle } = useTheme();
	const dark = theme === 'dark';
	return (
		<button
			type="button"
			className="button pmk-tool-btn pmk-theme-btn"
			onClick={ toggle }
			aria-pressed={ dark }
			title={
				dark
					? __( 'Switch to the light theme', 'patchmark' )
					: __( 'Switch to the dark theme', 'patchmark' )
			}
		>
			{ dark ? <SunIcon /> : <MoonIcon /> }
			<span className="screen-reader-text">
				{ __( 'Dark theme', 'patchmark' ) }
			</span>
		</button>
	);
}

function ExportMenu( { report }: { report: Report } ) {
	const [ open, setOpen ] = useState( false );
	const ref = useRef< HTMLDivElement >( null );

	useEffect( () => {
		if ( ! open ) {
			return;
		}
		const onDown = ( e: MouseEvent ) => {
			if ( ! ref.current?.contains( e.target as Node ) ) {
				setOpen( false );
			}
		};
		const onKey = ( e: KeyboardEvent ) => {
			if ( e.key === 'Escape' ) {
				setOpen( false );
				ref.current
					?.querySelector< HTMLButtonElement >( 'button' )
					?.focus();
			}
		};
		document.addEventListener( 'mousedown', onDown );
		document.addEventListener( 'keydown', onKey );
		return () => {
			document.removeEventListener( 'mousedown', onDown );
			document.removeEventListener( 'keydown', onKey );
		};
	}, [ open ] );

	const items = [
		{
			id: 'html',
			label: __( 'Report (HTML)', 'patchmark' ),
			hint: __( 'Opens in any browser; print it to PDF', 'patchmark' ),
			run: () =>
				download(
					fileName( report, 'html' ),
					toHtml( report ),
					'text/html'
				),
		},
		{
			id: 'md',
			label: __( 'Report (Markdown)', 'patchmark' ),
			hint: __( 'For tickets, pull requests and chat', 'patchmark' ),
			run: () =>
				download(
					fileName( report, 'md' ),
					toMarkdown( report ),
					'text/markdown'
				),
		},
		{
			id: 'patch',
			label: __( 'Patch', 'patchmark' ),
			hint: __( 'Applies with git apply', 'patchmark' ),
			run: () =>
				download(
					fileName( report, 'patch' ).replace( '-review', '' ),
					buildPatch( report.files ),
					'text/x-diff'
				),
		},
	];

	return (
		<div className="pmk-menu" ref={ ref }>
			<button
				type="button"
				className="button pmk-tool-btn"
				aria-expanded={ open }
				aria-haspopup="true"
				onClick={ () => setOpen( ! open ) }
			>
				<DownloadIcon />
				{ __( 'Export', 'patchmark' ) }
				<ChevronIcon open={ open } />
			</button>
			{ open && (
				<ul className="pmk-menu-list">
					{ items.map( ( item ) => (
						<li key={ item.id }>
							<button
								type="button"
								onClick={ () => {
									item.run();
									setOpen( false );
								} }
							>
								<strong>{ item.label }</strong>
								<span>{ item.hint }</span>
							</button>
						</li>
					) ) }
				</ul>
			) }
		</div>
	);
}

// Drawn inline so they sit on the text's center line in every admin color scheme.
const svg = {
	width: 16,
	height: 16,
	viewBox: '0 0 24 24',
	fill: 'none',
	stroke: 'currentColor',
	strokeWidth: 2,
	strokeLinecap: 'round' as const,
	strokeLinejoin: 'round' as const,
	'aria-hidden': true,
	focusable: false,
};

function DownloadIcon() {
	return (
		<svg { ...svg } className="pmk-svg">
			<path d="M12 4v11" />
			<path d="m7 10 5 5 5-5" />
			<path d="M5 20h14" />
		</svg>
	);
}

function ChevronIcon( { open }: { open: boolean } ) {
	return (
		<svg
			{ ...svg }
			width={ 12 }
			height={ 12 }
			className={ `pmk-svg pmk-chevron${ open ? ' is-open' : '' }` }
		>
			<path d="m6 9 6 6 6-6" />
		</svg>
	);
}

function MoonIcon() {
	return (
		<svg { ...svg } className="pmk-svg">
			<path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5Z" />
		</svg>
	);
}

function SunIcon() {
	return (
		<svg { ...svg } className="pmk-svg">
			<circle cx="12" cy="12" r="4" />
			<path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
		</svg>
	);
}

function HelpIcon() {
	return (
		<svg { ...svg } className="pmk-svg">
			<circle cx="12" cy="12" r="9" />
			<path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6v.3" />
			<path d="M12 17h.01" />
		</svg>
	);
}
