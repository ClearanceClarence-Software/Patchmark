import apiFetch from '@wordpress/api-fetch';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import { useTheme } from '../lib/theme';
import type { Config } from '../types';
import TopBar from './TopBar';
import { Dashicon } from './ui';

type Mode = 'each' | 'weekly' | 'off';

// Tools › Patchmark › Settings: the two things that can be changed.
export default function Settings( { config }: { config: Config } ) {
	const { theme } = useTheme();
	const [ precheck, setPrecheck ] = useState( config.precheck !== false );
	const [ mode, setMode ] = useState< Mode >( config.mode ?? 'each' );
	const [ saved, setSaved ] = useState( false );
	const [ error, setError ] = useState( '' );

	const save = async (
		data: { precheck?: boolean; notify?: Mode },
		undo: () => void
	) => {
		setSaved( false );
		setError( '' );
		try {
			await apiFetch( {
				path: '/patchmark/v1/settings',
				method: 'POST',
				data,
			} );
			setSaved( true );
		} catch ( err ) {
			undo();
			setError(
				err && typeof err === 'object' && 'message' in err
					? String( ( err as { message: string } ).message )
					: __( 'That didn’t save. Try again.', 'patchmark' )
			);
		}
	};

	const who = config.email
		? config.email
		: __( 'the site’s admin address', 'patchmark' );
	const modes: Array< [ Mode, string, string ] > = [
		[
			'each',
			__( 'Right away', 'patchmark' ),
			sprintf(
				/* translators: %s: email address */
				__(
					'One email to %s for each update with serious findings: when it becomes available, and again if it is installed.',
					'patchmark'
				),
				who
			),
		],
		[
			'weekly',
			__( 'Once a week', 'patchmark' ),
			sprintf(
				/* translators: %s: email address */
				__(
					'One summary to %s of the week’s updates: what was installed, what had findings, and what is waiting. Nothing is sent in a week without updates.',
					'patchmark'
				),
				who
			),
		],
		[
			'off',
			__( 'Never', 'patchmark' ),
			__(
				'No emails. The flags and the update log still show everything.',
				'patchmark'
			),
		],
	];

	return (
		<div
			className={ `pmk pmk-integrity pmk-settings${
				theme === 'dark' ? ' is-dark' : ''
			}` }
		>
			<TopBar
				version={ config.version }
				note={ __( 'Settings', 'patchmark' ) }
			/>

			<header className="pmk-head">
				<div className="pmk-headline">
					<div>
						<h2 className="pmk-title">
							{ __( 'Settings', 'patchmark' ) }
						</h2>
						<p className="pmk-sub pmk-lede">
							{ __(
								'Patchmark works without setting anything up. These are the two things you can change. Changes are saved as you make them.',
								'patchmark'
							) }
						</p>
					</div>
					<p
						className="pmk-settings-state"
						role="status"
						aria-live="polite"
					>
						{ saved && (
							<span className="pmk-state is-ok">
								<Dashicon name="yes-alt" />
								{ __( 'Saved', 'patchmark' ) }
							</span>
						) }
					</p>
				</div>
			</header>

			{ error && (
				<div className="pmk-callout is-warn" role="alert">
					<Dashicon name="warning" />
					<div>{ error }</div>
				</div>
			) }

			<div className="pmk-panel pmk-settings-panel">
				<section>
					<h3>
						{ __(
							'Check updates before they are installed',
							'patchmark'
						) }
					</h3>
					<div className="pmk-settings-option">
						<input
							id="pmk-precheck"
							type="checkbox"
							checked={ precheck }
							aria-describedby="pmk-precheck-help"
							onChange={ () => {
								const next = ! precheck;
								setPrecheck( next );
								save( { precheck: next }, () =>
									setPrecheck( ! next )
								);
							} }
						/>
						<div>
							<label htmlFor="pmk-precheck">
								{ __(
									'Check plugin updates in the background and flag the ones with findings',
									'patchmark'
								) }
							</label>
							<p className="pmk-muted" id="pmk-precheck-help">
								{ __(
									'When WordPress finds a plugin update, Patchmark downloads it from WordPress.org, compares it with your installed copy, and says what it found on the Plugins and Updates screens. Nothing is ever held back. Plugins with their own update server are not downloaded ahead of time.',
									'patchmark'
								) }
							</p>
						</div>
					</div>
				</section>

				<section>
					<h3 id="pmk-mode-label">
						{ __( 'Email about serious findings', 'patchmark' ) }
					</h3>
					<div role="radiogroup" aria-labelledby="pmk-mode-label">
						{ modes.map( ( [ value, label, text ] ) => (
							<div key={ value } className="pmk-settings-option">
								<input
									id={ `pmk-mode-${ value }` }
									type="radio"
									name="pmk-mode"
									checked={ mode === value }
									aria-describedby={ `pmk-mode-${ value }-help` }
									onChange={ () => {
										const before = mode;
										setMode( value );
										save( { notify: value }, () =>
											setMode( before )
										);
									} }
								/>
								<div>
									<label htmlFor={ `pmk-mode-${ value }` }>
										{ label }
									</label>
									<p
										className="pmk-muted"
										id={ `pmk-mode-${ value }-help` }
									>
										{ text }
									</p>
								</div>
							</div>
						) ) }
					</div>
				</section>
			</div>

			<p className="pmk-foot">
				{ __(
					'Findings you set aside for a plugin (“Don’t flag this again”) are changed in that plugin’s review, with “Flag it again”.',
					'patchmark'
				) }
			</p>
		</div>
	);
}
