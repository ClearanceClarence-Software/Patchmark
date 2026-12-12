<?php
/**
 * Records every plugin and theme update as it is installed.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * Most updates are never reviewed first: they install automatically, in bulk, or with one
 * click. So Patchmark compares each one in the moment WordPress has both copies on disk (the
 * new one unpacked, the old one not yet removed), and saves the result once the update has
 * succeeded. Nothing here may ever stop or slow an update noticeably: every step is guarded,
 * and a failure only means that update has no record.
 */
final class Recorder {

	/**
	 * The update being installed right now, compared and waiting for WordPress to finish it.
	 *
	 * @var array|null
	 */
	private static $pending = null;

	/**
	 * Hooks. Registered on every request, because automatic updates run from cron.
	 */
	public static function register() {
		// After Upload::capture() and anything that renames the unpacked folder.
		add_filter( 'upgrader_source_selection', array( self::class, 'capture' ), 1000, 4 );
		add_filter( 'upgrader_install_package_result', array( self::class, 'commit' ), 10, 2 );
	}

	/**
	 * Compares the unpacked update with the installed copy it is about to replace.
	 *
	 * @param string|\WP_Error $source        Unpacked folder.
	 * @param string           $remote_source Working folder.
	 * @param \WP_Upgrader     $upgrader      Upgrader.
	 * @param array            $hook_extra    Context.
	 * @return string|\WP_Error Unchanged.
	 */
	public static function capture( $source, $remote_source, $upgrader = null, $hook_extra = array() ) {
		self::$pending = null;
		try {
			/**
			 * Filters whether updates are recorded in the update log.
			 *
			 * @param bool $record Whether to record.
			 */
			if ( ! is_wp_error( $source ) && is_object( $upgrader ) && apply_filters( 'patchmark_record_updates', true ) ) {
				self::$pending = self::compare( (string) $source, $upgrader, (array) $hook_extra );
			}
		} catch ( \Throwable $e ) {
			self::$pending = null;
		}
		return $source;
	}

	/**
	 * Builds the record for one update, or null when this is not an update of something installed.
	 *
	 * @param string       $source     Unpacked folder.
	 * @param \WP_Upgrader $upgrader   Upgrader.
	 * @param array        $hook_extra Context.
	 * @return array|null
	 */
	private static function compare( $source, $upgrader, array $hook_extra ) {
		global $wp_filesystem;

		// The same local path WordPress's own package check reads from.
		$local = untrailingslashit( $source );
		if ( $wp_filesystem ) {
			$local = str_replace( $wp_filesystem->wp_content_dir(), trailingslashit( WP_CONTENT_DIR ), $local );
		}
		// An install over a copy that is already there: "Replace current with uploaded", or
		// "wp plugin install --force". The upload screen's first pass, which only shows the
		// comparison and installs nothing, has an empty "overwrite" and is left alone.
		$uploaded  = isset( $upgrader->skin->overwrite ) ? (string) $upgrader->skin->overwrite : null;
		$replacing = isset( $hook_extra['action'] ) && 'install' === $hook_extra['action'] && '' !== $uploaded;

		$org = '';
		if ( $upgrader instanceof \Plugin_Upgrader ) {
			$type = 'plugin';
			if ( ! empty( $hook_extra['plugin'] ) ) {
				$file    = (string) $hook_extra['plugin'];
				$folder  = dirname( $file );
				$plugins = Plugin::plugins();
				$org     = isset( $plugins[ $file ] ) && $plugins[ $file ]['org'] ? $plugins[ $file ]['slug'] : '';
			} elseif ( $replacing ) {
				$folder = basename( $local );
			} else {
				return null;
			}
			$installed = WP_PLUGIN_DIR . '/' . $folder;
		} elseif ( $upgrader instanceof \Theme_Upgrader ) {
			$type = 'theme';
			if ( ! empty( $hook_extra['theme'] ) ) {
				$folder = (string) $hook_extra['theme'];
			} elseif ( $replacing ) {
				$folder = basename( $local );
			} else {
				return null;
			}
			$installed = get_theme_root( $folder ) . '/' . $folder;
		} else {
			return null; // Core and translations.
		}

		if ( '' === $folder || '.' === $folder || 0 !== validate_file( $folder ) || ! is_dir( $local ) || ! is_dir( $installed ) ) {
			return null; // A single-file plugin, or nothing installed to compare with.
		}

		wp_raise_memory_limit( 'admin' );
		// Loaded now: when Patchmark updates itself, its files are replaced before commit() runs.
		class_exists( Log::class );
		class_exists( Notify::class );
		class_exists( Screen::class );

		$report = Report::build(
			array(
				'type'   => $type,
				'mode'   => 'update',
				'old'    => $installed,
				'new'    => $local,
				'folder' => $folder,
			)
		);

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			$how = 'cli';
		} elseif ( $replacing ) {
			$how = 'upload';
		} elseif ( isset( $upgrader->skin ) && $upgrader->skin instanceof \Automatic_Upgrader_Skin ) {
			$how = 'auto';
		} else {
			$how = 'manual';
		}

		return Log::from_report(
			$report,
			array(
				'source' => $how,
				'user'   => 'auto' === $how ? 0 : get_current_user_id(),
				'org'    => $org,
			)
		);
	}

	/**
	 * Saves the record once WordPress has installed the update.
	 *
	 * @param array|\WP_Error $result     Result of the installation.
	 * @param array           $hook_extra Context.
	 * @return array|\WP_Error Unchanged.
	 */
	public static function commit( $result, $hook_extra = array() ) {
		$row           = self::$pending;
		self::$pending = null;
		if ( null === $row || is_wp_error( $result ) || ! $result ) {
			return $result; // A failed update changed nothing.
		}
		try {
			$id = Log::add( $row );
			if ( $id > 0 && $row['danger'] > 0 ) {
				Notify::update( $id, $row );
			}
		} catch ( \Throwable $e ) {
			unset( $e ); // The update itself went through; only its record is missing.
		}
		return $result;
	}
}
