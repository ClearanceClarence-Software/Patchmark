<?php
/**
 * A weekly summary email, for people who don't want one email per update.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * Once a week: the updates that were installed, the ones with serious findings, and the
 * updates still waiting with something to read. Nothing is sent in a week without news.
 */
final class Digest {

	const HOOK = 'patchmark_digest';

	/**
	 * Hooks.
	 */
	public static function register() {
		add_action( self::HOOK, array( self::class, 'send' ) );
	}

	/**
	 * Schedules the weekly email, or removes it, to match the email setting.
	 */
	public static function sync() {
		$wanted = 'weekly' === Log::notify_mode();
		$next   = wp_next_scheduled( self::HOOK );
		if ( $wanted && ! $next ) {
			wp_schedule_event( time() + WEEK_IN_SECONDS, 'weekly', self::HOOK );
		} elseif ( ! $wanted && $next ) {
			wp_clear_scheduled_hook( self::HOOK );
		}
	}

	/**
	 * Sends the summary of the past seven days.
	 *
	 * @return bool Whether an email was handed to wp_mail().
	 */
	public static function send() {
		if ( 'weekly' !== Log::notify_mode() ) {
			return false;
		}
		$installed = Log::since( time() - WEEK_IN_SECONDS );
		$plugins   = Plugin::plugins();
		$waiting   = array();
		foreach ( Precheck::flags() as $file => $flag ) {
			if ( in_array( $flag['state'], array( 'danger', 'warn' ), true ) && isset( $plugins[ $file ] ) ) {
				$waiting[] = sprintf( '- %s %s: %s', $plugins[ $file ]['name'], $flag['version'], Advice::sentence( $flag['danger'], $flag['warn'] ) );
			}
		}
		if ( ! $installed && ! $waiting ) {
			return false;
		}
		/** This filter is documented in src/Notify.php */
		$to = array_filter( (array) apply_filters( 'patchmark_notify_recipients', array( get_site_option( 'admin_email' ) ), array() ), 'is_email' );
		if ( ! $to ) {
			return false;
		}

		$site    = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
		$serious = count( wp_list_filter( $installed, array( 'serious' => true ) ) );
		$lines   = array();
		$lines[] = sprintf(
			/* translators: 1: number of updates, 2: site address. */
			_n( '%1$d update was installed on %2$s in the past week.', '%1$d updates were installed on %2$s in the past week.', count( $installed ), 'patchmark' ),
			count( $installed ),
			home_url()
		);
		if ( $serious ) {
			$lines[] = sprintf(
				/* translators: %d: number of updates. */
				_n( '%d of them had serious findings:', '%d of them had serious findings:', $serious, 'patchmark' ),
				$serious
			);
		}
		$lines[] = '';
		foreach ( $installed as $item ) {
			$lines[] = sprintf( '- %s %s > %s: %s', $item['name'], '' !== $item['oldVersion'] ? $item['oldVersion'] : '?', '' !== $item['newVersion'] ? $item['newVersion'] : '?', Advice::sentence( $item['danger'], $item['warn'] ) );
		}
		if ( $waiting ) {
			$lines[] = '';
			$lines[] = __( 'Waiting to be installed, and worth reading first:', 'patchmark' );
			$lines[] = '';
			$lines   = array_merge( $lines, $waiting );
		}
		$lines[] = '';
		$lines[] = __( 'The details are in the update log:', 'patchmark' );
		$lines[] = Screen::url( array( 'view' => 'history' ) );

		return (bool) wp_mail(
			$to,
			/* translators: %s: site name. */
			sprintf( __( '[%s] Patchmark: this week’s updates', 'patchmark' ), $site ),
			implode( "\n", $lines )
		);
	}
}
