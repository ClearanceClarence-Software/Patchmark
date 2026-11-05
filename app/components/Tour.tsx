import {
	createPortal,
	useCallback,
	useEffect,
	useLayoutEffect,
	useMemo,
	useRef,
	useState,
} from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

interface Step {
	// Tab to open first (the id after "pmk-tab-").
	tab?: string;
	// What to point at; no target centers the card.
	target?: string;
	title: string;
	body: string;
}

const PAD = 8;
const GAP = 14;
const CARD = 360;

function steps( isDemo: boolean ): Step[] {
	return [
		{
			target: '.pmk-topbar',
			title: __( 'Your choice lives up here', 'patchmark' ),
			body: isDemo
				? __(
						'On a real upload this bar has Replace and Cancel; on an update review it has Update. When there are serious findings, replacing or updating takes a second click, so it can’t happen by accident. This sample is read-only.',
						'patchmark'
					)
				: __(
						'Replace or Update is on the right, next to Cancel. When there are serious findings, it takes a second click, so it can’t happen by accident.',
						'patchmark'
					),
		},
		{
			target: '.pmk-head',
			title: __( 'The summary', 'patchmark' ),
			body: __(
				'Name, the version you have and the one you’d get, whether it’s an upgrade or a downgrade, and the verdict. On the right: how many files changed, the breakdown (+ added, ~ modified, − removed, ↷ moved) and how the size changes.',
				'patchmark'
			),
		},
		{
			tab: 'review',
			target: '.pmk-finding-list',
			title: __( 'Findings, most serious first', 'patchmark' ),
			body: __(
				'Red is serious, yellow is worth checking, blue is a note. Each finding says why it matters and names the files and lines; click one to jump straight to that line in the diff.',
				'patchmark'
			),
		},
		{
			tab: 'review',
			target: '.pmk-headers',
			title: __( 'Header changes', 'patchmark' ),
			body: __(
				'The plugin’s own header: changed fields first, old value → new value, each tagged Upgrade, Raised, Added, Changed and so on. A new author or a new Update URI is easy to miss otherwise. Unchanged fields are folded below.',
				'patchmark'
			),
		},
		{
			tab: 'files',
			target: '.pmk-tree',
			title: __( 'Every changed file', 'patchmark' ),
			body: __(
				'A added, M modified, D deleted, R moved or renamed, W whitespace only, with the lines added and removed. Use j and k to go to the next and previous file.',
				'patchmark'
			),
		},
		{
			tab: 'files',
			target: '.pmk-toolbar',
			title: __( 'Filter and search', 'patchmark' ),
			body: __(
				'The colored tags show one kind of change at a time. Search matches file names, or the code itself with “Search contents”. Ignore whitespace hides indentation-only changes; Split and Unified switch the layout.',
				'patchmark'
			),
		},
		{
			tab: 'files',
			target: '.pmk-diff',
			title: __( 'The diff', 'patchmark' ),
			body: __(
				'Old on the left, new on the right, with syntax highlighting and the changed words marked inside each line. Long unchanged stretches are folded; click “Show unchanged lines” to open them.',
				'patchmark'
			),
		},
		{
			tab: 'changelog',
			target: '.pmk-changelog',
			title: __( 'Only the changelog that matters', 'patchmark' ),
			body: __(
				'The entries between your version and the new one, read from readme.txt or CHANGELOG.md, with the upgrade notice on top.',
				'patchmark'
			),
		},
		{
			tab: 'api',
			target: '.pmk-api',
			title: __( 'What other code relies on', 'patchmark' ),
			body: __(
				'Functions, methods, hooks, shortcodes, REST routes, blocks and more that were added or removed. Removed names are what break themes, snippets and add-ons. Bundled libraries are compared at the bottom.',
				'patchmark'
			),
		},
		{
			target: '.pmk-menu',
			title: __( 'Keep a copy', 'patchmark' ),
			body: __(
				'Export saves the review as an HTML report (print it to PDF), as Markdown for a ticket or pull request, or as a patch that applies with git apply.',
				'patchmark'
			),
		},
		{
			target: '.pmk-theme-btn',
			title: __( 'Light or dark', 'patchmark' ),
			body: __(
				'Your choice is saved for your user and used on every Patchmark screen.',
				'patchmark'
			),
		},
		{
			title: __( 'Where you’ll see Patchmark', 'patchmark' ),
			body: __(
				'When you upload a zip for a plugin or theme you already have. Behind “Review the changes first” next to plugin updates. Under Tools › Patchmark, which checks your plugins against WordPress.org. And in WP-CLI as wp patchmark. The guide explains each one.',
				'patchmark'
			),
		},
	];
}

// Where the sticky top bar ends, so highlights don't slide underneath it.
function barBottom() {
	return (
		document.querySelector( '.pmk-topbar' )?.getBoundingClientRect()
			.bottom ?? 40
	);
}

export default function Tour( {
	onClose,
	isDemo = false,
	guide = '',
}: {
	onClose: () => void;
	isDemo?: boolean;
	guide?: string;
} ) {
	const all = useMemo( () => steps( isDemo ), [ isDemo ] );
	const [ index, setIndex ] = useState( 0 );
	const [ rect, setRect ] = useState< DOMRect | null >( null );
	const [ cardH, setCardH ] = useState( 200 );
	const card = useRef< HTMLDivElement >( null );
	const step = all[ index ];
	const host = document.querySelector( '.pmk' ) ?? document.body;

	// Opens the step's tab, and skips steps whose part isn't on this review (no header
	// changes, no changelog).
	const go = useCallback(
		( to: number, dir: number ) => {
			let i = to;
			while ( i >= 0 && i < all.length ) {
				const s = all[ i ];
				const tab = s.tab
					? document.getElementById( `pmk-tab-${ s.tab }` )
					: null;
				if ( s.tab && ! tab ) {
					i += dir;
					continue;
				}
				tab?.click();
				break;
			}
			if ( i < 0 || i >= all.length ) {
				return;
			}
			setIndex( i );
		},
		[ all ]
	);

	// Waits for the tab to render, then checks the target exists.
	useEffect( () => {
		const id = window.setTimeout( () => {
			if ( step.target && ! document.querySelector( step.target ) ) {
				go( index + 1, 1 );
				return;
			}
			const el = step.target
				? document.querySelector( step.target )
				: null;
			if ( ! el || el.closest( '.pmk-topbar' ) ) {
				return;
			}
			// Centered when it fits; otherwise its top just under the sticky top bar.
			const r = el.getBoundingClientRect();
			const bar = barBottom();
			const room = window.innerHeight - bar;
			const delta =
				r.height + PAD * 2 < room - 40
					? r.top - ( bar + ( room - r.height ) / 2 )
					: r.top - bar - 16;
			window.scrollBy( { top: delta, behavior: 'smooth' } );
		}, 60 );
		return () => window.clearTimeout( id );
	}, [ index, step, go ] );

	// Follows the target while the page scrolls or resizes.
	useEffect( () => {
		let frame = 0;
		const measure = () => {
			const el = step.target
				? document.querySelector( step.target )
				: null;
			const next = el ? el.getBoundingClientRect() : null;
			setRect( ( prev ) =>
				prev &&
				next &&
				prev.top === next.top &&
				prev.left === next.left &&
				prev.width === next.width &&
				prev.height === next.height
					? prev
					: next
			);
			frame = window.requestAnimationFrame( measure );
		};
		measure();
		return () => window.cancelAnimationFrame( frame );
	}, [ step ] );

	useLayoutEffect( () => {
		if ( card.current ) {
			setCardH( card.current.offsetHeight );
			card.current.focus( { preventScroll: true } );
		}
	}, [ index ] );

	const last = index === all.length - 1;
	const next = () => ( last ? onClose() : go( index + 1, 1 ) );
	const back = () => go( index - 1, -1 );

	useEffect( () => {
		const onKey = ( e: KeyboardEvent ) => {
			if ( e.key === 'Escape' ) {
				onClose();
			} else if ( e.key === 'ArrowRight' ) {
				next();
			} else if ( e.key === 'ArrowLeft' ) {
				back();
			}
		};
		document.addEventListener( 'keydown', onKey );
		return () => document.removeEventListener( 'keydown', onKey );
	} );

	// Clips very tall targets (the whole diff) to the visible part of the screen.
	const vw = window.innerWidth;
	const vh = window.innerHeight;
	let spot = null;
	if ( rect ) {
		const inBar = !! (
			step.target &&
			document.querySelector( step.target )?.closest( '.pmk-topbar' )
		);
		const top = Math.max( rect.top - PAD, inBar ? 34 : barBottom() + 4 );
		const bottom = Math.min( rect.bottom + PAD, vh - 8 );
		spot = {
			top,
			left: Math.max( rect.left - PAD, 8 ),
			width: Math.min( rect.width + PAD * 2, vw - 16 ),
			height: Math.max( bottom - top, 24 ),
		};
	}

	const width = Math.min( CARD, vw - 32 );
	let pos: { top: number; left: number };
	if ( ! spot ) {
		pos = { top: vh / 2 - cardH / 2, left: vw / 2 - width / 2 };
	} else {
		const below = spot.top + spot.height + GAP;
		const above = spot.top - GAP - cardH;
		let top = below;
		if ( below + cardH > vh - 8 ) {
			top = above >= 48 ? above : vh - cardH - 16;
		}
		const left = Math.min(
			Math.max( spot.left + spot.width / 2 - width / 2, 16 ),
			vw - width - 16
		);
		pos = {
			top: Math.min(
				Math.max( top, 48 ),
				Math.max( vh - cardH - 16, 48 )
			),
			left,
		};
	}

	return createPortal(
		<div className="pmk-tour">
			<div
				className="pmk-tour-shield"
				onClick={ onClose }
				aria-hidden="true"
			/>
			<div
				className={ `pmk-tour-spot${ spot ? '' : ' is-none' }` }
				style={
					spot ?? {
						top: vh / 2,
						left: vw / 2,
						width: 0,
						height: 0,
					}
				}
				aria-hidden="true"
			/>
			<div
				ref={ card }
				className="pmk-tour-card"
				role="dialog"
				aria-modal="true"
				aria-labelledby="pmk-tour-title"
				tabIndex={ -1 }
				style={ { top: pos.top, left: pos.left, width } }
			>
				<p className="pmk-tour-count">
					{ sprintf(
						/* translators: 1: step number, 2: number of steps */
						__( '%1$d of %2$d', 'patchmark' ),
						index + 1,
						all.length
					) }
				</p>
				<h2 id="pmk-tour-title">{ step.title }</h2>
				<p>{ step.body }</p>
				<div className="pmk-tour-progress" aria-hidden="true">
					<span
						style={ {
							width: `${ ( ( index + 1 ) / all.length ) * 100 }%`,
						} }
					/>
				</div>
				<div className="pmk-tour-actions">
					<button
						type="button"
						className="pmk-link-btn pmk-tour-skip"
						onClick={ onClose }
					>
						{ last
							? __( 'Close', 'patchmark' )
							: __( 'Skip tour', 'patchmark' ) }
					</button>
					<span className="pmk-spacer" />
					{ index > 0 && (
						<button
							type="button"
							className="button"
							onClick={ back }
						>
							{ __( 'Back', 'patchmark' ) }
						</button>
					) }
					{ last && guide ? (
						<a className="button button-primary" href={ guide }>
							{ __( 'Open the guide', 'patchmark' ) }
						</a>
					) : (
						<button
							type="button"
							className="button button-primary"
							onClick={ next }
						>
							{ last
								? __( 'Done', 'patchmark' )
								: __( 'Next', 'patchmark' ) }
						</button>
					) }
				</div>
			</div>
		</div>,
		host
	);
}
