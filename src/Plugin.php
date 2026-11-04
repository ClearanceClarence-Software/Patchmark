<?php
/**
 * Starts Patchmark.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the parts that apply to this request. Nothing runs on the front end.
 */
final class Plugin {

	/**
	 * Hooks.
	 */
	public static function boot() {
		if ( is_admin() ) {
			Upload::register();
			Updates::register();
			Screen::register();
		}
		add_action( 'rest_api_init', array( Rest::class, 'register' ) );
		if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( '\WP_CLI' ) ) {
			\WP_CLI::add_command( 'patchmark', Cli::class );
		}
	}

	/**
	 * Installed plugins, with their WordPress.org slug.
	 *
	 * @return array<string, array{file: string, name: string, version: string, slug: string, folder: string}>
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
			$slug = $folder;
			foreach ( array( 'response', 'no_update' ) as $list ) {
				if ( is_object( $updates ) && isset( $updates->{$list}[ $file ]->slug ) ) {
					$slug = (string) $updates->{$list}[ $file ]->slug;
				}
			}
			$out[ $file ] = array(
				'file'    => (string) $file,
				'name'    => wp_strip_all_tags( (string) $data['Name'] ),
				'version' => (string) $data['Version'],
				'slug'    => $slug,
				'folder'  => $folder,
			);
		}
		return $out;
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
