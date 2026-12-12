<?php
/**
 * Builds the review the viewer shows, from two folders.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * One review: an installed copy (old) and the copy that would replace it (new). The same
 * report serves an uploaded zip, an update from WordPress.org, and the integrity check,
 * where "old" is WordPress.org's original and "new" is what is installed now.
 */
final class Report {

	/**
	 * Theme headers read from style.css.
	 */
	const THEME_HEADERS = array(
		'Name'        => 'Theme Name',
		'ThemeURI'    => 'Theme URI',
		'Description' => 'Description',
		'Author'      => 'Author',
		'AuthorURI'   => 'Author URI',
		'Version'     => 'Version',
		'Template'    => 'Template',
		'TextDomain'  => 'Text Domain',
		'RequiresWP'  => 'Requires at least',
		'RequiresPHP' => 'Requires PHP',
		'UpdateURI'   => 'Update URI',
	);

	/**
	 * Builds a review.
	 *
	 * @param array $args {
	 *     Review arguments.
	 *
	 *     @type string $type     plugin or theme.
	 *     @type string $mode     upload, update, versions (two downloads) or integrity.
	 *     @type string $old      Folder of the installed (or original) copy.
	 *     @type string $new      Folder of the copy that would replace it (or the installed copy).
	 *     @type string $folder   Folder name in wp-content/plugins or wp-content/themes.
	 *     @type array  $current  Header data of the old copy, when known.
	 *     @type array  $uploaded Header data of the new copy, when known.
	 * }
	 * @return array
	 */
	public static function build( array $args ) {
		$started = microtime( true );
		$args    = wp_parse_args(
			$args,
			array(
				'type'     => 'plugin',
				'mode'     => 'upload',
				'old'      => '',
				'new'      => '',
				'folder'   => '',
				'current'  => array(),
				'uploaded' => array(),
			)
		);

		$type   = 'theme' === $args['type'] ? 'theme' : 'plugin';
		$folder = (string) $args['folder'];
		// Everything in the new copy is compared. Working-copy clutter (.git, node_modules)
		// is left out of the old copy only, and only where the new copy has no such folder.
		$new = new Package( $args['new'] );
		$old = new Package( $args['old'], 'integrity' === $args['mode'] ? null : $new );

		$current  = (array) $args['current'];
		$uploaded = (array) $args['uploaded'];
		$main     = '';
		if ( 'plugin' === $type ) {
			list( $main, $installed ) = self::installed_plugin( $folder );
			// In the integrity check the old side is WordPress.org's copy, not the installed one.
			if ( ! $current && ! in_array( $args['mode'], array( 'integrity', 'versions' ), true ) ) {
				$current = $installed;
			}
			if ( ! $current ) {
				$file    = $old->main_file();
				$current = '' !== $file ? $old->plugin_data( $file ) : array();
				if ( '' === $main && '' !== $file ) {
					$main = $folder . '/' . $file;
				}
			}
			if ( ! $uploaded ) {
				$file     = $new->main_file();
				$uploaded = '' !== $file ? $new->plugin_data( $file ) : array();
			}
		} else {
			$main = $folder;
			if ( ! $current ) {
				$current = self::theme_data( $old );
			}
			if ( ! $uploaded ) {
				$uploaded = self::theme_data( $new );
			}
		}

		$cmp      = new Comparison( $old, $new );
		$review   = new Review(
			$cmp,
			$current,
			$uploaded,
			array(
				'type' => $type,
				'mode' => $args['mode'],
				'main' => $main,
			)
		);
		$payload  = $cmp->payload();
		$old_v    = isset( $current['Version'] ) ? (string) $current['Version'] : '';
		$new_v    = isset( $uploaded['Version'] ) ? (string) $uploaded['Version'] : '';
		$findings = $review->findings();
		if ( 'plugin' === $type && '' !== $folder && 'integrity' !== $args['mode'] ) {
			// Findings the owner set aside for this plugin become notes.
			$findings = Ignore::apply( $folder, $findings );
		}
		foreach ( $findings as $i => $finding ) {
			$findings[ $i ]['advice'] = Advice::of( (string) $finding['id'] );
		}
		// Where to ask the author: the plugin's forum on WordPress.org, when it is hosted there.
		$support = '';
		if ( 'plugin' === $type && '' !== $main ) {
			$known = Plugin::plugins();
			if ( isset( $known[ $main ] ) && $known[ $main ]['org'] ) {
				$support = 'https://wordpress.org/support/plugin/' . rawurlencode( $known[ $main ]['slug'] ) . '/';
			}
		}
		$api       = $review->api();
		$changelog = 'integrity' === $args['mode'] ? null : Changelog::between( $old, $new, $old_v, $new_v );

		$name = isset( $uploaded['Name'] ) && '' !== $uploaded['Name'] ? (string) $uploaded['Name'] : ( isset( $current['Name'] ) ? (string) $current['Name'] : $folder );

		return array(
			'version'   => PATCHMARK_VERSION,
			'type'      => $type,
			'mode'      => (string) $args['mode'],
			'labels'    => self::labels( (string) $args['mode'] ),
			'plugin'    => array(
				'name'       => wp_strip_all_tags( $name ),
				'folder'     => $folder,
				'oldVersion' => $old_v,
				'newVersion' => $new_v,
				'support'    => $support,
			),
			'counts'    => $cmp->counts(),
			'bytes'     => array(
				'old' => array_sum( wp_list_pluck( $old->files(), 'size' ) ),
				'new' => array_sum( wp_list_pluck( $new->files(), 'size' ) ),
			),
			'truncated' => $old->truncated() || $new->truncated(),
			'omitted'   => $payload['omitted'],
			'findings'  => $findings,
			'changelog' => $changelog,
			'api'       => $api,
			'files'     => $payload['files'],
			'headers'   => self::header_compare( $current, $uploaded, $type ),
			'ms'        => (int) round( ( microtime( true ) - $started ) * 1000 ),
		);
	}

	/**
	 * What the two sides are called on screen.
	 *
	 * @param string $mode upload, update or integrity.
	 * @return array{old: string, new: string}
	 */
	public static function labels( $mode ) {
		if ( 'integrity' === $mode ) {
			return array(
				'old' => __( 'WordPress.org', 'patchmark' ),
				'new' => __( 'Installed', 'patchmark' ),
			);
		}
		if ( 'update' === $mode ) {
			return array(
				'old' => __( 'Installed', 'patchmark' ),
				'new' => __( 'Update', 'patchmark' ),
			);
		}
		if ( 'versions' === $mode ) {
			return array(
				'old' => __( 'Before', 'patchmark' ),
				'new' => __( 'After', 'patchmark' ),
			);
		}
		return array(
			'old' => __( 'Installed', 'patchmark' ),
			'new' => __( 'Uploaded', 'patchmark' ),
		);
	}

	/**
	 * The installed plugin in a folder: main file relative to the plugins folder, and its headers.
	 *
	 * @param string $folder Folder name.
	 * @return array{0: string, 1: array}
	 */
	public static function installed_plugin( $folder ) {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		foreach ( get_plugins() as $file => $data ) {
			if ( 0 === strpos( $file, $folder . '/' ) ) {
				return array( $file, $data );
			}
		}
		return array( '', array() );
	}

	/**
	 * Theme headers from a package's style.css.
	 *
	 * @param Package $package Package.
	 * @return array
	 */
	public static function theme_data( Package $package ) {
		if ( ! $package->has( 'style.css' ) ) {
			return array();
		}
		$data = get_file_data( $package->root() . 'style.css', self::THEME_HEADERS, 'theme' );
		return array_map( 'wp_strip_all_tags', $data );
	}

	/**
	 * Header fields side by side.
	 *
	 * @param array  $current  Old header data.
	 * @param array  $uploaded New header data.
	 * @param string $type     plugin or theme.
	 * @return array<int, array{key: string, label: string, current: string, uploaded: string}>
	 */
	public static function header_compare( array $current, array $uploaded, $type = 'plugin' ) {
		$fields = array(
			'Name'        => 'theme' === $type ? __( 'Theme name', 'patchmark' ) : __( 'Plugin name', 'patchmark' ),
			'Version'     => __( 'Version', 'patchmark' ),
			'Author'      => __( 'Author', 'patchmark' ),
			'RequiresWP'  => __( 'Requires WordPress', 'patchmark' ),
			'RequiresPHP' => __( 'Requires PHP', 'patchmark' ),
		);
		if ( 'theme' === $type ) {
			$fields += array(
				'Template'    => __( 'Parent theme', 'patchmark' ),
				'Description' => __( 'Description', 'patchmark' ),
				'ThemeURI'    => __( 'Theme URI', 'patchmark' ),
				'AuthorURI'   => __( 'Author URI', 'patchmark' ),
				'UpdateURI'   => __( 'Update URI', 'patchmark' ),
				'TextDomain'  => __( 'Text domain', 'patchmark' ),
			);
		} else {
			$fields += array(
				'Description'     => __( 'Description', 'patchmark' ),
				'PluginURI'       => __( 'Plugin URI', 'patchmark' ),
				'AuthorURI'       => __( 'Author URI', 'patchmark' ),
				'UpdateURI'       => __( 'Update URI', 'patchmark' ),
				'TextDomain'      => __( 'Text domain', 'patchmark' ),
				'RequiresPlugins' => __( 'Requires plugins', 'patchmark' ),
				'Network'         => __( 'Network only', 'patchmark' ),
			);
		}

		$rows = array();
		foreach ( $fields as $key => $label ) {
			$a = isset( $current[ $key ] ) ? $current[ $key ] : '';
			$b = isset( $uploaded[ $key ] ) ? $uploaded[ $key ] : '';
			if ( is_bool( $a ) || is_bool( $b ) ) {
				$a = $a ? __( 'Yes', 'patchmark' ) : __( 'No', 'patchmark' );
				$b = $b ? __( 'Yes', 'patchmark' ) : __( 'No', 'patchmark' );
			}
			$a = trim( wp_strip_all_tags( (string) $a ) );
			$b = trim( wp_strip_all_tags( (string) $b ) );
			if ( ( '' === $a && '' === $b ) || ( 'Network' === $key && $a === $b ) ) {
				continue;
			}
			$rows[] = array(
				'key'      => $key,
				'label'    => $label,
				'current'  => $a,
				'uploaded' => $b,
			);
		}
		return $rows;
	}
}
