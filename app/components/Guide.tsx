import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';

import { useTheme } from '../lib/theme';
import type { Config, Status } from '../types';
import TopBar from './TopBar';
import { Dashicon, SEVERITY_ICONS, StatusBadge } from './ui';

function Section( {
	id,
	title,
	children,
}: {
	id: string;
	title: string;
	children: ReactNode;
} ) {
	return (
		<section className="pmk-guide-section" id={ `pmk-guide-${ id }` }>
			<h2>{ title }</h2>
			{ children }
		</section>
	);
}

function Place( {
	icon,
	title,
	where,
	children,
}: {
	icon: string;
	title: string;
	where: string;
	children: ReactNode;
} ) {
	return (
		<div className="pmk-guide-place">
			<span className="pmk-guide-icon">
				<Dashicon name={ icon } />
			</span>
			<div>
				<h3>{ title }</h3>
				<p className="pmk-guide-where">{ where }</p>
				<p>{ children }</p>
			</div>
		</div>
	);
}

// Tools › Patchmark › Guide: what each part of Patchmark does, in one page.
export default function Guide( { config }: { config: Config } ) {
	const { theme } = useTheme();
	const tour = config.demo ? `${ config.demo }&tour=1` : '';

	const toc: [ string, string ][] = [
		[ 'where', __( 'Where it appears', 'patchmark' ) ],
		[ 'review', __( 'Reading a review', 'patchmark' ) ],
		[ 'findings', __( 'Findings', 'patchmark' ) ],
		[ 'files', __( 'Files and diffs', 'patchmark' ) ],
		[ 'more', __( 'Changelog and API changes', 'patchmark' ) ],
		[ 'topbar', __( 'Export, theme and buttons', 'patchmark' ) ],
		[ 'cli', __( 'WP-CLI', 'patchmark' ) ],
		[ 'privacy', __( 'What is sent where', 'patchmark' ) ],
	];

	const badges: [ Status, string ][] = [
		[ 'added', __( 'New in this version.', 'patchmark' ) ],
		[ 'modified', __( 'Changed.', 'patchmark' ) ],
		[ 'removed', __( 'Gone from this version.', 'patchmark' ) ],
		[
			'renamed',
			__(
				'Moved or renamed, matched by content even when it also changed a little.',
				'patchmark'
			),
		],
		[
			'whitespace',
			__( 'Only line endings or trailing spaces changed.', 'patchmark' ),
		],
	];

	return (
		<div
			className={ `pmk pmk-guide${ theme === 'dark' ? ' is-dark' : '' }` }
		>
			<TopBar
				version={ config.version }
				note={ __( 'How Patchmark works', 'patchmark' ) }
			>
				<div className="pmk-actions">
					{ config.base && (
						<a className="button" href={ config.base }>
							{ __( 'Check plugins', 'patchmark' ) }
						</a>
					) }
					{ config.demo && (
						<a className="button" href={ config.demo }>
							{ __( 'See a sample review', 'patchmark' ) }
						</a>
					) }
					{ tour && (
						<a className="button button-primary" href={ tour }>
							{ __( 'Take the tour', 'patchmark' ) }
						</a>
					) }
				</div>
			</TopBar>

			<div className="pmk-guide-layout">
				<nav
					className="pmk-guide-toc"
					aria-label={ __( 'On this page', 'patchmark' ) }
				>
					<p>{ __( 'On this page', 'patchmark' ) }</p>
					<ul>
						{ toc.map( ( [ id, label ] ) => (
							<li key={ id }>
								<a href={ `#pmk-guide-${ id }` }>{ label }</a>
							</li>
						) ) }
					</ul>
				</nav>

				<div className="pmk-guide-body">
					<header className="pmk-guide-hero">
						<h1>
							{ __(
								'See what changes before it replaces what you have',
								'patchmark'
							) }
						</h1>
						<p>
							{ __(
								'Patchmark compares the copy of a plugin or theme you have installed with the one that would replace it: every file, line by line, with the changes worth a second look listed first. Nothing is installed or changed until you choose to.',
								'patchmark'
							) }
						</p>
						{ tour && (
							<p className="pmk-guide-cta">
								<a
									className="button button-primary"
									href={ tour }
								>
									{ __( 'Take the tour', 'patchmark' ) }
								</a>
								<span>
									{ __(
										'Two minutes, on a sample review of a made-up plugin.',
										'patchmark'
									) }
								</span>
							</p>
						) }
					</header>

					<Section
						id="where"
						title={ __( 'Where it appears', 'patchmark' ) }
					>
						<div className="pmk-guide-places">
							<Place
								icon="upload"
								title={ __( 'Uploading a zip', 'patchmark' ) }
								where={ __(
									'Plugins › Add New › Upload Plugin, and Appearance › Themes › Add New › Upload Theme',
									'patchmark'
								) }
							>
								{ __(
									'Upload a zip of a plugin or theme you already have. WordPress normally shows a small table and a Replace button; Patchmark takes over that screen with a full review. Replace and Cancel move to its top bar.',
									'patchmark'
								) }
							</Place>
							<Place
								icon="update"
								title={ __( 'Before an update', 'patchmark' ) }
								where={ __(
									'Plugins, in the yellow update row',
									'patchmark'
								) }
							>
								{ __(
									'“Review the changes first” downloads the update WordPress found, compares it with your copy and shows the review, with Update in the top bar. Nothing is installed until you click it.',
									'patchmark'
								) }
							</Place>
							<Place
								icon="shield"
								title={ __( 'Integrity check', 'patchmark' ) }
								where={ __( 'Tools › Patchmark', 'patchmark' ) }
							>
								{ __(
									'Checks installed plugins against the checksums WordPress.org publishes for every version, and lists files that were modified, added or deleted after installation. “See what changed” opens a review of your copy against WordPress.org’s original.',
									'patchmark'
								) }
							</Place>
							<Place
								icon="editor-code"
								title={ __( 'WP-CLI', 'patchmark' ) }
								where={ __(
									'wp patchmark diff | update | check',
									'patchmark'
								) }
							>
								{ __(
									'The same review in a terminal or a deploy script, as a table, JSON or Markdown. It exits with an error when there are serious findings.',
									'patchmark'
								) }
							</Place>
						</div>
					</Section>

					<Section
						id="review"
						title={ __( 'Reading a review', 'patchmark' ) }
					>
						<p>
							{ __(
								'At the top: the name, the installed and the new version (with upgrade or downgrade), the verdict, how many files changed, the breakdown and the change in size. Below it are four tabs:',
								'patchmark'
							) }
						</p>
						<dl className="pmk-guide-terms">
							<dt>{ __( 'Review', 'patchmark' ) }</dt>
							<dd>
								{ __(
									'The findings, most serious first, and the header fields: what changed comes first, as old → new with a tag (Upgrade or Downgrade, Raised or Lowered, Added, Removed, Changed). Unchanged fields are folded away.',
									'patchmark'
								) }
							</dd>
							<dt>{ __( 'Files', 'patchmark' ) }</dt>
							<dd>
								{ __(
									'Every changed file in a tree, with the diff next to it.',
									'patchmark'
								) }
							</dd>
							<dt>{ __( 'Changelog', 'patchmark' ) }</dt>
							<dd>
								{ __(
									'The entries between the two versions, and the upgrade notice.',
									'patchmark'
								) }
							</dd>
							<dt>{ __( 'API changes', 'patchmark' ) }</dt>
							<dd>
								{ __(
									'Names other code may rely on that were added or removed.',
									'patchmark'
								) }
							</dd>
						</dl>
					</Section>

					<Section
						id="findings"
						title={ __( 'Findings', 'patchmark' ) }
					>
						<p>
							{ __(
								'Findings point at what deserves a human look. They are not a verdict on the plugin: a new outgoing request can be a license check or a leak, and only reading the code tells which. Each finding names files and lines; click one to open the diff at that line.',
								'patchmark'
							) }
						</p>
						<ul className="pmk-guide-levels">
							<li className="pmk-finding is-danger">
								<span className="pmk-finding-icon">
									<Dashicon name={ SEVERITY_ICONS.danger } />
								</span>
								<div>
									<strong>
										{ __( 'Serious', 'patchmark' ) }
									</strong>{ ' ' }
									{ __(
										'Code that runs other code, hides what it does, opens a shell, moves updates away from WordPress.org, or can’t run on this site. Replacing takes a second click.',
										'patchmark'
									) }
								</div>
							</li>
							<li className="pmk-finding is-warn">
								<span className="pmk-finding-icon">
									<Dashicon name={ SEVERITY_ICONS.warn } />
								</span>
								<div>
									<strong>
										{ __( 'Check', 'patchmark' ) }
									</strong>{ ' ' }
									{ __(
										'A new author, new users or capabilities, data sent from visitors’ browsers, removed functions other code may call, or a downgrade.',
										'patchmark'
									) }
								</div>
							</li>
							<li className="pmk-finding is-info">
								<span className="pmk-finding-icon">
									<Dashicon name={ SEVERITY_ICONS.info } />
								</span>
								<div>
									<strong>
										{ __( 'Note', 'patchmark' ) }
									</strong>{ ' ' }
									{ __(
										'Worth knowing: new outgoing requests, scheduled tasks, database tables, admin screens and changed requirements.',
										'patchmark'
									) }
								</div>
							</li>
						</ul>
					</Section>

					<Section
						id="files"
						title={ __( 'Files and diffs', 'patchmark' ) }
					>
						<ul className="pmk-guide-badges">
							{ badges.map( ( [ status, text ] ) => (
								<li key={ status }>
									<StatusBadge status={ status } />
									<span>{ text }</span>
								</li>
							) ) }
						</ul>
						<ul className="pmk-guide-list">
							<li>
								{ __(
									'The colored tags above the tree show one kind of change at a time; click again to show all.',
									'patchmark'
								) }
							</li>
							<li>
								{ __(
									'Filter files searches names. Tick “Search contents” to search the code itself.',
									'patchmark'
								) }
							</li>
							<li>
								{ __(
									'Ignore whitespace hides changes that are only indentation or spacing. Split shows old and new side by side; Unified shows them in one column.',
									'patchmark'
								) }
							</li>
							<li>
								{ __(
									'Unchanged stretches are folded. Click “Show unchanged lines” to open them.',
									'patchmark'
								) }
							</li>
							<li>
								{ __(
									'Press j and k to go to the next and previous file.',
									'patchmark'
								) }
							</li>
						</ul>
					</Section>

					<Section
						id="more"
						title={ __( 'Changelog and API changes', 'patchmark' ) }
					>
						<p>
							{ __(
								'The changelog is read from readme.txt, CHANGELOG.md or changelog.txt in the new version, and only the entries newer than your version are shown.',
								'patchmark'
							) }
						</p>
						<p>
							{ __(
								'API changes lists functions, classes, public methods, hooks, REST routes, shortcodes, post types, blocks, scheduled events, admin screens, database tables, options and capabilities. Removed names are the ones that break themes, code snippets and add-ons built on the plugin. Bundled Composer libraries are compared too.',
								'patchmark'
							) }
						</p>
					</Section>

					<Section
						id="topbar"
						title={ __( 'Export, theme and buttons', 'patchmark' ) }
					>
						<dl className="pmk-guide-terms">
							<dt>{ __( 'Export', 'patchmark' ) }</dt>
							<dd>
								{ __(
									'An HTML report that opens in any browser and prints to PDF, Markdown for a ticket or pull request, or a patch for git apply. Built in your browser.',
									'patchmark'
								) }
							</dd>
							<dt>{ __( 'Tour', 'patchmark' ) }</dt>
							<dd>
								{ __(
									'The question mark walks through the review you’re looking at.',
									'patchmark'
								) }
							</dd>
							<dt>{ __( 'Theme', 'patchmark' ) }</dt>
							<dd>
								{ __(
									'The moon and sun switch between light and dark. It is remembered for your user.',
									'patchmark'
								) }
							</dd>
							<dt>
								{ __( 'Replace, Update, Cancel', 'patchmark' ) }
							</dt>
							<dd>
								{ __(
									'WordPress’s own buttons, moved to the top bar. With serious findings, the first click arms the button and the second one goes ahead.',
									'patchmark'
								) }
							</dd>
						</dl>
					</Section>

					<Section id="cli" title={ __( 'WP-CLI', 'patchmark' ) }>
						<pre className="pmk-guide-code">
							<code>
								{ [
									'# ' +
										__(
											'Compare the installed copy with a zip',
											'patchmark'
										),
									'wp patchmark diff woocommerce ~/woocommerce.9.4.0.zip',
									'',
									'# ' +
										__(
											'Two folders or zips, as Markdown',
											'patchmark'
										),
									'wp patchmark diff ./old ./new.zip --format=markdown > review.md',
									'',
									'# ' +
										__(
											'The update WordPress found; fail on warnings too',
											'patchmark'
										),
									'wp patchmark update akismet --fail-on=warn',
									'',
									'# ' +
										__(
											'Every plugin against WordPress.org, with diffs',
											'patchmark'
										),
									'wp patchmark check --all --diff',
								].join( '\n' ) }
							</code>
						</pre>
					</Section>

					<Section
						id="privacy"
						title={ __( 'What is sent where', 'patchmark' ) }
					>
						<p>
							{ __(
								'Uploaded zips are compared on your server and never leave it. Patchmark contacts downloads.wordpress.org only when you ask: to download an update you want to review, the checksums for an integrity check, or WordPress.org’s copy for “See what changed”. Reviews are not stored; the only thing saved is your light or dark choice.',
								'patchmark'
							) }
						</p>
					</Section>
				</div>
			</div>
		</div>
	);
}
