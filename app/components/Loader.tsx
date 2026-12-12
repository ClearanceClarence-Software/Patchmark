import apiFetch from '@wordpress/api-fetch';
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import App from '../App';
import { ownPage } from '../lib/page';
import { useTheme } from '../lib/theme';
import type { Config, Report } from '../types';
import TopBar from './TopBar';
import { Dashicon } from './ui';

// Update and integrity reviews: the zip is downloaded and compared on the server, which can
// take a few seconds for a large plugin, so the page loads first and asks for the review.
export default function Loader( { config }: { config: Config } ) {
	const { theme } = useTheme();
	const [ report, setReport ] = useState< Report | null >( null );
	const [ error, setError ] = useState( '' );
	const fetchArgs = config.fetch!;

	useEffect( () => {
		apiFetch< Report >( {
			path: '/patchmark/v1/review',
			method: 'POST',
			data: {
				source: fetchArgs.source,
				...( fetchArgs.plugin ? { plugin: fetchArgs.plugin } : {} ),
				...( fetchArgs.entry ? { entry: fetchArgs.entry } : {} ),
			},
		} )
			.then( setReport )
			.catch( ( err ) =>
				setError(
					err && typeof err === 'object' && 'message' in err
						? String( err.message )
						: __( 'The review could not be built.', 'patchmark' )
				)
			);
	}, [ fetchArgs.plugin, fetchArgs.source, fetchArgs.entry ] );

	if ( report ) {
		return (
			<App
				report={ report }
				page={ ownPage( config.update ?? null, config.back ?? null ) }
				startTour={ !! config.tour }
			/>
		);
	}

	let what;
	if ( fetchArgs.source === 'demo' ) {
		what = sprintf(
			/* translators: %s: plugin name */
			__( 'Building a sample review of %s…', 'patchmark' ),
			fetchArgs.name
		);
	} else if ( fetchArgs.source === 'update' ) {
		what = sprintf(
			/* translators: %s: plugin name */
			__( 'Downloading the update to %s and comparing it…', 'patchmark' ),
			fetchArgs.name
		);
	} else if ( fetchArgs.source === 'entry' ) {
		what = sprintf(
			/* translators: %s: plugin name */
			__(
				'Downloading both versions of %s from WordPress.org and comparing them…',
				'patchmark'
			),
			fetchArgs.name
		);
	} else {
		what = sprintf(
			/* translators: %s: plugin name */
			__(
				'Downloading WordPress.org’s copy of %s and comparing it…',
				'patchmark'
			),
			fetchArgs.name
		);
	}

	return (
		<div className={ `pmk${ theme === 'dark' ? ' is-dark' : '' }` }>
			<TopBar version={ config.version } note={ fetchArgs.name }>
				<div className="pmk-actions">
					{ config.back && (
						<a className="button" href={ config.back.url }>
							{ config.back.label }
						</a>
					) }
				</div>
			</TopBar>
			<div className="pmk-loading-card" aria-live="polite">
				{ error ? (
					<>
						<Dashicon name="warning" />
						<div>
							<strong>
								{ __( 'No review this time', 'patchmark' ) }
							</strong>
							<p>{ error }</p>
						</div>
					</>
				) : (
					<>
						<span className="pmk-spinner" />
						<p>{ what }</p>
					</>
				) }
			</div>
		</div>
	);
}
