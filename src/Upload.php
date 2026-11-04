<?php
/**
 * The "already installed" screen for uploaded plugin and theme zips.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * When a zip is uploaded for a plugin or theme that is already installed, WordPress unpacks
 * it, notices the folder exists, deletes the unpacked files and shows a comparison table. The
 * review is built in the short window while both copies are on disk, kept for the rest of the
 * request, and handed to the viewer with the table.
 */
final class Upload {

	/**
	 * The review built during this request.
	 *
	 * @var array|null
	 */
	private static $report = null;

	/**
	 * Hooks.
	 */
	public static function register() {
		// Late, so a plugin that renames the unpacked folder (common for GitHub zips) has run.
		add_filter( 'upgrader_source_selection', array( self::class, 'capture' ), 999, 4 );
		add_filter( 'install_plugin_overwrite_comparison', array( self::class, 'render_plugin' ), 10, 3 );
		add_filter( 'install_theme_overwrite_comparison', array( self::class, 'render_theme' ), 10, 3 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'styles' ) );
	}

	/**
	 * The stylesheet, on the upload screens only.
	 *
	 * @param string $hook_suffix Screen.
	 */
	public static function styles( $hook_suffix ) {
		// Only reads which screen this is; nothing is changed, so there is no nonce to check.
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'update.php' === $hook_suffix && in_array( $action, array( 'upload-plugin', 'upload-theme' ), true ) ) {
			Assets::style();
		}
	}

	/**
	 * Runs after the zip is unpacked and before WordPress finds that the folder exists.
	 *
	 * @param string|\WP_Error $source        Unpacked folder.
	 * @param string           $remote_source Working folder.
	 * @param \WP_Upgrader     $upgrader      Upgrader.
	 * @param array            $hook_extra    Context.
	 * @return string|\WP_Error Unchanged.
	 */
	public static function capture( $source, $remote_source, $upgrader, $hook_extra = array() ) {
		global $wp_filesystem;

		if ( is_wp_error( $source ) || ! $wp_filesystem || empty( $hook_extra['action'] ) || 'install' !== $hook_extra['action'] ) {
			return $source;
		}
		$type = isset( $hook_extra['type'] ) ? $hook_extra['type'] : '';
		if ( ! ( 'plugin' === $type && $upgrader instanceof \Plugin_Upgrader ) && ! ( 'theme' === $type && $upgrader instanceof \Theme_Upgrader ) ) {
			return $source;
		}
		// After "Replace current with uploaded" the comparison screen is not shown again.
		if ( isset( $upgrader->skin->overwrite ) && '' !== (string) $upgrader->skin->overwrite ) {
			return $source;
		}

		// The same local path WordPress's own package check reads from.
		$local     = str_replace( $wp_filesystem->wp_content_dir(), trailingslashit( WP_CONTENT_DIR ), untrailingslashit( (string) $source ) );
		$folder    = basename( $local );
		$installed = ( 'theme' === $type ? get_theme_root() : WP_PLUGIN_DIR ) . '/' . $folder;
		if ( ! is_dir( $local ) || ! is_dir( $installed ) ) {
			return $source; // A single-file package, or a fresh install: no comparison screen.
		}

		try {
			self::$report = Report::build(
				array(
					'type'     => $type,
					'mode'     => 'upload',
					'old'      => $installed,
					'new'      => $local,
					'folder'   => $folder,
					'uploaded' => 'plugin' === $type ? (array) $upgrader->new_plugin_data : array(),
				)
			);
		} catch ( \Throwable $e ) {
			// The review is a courtesy: it must never stand in the way of the upload itself.
			self::$report = array( 'error' => $e->getMessage() );
		}

		return $source;
	}

	/**
	 * The plugin screen.
	 *
	 * @param string $table    Table HTML from WordPress.
	 * @param array  $current  Installed header data.
	 * @param array  $uploaded Uploaded header data.
	 * @return string
	 */
	public static function render_plugin( $table, $current, $uploaded ) {
		return self::render( self::header_rows( (string) $table, (array) $current, (array) $uploaded ) );
	}

	/**
	 * The theme screen.
	 *
	 * @param string    $table    Table HTML from WordPress.
	 * @param \WP_Theme $current  Installed theme.
	 * @param array     $uploaded Uploaded header data.
	 * @return string
	 */
	public static function render_theme( $table, $current, $uploaded ) {
		return self::render( (string) $table );
	}

	/**
	 * Adds the viewer under WordPress's table.
	 *
	 * @param string $table Table HTML.
	 * @return string
	 */
	private static function render( $table ) {
		if ( null === self::$report ) {
			return $table;
		}

		if ( isset( self::$report['error'] ) ) {
			return $table . '<div class="notice notice-warning inline"><p>' . esc_html(
				sprintf(
					/* translators: %s: error message. */
					__( 'Patchmark could not compare the files: %s', 'patchmark' ),
					self::$report['error']
				)
			) . '</p></div>';
		}

		Assets::script( 'review', self::$report );

		$c       = self::$report['counts'];
		$changed = $c['added'] + $c['removed'] + $c['renamed'] + $c['modified'];
		$summary = sprintf(
			/* translators: 1: changed files, 2: unchanged files, 3: findings. */
			__( '%1$d files changed, %2$d unchanged, %3$d findings. Turn on JavaScript to see the details.', 'patchmark' ),
			$changed,
			$c['unchanged'],
			count( self::$report['findings'] )
		);

		return $table . Assets::mount( __( 'Loading the comparison…', 'patchmark' ) ) . '<noscript><p>' . esc_html( $summary ) . '</p></noscript>';
	}

	/**
	 * Header fields WordPress leaves out of its plugin table, added to it. This is what shows
	 * when the viewer can't run.
	 *
	 * @param string $table    Table HTML.
	 * @param array  $current  Installed header data.
	 * @param array  $uploaded Uploaded header data.
	 * @return string
	 */
	private static function header_rows( $table, array $current, array $uploaded ) {
		$rows = '';
		foreach ( Report::header_compare( $current, $uploaded, 'plugin' ) as $row ) {
			if ( in_array( $row['key'], array( 'Name', 'Version', 'Author', 'RequiresWP', 'RequiresPHP' ), true ) ) {
				continue; // Already in WordPress's table.
			}
			$rows .= sprintf(
				'<tr><td class="name-label">%s</td><td>%s</td><td%s>%s</td></tr>',
				esc_html( $row['label'] ),
				esc_html( '' !== $row['current'] ? $row['current'] : '-' ),
				$row['current'] !== $row['uploaded'] ? ' class="warning"' : '',
				esc_html( '' !== $row['uploaded'] ? $row['uploaded'] : '-' )
			);
		}

		$pos = strrpos( $table, '</tbody>' );
		if ( '' === $rows || false === $pos ) {
			return $table;
		}
		return substr_replace( $table, $rows . '</tbody>', $pos, strlen( '</tbody>' ) );
	}
}
