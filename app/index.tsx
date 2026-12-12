import { createRoot, useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';

// Bundled, so wp-admin never calls out to Google Fonts. Same faces as Routemark: Bricolage
// Grotesque for the wordmark only, Atkinson Hyperlegible for everything else.
import '@fontsource/bricolage-grotesque/latin-700.css';
import '@fontsource/atkinson-hyperlegible-next/latin-400.css';
import '@fontsource/atkinson-hyperlegible-next/latin-600.css';
import '@fontsource/atkinson-hyperlegible-next/latin-700.css';
import '@fontsource/atkinson-hyperlegible-mono/latin-400.css';
import '@fontsource/atkinson-hyperlegible-mono/latin-700.css';

import App from './App';
import ErrorBoundary from './components/ErrorBoundary';
import Guide from './components/Guide';
import History from './components/History';
import Settings from './components/Settings';
import Integrity from './components/Integrity';
import Loader from './components/Loader';
import { readCorePage, takeOver } from './lib/page';
import { applyTheme, saveTheme, Theme, type ThemeName } from './lib/theme';
import type { Config, IntegrityPlugin, LogPage, Report } from './types';
import './viewer.scss';

function Root( {
	initial,
	children,
}: {
	initial: ThemeName;
	children: ReactNode;
} ) {
	const [ theme, setTheme ] = useState< ThemeName >( initial );
	useEffect( () => applyTheme( theme ), [ theme ] );
	const toggle = () => {
		const next = theme === 'dark' ? 'light' : 'dark';
		setTheme( next );
		saveTheme( next );
	};
	return (
		<Theme.Provider value={ { theme, toggle } }>
			{ children }
		</Theme.Provider>
	);
}

const mount = document.getElementById( 'patchmark' );
const config: Config = window.patchmarkConfig ?? {
	view: 'review',
	theme: 'light',
	rest: '',
	nonce: '',
	version: '',
};
const data = window.patchmarkReport;

let view: ReactNode = null;
if ( config.view === 'guide' ) {
	view = <Guide config={ config } />;
} else if ( config.view === 'settings' ) {
	view = <Settings config={ config } />;
} else if ( config.view === 'history' && data && 'items' in data ) {
	view = <History config={ config } first={ data as LogPage } />;
} else if ( config.view === 'integrity' && data && 'plugins' in data ) {
	view = (
		<Integrity
			config={ config }
			plugins={ data.plugins as IntegrityPlugin[] }
		/>
	);
} else if ( config.fetch ) {
	view = <Loader config={ config } />;
} else if ( data && 'files' in data ) {
	// Read WordPress's links and messages before they are hidden.
	view = <App report={ data as Report } page={ readCorePage() } />;
}

if ( mount && view ) {
	takeOver();
	applyTheme( config.theme );
	createRoot( mount ).render(
		<Root initial={ config.theme }>
			<ErrorBoundary
				what={ __( 'Patchmark could not be shown.', 'patchmark' ) }
			>
				{ view }
			</ErrorBoundary>
		</Root>
	);
}
