<?php
/**
 * Plugin Name:       Patchmark – Update Review, File Diff & Integrity Check
 * Plugin URI:        https://github.com/ClearanceClarence-Software/Patchmark
 * Description:       See exactly what a plugin or theme zip, or an update from WordPress.org, changes before it replaces the installed copy, and check installed plugins against WordPress.org.
 * Version:           1.3.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            CC Software
 * Author URI:        https://github.com/ClearanceClarence-Software
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       patchmark
 *
 * @package Patchmark
 */

defined( 'ABSPATH' ) || exit;

define( 'PATCHMARK_VERSION', '1.3.0' );
define( 'PATCHMARK_FILE', __FILE__ );
define( 'PATCHMARK_DIR', plugin_dir_path( __FILE__ ) );
define( 'PATCHMARK_URL', plugin_dir_url( __FILE__ ) );

spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'ClearanceClarence\\Patchmark\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$relative = str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) );
		$file     = PATCHMARK_DIR . 'src/' . $relative . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

register_activation_hook(
	__FILE__,
	static function () {
		ClearanceClarence\Patchmark\Log::install();
		ClearanceClarence\Patchmark\Status::activated();
		ClearanceClarence\Patchmark\Digest::sync();
	}
);
register_deactivation_hook(
	__FILE__,
	static function () {
		wp_clear_scheduled_hook( 'patchmark_precheck' );
		wp_clear_scheduled_hook( 'patchmark_digest' );
	}
);

ClearanceClarence\Patchmark\Plugin::boot();
