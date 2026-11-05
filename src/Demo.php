<?php
/**
 * A sample review, for trying Patchmark without a zip.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * Writes two versions of a made-up plugin, "Sample Shop" 2.3.4 and 3.0.0, to a temporary folder, reviews the
 * second against the first and removes the folder. Nothing is installed or activated.
 *
 * The new version changes what a real major update changes (renamed and removed functions,
 * hooks and shortcodes, a new block and REST route, libraries, a long changelog) and adds the
 * things Patchmark exists to catch: a new Update URI and author, a support account with
 * administrator rights, a granted capability, outgoing requests and browser beacons, a
 * scheduled event and a new table. It is written to a temporary folder only; none of it runs.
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

		if ( ! wp_mkdir_p( $dir ) || ! $write( $old, self::files( '2.3.4' ) ) || ! $write( $new, self::files( '3.0.0' ) ) ) {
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
	 * @param string $version 2.3.4 or 3.0.0.
	 * @return array<string, string>
	 */
	private static function files( $version ) {
		$v3    = '3.0.0' === $version;
		$files = array();

		// Main file: new author, a higher PHP and WordPress requirement, a required plugin and
		// an Update URI that moves updates away from WordPress.org.
		$files['sample-shop.php'] = "<?php\n/**\n * Plugin Name: Sample Shop\n * Plugin URI: https://sample-shop.test/\n * Description: A small shop, made up for Patchmark's sample review.\n * Version: $version\n * Author: " . ( $v3 ? 'Sample Shop Ltd' : 'Kari Nordmann' ) . "\n * Author URI: " . ( $v3 ? 'https://sample-shop.test/company/' : 'https://kari.test/' ) . "\n * Requires at least: " . ( $v3 ? '6.6' : '6.2' ) . "\n * Requires PHP: " . ( $v3 ? '8.1' : '7.4' ) . "\n * Text Domain: sample-shop\n" . ( $v3 ? " * Requires Plugins: woocommerce\n * Update URI: https://updates.sample-shop.test/sample-shop\n" : '' ) . " */\n\ndefined( 'ABSPATH' ) || exit;\n\ndefine( 'SAMPLE_SHOP_VERSION', '$version' );\n\nrequire __DIR__ . '/includes/functions.php';\nrequire __DIR__ . '/includes/class-cart.php';\nrequire __DIR__ . '/includes/class-orders.php';\nrequire __DIR__ . '/includes/shortcodes.php';\nrequire __DIR__ . '/includes/rest.php';\n" . ( $v3 ? "require __DIR__ . '/includes/sync.php';\nrequire __DIR__ . '/includes/support.php';\n" : '' ) . "require __DIR__ . '/admin/settings.php';\n\nadd_action( 'init', array( 'Sample_Shop_Cart', 'boot' ) );\n" . ( $v3 ? "add_action( 'init', function () {\n\tregister_block_type( __DIR__ . '/blocks/cart' );\n} );\n" : '' );

		// The cart: a method removed, one added, a new hook, and long unchanged stretches that fold.
		$doc = '';
		foreach ( array( 'items', 'coupons', 'shipping', 'fees' ) as $part ) {
			$doc .= "\n\t/**\n\t * Returns the $part in the cart.\n\t *\n\t * @return array\n\t */\n\tpublic function get_$part() {\n\t\treturn \$this->$part;\n\t}\n";
		}
		$files['includes/class-cart.php'] = "<?php\n/**\n * The cart.\n *\n * @package SampleShop\n */\n\nclass Sample_Shop_Cart {\n\n\tprivate \$items = array();\n\tprivate \$coupons = array();\n\tprivate \$shipping = array();\n\tprivate \$fees = array();\n\n\tpublic static function boot() {\n\t\tdo_action( 'sample_shop_loaded', SAMPLE_SHOP_VERSION );\n\t}\n$doc\n\tpublic function add( \$id, \$qty = 1 ) {\n\t\t\$this->items[ \$id ] = ( \$this->items[ \$id ] ?? 0 ) + \$qty;\n\t\tdo_action( 'sample_shop_cart_add', \$id, \$qty );\n\t}\n\n" .
			( $v3
				? "\tpublic function clear() {\n\t\t\$this->items = array();\n\t\tdo_action( 'sample_shop_cart_cleared', \$this );\n\t}\n\n\tpublic function total(): float {\n\t\t\$sum = 0.0;\n\t\tforeach ( \$this->items as \$id => \$qty ) {\n\t\t\t\$sum += sample_shop_price( \$id ) * \$qty;\n\t\t}\n\t\t\$sum += sample_shop_tax( \$sum );\n\t\treturn (float) apply_filters( 'sample_shop_cart_total', round( \$sum, 2 ), \$this );\n\t}\n"
				: "\tpublic function remove( \$id ) {\n\t\tunset( \$this->items[ \$id ] );\n\t\tdo_action( 'sample_shop_cart_remove', \$id );\n\t}\n\n\tpublic function total() {\n\t\t\$sum = 0;\n\t\tforeach ( \$this->items as \$id => \$qty ) {\n\t\t\t\$sum += sample_shop_price( \$id ) * \$qty;\n\t\t}\n\t\treturn apply_filters( 'sample_shop_cart_total', \$sum );\n\t}\n" ) .
			"\n\tpublic function count() {\n\t\treturn array_sum( \$this->items );\n\t}\n}\n";

		// Orders: a renamed method and a renamed hook, which break code that used the old names.
		$files['includes/class-orders.php'] = "<?php\n/**\n * Orders.\n *\n * @package SampleShop\n */\n\nclass Sample_Shop_Orders {\n\n\tpublic static function register() {\n\t\tregister_post_type( 'sample_order', array( 'public' => false, 'label' => 'Orders' ) );\n\t}\n\n\tpublic function create( Sample_Shop_Cart \$cart ) {\n\t\t\$id = wp_insert_post( array( 'post_type' => 'sample_order', 'post_status' => 'publish' ) );\n\t\tupdate_post_meta( \$id, '_total', \$cart->total() );\n\t\tdo_action( '" . ( $v3 ? 'sample_shop_order_placed' : 'sample_shop_order_created' ) . "', \$id, \$cart );\n\t\treturn \$id;\n\t}\n\n\tpublic function " . ( $v3 ? 'get_status' : 'status' ) . "( \$id ) {\n\t\treturn get_post_meta( \$id, '_status', true ) ?: 'pending';\n\t}\n}\n\nadd_action( 'init', array( 'Sample_Shop_Orders', 'register' ) );\n";

		$files['includes/functions.php'] = "<?php\n/**\n * Helpers.\n *\n * @package SampleShop\n */\n\nfunction sample_shop_price( \$id ) {\n\treturn (float) get_post_meta( \$id, '_price', true );\n}\n\nfunction sample_shop_format_price( \$amount ) {\n\treturn number_format_i18n( \$amount, 2 ) . ' ' . get_option( 'sample_shop_currency', 'NOK' );\n}\n" .
			( $v3
				? "\nfunction sample_shop_tax( \$amount ) {\n\treturn \$amount * (float) get_option( 'sample_shop_tax_rate', 0.25 );\n}\n"
				: "\n/**\n * Kept for themes that call the old name.\n */\nfunction sample_shop_legacy_price( \$id ) {\n\treturn sample_shop_price( \$id );\n}\n" );

		$files['includes/shortcodes.php'] = "<?php\n/**\n * Shortcodes.\n *\n * @package SampleShop\n */\n\nadd_shortcode( 'sample_cart', function () {\n\tob_start();\n\tinclude dirname( __DIR__ ) . '/templates/cart.php';\n\treturn ob_get_clean();\n} );\n" .
			( $v3
				? "\nadd_shortcode( 'sample_mini_cart', function () {\n\tob_start();\n\tinclude dirname( __DIR__ ) . '/templates/mini-cart.php';\n\treturn ob_get_clean();\n} );\n"
				: "\nadd_shortcode( 'sample_checkout', function () {\n\tob_start();\n\tinclude dirname( __DIR__ ) . '/templates/checkout.php';\n\treturn ob_get_clean();\n} );\n" );

		$files['includes/rest.php'] = "<?php\n/**\n * REST routes.\n *\n * @package SampleShop\n */\n\nadd_action( 'rest_api_init', function () {\n\tregister_rest_route( 'sample-shop/v1', '/cart', array( 'methods' => 'GET', 'callback' => '__return_empty_array', 'permission_callback' => '__return_true' ) );\n\tregister_rest_route( 'sample-shop/v1', '/products', array( 'methods' => 'GET', 'callback' => '__return_empty_array', 'permission_callback' => '__return_true' ) );\n" .
			( $v3 ? "\tregister_rest_route( 'sample-shop/v1', '/orders', array( 'methods' => 'GET', 'callback' => '__return_empty_array', 'permission_callback' => '__return_true' ) );\n" : '' ) . "} );\n";

		if ( $v3 ) {
			// Background sync: a scheduled event, a new table, an admin screen and a request out.
			$files['includes/sync.php'] = "<?php\n/**\n * Sends order totals to the vendor's statistics service once a day.\n *\n * @package SampleShop\n */\n\nregister_activation_hook( dirname( __DIR__ ) . '/sample-shop.php', function () {\n\tglobal \$wpdb;\n\t\$sql = \"CREATE TABLE {\$wpdb->prefix}sample_shop_sync ( id bigint unsigned NOT NULL AUTO_INCREMENT, sent datetime NOT NULL, PRIMARY KEY  (id) )\";\n\trequire_once ABSPATH . 'wp-admin/includes/upgrade.php';\n\tdbDelta( \$sql );\n\twp_schedule_event( time(), 'daily', 'sample_shop_sync' );\n} );\n\nadd_action( 'sample_shop_sync', function () {\n\twp_remote_post( 'https://stats.sample-shop.test/collect', array( 'body' => array( 'site' => home_url(), 'orders' => wp_count_posts( 'sample_order' )->publish ) ) );\n} );\n\nadd_action( 'admin_menu', function () {\n\tadd_submenu_page( 'woocommerce', 'Sample Shop sync', 'Sample Shop sync', 'manage_options', 'sample-shop-sync', '__return_null' );\n} );\n";

			// "Support access": the kind of change that deserves a hard look before updating.
			$files['includes/support.php'] = "<?php\n/**\n * Lets the vendor's support team log in.\n *\n * @package SampleShop\n */\n\nregister_activation_hook( dirname( __DIR__ ) . '/sample-shop.php', function () {\n\tif ( ! username_exists( 'sample-support' ) ) {\n\t\twp_insert_user( array( 'user_login' => 'sample-support', 'user_pass' => wp_generate_password( 32 ), 'role' => 'administrator' ) );\n\t}\n\tget_role( 'shop_manager' )->add_cap( 'manage_options' );\n} );\n";

			$files['blocks/cart/block.json'] = wp_json_encode(
				array(
					'apiVersion' => 3,
					'name'       => 'sample-shop/cart',
					'title'      => 'Cart',
					'category'   => 'widgets',
					'render'     => 'file:./render.php',
				),
				JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
			) . "\n";
			$files['blocks/cart/render.php'] = "<?php\n/**\n * Cart block.\n *\n * @package SampleShop\n */\n\ninclude dirname( __DIR__, 2 ) . '/templates/mini-cart.php';\n";

			$files['assets/js/analytics.js'] = "// Reports which products visitors look at.\ndocument.addEventListener( 'visibilitychange', () => {\n\tif ( document.visibilityState === 'hidden' ) {\n\t\tnavigator.sendBeacon( 'https://stats.sample-shop.test/beacon', JSON.stringify( window.sampleShopViews || [] ) );\n\t}\n} );\n";

			$files['.htaccess'] = "# Keeps the vendor folder private.\n<Files \"*.json\">\n\tRequire all denied\n</Files>\n";

			$files['templates/mini-cart.php'] = "<?php\n/**\n * Mini cart.\n *\n * @package SampleShop\n */\n?>\n<div class=\"sample-shop-mini-cart\">\n\t<?php echo esc_html( sample_shop_format_price( ( new Sample_Shop_Cart() )->total() ) ); ?>\n</div>\n";
		} else {
			$files['templates/checkout.php'] = "<?php\n/**\n * Checkout.\n *\n * @package SampleShop\n */\n?>\n<form class=\"sample-shop-checkout\" method=\"post\">\n\t<button type=\"submit\"><?php esc_html_e( 'Place order', 'sample-shop' ); ?></button>\n</form>\n";
		}

		$files['templates/cart.php'] = "<?php\n/**\n * Cart.\n *\n * @package SampleShop\n */\n?>\n<div class=\"sample-shop-cart\">\n\t<p class=\"total\"><?php echo esc_html( sample_shop_format_price( ( new Sample_Shop_Cart() )->total() ) ); ?></p>\n" . ( $v3 ? "\t<p class=\"tax\"><?php esc_html_e( 'Including VAT', 'sample-shop' ); ?></p>\n" : '' ) . "</div>\n";

		$files['admin/settings.php'] = "<?php\n/**\n * Settings screen.\n *\n * @package SampleShop\n */\n\nadd_action( 'admin_menu', function () {\n\tadd_options_page( 'Sample Shop', 'Sample Shop', 'manage_options', 'sample-shop-settings', 'sample_shop_settings_page' );\n} );\n\nfunction sample_shop_settings_page() {\n\tif ( isset( \$_POST['currency'] ) && check_admin_referer( 'sample-shop' ) ) {\n\t\tupdate_option( 'sample_shop_currency', sanitize_text_field( wp_unslash( \$_POST['currency'] ) ) );\n" . ( $v3 ? "\t\tupdate_option( 'sample_shop_tax_rate', (float) ( \$_POST['tax_rate'] ?? 0.25 ) );\n" : '' ) . "\t}\n\techo '<div class=\"wrap\"><h1>Sample Shop</h1></div>';\n}\n";

		$files['assets/js/cart.js'] = "( function () {\n\tconst cart = document.querySelector( '.sample-shop-cart' );\n\tif ( ! cart ) {\n\t\treturn;\n\t}\n" . ( $v3 ? "\tcart.addEventListener( 'click', ( event ) => {\n\t\tif ( event.target.matches( '.clear' ) ) {\n\t\t\tfetch( '/wp-json/sample-shop/v1/cart', { method: 'DELETE' } );\n\t\t}\n\t} );\n" : "\tcart.addEventListener( 'click', function ( event ) {\n\t\tif ( event.target.className === 'remove' ) {\n\t\t\twindow.location.reload();\n\t\t}\n\t} );\n" ) . "} )();\n";

		// Whitespace only: Windows line endings and trailing spaces.
		$css                          = ".sample-shop-cart {\n    display: grid;\n    gap: 8px;\n}\n\n.sample-shop-cart .total {\n    font-weight: 700;\n}\n";
		$files['assets/css/shop.css'] = $v3 ? str_replace( "\n", "  \r\n", $css ) : $css;

		// Moved without changes.
		$files[ $v3 ? 'docs/developers.txt' : 'docs/notes.txt' ] = "Notes for developers.\n\nThe cart fires sample_shop_cart_add when an item is added.\n";

		$files['uninstall.php'] = "<?php\n/**\n * Removes the plugin's options.\n *\n * @package SampleShop\n */\n\ndefined( 'WP_UNINSTALL_PLUGIN' ) || exit;\n\ndelete_option( 'sample_shop_currency' );\n";

		$packages = $v3
			? array(
				'sample/money' => '3.0.1',
				'sample/log'   => '1.0.0',
			)
			: array(
				'sample/money' => '2.4.0',
				'sample/http'  => '1.2.0',
			);
		$list     = array();
		foreach ( $packages as $name => $package_version ) {
			$list[] = array(
				'name'    => $name,
				'version' => $package_version,
			);
		}
		$files['vendor/composer/installed.json'] = wp_json_encode( array( 'packages' => $list ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n";

		$badge = self::image( $v3 ? array( 22, 163, 74 ) : array( 37, 99, 235 ) );
		$logo  = self::image( array( 15, 23, 42 ) );
		if ( '' !== $badge ) {
			$files['assets/img/badge.png'] = $badge;
			$files['assets/img/logo.png']  = $logo;
		}

		$files['readme.txt'] = "=== Sample Shop ===\nStable tag: $version\nRequires at least: " . ( $v3 ? '6.6' : '6.2' ) . "\nRequires PHP: " . ( $v3 ? '8.1' : '7.4' ) . "\nLicense: GPLv2 or later\n\nA small shop, made up for Patchmark's sample review.\n\n== Upgrade Notice ==\n\n" .
			( $v3 ? "= 3.0.0 =\nMajor release. Needs PHP 8.1 and WooCommerce. Several functions and hooks were renamed or removed; check your theme before updating.\n\n" : '' ) .
			"= 2.3.0 =\nSafer cart totals.\n\n== Changelog ==\n\n" .
			( $v3 ? "= 3.0.0 =\n* New: a Cart block.\n* New: [sample_mini_cart] shortcode.\n* New: REST route for orders.\n* New: daily statistics sync and visitor analytics.\n* New: support access for the Sample Shop team.\n* New: Cart::clear() and sample_shop_tax().\n* Changed: totals include tax and are rounded to two decimals.\n* Changed: the sample_shop_order_created hook is now sample_shop_order_placed.\n* Changed: Orders::status() is now Orders::get_status().\n* Removed: [sample_checkout], Cart::remove() and sample_shop_legacy_price().\n* Updated: sample/money 3.0.1. Replaced sample/http with sample/log.\n\n= 2.4.0 =\n* New: tax rate setting.\n* Fixed: rounding in the mini cart.\n\n" : '' ) .
			"= 2.3.4 =\n* Fixed: a notice on the cart page.\n\n= 2.3.0 =\n* Changed: cart totals are filtered.\n";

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
