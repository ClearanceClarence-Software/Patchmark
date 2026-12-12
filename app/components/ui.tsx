import type { ReactNode } from 'react';

import type { Severity, Status } from '../types';
import { __ } from '@wordpress/i18n';

export function Dashicon( { name, label }: { name: string; label?: string } ) {
	return (
		<span
			className={ `dashicons dashicons-${ name }` }
			aria-hidden={ label ? undefined : true }
			aria-label={ label }
			role={ label ? 'img' : undefined }
		/>
	);
}

// The CC Software hex well, as in Routemark, holding a diff: a removed line, an added line
// that ends in Routemark's marker, and an unchanged line. The ring is cut as six bevelled
// faces. Always graphite inside, so it works on light and dark backgrounds.
export function Mark( { size = 28 }: { size?: number } ) {
	return (
		<svg
			className="pmk-mark"
			width={ size }
			height={ size }
			viewBox="0 0 48 48"
			aria-hidden="true"
			focusable="false"
		>
			<polygon
				points="24.00,1.50 43.49,12.75 37.96,15.94 24.00,7.88"
				fill="#5A97FB"
				stroke="#5A97FB"
				strokeWidth="0.2"
			/>
			<polygon
				points="43.49,12.75 43.49,35.25 37.96,32.06 37.96,15.94"
				fill="#2F74EE"
				stroke="#2F74EE"
				strokeWidth="0.2"
			/>
			<polygon
				points="43.49,35.25 24.00,46.50 24.00,40.12 37.96,32.06"
				fill="#1E55D6"
				stroke="#1E55D6"
				strokeWidth="0.2"
			/>
			<polygon
				points="24.00,46.50 4.51,35.25 10.04,32.06 24.00,40.12"
				fill="#2459D8"
				stroke="#2459D8"
				strokeWidth="0.2"
			/>
			<polygon
				points="4.51,35.25 4.51,12.75 10.04,15.94 10.04,32.06"
				fill="#4C8DF9"
				stroke="#4C8DF9"
				strokeWidth="0.2"
			/>
			<polygon
				points="4.51,12.75 24.00,1.50 24.00,7.88 10.04,15.94"
				fill="#8BBBFF"
				stroke="#8BBBFF"
				strokeWidth="0.2"
			/>
			<polygon
				points="24.00,7.88 37.96,15.94 37.96,32.06 24.00,40.12 10.04,32.06 10.04,15.94"
				fill="#07090c"
			/>
			<polygon
				points="24.00,9.00 36.99,16.50 36.99,31.50 24.00,39.00 11.01,31.50 11.01,16.50"
				fill="#16181b"
			/>
			<rect
				x="13.69"
				y="17.25"
				width="12.00"
				height="3"
				rx="1.5"
				fill="#f87171"
			/>
			<rect
				x="13.69"
				y="22.50"
				width="13.88"
				height="3"
				rx="1.5"
				fill="#4ade80"
			/>
			<rect
				x="13.69"
				y="27.75"
				width="7.50"
				height="3"
				rx="1.5"
				fill="#93c5fd"
			/>
			<circle cx="31.69" cy="24" r="3.2" fill="#ffffff" />
			<circle cx="31.69" cy="24" r="1.45" fill="#1e40af" />
		</svg>
	);
}

export const STATUS_LABELS: Record< Status, string > = {
	added: __( 'Added', 'patchmark' ),
	removed: __( 'Removed', 'patchmark' ),
	renamed: __( 'Renamed', 'patchmark' ),
	modified: __( 'Modified', 'patchmark' ),
	whitespace: __( 'Whitespace only', 'patchmark' ),
};

// One letter per status, as in git.
export const STATUS_LETTERS: Record< Status, string > = {
	added: 'A',
	removed: 'D',
	renamed: 'R',
	modified: 'M',
	whitespace: 'W',
};

export function StatusBadge( {
	status,
	short = false,
}: {
	status: Status;
	short?: boolean;
} ) {
	if ( short ) {
		return (
			<span
				className={ `pmk-status is-${ status }` }
				title={ STATUS_LABELS[ status ] }
			>
				{ STATUS_LETTERS[ status ] }
			</span>
		);
	}
	// "A | Added": the letter from the file tree, then the word.
	return (
		<span className={ `pmk-status is-long is-${ status }` }>
			<b aria-hidden="true">{ STATUS_LETTERS[ status ] }</b>
			<span>{ STATUS_LABELS[ status ] }</span>
		</span>
	);
}

export const SEVERITY_ICONS: Record< Severity, string > = {
	danger: 'warning',
	warn: 'flag',
	info: 'info-outline',
};

export function Empty( {
	icon,
	title,
	children,
}: {
	icon: string;
	title: string;
	children?: ReactNode;
} ) {
	return (
		<div className="pmk-empty">
			<Dashicon name={ icon } />
			<p className="pmk-empty-title">{ title }</p>
			{ children && <div className="pmk-empty-body">{ children }</div> }
		</div>
	);
}

// `code`, **bold** and [links](https://…) from readme text, without any raw HTML.
export function Inline( { text }: { text: string } ) {
	const parts: ReactNode[] = [];
	const re =
		/`([^`]+)`|\*\*([^*]+)\*\*|\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/g;
	let last = 0;
	let m: RegExpExecArray | null;
	while ( ( m = re.exec( text ) ) ) {
		if ( m.index > last ) {
			parts.push( text.slice( last, m.index ) );
		}
		if ( m[ 1 ] ) {
			parts.push( <code key={ m.index }>{ m[ 1 ] }</code> );
		} else if ( m[ 2 ] ) {
			parts.push( <strong key={ m.index }>{ m[ 2 ] }</strong> );
		} else {
			parts.push(
				<a
					key={ m.index }
					href={ m[ 4 ] }
					target="_blank"
					rel="noreferrer noopener"
				>
					{ m[ 3 ] }
				</a>
			);
		}
		last = re.lastIndex;
	}
	if ( last < text.length ) {
		parts.push( text.slice( last ) );
	}
	return <>{ parts }</>;
}
