<?php
/**
 * A review as Markdown, for WP-CLI.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * The same layout the viewer's "Export › Markdown" produces.
 */
final class Markdown {

	/**
	 * The review.
	 *
	 * @param array $report Report from Report::build().
	 * @param bool  $diffs  Whether to add a unified diff of each changed text file.
	 * @return string
	 */
	public static function report( array $report, $diffs = false ) {
		$p   = $report['plugin'];
		$c   = $report['counts'];
		$out = array();

		$out[] = '# ' . $p['name'] . ' ' . ( '' !== $p['oldVersion'] ? $p['oldVersion'] : '?' ) . ' → ' . ( '' !== $p['newVersion'] ? $p['newVersion'] : '?' );
		$out[] = '';
		$out[] = sprintf(
			'%s: %s · %s: %s · %d added, %d modified, %d removed, %d renamed, %d unchanged',
			'Old',
			$report['labels']['old'],
			'New',
			$report['labels']['new'],
			$c['added'],
			$c['modified'] + $c['whitespace'],
			$c['removed'],
			$c['renamed'],
			$c['unchanged']
		);
		$out[] = '';

		$out[] = '## Findings';
		$out[] = '';
		if ( ! $report['findings'] ) {
			$out[] = 'Nothing unusual found.';
		}
		$icons = array(
			'danger' => '**Serious**',
			'warn'   => '**Check**',
			'info'   => 'Note',
		);
		foreach ( $report['findings'] as $finding ) {
			$out[] = '- ' . $icons[ $finding['severity'] ] . ': ' . $finding['title'];
			if ( '' !== $finding['detail'] ) {
				$out[] = '  ' . $finding['detail'];
			}
			foreach ( $finding['refs'] as $ref ) {
				$lines = ! empty( $ref['lines'] ) ? ':' . implode( ',', $ref['lines'] ) : '';
				$out[] = '  - `' . $ref['path'] . $lines . '`' . ( ! empty( $ref['label'] ) ? ' ' . $ref['label'] : '' );
			}
		}
		$out[] = '';

		if ( ! empty( $report['headers'] ) ) {
			$out[] = '## Headers';
			$out[] = '';
			$out[] = '| | ' . $report['labels']['old'] . ' | ' . $report['labels']['new'] . ' |';
			$out[] = '|---|---|---|';
			foreach ( $report['headers'] as $row ) {
				$mark  = $row['current'] !== $row['uploaded'] ? '**' : '';
				$out[] = '| ' . self::cell( $row['label'] ) . ' | ' . self::cell( $row['current'] ) . ' | ' . $mark . self::cell( $row['uploaded'] ) . $mark . ' |';
			}
			$out[] = '';
		}

		$out[] = '## Files';
		$out[] = '';
		$signs = array(
			'added'      => 'A',
			'removed'    => 'D',
			'renamed'    => 'R',
			'modified'   => 'M',
			'whitespace' => 'W',
		);
		foreach ( $report['files'] as $file ) {
			$out[] = '- ' . $signs[ $file['status'] ] . ' `' . ( $file['oldPath'] ? $file['oldPath'] . ' → ' : '' ) . $file['path'] . '`';
		}
		if ( $report['omitted'] ) {
			$out[] = sprintf( '- …and %d more', $report['omitted'] );
		}

		if ( $diffs ) {
			$out[] = '';
			$out[] = '## Diff';
			$out[] = '';
			$out[] = '```diff';
			foreach ( $report['files'] as $file ) {
				if ( 'text' !== $file['kind'] || ( ! isset( $file['old'] ) && ! isset( $file['new'] ) ) ) {
					continue;
				}
				$out[] = 'added' === $file['status'] ? '--- /dev/null' : '--- a/' . ( $file['oldPath'] ? $file['oldPath'] : $file['path'] );
				$out[] = 'removed' === $file['status'] ? '+++ /dev/null' : '+++ b/' . $file['path'];
				$out[] = rtrim( self::unified( isset( $file['old'] ) ? $file['old'] : '', isset( $file['new'] ) ? $file['new'] : '' ), "\n" );
			}
			$out[] = '```';
		}

		return implode( "\n", $out );
	}

	/**
	 * A unified diff of two texts, using the diff engine WordPress ships.
	 *
	 * @param string $before Old text.
	 * @param string $after  New text.
	 * @return string
	 */
	public static function unified( $before, $after ) {
		if ( ! class_exists( 'Text_Diff', false ) ) {
			require_once ABSPATH . WPINC . '/Text/Diff.php';
			require_once ABSPATH . WPINC . '/Text/Diff/Renderer.php';
		}
		$a    = self::lines( $before );
		$b    = self::lines( $after );
		$diff = new \Text_Diff( 'auto', array( $a, $b ) );
		return ( new Unified_Renderer() )->render( $diff );
	}

	/**
	 * Lines of a text, without the empty one after a final newline.
	 *
	 * @param string $text Text.
	 * @return string[]
	 */
	private static function lines( $text ) {
		$text = str_replace( "\r\n", "\n", (string) $text );
		if ( '' === $text ) {
			return array();
		}
		return explode( "\n", "\n" === substr( $text, -1 ) ? substr( $text, 0, -1 ) : $text );
	}

	/**
	 * A table cell.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function cell( $text ) {
		return '' === $text ? '–' : str_replace( array( '|', "\n" ), array( '\|', ' ' ), $text );
	}
}
