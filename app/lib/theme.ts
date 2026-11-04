import apiFetch from '@wordpress/api-fetch';
import { createContext, useContext } from '@wordpress/element';

export type ThemeName = 'light' | 'dark';

export const Theme = createContext< {
	theme: ThemeName;
	toggle: () => void;
} >( { theme: 'light', toggle: () => undefined } );

export const useTheme = () => useContext( Theme );

// Saved per user, so every screen that shows Patchmark opens in the same theme.
export function saveTheme( theme: ThemeName ) {
	return apiFetch( {
		path: '/patchmark/v1/preferences',
		method: 'POST',
		data: { theme },
	} ).catch( () => undefined );
}

// The page around the viewer follows the theme too, since the viewer takes over the screen.
export function applyTheme( theme: ThemeName ) {
	document.body.classList.toggle( 'pmk-dark', theme === 'dark' );
}
