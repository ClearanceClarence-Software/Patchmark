export type Status =
	'added' | 'removed' | 'renamed' | 'modified' | 'whitespace';
export type Severity = 'danger' | 'warn' | 'info';

export interface FileEntry {
	path: string;
	status: Status;
	oldPath: string | null;
	oldSize: number | null;
	newSize: number | null;
	kind: 'text' | 'image' | 'binary';
	old?: string;
	new?: string;
	oldImage?: string;
	newImage?: string;
	// large: over the per-file limit; budget: left out to keep the page light.
	note?: 'large' | 'budget';
}

export interface Ref {
	path: string;
	status?: Status;
	lines?: number[];
	count?: number;
	label?: string;
}

export interface Finding {
	severity: Severity;
	id: string;
	title: string;
	detail: string;
	refs: Ref[];
	more: number;
	// What it means for someone deciding whether to update: when it is normal, what to do.
	advice?: string;
	// Whether this finding can be set aside for this plugin ("don't flag this again").
	ignorable?: boolean;
	// Set aside: shown as a note, and "was" is what it counts as otherwise.
	ignored?: boolean;
	was?: Severity;
}

export interface ChangelogLine {
	type: 'item' | 'text' | 'group';
	text: string;
}

export interface ChangelogEntry {
	heading: string;
	version: string;
	date: string;
	lines: ChangelogLine[];
}

export type SymbolKind =
	| 'functions'
	| 'classes'
	| 'methods'
	| 'hooks'
	| 'routes'
	| 'shortcodes'
	| 'post_types'
	| 'blocks'
	| 'cron'
	| 'admin_pages'
	| 'tables'
	| 'options'
	| 'capabilities';

// versions: two downloaded versions of a WordPress.org plugin, opened from the update log.
export type Mode = 'upload' | 'update' | 'integrity' | 'versions';

export interface Report {
	// Patchmark's own version.
	version: string;
	type: 'plugin' | 'theme';
	mode: Mode;
	// What the two sides are called: Installed/Uploaded, Installed/Update, WordPress.org/Installed.
	labels: { old: string; new: string };
	// The sample review of a made-up plugin.
	demo?: boolean;
	plugin: {
		name: string;
		folder: string;
		oldVersion: string;
		newVersion: string;
		// Where to ask the author: the plugin's forum on WordPress.org, or ''.
		support?: string;
	};
	counts: Record< Status | 'unchanged', number >;
	bytes: { old: number; new: number };
	truncated: boolean;
	omitted: number;
	findings: Finding[];
	changelog: {
		source: string;
		entries: ChangelogEntry[];
		more: number;
		notice: string;
		downgrade: boolean;
	} | null;
	api: {
		added: Partial< Record< SymbolKind, string[] > >;
		removed: Partial< Record< SymbolKind, string[] > >;
		libraries: Array< {
			name: string;
			from: string | null;
			to: string | null;
		} >;
		partial: boolean;
	};
	files: FileEntry[];
	ms: number;
	// Header fields side by side, including the ones WordPress's table shows.
	headers?: Array< {
		key: string;
		label: string;
		current: string;
		uploaded: string;
	} >;
}

export interface Link {
	url: string;
	label: string;
}

// What the background check found in an update that is on offer.
export interface UpdateFlag {
	version: string;
	state: 'danger' | 'warn' | 'clean' | 'unchecked';
	danger: number;
	warn: number;
}

export interface IntegrityPlugin {
	file: string;
	name: string;
	version: string;
	update: string | null;
	active: boolean;
	flag?: UpdateFlag | null;
}

export interface IntegrityResult {
	file: string;
	name: string;
	version: string;
	status: 'ok' | 'changed' | 'unknown';
	message: string;
	modified: string[];
	added: string[];
	missing: string[];
	checked: number;
	more: number;
}

export interface Config {
	view: 'review' | 'integrity' | 'history' | 'settings' | 'guide';
	// The tabs across Patchmark's own screens.
	nav?: Array< { id: string; label: string; url: string } >;
	// How the admin is emailed about serious findings.
	mode?: 'each' | 'weekly' | 'off';
	// Tools › Patchmark › Guide, for users who can open it.
	guide?: string;
	// Start the guided tour as soon as the review is ready.
	tour?: boolean;
	theme: 'light' | 'dark';
	rest: string;
	nonce: string;
	version: string;
	// A review to download first (update or WordPress.org original).
	fetch?: {
		plugin: string;
		source: 'update' | 'original' | 'demo' | 'entry';
		// The update log record to show in full, for source "entry".
		entry?: number;
		name: string;
	};
	back?: Link;
	update?: Link | null;
	// The Tools screen, and its sample review.
	base?: string;
	demo?: string;
	// Tools › Patchmark › Update log, for users who can open it.
	history?: string;
	// The update log: whether the email is on, who gets it, and a record to open.
	notify?: boolean;
	// Whether updates are checked in the background before they are installed.
	precheck?: boolean;
	email?: string;
	entry?: number;
}

// One recorded update, as the update log lists it.
export interface LogEntry {
	id: number;
	// ISO 8601, in UTC.
	created: string;
	type: 'plugin' | 'theme';
	slug: string;
	name: string;
	oldVersion: string;
	newVersion: string;
	source: 'auto' | 'manual' | 'cli' | 'upload';
	// Who ran it; empty for automatic updates.
	user: string;
	danger: number;
	warn: number;
	info: number;
	files: number;
}

export interface LogDetail {
	findings: Array< {
		severity: Severity;
		id: string;
		title: string;
		detail: string;
		advice?: string;
		refs: Array< { path: string; lines: number[]; label: string } >;
		more: number;
	} >;
	files: Array< { path: string; status: Status } >;
	filesMore: number;
	changelog: {
		entries: Array< { version: string; lines: string[] } >;
		notice: string;
	} | null;
	truncated: boolean;
	// WordPress.org slug; empty when the plugin is not from there.
	org: string;
}

export interface LogPage {
	items: LogEntry[];
	// Counts for the whole log, not only this page.
	total: number;
	serious: number;
	auto: number;
}

declare global {
	interface Window {
		patchmarkReport?:
			Report | { plugins: IntegrityPlugin[] } | LogPage | never[] | null;
		patchmarkConfig?: Config;
	}
}
