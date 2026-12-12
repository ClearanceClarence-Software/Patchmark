<?php
/**
 * The viewer's script and stylesheet.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the viewer only on the screens that show it.
 */
final class Assets {

	const HANDLE     = 'patchmark';
	const THEME_META = 'patchmark_theme';

	/**
	 * Build metadata, or null when the plugin was not built.
	 *
	 * @return array|null
	 */
	public static function asset() {
		$file = PATCHMARK_DIR . 'build/index.asset.php';
		return is_readable( $file ) ? require $file : null;
	}

	/**
	 * The stylesheet. WordPress prints scripts enqueued while the page renders, but not
	 * stylesheets, so screens that may show a review call this from admin_enqueue_scripts.
	 */
	public static function style() {
		$asset = self::asset();
		if ( null === $asset ) {
			return;
		}
		wp_enqueue_style( self::HANDLE, PATCHMARK_URL . 'build/index.css', array(), $asset['version'] );
		wp_style_add_data( self::HANDLE, 'rtl', 'replace' );
	}

	/**
	 * The script, with what the viewer shows as data.
	 *
	 * @param string $view   review, integrity, history or guide.
	 * @param array  $data   Data for that view.
	 * @param array  $config Extra settings: actions, zip label.
	 */
	public static function script( $view, array $data, array $config = array() ) {
		$asset = self::asset();
		if ( null === $asset ) {
			return;
		}

		wp_enqueue_script( self::HANDLE, PATCHMARK_URL . 'build/index.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( self::HANDLE, 'patchmark' );

		$boot = array_merge(
			array(
				'view'    => $view,
				'theme'   => self::theme(),
				'rest'    => esc_url_raw( rest_url( Rest::NS . '/' ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'version' => PATCHMARK_VERSION,
				'guide'   => current_user_can( 'update_plugins' ) ? Screen::url( array( 'view' => 'guide' ) ) : '',
				'history' => current_user_can( 'update_plugins' ) ? Screen::url( array( 'view' => 'history' ) ) : '',
				// The tabs across Patchmark's own screens.
				'nav'     => current_user_can( 'update_plugins' ) ? array(
					array(
						'id'    => 'integrity',
						'label' => __( 'Plugin check', 'patchmark' ),
						'url'   => Screen::url(),
					),
					array(
						'id'    => 'history',
						'label' => __( 'Update log', 'patchmark' ),
						'url'   => Screen::url( array( 'view' => 'history' ) ),
					),
					array(
						'id'    => 'settings',
						'label' => __( 'Settings', 'patchmark' ),
						'url'   => Screen::url( array( 'view' => 'settings' ) ),
					),
					array(
						'id'    => 'guide',
						'label' => __( 'Guide', 'patchmark' ),
						'url'   => Screen::url( array( 'view' => 'guide' ) ),
					),
				) : array(),
			),
			$config
		);

		// JSON_HEX_TAG keeps "</script>" inside a diffed file from closing the tag.
		$flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
		$json  = wp_json_encode( $data, $flags );
		$conf  = wp_json_encode( $boot, $flags );
		wp_add_inline_script(
			self::HANDLE,
			'window.patchmarkConfig = ' . ( false === $conf ? '{}' : $conf ) . ";\n" .
			'window.patchmarkReport = ' . ( false === $json ? 'null' : $json ) . ';',
			'before'
		);
	}

	/**
	 * The current user's theme: light or dark.
	 *
	 * @return string
	 */
	public static function theme() {
		return 'dark' === get_user_meta( get_current_user_id(), self::THEME_META, true ) ? 'dark' : 'light';
	}

	/**
	 * Mount point for the viewer.
	 *
	 * @param string $loading Text shown until the script runs.
	 * @return string
	 */
	public static function mount( $loading ) {
		return '<div id="patchmark" class="pmk-mount"><p class="pmk-loading">' . esc_html( $loading ) . '</p></div>';
	}
}
