<?php
/**
 * Checks installed plugins against WordPress.org's checksums.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * WordPress.org publishes a checksum for every file of every plugin version it hosts. A file
 * whose checksum doesn't match was changed after installation: by hand, by another plugin, or
 * by an attacker.
 */
final class Integrity {

	/**
	 * Most paths listed per group in one result.
	 */
	const MAX_LIST = 200;

	/**
	 * Checks one installed plugin.
	 *
	 * @param string $file Plugin file.
	 * @return array{file: string, name: string, version: string, status: string, message: string, modified: string[], added: string[], missing: string[], checked: int, more: int}|WP_Error
	 *         status is ok, changed or unknown (not on WordPress.org, or no checksums for this version).
	 */
	public static function check( $file ) {
		$plugins = Plugin::plugins();
		if ( ! isset( $plugins[ $file ] ) ) {
			return new WP_Error( 'patchmark_plugin', __( 'That plugin is not installed.', 'patchmark' ), array( 'status' => 404 ) );
		}
		$plugin = $plugins[ $file ];
		Remote::prepare();
		$result = array(
			'file'     => $plugin['file'],
			'name'     => $plugin['name'],
			'version'  => $plugin['version'],
			'status'   => 'unknown',
			'message'  => '',
			'modified' => array(),
			'added'    => array(),
			'missing'  => array(),
			'checked'  => 0,
			'more'     => 0,
		);

		if ( ! $plugin['org'] ) {
			$result['message'] = __( 'Not from WordPress.org, so there are no checksums to compare with.', 'patchmark' );
			return $result;
		}

		$sums = Remote::checksums( $plugin['slug'], $plugin['version'] );
		if ( is_wp_error( $sums ) ) {
			return $sums;
		}
		if ( null === $sums ) {
			$result['message'] = __( 'Not on WordPress.org, or WordPress.org has no checksums for this version.', 'patchmark' );
			return $result;
		}

		return self::compare( $result, $sums, new Package( WP_PLUGIN_DIR . '/' . $plugin['folder'] ) );
	}

	/**
	 * Compares a folder with a list of checksums.
	 *
	 * @param array   $result  Result to fill in.
	 * @param array   $sums    Path => array{md5: string[], sha256: string[]}.
	 * @param Package $package Installed copy.
	 * @return array
	 */
	public static function compare( array $result, array $sums, Package $package ) {
		$files = $package->files();
		foreach ( $sums as $path => $sum ) {
			if ( ! isset( $files[ $path ] ) ) {
				$result['missing'][] = $path;
				continue;
			}
			++$result['checked'];
			// SHA-256 when WordPress.org has it; MD5 only as the fallback.
			$ok = false;
			if ( $sum['sha256'] ) {
				$hash = hash_file( 'sha256', $package->root() . $path );
				$ok   = false !== $hash && in_array( strtolower( $hash ), $sum['sha256'], true );
			} elseif ( $sum['md5'] ) {
				$ok = in_array( strtolower( $files[ $path ]['hash'] ), $sum['md5'], true );
			}
			if ( ! $ok ) {
				$result['modified'][] = $path;
			}
		}
		foreach ( array_keys( $files ) as $path ) {
			if ( ! isset( $sums[ $path ] ) ) {
				$result['added'][] = (string) $path;
			}
		}

		$changed          = count( $result['modified'] ) + count( $result['added'] ) + count( $result['missing'] );
		$result['status'] = $changed ? 'changed' : 'ok';
		foreach ( array( 'modified', 'added', 'missing' ) as $group ) {
			sort( $result[ $group ] );
			if ( count( $result[ $group ] ) > self::MAX_LIST ) {
				$result['more']  += count( $result[ $group ] ) - self::MAX_LIST;
				$result[ $group ] = array_slice( $result[ $group ], 0, self::MAX_LIST );
			}
		}
		return $result;
	}
}
