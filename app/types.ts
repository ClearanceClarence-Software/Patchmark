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

export type Mode = 'upload' | 'update' | 'integrity';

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

export interface IntegrityPlugin {
	file: string;
	name: string;
	version: string;
	update: string | null;
	active: boolean;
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
	view: 'review' | 'integrity' | 'guide';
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
		source: 'update' | 'original' | 'demo';
		name: string;
	};
	back?: Link;
	update?: Link | null;
	// The Tools screen, and its sample review.
	base?: string;
	demo?: string;
}

declare global {
	interface Window {
		patchmarkReport?:
			Report | { plugins: IntegrityPlugin[] } | never[] | null;
		patchmarkConfig?: Config;
	}
}
