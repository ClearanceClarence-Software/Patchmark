<?php
/**
 * WP-CLI commands.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

use WP_CLI;

defined( 'ABSPATH' ) || exit;

/**
 * Reviews plugin and theme changes from the command line, for deploy scripts and CI.
 *
 * ## EXAMPLES
 *
 *     # Compare the installed copy of a plugin with a zip.
 *     $ wp patchmark diff woocommerce ~/woocommerce.9.4.0.zip
 *
 *     # Review the update WordPress has found, and fail on serious findings.
 *     $ wp patchmark update akismet
 *
 *     # Check every installed plugin against WordPress.org's checksums.
 *     $ wp patchmark check --all
 */
final class Cli {

	/**
	 * Temporary folders to remove when the command ends.
	 *
	 * @var string[]
	 */
	private $temp = array();

	/**
	 * Compares two copies of a plugin or theme.
	 *
	 * Each side is a folder, a zip, or the folder name of an installed plugin or theme.
	 *
	 * ## OPTIONS
	 *
	 * <old>
	 * : The copy you have now.
	 *
	 * <new>
	 * : The copy that would replace it.
	 *
	 * [--type=<type>]
	 * : plugin or theme. Defaults to theme when the new copy has a style.css with a Theme Name and no plugin header.
	 *
	 * [--format=<format>]
	 * : How to print the review.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - markdown
	 * ---
	 *
	 * [--fail-on=<severity>]
	 * : Exit with status 1 when there are findings this serious or worse.
	 * ---
	 * default: danger
	 * options:
	 *   - danger
	 *   - warn
	 *   - none
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp patchmark diff ./build/my-plugin ./dist/my-plugin.zip --format=markdown > review.md
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Options.
	 */
	public function diff( $args, $assoc_args ) {
		$old    = $this->resolve( $args[0], isset( $assoc_args['type'] ) ? $assoc_args['type'] : '' );
		$new    = $this->resolve( $args[1], isset( $assoc_args['type'] ) ? $assoc_args['type'] : '' );
		$type   = isset( $assoc_args['type'] ) ? $assoc_args['type'] : self::guess_type( $new );
		$folder = is_dir( WP_PLUGIN_DIR . '/' . basename( $old ) ) || is_dir( get_theme_root() . '/' . basename( $old ) ) ? basename( $old ) : basename( $new );

		$report = Report::build(
			array(
				'type'   => 'theme' === $type ? 'theme' : 'plugin',
				'mode'   => 'upload',
				'old'    => $old,
				'new'    => $new,
				'folder' => $folder,
			)
		);
		$this->cleanup();
		$this->output( $report, $assoc_args );
	}

	/**
	 * Reviews the update WordPress has found for an installed plugin.
	 *
	 * ## OPTIONS
	 *
	 * <plugin>
	 * : Plugin folder or file, such as akismet or akismet/akismet.php.
	 *
	 * [--format=<format>]
	 * : How to print the review.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - markdown
	 * ---
	 *
	 * [--fail-on=<severity>]
	 * : Exit with status 1 when there are findings this serious or worse.
	 * ---
	 * default: danger
	 * options:
	 *   - danger
	 *   - warn
	 *   - none
	 * ---
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Options.
	 */
	public function update( $args, $assoc_args ) {
		wp_update_plugins();
		$report = Remote::review( $this->plugin_file( $args[0] ), 'update' );
		if ( is_wp_error( $report ) ) {
			WP_CLI::error( $report->get_error_message() );
		}
		$this->output( $report, $assoc_args );
	}

	/**
	 * Checks installed plugins against WordPress.org's checksums.
	 *
	 * Unlike `wp plugin verify-checksums`, this also lists the files that were added, and
	 * --diff shows what changed in them.
	 *
	 * ## OPTIONS
	 *
	 * [<plugin>...]
	 * : Plugin folders or files.
	 *
	 * [--all]
	 * : Check every installed plugin.
	 *
	 * [--diff]
	 * : For each changed plugin, compare with WordPress.org's zip and print the review.
	 *
	 * [--format=<format>]
	 * : How to print the results.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 * ---
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Options.
	 */
	public function check( $args, $assoc_args ) {
		$files = ! empty( $assoc_args['all'] ) ? array_keys( Plugin::plugins() ) : array_map( array( $this, 'plugin_file' ), $args );
		if ( ! $files ) {
			WP_CLI::error( 'Name a plugin, or use --all.' );
		}

		$rows    = array();
		$results = array();
		$changed = 0;
		foreach ( $files as $file ) {
			$result = Integrity::check( $file );
			if ( is_wp_error( $result ) ) {
				$rows[] = array(
					'plugin'  => $file,
					'version' => '',
					'status'  => 'error',
					'detail'  => $result->get_error_message(),
				);
				continue;
			}
			$results[] = $result;
			if ( 'changed' === $result['status'] ) {
				++$changed;
			}
			$rows[] = array(
				'plugin'  => $file,
				'version' => $result['version'],
				'status'  => $result['status'],
				'detail'  => 'changed' === $result['status']
					? sprintf( '%d modified, %d added, %d missing', count( $result['modified'] ), count( $result['added'] ), count( $result['missing'] ) )
					: $result['message'],
			);
		}

		if ( isset( $assoc_args['format'] ) && 'json' === $assoc_args['format'] ) {
			WP_CLI::line( (string) wp_json_encode( $results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
		} else {
			WP_CLI\Utils\format_items( 'table', $rows, array( 'plugin', 'version', 'status', 'detail' ) );
			foreach ( $results as $result ) {
				if ( 'changed' !== $result['status'] ) {
					continue;
				}
				WP_CLI::line( '' );
				WP_CLI::line( WP_CLI::colorize( '%Y' . $result['name'] . ' ' . $result['version'] . '%n' ) );
				foreach ( array( 'modified', 'added', 'missing' ) as $group ) {
					foreach ( $result[ $group ] as $path ) {
						WP_CLI::line( sprintf( '  %-9s %s', $group, $path ) );
					}
				}
				if ( ! empty( $assoc_args['diff'] ) ) {
					$report = Remote::review( $result['file'], 'original' );
					if ( is_wp_error( $report ) ) {
						WP_CLI::warning( $report->get_error_message() );
					} else {
						WP_CLI::line( '' );
						WP_CLI::line( Markdown::report( $report, true ) );
					}
				}
			}
		}

		if ( $changed ) {
			WP_CLI::halt( 1 );
		}
	}

	/**
	 * Prints a review and sets the exit status.
	 *
	 * @param array $report     Review.
	 * @param array $assoc_args Options.
	 */
	private function output( array $report, array $assoc_args ) {
		$format = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';
		$fail   = isset( $assoc_args['fail-on'] ) ? $assoc_args['fail-on'] : 'danger';

		if ( 'json' === $format ) {
			foreach ( $report['files'] as &$file ) {
				unset( $file['old'], $file['new'], $file['oldImage'], $file['newImage'] );
			}
			unset( $file );
			WP_CLI::line( (string) wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
		} elseif ( 'markdown' === $format ) {
			WP_CLI::line( Markdown::report( $report, true ) );
		} else {
			$c = $report['counts'];
			WP_CLI::line(
				sprintf(
					'%s %s → %s: %d added, %d modified, %d removed, %d renamed, %d unchanged',
					$report['plugin']['name'],
					'' !== $report['plugin']['oldVersion'] ? $report['plugin']['oldVersion'] : '?',
					'' !== $report['plugin']['newVersion'] ? $report['plugin']['newVersion'] : '?',
					$c['added'],
					$c['modified'] + $c['whitespace'],
					$c['removed'],
					$c['renamed'],
					$c['unchanged']
				)
			);
			if ( $report['findings'] ) {
				$rows = array();
				foreach ( $report['findings'] as $finding ) {
					$rows[] = array(
						'severity' => $finding['severity'],
						'finding'  => $finding['title'],
						'files'    => implode( ', ', array_slice( wp_list_pluck( $finding['refs'], 'path' ), 0, 3 ) ),
					);
				}
				WP_CLI\Utils\format_items( 'table', $rows, array( 'severity', 'finding', 'files' ) );
			} else {
				WP_CLI::success( 'Nothing unusual found.' );
			}
		}

		$severities = wp_list_pluck( $report['findings'], 'severity' );
		$serious    = in_array( 'danger', $severities, true ) || ( 'warn' === $fail && in_array( 'warn', $severities, true ) );
		if ( 'none' !== $fail && $serious ) {
			WP_CLI::halt( 1 );
		}
	}

	/**
	 * A folder for one side of diff.
	 *
	 * @param string $arg  Folder, zip, or installed plugin or theme folder name.
	 * @param string $type plugin or theme, when given.
	 * @return string
	 */
	private function resolve( $arg, $type ) {
		if ( is_dir( $arg ) ) {
			return untrailingslashit( (string) realpath( $arg ) );
		}
		if ( is_file( $arg ) && preg_match( '/\.zip$/i', $arg ) ) {
			$unpacked = Remote::unpack_file( (string) realpath( $arg ) );
			if ( is_wp_error( $unpacked ) ) {
				WP_CLI::error( $unpacked->get_error_message() );
			}
			$this->temp[] = $unpacked['dir'];
			return $unpacked['folder'];
		}
		$name = basename( dirname( $arg . '/x' ) );
		if ( 'theme' !== $type && is_dir( WP_PLUGIN_DIR . '/' . $name ) ) {
			return WP_PLUGIN_DIR . '/' . $name;
		}
		if ( 'plugin' !== $type && is_dir( get_theme_root() . '/' . $name ) ) {
			return get_theme_root() . '/' . $name;
		}
		WP_CLI::error( sprintf( 'Not a folder, a zip, or an installed plugin or theme: %s', $arg ) );
		return '';
	}

	/**
	 * Plugin file from a folder name or file.
	 *
	 * @param string $arg Argument.
	 * @return string
	 */
	private function plugin_file( $arg ) {
		$plugins = Plugin::plugins();
		if ( isset( $plugins[ $arg ] ) ) {
			return $arg;
		}
		foreach ( $plugins as $file => $plugin ) {
			if ( $plugin['folder'] === $arg || $plugin['slug'] === $arg ) {
				return $file;
			}
		}
		WP_CLI::error( sprintf( 'Plugin not installed: %s', $arg ) );
		return '';
	}

	/**
	 * Theme or plugin, from what is in the folder.
	 *
	 * @param string $dir Folder.
	 * @return string
	 */
	private static function guess_type( $dir ) {
		$package = new Package( $dir );
		if ( '' !== $package->main_file() ) {
			return 'plugin';
		}
		$theme = Report::theme_data( $package );
		return ! empty( $theme['Name'] ) ? 'theme' : 'plugin';
	}

	/**
	 * Removes temporary folders.
	 */
	private function cleanup() {
		foreach ( $this->temp as $dir ) {
			Remote::cleanup( $dir );
		}
		$this->temp = array();
	}
}
