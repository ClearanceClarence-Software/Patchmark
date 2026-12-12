<?php
/**
 * "Review changes" next to plugin updates.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * Adds a link to every update row on the Plugins screen, with what the background check found
 * in that update, and a notice on Dashboard › Updates when an update there has findings.
 */
final class Updates {

	/**
	 * Hooks.
	 */
	public static function register() {
		add_action( 'load-plugins.php', array( self::class, 'rows' ) );
		add_action( 'load-update-core.php', array( self::class, 'updates_screen' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PATCHMARK_FILE ), array( self::class, 'own_links' ) );
	}

	/**
	 * One hook per plugin with an update.
	 */
	public static function rows() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			return;
		}
		$updates = get_site_transient( 'update_plugins' );
		if ( ! is_object( $updates ) || empty( $updates->response ) ) {
			return;
		}
		foreach ( array_keys( (array) $updates->response ) as $file ) {
			add_action( 'in_plugin_update_message-' . $file, array( self::class, 'link' ), 10, 2 );
		}
		self::$flags = Precheck::flags();
		add_action( 'admin_enqueue_scripts', array( self::class, 'style' ) );
	}

	/**
	 * What the background check found, by plugin file.
	 *
	 * @var array<string, array>
	 */
	private static $flags = array();

	/**
	 * Colors for the flag in an update row.
	 */
	public static function style() {
		wp_register_style( 'patchmark-flags', false, array(), PATCHMARK_VERSION );
		wp_enqueue_style( 'patchmark-flags' );
		wp_add_inline_style(
			'patchmark-flags',
			'.pmk-flag{font-weight:600}.pmk-flag.is-danger{color:#b32d2e}.pmk-flag.is-warn{color:#996800}.pmk-flag.is-clean{color:#007017}.pmk-flag.is-checking{color:#646970;font-weight:400}'
		);
	}

	/**
	 * A notice above the lists on Dashboard › Updates, when an update there has findings.
	 */
	public static function updates_screen() {
		if ( current_user_can( 'update_plugins' ) ) {
			add_action( 'admin_notices', array( self::class, 'notice' ) );
		}
	}

	/**
	 * The notice: one line per flagged update, each with a link to its review.
	 */
	public static function notice() {
		$plugins = Plugin::plugins();
		$lines   = array();
		$serious = false;
		foreach ( Precheck::flags() as $file => $flag ) {
			if ( ! isset( $plugins[ $file ] ) || ! in_array( $flag['state'], array( 'danger', 'warn' ), true ) ) {
				continue;
			}
			$serious = $serious || 'danger' === $flag['state'];
			$lines[] = sprintf(
				'<li><strong>%s %s:</strong> %s <a href="%s">%s</a></li>',
				esc_html( $plugins[ $file ]['name'] ),
				esc_html( $flag['version'] ),
				esc_html( Precheck::sentence( $flag ) ),
				esc_url( Screen::review_url( $file, 'update' ) ),
				esc_html__( 'Review the changes', 'patchmark' )
			);
		}
		if ( ! $lines ) {
			return;
		}
		printf(
			'<div class="notice %s"><p>%s</p><ul style="list-style:disc;margin:0 0 .6em 1.5em">%s</ul></div>',
			$serious ? 'notice-error' : 'notice-warning',
			esc_html__( 'Patchmark checked the plugin updates below. Have a look at these before you update:', 'patchmark' ),
			wp_kses_post( implode( '', $lines ) )
		);
	}

	/**
	 * The link, after "There is a new version… update now."
	 *
	 * @param array  $plugin_data Plugin headers.
	 * @param object $response    Update.
	 */
	public static function link( $plugin_data, $response ) {
		if ( empty( $response->package ) || empty( $response->plugin ) ) {
			return; // No package (often a premium plugin without a license): nothing to review.
		}
		$file = (string) $response->plugin;
		$flag = isset( self::$flags[ $file ] ) ? self::$flags[ $file ] : null;
		$text = null !== $flag ? Precheck::sentence( $flag ) : '';
		if ( '' !== $text ) {
			printf( ' <span class="pmk-flag is-%s">%s</span>', esc_attr( $flag['state'] ), esc_html( $text ) );
		} elseif ( null === $flag && Precheck::enabled() && 'downloads.wordpress.org' === strtolower( (string) wp_parse_url( (string) $response->package, PHP_URL_HOST ) ) ) {
			// Found by WordPress, not looked at yet: the background check runs within a minute or two.
			printf( ' <span class="pmk-flag is-checking">%s</span>', esc_html__( 'Patchmark is checking this update…', 'patchmark' ) );
		}
		printf(
			' <a class="pmk-review-link" href="%s"><strong>%s</strong></a>',
			esc_url( Screen::review_url( $file, 'update' ) ),
			null !== $flag && 'clean' === $flag['state'] ? esc_html__( 'Review the changes', 'patchmark' ) : esc_html__( 'Review the changes first', 'patchmark' )
		);
	}

	/**
	 * A link to the Tools screen on Patchmark's own row.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function own_links( $links ) {
		if ( current_user_can( 'update_plugins' ) ) {
			array_unshift(
				$links,
				sprintf( '<a href="%s">%s</a>', esc_url( Screen::url() ), esc_html__( 'Check plugins', 'patchmark' ) ),
				sprintf( '<a href="%s">%s</a>', esc_url( Screen::url( array( 'view' => 'history' ) ) ), esc_html__( 'Update log', 'patchmark' ) ),
				sprintf( '<a href="%s">%s</a>', esc_url( Screen::url( array( 'view' => 'guide' ) ) ), esc_html__( 'Guide', 'patchmark' ) )
			);
		}
		return $links;
	}
}
