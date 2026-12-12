<?php
/**
 * Downloads from WordPress.org: update packages, original zips and checksums.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Only runs when someone asks for it: a click on "Review changes", "Compare with the original"
 * or "Check plugins", or the WP-CLI commands.
 */
final class Remote {

	/**
	 * Where WordPress.org publishes plugin zips and checksums.
	 */
	const ORG = 'https://downloads.wordpress.org/';

	/**
	 * Downloads a zip and unpacks it into a new temporary folder.
	 *
	 * @param string $url Package URL, the one WordPress itself would download.
	 * @return array{dir: string, folder: string}|WP_Error The temporary folder (remove it with
	 *                                                      cleanup()) and the unpacked top folder.
	 */
	public static function unpack_url( $url ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$zip = download_url( $url, 300 );
		if ( is_wp_error( $zip ) ) {
			return $zip;
		}
		$result = self::unpack_file( $zip );
		wp_delete_file( $zip );
		return $result;
	}

	/**
	 * Unpacks a local zip into a new temporary folder.
	 *
	 * @param string $zip Zip file.
	 * @return array{dir: string, folder: string}|WP_Error
	 */
	public static function unpack_file( $zip ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		if ( ! WP_Filesystem() ) {
			return new WP_Error( 'patchmark_filesystem', __( 'Patchmark needs direct access to the file system to unpack the download. Upload the zip on Plugins › Add New instead; the review is shown there too.', 'patchmark' ) );
		}

		$dir = self::temp_dir();
		if ( '' === $dir ) {
			return new WP_Error( 'patchmark_temp', __( 'Could not create a temporary folder.', 'patchmark' ) );
		}

		$result = unzip_file( $zip, $dir );
		if ( is_wp_error( $result ) ) {
			self::cleanup( $dir );
			return $result;
		}

		// A plugin zip holds one folder; take it, or the temporary folder itself for a flat zip.
		$entries = array_values( array_diff( (array) scandir( $dir ), array( '.', '..', '__MACOSX' ) ) );
		$folder  = 1 === count( $entries ) && is_dir( $dir . '/' . $entries[0] ) ? $dir . '/' . $entries[0] : $dir;

		return array(
			'dir'    => $dir,
			'folder' => $folder,
		);
	}

	/**
	 * Temporary folders made during this request.
	 *
	 * @var string[]
	 */
	private static $temp = array();

	/**
	 * Gives a long comparison room to finish: a large plugin takes a while to download,
	 * unpack and hash.
	 */
	public static function prepare() {
		wp_raise_memory_limit( 'admin' );
		if ( function_exists( 'set_time_limit' ) && false === strpos( (string) ini_get( 'disable_functions' ), 'set_time_limit' ) ) {
			set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Same as core's upgrader.
		}
	}

	/**
	 * Makes a temporary folder. It is removed when the request ends, also when the request
	 * ends in a timeout or a fatal error, and folders an earlier request left behind are
	 * swept up on the way.
	 *
	 * @return string The folder, or '' when it could not be made.
	 */
	public static function temp_dir() {
		self::sweep();
		$dir = trailingslashit( get_temp_dir() ) . 'patchmark-' . wp_generate_password( 12, false, false );
		if ( ! wp_mkdir_p( $dir ) ) {
			return '';
		}
		if ( ! self::$temp ) {
			register_shutdown_function( array( self::class, 'cleanup_all' ) );
		}
		self::$temp[] = $dir;
		return $dir;
	}

	/**
	 * Removes every temporary folder of this request that is still there.
	 */
	public static function cleanup_all() {
		foreach ( self::$temp as $dir ) {
			if ( is_dir( $dir ) ) {
				self::cleanup( $dir );
			}
		}
		self::$temp = array();
	}

	/**
	 * Removes temporary folders older than an hour: what a request that was killed outright
	 * left behind.
	 */
	public static function sweep() {
		$found = glob( trailingslashit( get_temp_dir() ) . 'patchmark-*', GLOB_ONLYDIR );
		foreach ( is_array( $found ) ? $found : array() as $dir ) {
			$age = time() - (int) filemtime( $dir );
			if ( $age > HOUR_IN_SECONDS && preg_match( '/patchmark-[A-Za-z0-9]{12}$/', $dir ) ) {
				self::cleanup( $dir );
			}
		}
	}

	/**
	 * Removes a temporary folder made by unpack_url() or unpack_file().
	 *
	 * @param string $dir Folder.
	 */
	public static function cleanup( $dir ) {
		$temp = trailingslashit( get_temp_dir() );
		if ( '' === $dir || 0 !== strpos( wp_normalize_path( $dir ), wp_normalize_path( $temp . 'patchmark-' ) ) ) {
			return; // Only ever our own temporary folders.
		}
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		( new \WP_Filesystem_Direct( null ) )->rmdir( $dir, true );
	}

	/**
	 * The zip of one version of a plugin on WordPress.org.
	 *
	 * @param string $slug    Plugin slug.
	 * @param string $version Version.
	 * @return string
	 */
	public static function plugin_zip( $slug, $version ) {
		return self::ORG . 'plugin/' . rawurlencode( $slug ) . '.' . rawurlencode( $version ) . '.zip';
	}

	/**
	 * Checksums WordPress.org publishes for one version of a plugin.
	 *
	 * @param string $slug    Plugin slug.
	 * @param string $version Version.
	 * @return array<string, array{md5: string[], sha256: string[]}>|null|WP_Error Files by path;
	 *         null when WordPress.org has no checksums for this plugin or version.
	 */
	public static function checksums( $slug, $version ) {
		$url      = self::ORG . 'plugin-checksums/' . rawurlencode( $slug ) . '/' . rawurlencode( $version ) . '.json';
		$response = wp_safe_remote_get( $url, array( 'timeout' => 20 ) );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 404 === $code ) {
			return null;
		}
		if ( 200 !== $code ) {
			/* translators: %d: HTTP status code. */
			return new WP_Error( 'patchmark_http', sprintf( __( 'WordPress.org answered with HTTP %d.', 'patchmark' ), $code ) );
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || empty( $data['files'] ) || ! is_array( $data['files'] ) ) {
			return null;
		}

		$out = array();
		foreach ( $data['files'] as $path => $sums ) {
			$out[ (string) $path ] = array(
				'md5'    => isset( $sums['md5'] ) ? array_map( 'strtolower', (array) $sums['md5'] ) : array(),
				'sha256' => isset( $sums['sha256'] ) ? array_map( 'strtolower', (array) $sums['sha256'] ) : array(),
			);
		}
		return $out;
	}

	/**
	 * A review of one WordPress.org version of a plugin against another, both downloaded. This
	 * is how the update log shows the full diff of an update that is already installed.
	 *
	 * @param string $slug WordPress.org slug.
	 * @param string $from Older version.
	 * @param string $to   Newer version.
	 * @return array|WP_Error The report.
	 */
	public static function versions( $slug, $from, $to ) {
		self::prepare();
		$old = self::unpack_url( self::plugin_zip( $slug, $from ) );
		$new = is_wp_error( $old ) ? $old : self::unpack_url( self::plugin_zip( $slug, $to ) );
		if ( is_wp_error( $new ) ) {
			if ( ! is_wp_error( $old ) ) {
				self::cleanup( $old['dir'] );
			}
			if ( 'http_404' === $new->get_error_code() ) {
				return new WP_Error( 'patchmark_not_org', __( 'WordPress.org no longer has one of these versions, so the full comparison can’t be shown.', 'patchmark' ), array( 'status' => 404 ) );
			}
			return $new;
		}
		try {
			$report = Report::build(
				array(
					'mode'   => 'versions',
					'old'    => $old['folder'],
					'new'    => $new['folder'],
					'folder' => $slug,
				)
			);
		} catch ( \Throwable $e ) {
			$report = new WP_Error( 'patchmark_build', $e->getMessage() );
		} finally {
			self::cleanup( $old['dir'] );
			self::cleanup( $new['dir'] );
		}
		return $report;
	}

	/**
	 * A review of an installed plugin against a download: the update WordPress has found
	 * (update), or WordPress.org's copy of the installed version (original).
	 *
	 * @param string $file   Plugin file, such as "akismet/akismet.php".
	 * @param string $source update or original.
	 * @return array|WP_Error The report.
	 */
	public static function review( $file, $source ) {
		$plugins = Plugin::plugins();
		if ( ! isset( $plugins[ $file ] ) ) {
			return new WP_Error( 'patchmark_plugin', __( 'That plugin is not installed.', 'patchmark' ), array( 'status' => 404 ) );
		}
		$plugin = $plugins[ $file ];
		self::prepare();

		if ( 'update' === $source ) {
			$update = Plugin::update_for( $file );
			if ( null === $update ) {
				return new WP_Error( 'patchmark_no_update', __( 'WordPress has not found an update for this plugin. Check for updates on Dashboard › Updates and try again.', 'patchmark' ), array( 'status' => 404 ) );
			}
			$url = (string) $update->package;
		} elseif ( ! $plugin['org'] ) {
			return new WP_Error( 'patchmark_not_org', __( 'This plugin is not from WordPress.org, so there is no original to compare with. Upload its zip on Plugins › Add New to review it.', 'patchmark' ), array( 'status' => 404 ) );
		} else {
			$url = self::plugin_zip( $plugin['slug'], $plugin['version'] );
		}

		$unpacked = self::unpack_url( $url );
		if ( is_wp_error( $unpacked ) ) {
			if ( 'original' === $source && 'http_404' === $unpacked->get_error_code() ) {
				return new WP_Error(
					'patchmark_not_org',
					/* translators: %s: version. */
					sprintf( __( 'WordPress.org has no copy of version %s of this plugin, so there is nothing to compare with. Plugins from elsewhere can only be checked by uploading their zip.', 'patchmark' ), $plugin['version'] ),
					array( 'status' => 404 )
				);
			}
			return $unpacked;
		}

		$installed = WP_PLUGIN_DIR . '/' . $plugin['folder'];
		try {
			$report = Report::build(
				'update' === $source
					? array(
						'mode'   => 'update',
						'old'    => $installed,
						'new'    => $unpacked['folder'],
						'folder' => $plugin['folder'],
					)
					: array(
						'mode'   => 'integrity',
						'old'    => $unpacked['folder'],
						'new'    => $installed,
						'folder' => $plugin['folder'],
					)
			);
		} catch ( \Throwable $e ) {
			$report = new WP_Error( 'patchmark_build', $e->getMessage() );
		} finally {
			self::cleanup( $unpacked['dir'] );
		}
		return $report;
	}
}
