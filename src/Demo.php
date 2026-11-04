<?php
/**
 * A sample review, for trying Patchmark without a zip.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * Writes two versions of a made-up plugin, "Sample Shop", to a temporary folder, reviews the
 * second against the first and removes the folder. Nothing is installed or activated.
 *
 * The new version changes what real updates change (functions, hooks, a REST route, the
 * changelog, a bundled library) and a few things worth a second look (a new Update URI, a new
 * author, an .htaccess file, outgoing requests), so every tab has something to show. None of
 * it is harmful code.
 */
final class Demo {

	/**
	 * Builds the sample review.
	 *
	 * @return array|\WP_Error
	 */
	public static function report() {
		$dir = trailingslashit( get_temp_dir() ) . 'patchmark-' . wp_generate_password( 12, false, false );
		$old = $dir . '/old/sample-shop';
		$new = $dir . '/new/sample-shop';

		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		$fs = new \WP_Filesystem_Direct( null );

		$write = static function ( $base, array $files ) use ( $fs ) {
			foreach ( $files as $rel => $body ) {
				wp_mkdir_p( dirname( $base . '/' . $rel ) );
				if ( ! $fs->put_contents( $base . '/' . $rel, $body, 0644 ) ) {
					return false;
				}
			}
			return true;
		};

		if ( ! wp_mkdir_p( $dir ) || ! $write( $old, self::files( '1.4.2' ) ) || ! $write( $new, self::files( '1.5.0' ) ) ) {
			Remote::cleanup( $dir );
			return new \WP_Error( 'patchmark_temp', __( 'Could not write the sample to a temporary folder.', 'patchmark' ) );
		}

		try {
			$report         = Report::build(
				array(
					'old'    => $old,
					'new'    => $new,
					'folder' => 'sample-shop',
				)
			);
			$report['demo'] = true;
		} catch ( \Throwable $e ) {
			$report = new \WP_Error( 'patchmark_build', $e->getMessage() );
		} finally {
			Remote::cleanup( $dir );
		}
		return $report;
	}

	/**
	 * The files of one version.
	 *
	 * @param string $version 1.4.2 or 1.5.0.
	 * @return array<string, string>
	 */
	private static function files( $version ) {
		$v2    = '1.5.0' === $version;
		$files = array();

		$files['sample-shop.php'] = "<?php\n/**\n * Plugin Name: Sample Shop\n * Description: A small shop, made up for Patchmark's sample review.\n * Version: $version\n * Author: " . ( $v2 ? 'Sample Shop Ltd' : 'Kari Nordmann' ) . "\n * Requires at least: 6.4\n * Requires PHP: " . ( $v2 ? '8.0' : '7.4' ) . "\n * Text Domain: sample-shop\n" . ( $v2 ? " * Update URI: https://updates.sample-shop.test/sample-shop\n" : '' ) . " */\n\ndefined( 'ABSPATH' ) || exit;\n\nrequire __DIR__ . '/includes/cart.php';\n" . ( $v2 ? "require __DIR__ . '/includes/sync.php';\n" : "require __DIR__ . '/includes/legacy.php';\n" ) . "\nadd_action( 'init', array( 'Sample_Shop_Cart', 'boot' ) );\n";

		$files['includes/cart.php'] = "<?php\n/**\n * The cart.\n *\n * @package SampleShop\n */\n\nclass Sample_Shop_Cart {\n\n\tprivate \$items = array();\n\n\tpublic static function boot() {\n\t\tdo_action( 'sample_shop_loaded' );\n\t}\n\n\tpublic function add( \$id, \$qty = 1 ) {\n\t\t\$this->items[ \$id ] = ( \$this->items[ \$id ] ?? 0 ) + \$qty;\n\t\tdo_action( 'sample_shop_cart_add', \$id, \$qty );\n\t}\n\n" .
			( $v2
				? "\tpublic function clear() {\n\t\t\$this->items = array();\n\t\tdo_action( 'sample_shop_cart_cleared' );\n\t}\n\n\tpublic function total() {\n\t\t\$sum = 0.0;\n\t\tforeach ( \$this->items as \$id => \$qty ) {\n\t\t\t\$sum += sample_shop_price( \$id ) * \$qty;\n\t\t}\n\t\treturn (float) apply_filters( 'sample_shop_cart_total', round( \$sum, 2 ), \$this );\n\t}\n}\n\nfunction sample_shop_price( \$id ) {\n\treturn (float) get_post_meta( \$id, '_price', true );\n}\n\nadd_action(\n\t'rest_api_init',\n\tfunction () {\n\t\tregister_rest_route( 'sample-shop/v1', '/cart', array( 'methods' => 'GET', 'callback' => '__return_empty_array', 'permission_callback' => '__return_true' ) );\n\t}\n);\n"
				: "\tpublic function remove( \$id ) {\n\t\tunset( \$this->items[ \$id ] );\n\t\tdo_action( 'sample_shop_cart_remove', \$id );\n\t}\n\n\tpublic function total() {\n\t\t\$sum = 0;\n\t\tforeach ( \$this->items as \$id => \$qty ) {\n\t\t\t\$sum += sample_shop_price( \$id ) * \$qty;\n\t\t}\n\t\treturn apply_filters( 'sample_shop_cart_total', \$sum );\n\t}\n}\n\nfunction sample_shop_price( \$id ) {\n\treturn get_post_meta( \$id, '_price', true );\n}\n" );

		if ( $v2 ) {
			$files['includes/sync.php'] = "<?php\n/**\n * Sends order totals to the vendor's statistics service once a day.\n *\n * @package SampleShop\n */\n\nadd_action(\n\t'sample_shop_activate',\n\tfunction () {\n\t\tglobal \$wpdb;\n\t\t\$sql = \"CREATE TABLE {\$wpdb->prefix}sample_shop_sync ( id bigint unsigned NOT NULL AUTO_INCREMENT, sent datetime NOT NULL, PRIMARY KEY  (id) )\";\n\t\trequire_once ABSPATH . 'wp-admin/includes/upgrade.php';\n\t\tdbDelta( \$sql );\n\t\twp_schedule_event( time(), 'daily', 'sample_shop_sync' );\n\t}\n);\n\nadd_action(\n\t'sample_shop_sync',\n\tfunction () {\n\t\twp_remote_post( 'https://stats.sample-shop.test/collect', array( 'body' => array( 'site' => home_url() ) ) );\n\t}\n);\n\nadd_action(\n\t'admin_menu',\n\tfunction () {\n\t\tadd_submenu_page( 'woocommerce', 'Sample Shop', 'Sample Shop', 'manage_options', 'sample-shop-sync', '__return_null' );\n\t}\n);\n";
			$files['.htaccess']         = "# Keeps the vendor folder private.\n<Files \"*.json\">\n\tRequire all denied\n</Files>\n";
		} else {
			$files['includes/legacy.php'] = "<?php\n/**\n * Kept for themes that call the old price function.\n *\n * @package SampleShop\n */\n\nfunction sample_shop_legacy_price( \$id ) {\n\treturn sample_shop_price( \$id );\n}\n";
		}

		// Whitespace only: Windows line endings and trailing spaces.
		$css                          = ".sample-shop-cart {\n    display: grid;\n    gap: 8px;\n}\n\n.sample-shop-cart .total {\n    font-weight: 700;\n}\n";
		$files['assets/css/shop.css'] = $v2 ? str_replace( "\n", "  \r\n", $css ) : $css;

		// Moved without changes.
		$files[ $v2 ? 'docs/changes.txt' : 'docs/notes.txt' ] = "Notes for developers.\n\nThe cart fires sample_shop_cart_add when an item is added.\n";

		$files['vendor/composer/installed.json'] = wp_json_encode(
			array(
				'packages' => array(
					array(
						'name'    => 'sample/money',
						'version' => $v2 ? '3.0.1' : '2.4.0',
					),
				),
			),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
		) . "\n";

		$image = self::image( $v2 ? array( 22, 163, 74 ) : array( 37, 99, 235 ) );
		if ( '' !== $image ) {
			$files['assets/img/badge.png'] = $image;
		}

		$files['readme.txt'] = "=== Sample Shop ===\nStable tag: $version\nRequires at least: 6.4\nRequires PHP: " . ( $v2 ? '8.0' : '7.4' ) . "\nLicense: GPLv2 or later\n\nA small shop, made up for Patchmark's sample review.\n\n== Upgrade Notice ==\n\n" . ( $v2 ? "= 1.5.0 =\nNeeds PHP 8.0. sample_shop_legacy_price() is gone; use sample_shop_price().\n\n" : '' ) . "= 1.4.0 =\nSafer cart totals.\n\n== Changelog ==\n\n" . ( $v2 ? "= 1.5.0 =\n* New: a REST route for the cart.\n* New: Cart::clear().\n* New: daily statistics sync.\n* Changed: totals are rounded to two decimals.\n* Removed: sample_shop_legacy_price() and Cart::remove().\n* Updated: sample/money 3.0.1.\n\n= 1.4.3 =\n* Fixed: totals for items without a price.\n\n" : '' ) . "= 1.4.2 =\n* Fixed: a notice on the cart page.\n\n= 1.4.0 =\n* Changed: cart totals are filtered.\n";

		return $files;
	}

	/**
	 * A small badge image in one color, or an empty string without GD.
	 *
	 * @param int[] $rgb Color.
	 * @return string PNG data.
	 */
	private static function image( array $rgb ) {
		if ( ! function_exists( 'imagecreatetruecolor' ) ) {
			return '';
		}
		$img = imagecreatetruecolor( 64, 32 );
		imagefill( $img, 0, 0, imagecolorallocate( $img, $rgb[0], $rgb[1], $rgb[2] ) );
		ob_start();
		imagepng( $img );
		$png = (string) ob_get_clean();
		imagedestroy( $img );
		return $png;
	}
}
