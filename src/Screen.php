<?php
/**
 * Tools › Patchmark.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * The integrity check, the update log, and the reviews of updates and of WordPress.org's originals. The page
 * itself only draws the viewer; the work happens in REST calls the viewer makes.
 */
final class Screen {

	const SLUG = 'patchmark';

	/**
	 * Screen hook suffix.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Hooks.
	 */
	public static function register() {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	/**
	 * The page under Tools.
	 */
	public static function menu() {
		self::$hook = (string) add_management_page(
			__( 'Patchmark', 'patchmark' ),
			__( 'Patchmark', 'patchmark' ),
			'update_plugins',
			self::SLUG,
			array( self::class, 'render' )
		);
	}

	/**
	 * The page's address.
	 *
	 * @param array $args Query arguments.
	 * @return string
	 */
	public static function url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'tools.php' ) );
	}

	/**
	 * Address of a review.
	 *
	 * @param string $file   Plugin file.
	 * @param string $source update or original.
	 * @return string
	 */
	public static function review_url( $file, $source ) {
		return self::url(
			array(
				'review' => $source,
				'plugin' => $file,
			)
		);
	}

	/**
	 * Script and data.
	 *
	 * @param string $hook_suffix Screen.
	 */
	public static function enqueue( $hook_suffix ) {
		if ( '' === self::$hook || self::$hook !== $hook_suffix ) {
			return;
		}
		Assets::style();

		// Reading which view to show; the REST calls the view makes carry their own nonce.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$source = isset( $_GET['review'] ) ? sanitize_key( wp_unslash( $_GET['review'] ) ) : '';
		$file   = isset( $_GET['plugin'] ) ? sanitize_text_field( wp_unslash( $_GET['plugin'] ) ) : '';
		// phpcs:enable

		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Which view to show.
		$tour = ! empty( $_GET['tour'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Starts the tour on load.

		if ( 'guide' === $view ) {
			Assets::script(
				'guide',
				array(),
				array(
					'base' => self::url(),
					'demo' => self::url( array( 'review' => 'demo' ) ),
				)
			);
			return;
		}

		if ( 'settings' === $view ) {
			Assets::script(
				'settings',
				array(),
				array(
					'base'     => self::url(),
					'mode'     => Log::notify_mode(),
					'precheck' => Precheck::enabled(),
					'email'    => (string) get_site_option( 'admin_email' ),
				)
			);
			return;
		}

		if ( 'history' === $view ) {
			Log::install();
			Assets::script(
				'history',
				Log::query(),
				array(
					'base'     => self::url(),
					'notify'   => Log::notify(),
					'precheck' => Precheck::enabled(),
					'entry'    => isset( $_GET['entry'] ) ? absint( wp_unslash( $_GET['entry'] ) ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Which record to open.
					'email'    => (string) get_site_option( 'admin_email' ),
				)
			);
			return;
		}

		$entry = isset( $_GET['entry'] ) ? absint( wp_unslash( $_GET['entry'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Which record to compare.
		if ( 'entry' === $source && $entry > 0 ) {
			$record = Log::get( $entry );
			Assets::script(
				'review',
				array(),
				array(
					'fetch' => array(
						'plugin' => '',
						'source' => 'entry',
						'entry'  => $entry,
						'name'   => null !== $record ? $record['name'] : '',
					),
					'back'  => array(
						'url'   => self::url( array( 'view' => 'history' ) ),
						'label' => __( 'Back to the update log', 'patchmark' ),
					),
				)
			);
			return;
		}

		$plugins = Plugin::plugins();
		if ( 'demo' === $source ) {
			Assets::script(
				'review',
				array(),
				array(
					'fetch' => array(
						'plugin' => '',
						'source' => 'demo',
						'name'   => __( 'Sample Shop', 'patchmark' ),
					),
					'back'  => array(
						'url'   => self::url(),
						'label' => __( 'Back to the check', 'patchmark' ),
					),
					'tour'  => $tour,
				)
			);
			return;
		}
		if ( in_array( $source, array( 'update', 'original' ), true ) && isset( $plugins[ $file ] ) ) {
			$update = Plugin::update_for( $file );
			Assets::script(
				'review',
				array(),
				array(
					'fetch'  => array(
						'plugin' => $file,
						'source' => $source,
						'name'   => $plugins[ $file ]['name'],
					),
					'back'   => array(
						'url'   => 'update' === $source ? self_admin_url( 'plugins.php' ) : self::url(),
						'label' => 'update' === $source ? __( 'Back to Plugins', 'patchmark' ) : __( 'Back to the check', 'patchmark' ),
					),
					'update' => 'update' === $source && null !== $update && current_user_can( 'update_plugins' )
						? array(
							// Not wp_nonce_url(): that escapes for HTML, and this address goes into JSON.
							'url'   => add_query_arg(
								array(
									'action'   => 'upgrade-plugin',
									'plugin'   => rawurlencode( $file ),
									'_wpnonce' => wp_create_nonce( 'upgrade-plugin_' . $file ),
								),
								self_admin_url( 'update.php' )
							),
							'label' => sprintf(
								/* translators: %s: version. */
								__( 'Update to %s', 'patchmark' ),
								(string) $update->new_version
							),
						)
						: null,
				)
			);
			return;
		}

		$list  = array();
		$flags = Precheck::flags();
		foreach ( $plugins as $plugin ) {
			$update = Plugin::update_for( $plugin['file'] );
			$flag   = isset( $flags[ $plugin['file'] ] ) ? $flags[ $plugin['file'] ] : null;
			$list[] = array(
				'file'    => $plugin['file'],
				'name'    => $plugin['name'],
				'version' => $plugin['version'],
				'update'  => null !== $update ? (string) $update->new_version : null,
				'active'  => is_plugin_active( $plugin['file'] ),
				// What the background check found in that update, when it has run.
				'flag'    => null !== $update && null !== $flag ? $flag : null,
			);
		}
		Assets::script(
			'integrity',
			array( 'plugins' => $list ),
			array(
				'base' => self::url(),
				'demo' => self::url( array( 'review' => 'demo' ) ),
			)
		);
	}

	/**
	 * The page.
	 */
	public static function render() {
		echo '<div class="wrap">';
		// The page title is drawn by the viewer; this one is for screen readers and no-JS.
		echo '<h1 class="pmk-page-title">' . esc_html__( 'Patchmark', 'patchmark' ) . '</h1>';
		echo Assets::mount( __( 'Loading…', 'patchmark' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in mount().
		echo '<noscript><p>' . esc_html__( 'Patchmark needs JavaScript to show its checks.', 'patchmark' ) . '</p></noscript>';
		echo '</div>';
	}
}
