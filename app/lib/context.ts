import { createContext, useContext } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

// What the two sides of a review are called. Set from the report, so the same viewer reads
// "Installed / Uploaded", "Installed / Update" or "WordPress.org / Installed".
export const Labels = createContext< { old: string; new: string } | null >(
	null
);

export function useLabels() {
	return (
		useContext( Labels ) ?? {
			old: __( 'Installed', 'patchmark' ),
			new: __( 'Uploaded', 'patchmark' ),
		}
	);
}
