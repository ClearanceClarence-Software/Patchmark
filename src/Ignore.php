<?php
/**
 * "Don't flag this again for this plugin."
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * Some plugins have a good reason for code that looks alarming, and would be flagged at every
 * update. A finding the site's owner has read can be turned into a note for that plugin. It is
 * still listed in every review, just no longer counted as serious or as something to check.
 */
final class Ignore {

	const OPTION = 'patchmark_ignored';

	/**
	 * Findings that can be set aside per plugin: what the code does and which files it ships.
	 * Header findings (a new Update URI, a different author, a downgrade) change what the
	 * plugin is, so they are always flagged.
	 */
	const PREFIXES = array( 'code-', 'surface-', 'hosts' );
	const IDS      = array( 'server-config', 'odd-php', 'php-in-assets', 'executables', 'rewrite' );

	/**
	 * Ignored finding IDs, by plugin folder.
	 *
	 * @return array<string, string[]>
	 */
	public static function all() {
		$all = get_site_option( self::OPTION, array() );
		return is_array( $all ) ? $all : array();
	}

	/**
	 * Whether a finding can be set aside at all.
	 *
	 * @param string $id Finding ID.
	 * @return bool
	 */
	public static function allowed( $id ) {
		if ( in_array( $id, self::IDS, true ) ) {
			return true;
		}
		foreach ( self::PREFIXES as $prefix ) {
			if ( 0 === strpos( $id, $prefix ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Sets a finding aside for one plugin, or flags it again.
	 *
	 * @param string $folder  Plugin folder.
	 * @param string $id      Finding ID.
	 * @param bool   $ignored Whether to set it aside.
	 * @return string[] The plugin's ignored finding IDs.
	 */
	public static function set( $folder, $id, $ignored ) {
		$all  = self::all();
		$list = isset( $all[ $folder ] ) ? array_values( (array) $all[ $folder ] ) : array();
		$list = array_values( array_diff( $list, array( $id ) ) );
		if ( $ignored && self::allowed( $id ) ) {
			$list[] = $id;
		}
		if ( $list ) {
			$all[ $folder ] = array_slice( $list, -50 );
		} else {
			unset( $all[ $folder ] );
		}
		update_site_option( self::OPTION, $all );
		return $list;
	}

	/**
	 * Marks the findings a plugin's owner has set aside, and turns them into notes.
	 *
	 * @param string $folder   Plugin folder.
	 * @param array  $findings Findings.
	 * @return array Findings, with "ignorable" on each, and "ignored" and "was" where it applies.
	 */
	public static function apply( $folder, array $findings ) {
		$all  = self::all();
		$list = isset( $all[ $folder ] ) ? (array) $all[ $folder ] : array();
		$rank = array(
			'danger' => 0,
			'warn'   => 1,
			'info'   => 2,
		);
		foreach ( $findings as $i => $finding ) {
			$can                         = 'info' !== $finding['severity'] && self::allowed( (string) $finding['id'] );
			$findings[ $i ]['ignorable'] = $can;
			if ( $can && in_array( $finding['id'], $list, true ) ) {
				$findings[ $i ]['ignored']  = true;
				$findings[ $i ]['was']      = $finding['severity'];
				$findings[ $i ]['severity'] = 'info';
			}
		}
		// Stable: findings keep their order within a severity.
		$order = array_keys( $findings );
		usort(
			$order,
			static function ( $a, $b ) use ( $findings, $rank ) {
				$by = $rank[ $findings[ $a ]['severity'] ] <=> $rank[ $findings[ $b ]['severity'] ];
				return 0 !== $by ? $by : $a <=> $b;
			}
		);
		$sorted = array();
		foreach ( $order as $i ) {
			$sorted[] = $findings[ $i ];
		}
		return $sorted;
	}
}
