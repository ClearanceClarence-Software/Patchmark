<?php
/**
 * The update log: one short record per plugin or theme update.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * Stores what each update changed, in a table of its own. A record holds the findings, the
 * changelog and the list of changed files, never file contents, so a row stays small.
 */
final class Log {

	/**
	 * Table layout version, saved in the SCHEMA_OPTION option.
	 */
	const SCHEMA = '2';

	const SCHEMA_OPTION = 'patchmark_db';
	const NOTIFY_OPTION = 'patchmark_notify';

	/**
	 * Records kept. Older ones are removed as new ones arrive.
	 */
	const KEEP = 500;

	/**
	 * Changed files listed per record.
	 */
	const MAX_FILES = 300;

	/**
	 * The table's name. One table for the whole network: plugins and themes are shared.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->base_prefix . 'patchmark_log';
	}

	/**
	 * Creates the table when it is missing or from an older version.
	 */
	public static function install() {
		global $wpdb;
		if ( self::SCHEMA === get_site_option( self::SCHEMA_OPTION ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				created datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				type varchar(10) NOT NULL DEFAULT 'plugin',
				slug varchar(191) NOT NULL DEFAULT '',
				name varchar(191) NOT NULL DEFAULT '',
				old_version varchar(40) NOT NULL DEFAULT '',
				new_version varchar(40) NOT NULL DEFAULT '',
				source varchar(10) NOT NULL DEFAULT 'manual',
				user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				danger smallint(5) unsigned NOT NULL DEFAULT 0,
				warn smallint(5) unsigned NOT NULL DEFAULT 0,
				info smallint(5) unsigned NOT NULL DEFAULT 0,
				files_changed int(10) unsigned NOT NULL DEFAULT 0,
				data longtext NOT NULL,
				PRIMARY KEY  (id),
				KEY created (created),
				KEY slug (slug)
			) {$charset};"
		);
		// What the background check found in each update on offer: one row per plugin.
		$checks = Precheck::table();
		dbDelta(
			"CREATE TABLE {$checks} (
				plugin varchar(191) NOT NULL DEFAULT '',
				version varchar(40) NOT NULL DEFAULT '',
				checked datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				reason varchar(12) NOT NULL DEFAULT '',
				name varchar(191) NOT NULL DEFAULT '',
				danger smallint(5) unsigned NOT NULL DEFAULT 0,
				warn smallint(5) unsigned NOT NULL DEFAULT 0,
				info smallint(5) unsigned NOT NULL DEFAULT 0,
				notified tinyint(1) unsigned NOT NULL DEFAULT 0,
				data longtext NOT NULL,
				PRIMARY KEY  (plugin)
			) {$charset};"
		);
		update_site_option( self::SCHEMA_OPTION, self::SCHEMA );
	}

	/**
	 * Whether an email is sent for each update with serious findings, both for an update on offer
	 * and for one that was installed. On until changed.
	 *
	 * @return bool
	 */
	public static function notify() {
		return 'each' === self::notify_mode();
	}

	/**
	 * How the site's admin is emailed: each (one email per update with serious findings),
	 * weekly (one summary a week) or off.
	 *
	 * @return string
	 */
	public static function notify_mode() {
		$saved = (string) get_site_option( self::NOTIFY_OPTION, '1' );
		if ( 'weekly' === $saved ) {
			return 'weekly';
		}
		return '0' === $saved ? 'off' : 'each';
	}

	/**
	 * Sets how the site's admin is emailed.
	 *
	 * @param bool|string $mode each, weekly or off; true and false mean each and off.
	 */
	public static function set_notify( $mode ) {
		if ( 'weekly' === $mode ) {
			$save = 'weekly';
		} else {
			$save = ( true === $mode || 'each' === $mode ) ? '1' : '0';
		}
		update_site_option( self::NOTIFY_OPTION, $save );
		Digest::sync();
	}

	/**
	 * The updates recorded since a moment, oldest first, for the weekly summary.
	 *
	 * @param int $since Unix time.
	 * @return array[] Records as query() lists them, each with "serious".
	 */
	public static function since( $since ) {
		global $wpdb;
		if ( self::SCHEMA !== get_site_option( self::SCHEMA_OPTION ) ) {
			return array();
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Patchmark's own table.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT id, created, type, slug, name, old_version, new_version, source, user_id, danger, warn, info, files_changed FROM %i WHERE created >= %s ORDER BY id ASC LIMIT 200',
				self::table(),
				gmdate( 'Y-m-d H:i:s', (int) $since )
			),
			ARRAY_A
		);
		$out  = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$item            = self::shape( $row );
			$item['serious'] = $item['danger'] > 0;
			$out[]           = $item;
		}
		return $out;
	}

	/**
	 * Turns a review into a record: the same findings, without any file contents.
	 *
	 * @param array $report  Review from Report::build().
	 * @param array $context {
	 *     How the update happened.
	 *
	 *     @type string $source auto, manual, cli or upload.
	 *     @type int    $user   User who ran it, or 0.
	 *     @type string $org    WordPress.org slug, or '' when the plugin is not from there.
	 * }
	 * @return array Row for add().
	 */
	public static function from_report( array $report, array $context ) {
		$count = array(
			'danger' => 0,
			'warn'   => 0,
			'info'   => 0,
		);

		$findings = array();
		foreach ( $report['findings'] as $finding ) {
			if ( isset( $count[ $finding['severity'] ] ) ) {
				++$count[ $finding['severity'] ];
			}
			$refs = array();
			foreach ( array_slice( $finding['refs'], 0, 6 ) as $ref ) {
				$refs[] = array(
					'path'  => isset( $ref['path'] ) ? (string) $ref['path'] : '',
					'lines' => isset( $ref['lines'] ) ? array_slice( array_map( 'intval', (array) $ref['lines'] ), 0, 5 ) : array(),
					'label' => isset( $ref['label'] ) ? (string) $ref['label'] : '',
				);
			}
			$findings[] = array(
				'severity' => (string) $finding['severity'],
				'id'       => (string) $finding['id'],
				'title'    => (string) $finding['title'],
				'detail'   => (string) $finding['detail'],
				'advice'   => isset( $finding['advice'] ) ? (string) $finding['advice'] : '',
				'refs'     => $refs,
				'more'     => max( 0, count( $finding['refs'] ) - count( $refs ) ) + (int) $finding['more'],
			);
		}

		$files = array();
		foreach ( $report['files'] as $file ) {
			if ( 'unchanged' === $file['status'] ) {
				continue;
			}
			$files[] = array(
				'path'   => (string) $file['path'],
				'status' => (string) $file['status'],
			);
		}
		$changed = count( $files );

		$changelog = null;
		if ( ! empty( $report['changelog']['entries'] ) ) {
			$entries = array();
			foreach ( array_slice( $report['changelog']['entries'], 0, 10 ) as $entry ) {
				$entries[] = array(
					'version' => (string) $entry['version'],
					'lines'   => array_slice( wp_list_pluck( (array) $entry['lines'], 'text' ), 0, 30 ),
				);
			}
			$changelog = array(
				'entries' => $entries,
				'notice'  => (string) $report['changelog']['notice'],
			);
		}

		return array(
			'type'          => 'theme' === $report['type'] ? 'theme' : 'plugin',
			'slug'          => (string) $report['plugin']['folder'],
			'name'          => (string) $report['plugin']['name'],
			'old_version'   => (string) $report['plugin']['oldVersion'],
			'new_version'   => (string) $report['plugin']['newVersion'],
			'source'        => in_array( $context['source'], array( 'auto', 'manual', 'cli', 'upload' ), true ) ? $context['source'] : 'manual',
			'user_id'       => isset( $context['user'] ) ? (int) $context['user'] : 0,
			'danger'        => $count['danger'],
			'warn'          => $count['warn'],
			'info'          => $count['info'],
			'files_changed' => $changed,
			'data'          => array(
				'counts'    => $report['counts'],
				'findings'  => $findings,
				'files'     => array_slice( $files, 0, self::MAX_FILES ),
				'filesMore' => max( 0, $changed - self::MAX_FILES ),
				'changelog' => $changelog,
				'truncated' => ! empty( $report['truncated'] ),
				'org'       => isset( $context['org'] ) ? (string) $context['org'] : '',
			),
		);
	}

	/**
	 * Saves a record and removes the oldest ones past the limit.
	 *
	 * @param array $row Row from from_report().
	 * @return int The record's ID, or 0 when it could not be saved.
	 */
	public static function add( array $row ) {
		global $wpdb;
		self::install();

		$json = wp_json_encode( $row['data'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Patchmark's own table.
		$saved = $wpdb->insert(
			self::table(),
			array(
				'created'       => gmdate( 'Y-m-d H:i:s' ),
				'type'          => $row['type'],
				'slug'          => mb_substr( $row['slug'], 0, 191 ),
				'name'          => mb_substr( $row['name'], 0, 191 ),
				'old_version'   => mb_substr( $row['old_version'], 0, 40 ),
				'new_version'   => mb_substr( $row['new_version'], 0, 40 ),
				'source'        => $row['source'],
				'user_id'       => $row['user_id'],
				'danger'        => min( 65535, $row['danger'] ),
				'warn'          => min( 65535, $row['warn'] ),
				'info'          => min( 65535, $row['info'] ),
				'files_changed' => $row['files_changed'],
				'data'          => false === $json ? '{}' : $json,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%s' )
		);
		if ( ! $saved ) {
			return 0;
		}
		$id = (int) $wpdb->insert_id;
		self::prune();
		return $id;
	}

	/**
	 * Removes the oldest records past the limit.
	 */
	public static function prune() {
		global $wpdb;
		/**
		 * Filters how many update records are kept.
		 *
		 * @param int $keep Records.
		 */
		$keep = max( 1, (int) apply_filters( 'patchmark_log_keep', self::KEEP ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Patchmark's own table.
		$cutoff = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i ORDER BY id DESC LIMIT 1 OFFSET %d', self::table(), $keep ) );
		if ( $cutoff > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Patchmark's own table.
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE id <= %d', self::table(), $cutoff ) );
		}
	}

	/**
	 * A page of records, newest first, without their details.
	 *
	 * @param int $page     Page, from 1.
	 * @param int $per_page Records per page.
	 * @return array{items: array[], total: int, serious: int, auto: int} The page, and counts for the whole log.
	 */
	public static function query( $page = 1, $per_page = 20 ) {
		global $wpdb;
		if ( self::SCHEMA !== get_site_option( self::SCHEMA_OPTION ) ) {
			return array(
				'items'   => array(),
				'total'   => 0,
				'serious' => 0,
				'auto'    => 0,
			);
		}
		$per_page = max( 1, min( 100, (int) $per_page ) );
		$offset   = ( max( 1, (int) $page ) - 1 ) * $per_page;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Patchmark's own table; a log is read fresh.
		$rows    = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT id, created, type, slug, name, old_version, new_version, source, user_id, danger, warn, info, files_changed FROM %i ORDER BY id DESC LIMIT %d OFFSET %d',
				self::table(),
				$per_page,
				$offset
			),
			ARRAY_A
		);
		$total   = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', self::table() ) );
		$serious = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE danger > 0', self::table() ) );
		$auto    = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE source = %s', self::table(), 'auto' ) );
		// phpcs:enable
		return array(
			'items'   => array_map( array( self::class, 'shape' ), is_array( $rows ) ? $rows : array() ),
			'total'   => $total,
			'serious' => $serious,
			'auto'    => $auto,
		);
	}

	/**
	 * One record with its details, or null.
	 *
	 * @param int $id Record ID.
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;
		if ( self::SCHEMA !== get_site_option( self::SCHEMA_OPTION ) ) {
			return null;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Patchmark's own table.
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::table(), (int) $id ), ARRAY_A );
		if ( ! is_array( $row ) ) {
			return null;
		}
		$data          = json_decode( (string) $row['data'], true );
		$out           = self::shape( $row );
		$out['detail'] = is_array( $data ) ? $data : array();
		return $out;
	}

	/**
	 * A row as the viewer and WP-CLI read it.
	 *
	 * @param array $row Database row.
	 * @return array
	 */
	private static function shape( array $row ) {
		$user = (int) $row['user_id'] > 0 ? get_userdata( (int) $row['user_id'] ) : false;
		return array(
			'id'         => (int) $row['id'],
			// Stored in GMT; the "Z" lets the browser show it in the reader's own time zone.
			'created'    => str_replace( ' ', 'T', (string) $row['created'] ) . 'Z',
			'type'       => (string) $row['type'],
			'slug'       => (string) $row['slug'],
			'name'       => (string) $row['name'],
			'oldVersion' => (string) $row['old_version'],
			'newVersion' => (string) $row['new_version'],
			'source'     => (string) $row['source'],
			'user'       => $user ? (string) $user->display_name : '',
			'danger'     => (int) $row['danger'],
			'warn'       => (int) $row['warn'],
			'info'       => (int) $row['info'],
			'files'      => (int) $row['files_changed'],
		);
	}

	/**
	 * Removes every record.
	 */
	public static function clear() {
		global $wpdb;
		if ( self::SCHEMA === get_site_option( self::SCHEMA_OPTION ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Patchmark's own table.
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', self::table() ) );
		}
	}

	/**
	 * Removes the tables and the options, when the plugin is deleted.
	 */
	public static function drop() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Patchmark's own table, on uninstall.
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', self::table() ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Patchmark's own table, on uninstall.
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->base_prefix . 'patchmark_checks' ) );
		delete_site_option( self::SCHEMA_OPTION );
		delete_site_option( self::NOTIFY_OPTION );
		delete_site_option( 'patchmark_precheck' );
		delete_site_option( 'patchmark_ignored' );
		delete_site_transient( 'patchmark_precheck_lock' );
		wp_clear_scheduled_hook( 'patchmark_precheck' );
		wp_clear_scheduled_hook( 'patchmark_digest' );
		delete_site_option( 'patchmark_welcome' );
	}
}
