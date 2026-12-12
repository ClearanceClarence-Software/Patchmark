<?php
/**
 * REST routes the viewer calls.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

use WP_REST_Request;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * Routes under patchmark/v1: preferences, reviews of downloads and the sample, the integrity
 * check, and the update log.
 */
final class Rest {

	const NS = 'patchmark/v1';

	/**
	 * Routes.
	 */
	public static function register() {
		register_rest_route(
			self::NS,
			'/preferences',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( self::class, 'preferences' ),
				'permission_callback' => static function () {
					return is_user_logged_in();
				},
				'args'                => array(
					'theme' => array(
						'type'     => 'string',
						'enum'     => array( 'light', 'dark' ),
						'required' => true,
					),
				),
			)
		);

		$plugin = array(
			'type'              => 'string',
			'required'          => true,
			'validate_callback' => static function ( $value ) {
				return is_string( $value ) && '' !== $value && false === strpos( $value, '..' ) && 0 === validate_file( $value );
			},
		);

		register_rest_route(
			self::NS,
			'/review',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( self::class, 'review' ),
				'permission_callback' => array( self::class, 'can_review' ),
				'args'                => array(
					'plugin' => array( 'required' => false ) + $plugin,
					'source' => array(
						'type'     => 'string',
						'enum'     => array( 'update', 'original', 'demo', 'entry' ),
						'required' => true,
					),
					'entry'  => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/log',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( self::class, 'log' ),
					'permission_callback' => array( self::class, 'can_review' ),
					'args'                => array(
						'page'     => array(
							'type'    => 'integer',
							'minimum' => 1,
							'default' => 1,
						),
						'per_page' => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 100,
							'default' => 20,
						),
					),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( self::class, 'clear_log' ),
					'permission_callback' => array( self::class, 'can_review' ),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/log/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'log_entry' ),
				'permission_callback' => array( self::class, 'can_review' ),
			)
		);

		register_rest_route(
			self::NS,
			'/settings',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( self::class, 'settings' ),
				'permission_callback' => array( self::class, 'can_review' ),
				'args'                => array(
					'notify'   => array(
						'type' => array( 'boolean', 'string' ),
						'enum' => array( true, false, 'each', 'weekly', 'off' ),
					),
					'precheck' => array(
						'type' => 'boolean',
					),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/ignore',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( self::class, 'ignore' ),
				'permission_callback' => array( self::class, 'can_review' ),
				'args'                => array(
					'plugin'  => array(
						'type'              => 'string',
						'required'          => true,
						'validate_callback' => static function ( $value ) {
							return is_string( $value ) && '' !== $value && 0 === validate_file( $value ) && false === strpos( $value, '/' );
						},
					),
					'id'      => array(
						'type'              => 'string',
						'required'          => true,
						'validate_callback' => static function ( $value ) {
							return is_string( $value ) && 1 === preg_match( '/^[a-z0-9_-]{1,60}$/', $value ) && Ignore::allowed( $value );
						},
					),
					'ignored' => array(
						'type'     => 'boolean',
						'required' => true,
					),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/integrity',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( self::class, 'integrity' ),
				'permission_callback' => array( self::class, 'can_review' ),
				'args'                => array( 'plugin' => $plugin ),
			)
		);
	}

	/**
	 * Reviews download files and compare plugin code: the same people who can update plugins.
	 *
	 * @return bool
	 */
	public static function can_review() {
		return current_user_can( 'update_plugins' );
	}

	/**
	 * Saves the viewer's theme for the current user.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public static function preferences( WP_REST_Request $request ) {
		$theme = 'dark' === $request['theme'] ? 'dark' : 'light';
		update_user_meta( get_current_user_id(), Assets::THEME_META, $theme );
		return array( 'theme' => $theme );
	}

	/**
	 * A review of an update or of WordPress.org's original.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public static function review( WP_REST_Request $request ) {
		if ( 'demo' === $request['source'] ) {
			return Demo::report();
		}
		if ( 'entry' === $request['source'] ) {
			$entry = Log::get( (int) $request['entry'] );
			if ( null === $entry || 'plugin' !== $entry['type'] || empty( $entry['detail']['org'] ) || '' === $entry['oldVersion'] || '' === $entry['newVersion'] ) {
				return new \WP_Error( 'patchmark_entry', __( 'The full comparison is only available for plugins from WordPress.org.', 'patchmark' ), array( 'status' => 404 ) );
			}
			return Remote::versions( (string) $entry['detail']['org'], $entry['oldVersion'], $entry['newVersion'] );
		}
		return Remote::review( (string) $request['plugin'], (string) $request['source'] );
	}

	/**
	 * A page of the update log.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public static function log( WP_REST_Request $request ) {
		return Log::query( (int) $request['page'], (int) $request['per_page'] );
	}

	/**
	 * One update, with its findings, changelog and changed files.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public static function log_entry( WP_REST_Request $request ) {
		$entry = Log::get( (int) $request['id'] );
		return null === $entry ? new \WP_Error( 'patchmark_entry', __( 'That update is no longer in the log.', 'patchmark' ), array( 'status' => 404 ) ) : $entry;
	}

	/**
	 * Empties the update log.
	 *
	 * @return array
	 */
	public static function clear_log() {
		Log::clear();
		return Log::query();
	}

	/**
	 * Turns the emails about serious findings, or the background check of updates, on or off.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public static function settings( WP_REST_Request $request ) {
		if ( null !== $request['notify'] ) {
			Log::set_notify( is_string( $request['notify'] ) ? $request['notify'] : (bool) $request['notify'] );
		}
		if ( null !== $request['precheck'] ) {
			Precheck::set_enabled( (bool) $request['precheck'] );
		}
		return array(
			'notify'   => Log::notify(),
			'mode'     => Log::notify_mode(),
			'precheck' => Precheck::enabled(),
		);
	}

	/**
	 * Sets a finding aside for one plugin ("don't flag this again"), or flags it again.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public static function ignore( WP_REST_Request $request ) {
		$list = Ignore::set( (string) $request['plugin'], (string) $request['id'], (bool) $request['ignored'] );
		// The saved results counted the finding the old way; check the updates on offer again.
		Precheck::reset();
		if ( Precheck::enabled() && ! wp_next_scheduled( Precheck::HOOK ) ) {
			wp_schedule_single_event( time(), Precheck::HOOK );
		}
		return array( 'ignored' => $list );
	}

	/**
	 * Integrity check of one plugin.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public static function integrity( WP_REST_Request $request ) {
		return Integrity::check( (string) $request['plugin'] );
	}
}
