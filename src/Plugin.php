<?php
/**
 * Starts Patchmark.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the parts that apply to this request. Nothing runs on the front end, except the
 * recorder when WordPress installs an automatic update from there.
 */
final class Plugin {

	/**
	 * Hooks.
	 */
	public static function boot() {
		// Two filters on the upgrader; they do nothing until an update is installed.
		Recorder::register();
		// Checks the updates WordPress finds, in the background. Runs from cron.
		Precheck::register();
		Digest::register();
		if ( is_admin() ) {
			Upload::register();
			Updates::register();
			Screen::register();
			Status::register();
		}
		add_action( 'rest_api_init', array( Rest::class, 'register' ) );
		if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( '\WP_CLI' ) ) {
			\WP_CLI::add_command( 'patchmark', Cli::class );
		}
	}

	/**
	 * Installed plugins, with their WordPress.org slug.
	 *
	 * @return array<string, array{file: string, name: string, version: string, slug: string, folder: string, org: bool}>
	 */
	public static function plugins() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$updates = get_site_transient( 'update_plugins' );
		$out     = array();
		foreach ( get_plugins() as $file => $data ) {
			$folder = dirname( $file );
			if ( '.' === $folder ) {
				continue; // A single-file plugin has no folder to compare.
			}
			$slug  = $folder;
			$entry = null;
			foreach ( array( 'response', 'no_update' ) as $list ) {
				if ( is_object( $updates ) && isset( $updates->{$list}[ $file ] ) ) {
					$entry = (object) $updates->{$list}[ $file ];
				}
			}
			if ( null !== $entry && ! empty( $entry->slug ) ) {
				$slug = (string) $entry->slug;
			}
			$out[ $file ] = array(
				'file'    => (string) $file,
				'name'    => wp_strip_all_tags( (string) $data['Name'] ),
				'version' => (string) $data['Version'],
				'slug'    => $slug,
				'folder'  => $folder,
				'org'     => self::is_org( $data, $entry, is_object( $updates ) && isset( $updates->checked[ $file ] ) ),
			);
		}
		return $out;
	}

	/**
	 * Whether a plugin is hosted on WordPress.org, as far as WordPress knows. A premium plugin
	 * in a folder that happens to share its name with a WordPress.org plugin is not.
	 *
	 * @param array       $data    Plugin headers.
	 * @param object|null $entry   The plugin's entry in the update data, if it has one.
	 * @param bool        $checked Whether WordPress asked WordPress.org about this plugin.
	 * @return bool
	 */
	private static function is_org( array $data, $entry, $checked ) {
		$uri = isset( $data['UpdateURI'] ) ? trim( (string) $data['UpdateURI'] ) : '';
		if ( '' !== $uri && 'false' !== strtolower( $uri ) ) {
			$host = strtolower( (string) wp_parse_url( $uri, PHP_URL_HOST ) );
			if ( ! in_array( $host, array( 'wordpress.org', 'w.org' ), true ) && 0 !== strpos( $uri, 'w.org/' ) ) {
				return false;
			}
		} elseif ( 'false' === strtolower( $uri ) ) {
			return false;
		}
		if ( null !== $entry ) {
			if ( ! empty( $entry->id ) ) {
				return 0 === strpos( (string) $entry->id, 'w.org/plugins/' );
			}
			$host = strtolower( (string) wp_parse_url( isset( $entry->package ) ? (string) $entry->package : '', PHP_URL_HOST ) );
			return '' === $host || 'downloads.wordpress.org' === $host;
		}
		// WordPress.org was asked and didn't know the plugin. Unasked (no update check yet), assume it might.
		return ! $checked;
	}

	/**
	 * The update WordPress has found for a plugin, or null.
	 *
	 * @param string $file Plugin file.
	 * @return object|null Has package and new_version.
	 */
	public static function update_for( $file ) {
		$updates = get_site_transient( 'update_plugins' );
		if ( ! is_object( $updates ) || empty( $updates->response[ $file ] ) ) {
			return null;
		}
		$update = (object) $updates->response[ $file ];
		return empty( $update->package ) ? null : $update;
	}
}
