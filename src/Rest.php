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
 * Routes under patchmark/v1: preferences, reviews of downloads and the sample, and the integrity check.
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
						'enum'     => array( 'update', 'original', 'demo' ),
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
		return Remote::review( (string) $request['plugin'], (string) $request['source'] );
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
