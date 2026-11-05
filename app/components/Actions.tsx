import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import type { CorePage } from '../lib/page';
import type { Mode } from '../types';

// WordPress's own Cancel and Replace links, in the top bar. With serious findings, Replace
// takes a second click, so it is never pressed on the way to reading them.
export default function Actions( {
	page,
	serious,
	mode = 'upload',
	demo = false,
}: {
	page: CorePage;
	serious: number;
	mode?: Mode;
	demo?: boolean;
} ) {
	const [ armed, setArmed ] = useState( false );
	const timer = useRef< number >( 0 );
	useEffect( () => () => window.clearTimeout( timer.current ), [] );

	const replace = page.replace;
	const onReplace = ( e: { preventDefault: () => void } ) => {
		if ( serious > 0 && ! armed ) {
			e.preventDefault();
			setArmed( true );
			timer.current = window.setTimeout( () => setArmed( false ), 5000 );
		}
	};

	return (
		<div className="pmk-actions">
			{ page.cancel && (
				<a className="button" href={ page.cancel.url }>
					<BackIcon />
					{ page.cancel.label ||
						__( 'Cancel and go back', 'patchmark' ) }
				</a>
			) }
			{ replace ? (
				<a
					className={ `button button-primary${
						serious > 0 ? ' pmk-replace-risky' : ''
					}${ armed ? ' is-armed' : '' }` }
					href={ replace.url }
					onClick={ onReplace }
					aria-describedby={
						serious > 0 ? 'pmk-replace-hint' : undefined
					}
				>
					{ armed ? <AlertIcon /> : <SwapIcon /> }
					{ armed && mode === 'update'
						? __( 'Click again to update anyway', 'patchmark' )
						: armed
							? __( 'Click again to replace anyway', 'patchmark' )
							: replace.label ||
								__(
									'Replace current with uploaded',
									'patchmark'
								) }
				</a>
			) : (
				mode === 'upload' &&
				! demo && (
					<button
						type="button"
						className="button button-primary"
						disabled
					>
						{ __( 'Can’t replace', 'patchmark' ) }
					</button>
				)
			) }
			{ serious > 0 && (
				<span id="pmk-replace-hint" className="screen-reader-text">
					{ mode === 'update'
						? __(
								'There are serious findings. Updating takes a second click.',
								'patchmark'
							)
						: __(
								'There are serious findings. Replacing takes a second click.',
								'patchmark'
							) }
				</span>
			) }
		</div>
	);
}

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
	className: 'pmk-svg',
};

function BackIcon() {
	return (
		<svg { ...svg }>
			<path d="M19 12H5" />
			<path d="m11 18-6-6 6-6" />
		</svg>
	);
}

function SwapIcon() {
	return (
		<svg { ...svg }>
			<path d="M4 9h13l-3.5-3.5" />
			<path d="M20 15H7l3.5 3.5" />
		</svg>
	);
}

function AlertIcon() {
	return (
		<svg { ...svg }>
			<path d="M12 3 2.5 20h19L12 3Z" />
			<path d="M12 10v4" />
			<path d="M12 17h.01" />
		</svg>
	);
}
