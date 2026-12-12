<?php
/**
 * Checks the updates WordPress has found, before anyone installs them.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * When WordPress finds plugin updates, a background task downloads each one, compares it with
 * the installed copy and keeps a short result. The Plugins and Updates screens then say what
 * was found, next to the update itself. It only warns: no update is ever held back.
 *
 * Only packages from WordPress.org are downloaded ahead of time. A plugin with its own update
 * server is left alone until someone asks for its review.
 */
final class Precheck {

	const HOOK   = 'patchmark_precheck';
	const OPTION = 'patchmark_precheck';
	const LOCK   = 'patchmark_precheck_lock';

	/**
	 * Updates checked in one run, and the seconds one run may take, before the rest waits
	 * for the next run.
	 */
	const BATCH  = 5;
	const BUDGET = 90;

	/**
	 * Hooks.
	 */
	public static function register() {
		// After WordPress's own update check: its twice-daily event, and the screens that list updates.
		foreach ( array( 'wp_update_plugins', 'load-plugins.php', 'load-update-core.php', 'load-update.php' ) as $hook ) {
			add_action( $hook, array( self::class, 'schedule' ), 20, 0 );
		}
		add_action( self::HOOK, array( self::class, 'run' ) );
	}

	/**
	 * Whether updates are checked ahead of time. On until turned off.
	 *
	 * @return bool
	 */
	public static function enabled() {
		/**
		 * Filters whether available updates are checked in the background.
		 *
		 * @param bool $enabled Whether to check.
		 */
		return (bool) apply_filters( 'patchmark_precheck_enabled', '0' !== (string) get_site_option( self::OPTION, '1' ) );
	}

	/**
	 * Turns the background check on or off.
	 *
	 * @param bool $on On.
	 */
	public static function set_enabled( $on ) {
		update_site_option( self::OPTION, $on ? '1' : '0' );
		if ( ! $on ) {
			wp_clear_scheduled_hook( self::HOOK );
		}
	}

	/**
	 * Schedules a run when WordPress knows of updates that are not checked yet. Only reads
	 * the update data WordPress has already stored; never changes it.
	 *
	 * @param mixed $updates Update data, or null to read what WordPress has stored.
	 */
	public static function schedule( $updates = null ) {
		if ( null === $updates ) {
			$updates = get_site_transient( 'update_plugins' );
		}
		if ( ! is_object( $updates ) || empty( $updates->response ) || wp_next_scheduled( self::HOOK ) || ! self::enabled() ) {
			return;
		}
		try {
			if ( self::pending( $updates ) ) {
				wp_schedule_single_event( time() + 30, self::HOOK );
			}
		} catch ( \Throwable $e ) {
			unset( $e ); // Never in the way of WordPress's own update check.
		}
	}

	/**
	 * The offered updates that have no result yet: plugin file => update.
	 *
	 * @param object $updates Update data.
	 * @return array<string, object>
	 */
	private static function pending( $updates ) {
		$checks  = self::all();
		$pending = array();
		foreach ( (array) $updates->response as $file => $update ) {
			$update  = (object) $update;
			$version = isset( $update->new_version ) ? (string) $update->new_version : '';
			if ( '' === $version || '.' === dirname( (string) $file ) ) {
				continue;
			}
			$check = isset( $checks[ $file ] ) ? $checks[ $file ] : null;
			if ( null !== $check && $check['version'] === $version ) {
				// A download that failed is tried again after half a day.
				if ( 'download' !== $check['reason'] || strtotime( $check['checked'] ) > time() - 12 * HOUR_IN_SECONDS ) {
					continue;
				}
			}
			$pending[ (string) $file ] = $update;
		}
		return $pending;
	}

	/**
	 * Checks the pending updates, a few at a time.
	 *
	 * @param bool $all Whether to check everything now, as WP-CLI does.
	 * @return int How many were checked.
	 */
	public static function run( $all = false ) {
		$updates = get_site_transient( 'update_plugins' );
		if ( ! self::enabled() || get_site_transient( self::LOCK ) ) {
			return 0;
		}
		Log::install();
		if ( ! is_object( $updates ) || empty( $updates->response ) ) {
			self::forget( array() );
			return 0;
		}
		set_site_transient( self::LOCK, 1, 10 * MINUTE_IN_SECONDS );

		$done    = 0;
		$started = time();
		$pending = self::pending( $updates );
		try {
			foreach ( $pending as $file => $update ) {
				if ( ! $all && ( $done >= self::BATCH || time() - $started > self::BUDGET ) ) {
					break;
				}
				self::check( $file, $update );
				unset( $pending[ $file ] );
				++$done;
			}
			$offered = array();
			foreach ( (array) $updates->response as $file => $update ) {
				$offered[ (string) $file ] = true;
			}
			self::forget( $offered );
		} catch ( \Throwable $e ) {
			unset( $e );
		}
		delete_site_transient( self::LOCK );

		if ( $pending && ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::HOOK );
		}
		return $done;
	}

	/**
	 * Compares one offered update with the installed copy and saves the result.
	 *
	 * @param string $file   Plugin file.
	 * @param object $update The update WordPress found.
	 */
	private static function check( $file, $update ) {
		$version = (string) $update->new_version;
		$package = isset( $update->package ) ? (string) $update->package : '';
		$host    = strtolower( (string) wp_parse_url( $package, PHP_URL_HOST ) );

		$row = array(
			'plugin'  => $file,
			'version' => $version,
			'reason'  => '',
			'name'    => '',
			'danger'  => 0,
			'warn'    => 0,
			'info'    => 0,
			'data'    => array(),
		);

		/**
		 * Filters whether an update package is downloaded ahead of time. Only packages from
		 * WordPress.org are, unless this says otherwise.
		 *
		 * @param bool   $download Whether to download it.
		 * @param string $package  Package address.
		 * @param string $file     Plugin file.
		 */
		if ( '' === $package ) {
			$row['reason'] = 'package';
		} elseif ( ! apply_filters( 'patchmark_precheck_package', 'downloads.wordpress.org' === $host, $package, $file ) ) {
			$row['reason'] = 'external';
		} else {
			$report = Remote::review( $file, 'update' );
			if ( is_wp_error( $report ) ) {
				$row['reason'] = 'download';
			} else {
				$found         = Log::from_report( $report, array( 'source' => 'manual' ) );
				$row['name']   = $found['name'];
				$row['danger'] = $found['danger'];
				$row['warn']   = $found['warn'];
				$row['info']   = $found['info'];
				$row['data']   = array( 'findings' => $found['data']['findings'] );
			}
		}

		$before  = self::get( $file );
		$told    = null !== $before && $before['version'] === $version && $before['notified'];
		$mailing = $row['danger'] > 0 && ! $told && Notify::available( $row );
		self::save( $row, $told || $mailing );
	}

	/**
	 * The table's name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->base_prefix . 'patchmark_checks';
	}

	/**
	 * Saves a result, replacing the plugin's previous one.
	 *
	 * @param array $row      Result.
	 * @param bool  $notified Whether its email has been sent.
	 */
	private static function save( array $row, $notified ) {
		global $wpdb;
		$json = wp_json_encode( $row['data'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Patchmark's own table.
		$wpdb->replace(
			self::table(),
			array(
				'plugin'   => mb_substr( $row['plugin'], 0, 191 ),
				'version'  => mb_substr( $row['version'], 0, 40 ),
				'checked'  => gmdate( 'Y-m-d H:i:s' ),
				'reason'   => $row['reason'],
				'name'     => mb_substr( $row['name'], 0, 191 ),
				'danger'   => min( 65535, $row['danger'] ),
				'warn'     => min( 65535, $row['warn'] ),
				'info'     => min( 65535, $row['info'] ),
				'notified' => $notified ? 1 : 0,
				'data'     => false === $json ? '{}' : $json,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%s' )
		);
	}

	/**
	 * Every saved result, by plugin file, without the findings.
	 *
	 * @return array<string, array{plugin: string, version: string, checked: string, reason: string, name: string, danger: int, warn: int, info: int, notified: bool}>
	 */
	public static function all() {
		global $wpdb;
		if ( Log::SCHEMA !== get_site_option( Log::SCHEMA_OPTION ) ) {
			return array();
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Patchmark's own table.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT plugin, version, checked, reason, name, danger, warn, info, notified FROM %i', self::table() ), ARRAY_A );
		$out  = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$out[ (string) $row['plugin'] ] = array(
				'plugin'   => (string) $row['plugin'],
				'version'  => (string) $row['version'],
				'checked'  => (string) $row['checked'],
				'reason'   => (string) $row['reason'],
				'name'     => (string) $row['name'],
				'danger'   => (int) $row['danger'],
				'warn'     => (int) $row['warn'],
				'info'     => (int) $row['info'],
				'notified' => (bool) $row['notified'],
			);
		}
		return $out;
	}

	/**
	 * One plugin's saved result, or null.
	 *
	 * @param string $file Plugin file.
	 * @return array|null
	 */
	public static function get( $file ) {
		$all = self::all();
		return isset( $all[ $file ] ) ? $all[ $file ] : null;
	}

	/**
	 * The results that match the updates on offer right now: plugin file => what to show.
	 * A result for another version than the one offered says nothing about this update.
	 *
	 * @return array<string, array{version: string, state: string, danger: int, warn: int}>
	 */
	public static function flags() {
		$updates = get_site_transient( 'update_plugins' );
		if ( ! is_object( $updates ) || empty( $updates->response ) ) {
			return array();
		}
		$out = array();
		foreach ( self::all() as $file => $check ) {
			$offer = isset( $updates->response[ $file ] ) ? (object) $updates->response[ $file ] : null;
			if ( null === $offer || ! isset( $offer->new_version ) || (string) $offer->new_version !== $check['version'] ) {
				continue;
			}
			if ( '' !== $check['reason'] ) {
				$state = 'unchecked';
			} elseif ( $check['danger'] > 0 ) {
				$state = 'danger';
			} elseif ( $check['warn'] > 0 ) {
				$state = 'warn';
			} else {
				$state = 'clean';
			}
			$out[ $file ] = array(
				'version' => $check['version'],
				'state'   => $state,
				'danger'  => $check['danger'],
				'warn'    => $check['warn'],
			);
		}
		return $out;
	}

	/**
	 * One sentence for a flag, or '' when there is nothing to say.
	 *
	 * @param array $flag Flag from flags().
	 * @return string
	 */
	public static function sentence( array $flag ) {
		if ( ! isset( $flag['state'], $flag['danger'], $flag['warn'] ) || 'unchecked' === $flag['state'] ) {
			return '';
		}
		/* translators: %s: a verdict such as "Looks like a normal update: nothing unusual found." */
		return sprintf( __( 'Patchmark: %s', 'patchmark' ), Advice::sentence( $flag['danger'], $flag['warn'] ) );
	}

	/**
	 * Removes results for updates that are no longer on offer.
	 *
	 * @param array<string, true> $offered Plugin files with an update.
	 */
	private static function forget( array $offered ) {
		global $wpdb;
		foreach ( array_keys( self::all() ) as $file ) {
			if ( ! isset( $offered[ $file ] ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Patchmark's own table.
				$wpdb->delete( self::table(), array( 'plugin' => $file ), array( '%s' ) );
			}
		}
	}

	/**
	 * Removes every result, so the next run checks again: after an ignore rule changed.
	 */
	public static function reset() {
		global $wpdb;
		if ( Log::SCHEMA === get_site_option( Log::SCHEMA_OPTION ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Patchmark's own table.
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', self::table() ) );
		}
	}
}
