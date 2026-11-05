<?php
/**
 * "Review changes" next to plugin updates.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * Adds a link to every update row on the Plugins screen. Nothing is downloaded until the link
 * is followed.
 */
final class Updates {

	/**
	 * Hooks.
	 */
	public static function register() {
		add_action( 'load-plugins.php', array( self::class, 'rows' ) );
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
		printf(
			' <a class="pmk-review-link" href="%s"><strong>%s</strong></a>',
			esc_url( Screen::review_url( (string) $response->plugin, 'update' ) ),
			esc_html__( 'Review the changes first', 'patchmark' )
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
				sprintf( '<a href="%s">%s</a>', esc_url( Screen::url( array( 'view' => 'guide' ) ) ), esc_html__( 'Guide', 'patchmark' ) )
			);
		}
		return $links;
	}
}
