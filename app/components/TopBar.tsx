import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';

import { download, fileName, toHtml, toMarkdown } from '../lib/export';
import { buildPatch } from '../lib/patch';
import { useTheme } from '../lib/theme';
import type { Report } from '../types';
import { Dashicon, Mark } from './ui';

export default function TopBar( {
	version,
	note,
	report,
	children,
}: {
	version: string;
	note: ReactNode;
	report?: Report;
	children?: ReactNode;
} ) {
	return (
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
				<ThemeToggle />
			</div>
			{ children }
		</div>
	);
}

function ThemeToggle() {
	const { theme, toggle } = useTheme();
	const dark = theme === 'dark';
	return (
		<button
			type="button"
			className="pmk-icon-btn"
			onClick={ toggle }
			aria-pressed={ dark }
			title={
				dark
					? __( 'Switch to the light theme', 'patchmark' )
					: __( 'Switch to the dark theme', 'patchmark' )
			}
		>
			<Dashicon name={ dark ? 'lightbulb' : 'admin-appearance' } />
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
				className="button"
				aria-expanded={ open }
				aria-haspopup="true"
				onClick={ () => setOpen( ! open ) }
			>
				<Dashicon name="download" />
				{ __( 'Export', 'patchmark' ) }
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
