<?php
/**
 * Patchmark's status outside its own screens.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * A welcome after activation, a dashboard widget, and a Site Health test: the places a site
 * owner looks without knowing Patchmark has a screen under Tools.
 */
final class Status {

	const WELCOME = 'patchmark_welcome';

	/**
	 * Hooks.
	 */
	public static function register() {
		add_action( 'admin_notices', array( self::class, 'welcome' ) );
		add_action( 'wp_dashboard_setup', array( self::class, 'widget' ) );
		add_filter( 'site_status_tests', array( self::class, 'tests' ) );
	}

	/**
	 * Remembers to say hello: called when the plugin is activated.
	 */
	public static function activated() {
		update_site_option( self::WELCOME, '1' );
	}

	/**
	 * A notice after activation, shown once, with the two places to start.
	 */
	public static function welcome() {
		if ( ! get_site_option( self::WELCOME ) || ! current_user_can( 'update_plugins' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && false !== strpos( (string) $screen->id, 'patchmark' ) ) {
			delete_site_option( self::WELCOME );
			return; // Already there.
		}
		delete_site_option( self::WELCOME );
		printf(
			'<div class="notice notice-info is-dismissible"><p><strong>%s</strong> %s</p><p><a class="button button-primary" href="%s">%s</a> <a class="button" href="%s">%s</a> <a class="button-link" style="margin-left:8px" href="%s">%s</a></p></div>',
			esc_html__( 'Patchmark is on.', 'patchmark' ),
			esc_html__( 'From now on, plugin updates are checked before you install them and flagged here on the Plugins screen, and every update is recorded with what it changed. There is nothing to set up.', 'patchmark' ),
			esc_url(
				Screen::url(
					array(
						'review' => 'demo',
						'tour'   => 1,
					)
				)
			),
			esc_html__( 'See a sample review', 'patchmark' ),
			esc_url( Screen::url() ),
			esc_html__( 'Check my plugins now', 'patchmark' ),
			esc_url( Screen::url( array( 'view' => 'guide' ) ) ),
			esc_html__( 'How it works', 'patchmark' )
		);
	}

	/**
	 * Adds the dashboard widget for people who can update plugins.
	 */
	public static function widget() {
		if ( current_user_can( 'update_plugins' ) ) {
			wp_add_dashboard_widget( 'patchmark_status', __( 'Patchmark', 'patchmark' ), array( self::class, 'render_widget' ) );
		}
	}

	/**
	 * The updates on offer that are worth reading first, by plugin file.
	 *
	 * @return array<string, array>
	 */
	private static function flagged() {
		$out = array();
		foreach ( Precheck::flags() as $file => $flag ) {
			if ( in_array( $flag['state'], array( 'danger', 'warn' ), true ) ) {
				$out[ $file ] = $flag;
			}
		}
		return $out;
	}

	/**
	 * The widget: updates waiting, and the last updates installed.
	 */
	public static function render_widget() {
		$plugins = Plugin::plugins();
		$updates = get_site_transient( 'update_plugins' );
		$waiting = is_object( $updates ) && ! empty( $updates->response ) ? count( (array) $updates->response ) : 0;
		$flagged = self::flagged();

		if ( 0 === $waiting ) {
			echo '<p>' . esc_html__( 'No plugin updates are waiting.', 'patchmark' ) . '</p>';
		} else {
			echo '<p><strong>';
			echo esc_html(
				sprintf(
					/* translators: %d: number of updates. */
					_n( '%d plugin update is waiting.', '%d plugin updates are waiting.', $waiting, 'patchmark' ),
					$waiting
				)
			);
			echo '</strong> ';
			if ( ! Precheck::enabled() ) {
				esc_html_e( 'Checking them ahead of time is turned off.', 'patchmark' );
			} elseif ( $flagged ) {
				echo esc_html(
					sprintf(
						/* translators: %d: number of updates. */
						_n( '%d of them is worth reading first:', '%d of them are worth reading first:', count( $flagged ), 'patchmark' ),
						count( $flagged )
					)
				);
			} else {
				esc_html_e( 'Nothing in them needs a look so far.', 'patchmark' );
			}
			echo '</p>';
		}
		if ( $flagged ) {
			echo '<ul style="list-style:disc;margin-left:1.4em">';
			foreach ( $flagged as $file => $flag ) {
				if ( ! isset( $plugins[ $file ] ) ) {
					continue;
				}
				printf(
					'<li><strong>%s %s</strong><br>%s <a href="%s">%s</a></li>',
					esc_html( $plugins[ $file ]['name'] ),
					esc_html( $flag['version'] ),
					esc_html( Advice::sentence( $flag['danger'], $flag['warn'] ) ),
					esc_url( Screen::review_url( $file, 'update' ) ),
					esc_html__( 'Review the changes', 'patchmark' )
				);
			}
			echo '</ul>';
		}

		$recent = Log::query( 1, 3 );
		if ( $recent['items'] ) {
			echo '<p style="margin-bottom:4px"><strong>' . esc_html__( 'Last updates installed', 'patchmark' ) . '</strong></p><ul style="margin-top:0">';
			foreach ( $recent['items'] as $item ) {
				printf(
					'<li>%s %s → %s: %s</li>',
					esc_html( $item['name'] ),
					esc_html( '' !== $item['oldVersion'] ? $item['oldVersion'] : '?' ),
					esc_html( '' !== $item['newVersion'] ? $item['newVersion'] : '?' ),
					esc_html( Advice::headline( Advice::level( $item['danger'], $item['warn'] ) ) )
				);
			}
			echo '</ul>';
		}
		printf(
			'<p><a href="%s">%s</a> | <a href="%s">%s</a></p>',
			esc_url( Screen::url( array( 'view' => 'history' ) ) ),
			esc_html__( 'Update log', 'patchmark' ),
			esc_url( Screen::url() ),
			esc_html__( 'Check plugins', 'patchmark' )
		);
	}

	/**
	 * Adds the Site Health test.
	 *
	 * @param array $tests Tests.
	 * @return array
	 */
	public static function tests( $tests ) {
		$tests['direct']['patchmark_updates'] = array(
			'label' => __( 'Plugin updates checked by Patchmark', 'patchmark' ),
			'test'  => array( self::class, 'test' ),
		);
		return $tests;
	}

	/**
	 * The Site Health test: are updates waiting that should be read first?
	 *
	 * @return array
	 */
	public static function test() {
		$plugins = Plugin::plugins();
		$flagged = self::flagged();
		$result  = array(
			'label'       => __( 'No waiting plugin update needs a look', 'patchmark' ),
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'Security', 'patchmark' ),
				'color' => 'blue',
			),
			'description' => '<p>' . esc_html__( 'Patchmark compares each plugin update from WordPress.org with the installed version before it is installed, and flags the ones with findings.', 'patchmark' ) . '</p>',
			'actions'     => sprintf( '<p><a href="%s">%s</a></p>', esc_url( Screen::url( array( 'view' => 'history' ) ) ), esc_html__( 'Open the update log', 'patchmark' ) ),
			'test'        => 'patchmark_updates',
		);
		if ( ! Precheck::enabled() ) {
			$result['label']   = __( 'Patchmark is not checking updates ahead of time', 'patchmark' );
			$result['status']  = 'recommended';
			$result['actions'] = sprintf( '<p><a href="%s">%s</a></p>', esc_url( Screen::url( array( 'view' => 'settings' ) ) ), esc_html__( 'Turn it on in Patchmark’s settings', 'patchmark' ) );
			return $result;
		}
		if ( ! $flagged ) {
			return $result;
		}
		$serious = count( wp_list_filter( $flagged, array( 'state' => 'danger' ) ) );
		$list    = '';
		foreach ( $flagged as $file => $flag ) {
			if ( isset( $plugins[ $file ] ) ) {
				$list .= sprintf(
					'<li><strong>%s %s:</strong> %s <a href="%s">%s</a></li>',
					esc_html( $plugins[ $file ]['name'] ),
					esc_html( $flag['version'] ),
					esc_html( Advice::sentence( $flag['danger'], $flag['warn'] ) ),
					esc_url( Screen::review_url( $file, 'update' ) ),
					esc_html__( 'Review the changes', 'patchmark' )
				);
			}
		}
		$result['label'] = sprintf(
			/* translators: %d: number of updates. */
			_n( '%d waiting plugin update is worth reading first', '%d waiting plugin updates are worth reading first', count( $flagged ), 'patchmark' ),
			count( $flagged )
		);
		$result['status']       = $serious ? 'critical' : 'recommended';
		$result['description'] .= '<ul>' . $list . '</ul>';
		return $result;
	}
}
