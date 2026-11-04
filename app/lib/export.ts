import { __, sprintf } from '@wordpress/i18n';

import type { Finding, Report, Status } from '../types';
import { hunks } from './patch';

// The review as a file to keep, attach to a ticket or send to a client. Built in the browser
// from the data already on the page; nothing is sent anywhere.

const SIGN: Record< Status, string > = {
	added: 'A',
	removed: 'D',
	renamed: 'R',
	modified: 'M',
	whitespace: 'W',
};

function severityLabel( s: Finding[ 'severity' ] ) {
	if ( s === 'danger' ) {
		return __( 'Serious', 'patchmark' );
	}
	return s === 'warn'
		? __( 'Check', 'patchmark' )
		: __( 'Note', 'patchmark' );
}

function title( report: Report ) {
	const p = report.plugin;
	return `${ p.name } ${ p.oldVersion || '?' } → ${ p.newVersion || '?' }`;
}

function summary( report: Report ) {
	const c = report.counts;
	return sprintf(
		/* translators: 1: new side, 2: old side, 3: added files, 4: modified files, 5: removed files, 6: renamed files, 7: unchanged files */
		__(
			'%1$s compared with %2$s: %3$d added, %4$d modified, %5$d removed, %6$d renamed, %7$d unchanged.',
			'patchmark'
		),
		report.labels.new,
		report.labels.old,
		c.added,
		c.modified + c.whitespace,
		c.removed,
		c.renamed,
		c.unchanged
	);
}

function refText( r: Finding[ 'refs' ][ number ] ) {
	return `${ r.path }${ r.lines?.length ? ':' + r.lines.join( ',' ) : '' }`;
}

function fileDiff( f: Report[ 'files' ][ number ] ): string[] | null {
	if ( f.kind !== 'text' || f.old === undefined || f.new === undefined ) {
		return null;
	}
	return [
		f.status === 'added'
			? '--- /dev/null'
			: `--- a/${ f.oldPath ?? f.path }`,
		f.status === 'removed' ? '+++ /dev/null' : `+++ b/${ f.path }`,
		...hunks( f.old, f.new ),
	];
}

export function toMarkdown( report: Report, withDiff = true ): string {
	const out: string[] = [
		`# ${ title( report ) }`,
		'',
		summary( report ),
		'',
	];

	out.push( `## ${ __( 'Findings', 'patchmark' ) }`, '' );
	if ( ! report.findings.length ) {
		out.push( __( 'Nothing unusual found.', 'patchmark' ) );
	}
	for ( const f of report.findings ) {
		out.push( `- **${ severityLabel( f.severity ) }**: ${ f.title }` );
		if ( f.detail ) {
			out.push( `  ${ f.detail }` );
		}
		for ( const r of f.refs ) {
			out.push(
				`  - \`${ refText( r ) }\`${ r.label ? ' ' + r.label : '' }`
			);
		}
	}
	out.push( '' );

	if ( report.headers?.length ) {
		const cell = ( t: string ) =>
			t ? t.replace( /\|/g, '\\|' ).replace( /\n/g, ' ' ) : '–';
		out.push(
			`## ${ __( 'Headers', 'patchmark' ) }`,
			'',
			`| | ${ report.labels.old } | ${ report.labels.new } |`,
			'|---|---|---|'
		);
		for ( const h of report.headers ) {
			const b = h.current !== h.uploaded ? '**' : '';
			out.push(
				`| ${ cell( h.label ) } | ${ cell( h.current ) } | ${ b }${ cell(
					h.uploaded
				) }${ b } |`
			);
		}
		out.push( '' );
	}

	out.push( `## ${ __( 'Files', 'patchmark' ) }`, '' );
	for ( const f of report.files ) {
		out.push(
			`- ${ SIGN[ f.status ] } \`${ f.oldPath ? f.oldPath + ' → ' : '' }${
				f.path
			}\``
		);
	}
	if ( report.omitted ) {
		out.push(
			/* translators: %d: number of files */
			'- ' + sprintf( __( '…and %d more', 'patchmark' ), report.omitted )
		);
	}

	if ( withDiff ) {
		const diffs = report.files
			.map( fileDiff )
			.filter( Boolean ) as string[][];
		if ( diffs.length ) {
			out.push( '', `## ${ __( 'Diff', 'patchmark' ) }`, '', '```diff' );
			diffs.forEach( ( d ) => out.push( ...d ) );
			out.push( '```' );
		}
	}
	return out.join( '\n' ) + '\n';
}

const esc = ( t: string ) =>
	t
		.replace( /&/g, '&amp;' )
		.replace( /</g, '&lt;' )
		.replace( />/g, '&gt;' )
		.replace( /"/g, '&quot;' );

const CSS = `
body{font:15px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif;color:#1d2327;max-width:1100px;margin:2rem auto;padding:0 1rem;background:#fff}
h1{font-size:1.6rem;margin:0 0 .25rem}h2{font-size:1.15rem;margin:2rem 0 .75rem;border-bottom:1px solid #dcdcde;padding-bottom:.35rem}
.meta{color:#50575e;margin:0}
ul.findings{list-style:none;padding:0}ul.findings>li{border-left:4px solid #c3c4c7;padding:.5rem .9rem;margin:.6rem 0;background:#f6f7f7}
li.danger{border-color:#d63638!important;background:#fcf0f1!important}li.warn{border-color:#dba617!important;background:#fcf9e8!important}li.info{border-color:#2271b1!important}
.sev{font-weight:700;margin-right:.4rem}.detail{margin:.2rem 0;color:#3c434a}
code,pre{font:13px/1.45 ui-monospace,SFMono-Regular,Menlo,Consolas,monospace}
table{border-collapse:collapse;width:100%}th,td{border:1px solid #dcdcde;padding:.35rem .6rem;text-align:left;vertical-align:top}th{background:#f6f7f7}
td.changed{font-weight:700}
.files{columns:2;padding-left:1.2rem}.files li{break-inside:avoid}
.st{display:inline-block;width:1.3em;font-weight:700}.st-A{color:#00a32a}.st-D{color:#d63638}.st-M,.st-W{color:#996800}.st-R{color:#2271b1}
.diff{border:1px solid #dcdcde;border-radius:4px;margin:1rem 0;overflow:hidden}
.diff h3{margin:0;padding:.45rem .7rem;background:#f6f7f7;font:600 13px ui-monospace,monospace;border-bottom:1px solid #dcdcde}
.diff pre{margin:0;overflow-x:auto;white-space:pre}
.diff span{display:block;padding:0 .7rem}.add{background:#e6ffec}.del{background:#ffebe9}.hunk{background:#ddf4ff;color:#0550ae}
footer{margin-top:3rem;color:#646970;font-size:13px}
@media print{.diff{break-inside:auto}body{margin:0}}
`;

export function toHtml( report: Report ): string {
	const t = esc( title( report ) );
	const findings = report.findings.length
		? `<ul class="findings">${ report.findings
				.map(
					( f ) =>
						`<li class="${ f.severity }"><span class="sev">${ esc(
							severityLabel( f.severity )
						) }</span>${ esc( f.title ) }${
							f.detail
								? `<p class="detail">${ esc( f.detail ) }</p>`
								: ''
						}${
							f.refs.length
								? `<ul>${ f.refs
										.map(
											( r ) =>
												`<li><code>${ esc(
													refText( r )
												) }</code>${
													r.label
														? ' ' + esc( r.label )
														: ''
												}</li>`
										)
										.join( '' ) }</ul>`
								: ''
						}</li>`
				)
				.join( '' ) }</ul>`
		: `<p>${ esc( __( 'Nothing unusual found.', 'patchmark' ) ) }</p>`;

	const headers = report.headers?.length
		? `<h2>${ esc( __( 'Headers', 'patchmark' ) ) }</h2><table><tr><th></th><th>${ esc(
				report.labels.old
			) }</th><th>${ esc( report.labels.new ) }</th></tr>${ report.headers
				.map(
					( h ) =>
						`<tr><th>${ esc( h.label ) }</th><td>${ esc(
							h.current || '–'
						) }</td><td${
							h.current !== h.uploaded ? ' class="changed"' : ''
						}>${ esc( h.uploaded || '–' ) }</td></tr>`
				)
				.join( '' ) }</table>`
		: '';

	const files = `<ul class="files">${ report.files
		.map(
			( f ) =>
				`<li><span class="st st-${ SIGN[ f.status ] }">${
					SIGN[ f.status ]
				}</span><code>${ esc(
					( f.oldPath ? f.oldPath + ' → ' : '' ) + f.path
				) }</code></li>`
		)
		.join( '' ) }</ul>`;

	const diffs = report.files
		.map( ( f ) => {
			const d = fileDiff( f );
			if ( ! d ) {
				return '';
			}
			const lines = d
				.slice( 2 )
				.map( ( l ) => {
					let cls = '';
					if ( l.startsWith( '@@' ) ) {
						cls = 'hunk';
					} else if ( l.startsWith( '+' ) ) {
						cls = 'add';
					} else if ( l.startsWith( '-' ) ) {
						cls = 'del';
					}
					return `<span${ cls ? ` class="${ cls }"` : '' }>${
						esc( l ) || ' '
					}</span>`;
				} )
				.join( '' );
			return `<section class="diff"><h3>${ esc(
				f.path
			) }</h3><pre>${ lines }</pre></section>`;
		} )
		.join( '' );

	return `<!doctype html>
<html lang="${ esc( document.documentElement.lang || 'en' ) }">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>${ t }</title><style>${ CSS }</style></head>
<body>
<h1>${ t }</h1>
<p class="meta">${ esc( summary( report ) ) }</p>
<h2>${ esc( __( 'Findings', 'patchmark' ) ) }</h2>
${ findings }
${ headers }
<h2>${ esc( __( 'Files', 'patchmark' ) ) }</h2>
${ files }
${ diffs ? `<h2>${ esc( __( 'Diff', 'patchmark' ) ) }</h2>${ diffs }` : '' }
<footer>${ esc(
		sprintf(
			/* translators: 1: Patchmark version, 2: date */
			__( 'Made with Patchmark %1$s on %2$s.', 'patchmark' ),
			report.version,
			new Date().toLocaleString()
		)
	) }</footer>
</body>
</html>
`;
}

export function fileName( report: Report, ext: string ) {
	const { folder, oldVersion, newVersion } = report.plugin;
	return `${ folder }-${ oldVersion || 'old' }-to-${
		newVersion || 'new'
	}-review.${ ext }`;
}

export function download( name: string, text: string, type: string ) {
	const url = URL.createObjectURL( new Blob( [ text ], { type } ) );
	const a = document.createElement( 'a' );
	a.href = url;
	a.download = name;
	document.body.appendChild( a );
	a.click();
	a.remove();
	window.setTimeout( () => URL.revokeObjectURL( url ), 1000 );
}
