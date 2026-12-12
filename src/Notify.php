<?php
/**
 * Email about an update with serious findings.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * One short, plain-text email to the site's admin address.
 */
final class Notify {

	/**
	 * Sends the email for a recorded update, when emails are on.
	 *
	 * @param int   $id  Record ID.
	 * @param array $row Row from Log::from_report().
	 * @return bool Whether an email was handed to wp_mail().
	 */
	public static function update( $id, array $row ) {
		if ( ! Log::notify() ) {
			return false;
		}
		/**
		 * Filters who is emailed about an update with serious findings.
		 *
		 * @param string[] $to  Email addresses. Empty sends nothing.
		 * @param array    $row The record.
		 */
		$to = array_filter( (array) apply_filters( 'patchmark_notify_recipients', array( get_site_option( 'admin_email' ) ), $row ), 'is_email' );
		if ( ! $to ) {
			return false;
		}

		$site    = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
		$subject = sprintf(
			/* translators: 1: site name, 2: plugin or theme name, 3: version. */
			__( '[%1$s] Patchmark: the update of %2$s to %3$s needs a look', 'patchmark' ),
			$site,
			$row['name'],
			'' !== $row['new_version'] ? $row['new_version'] : '?'
		);

		$lines   = array();
		$lines[] = sprintf(
			/* translators: 1: plugin or theme name, 2: old version, 3: new version, 4: site address. */
			__( '%1$s was updated from %2$s to %3$s on %4$s.', 'patchmark' ),
			$row['name'],
			'' !== $row['old_version'] ? $row['old_version'] : '?',
			'' !== $row['new_version'] ? $row['new_version'] : '?',
			home_url()
		);
		$lines[] = '';
		$lines[] = sprintf(
			/* translators: %d: number of findings. */
			_n( 'Patchmark compared the new version with the old one and found %d thing that deserves a look:', 'Patchmark compared the new version with the old one and found %d things that deserve a look:', $row['danger'], 'patchmark' ),
			$row['danger']
		);
		$lines[] = '';
		foreach ( $row['data']['findings'] as $finding ) {
			if ( 'danger' !== $finding['severity'] ) {
				continue;
			}
			$where = array();
			foreach ( array_slice( $finding['refs'], 0, 3 ) as $ref ) {
				if ( '' !== $ref['path'] ) {
					$where[] = $ref['path'] . ( $ref['lines'] ? ':' . $ref['lines'][0] : '' );
				}
			}
			$lines[] = '- ' . $finding['title'] . ( $where ? ' (' . implode( ', ', $where ) . ')' : '' );
		}
		$lines[] = '';
		$lines[] = Advice::headline( 'ask' ) . '. ' . __( 'These are things to read, not proof that anything is wrong. The details are here:', 'patchmark' );
		$lines[] = Screen::url(
			array(
				'view'  => 'history',
				'entry' => (int) $id,
			)
		);
		$lines[] = '';
		$lines[] = __( 'You can turn this email off, or get one summary a week, under Tools > Patchmark > Settings.', 'patchmark' );

		return (bool) wp_mail( $to, $subject, implode( "\n", $lines ) );
	}

	/**
	 * Sends the email about an update that is on offer and has serious findings.
	 *
	 * @param array $row Result from Precheck: plugin, version, name, danger, data.
	 * @return bool Whether an email was handed to wp_mail().
	 */
	public static function available( array $row ) {
		if ( ! Log::notify() ) {
			return false;
		}
		/** This filter is documented in src/Notify.php */
		$to = array_filter( (array) apply_filters( 'patchmark_notify_recipients', array( get_site_option( 'admin_email' ) ), $row ), 'is_email' );
		if ( ! $to ) {
			return false;
		}

		$site    = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
		$subject = sprintf(
			/* translators: 1: site name, 2: plugin name, 3: version. */
			__( '[%1$s] Patchmark: read this before updating %2$s to %3$s', 'patchmark' ),
			$site,
			$row['name'],
			$row['version']
		);

		$lines   = array();
		$lines[] = sprintf(
			/* translators: 1: plugin name, 2: version, 3: site address. */
			__( 'An update for %1$s (%2$s) is available on %3$s. It has not been installed.', 'patchmark' ),
			$row['name'],
			$row['version'],
			home_url()
		);
		$lines[] = '';
		$lines[] = sprintf(
			/* translators: %d: number of findings. */
			_n( 'Patchmark compared it with the installed version and found %d thing that deserves a look:', 'Patchmark compared it with the installed version and found %d things that deserve a look:', $row['danger'], 'patchmark' ),
			$row['danger']
		);
		$lines[] = '';
		foreach ( $row['data']['findings'] as $finding ) {
			if ( 'danger' !== $finding['severity'] ) {
				continue;
			}
			$where = array();
			foreach ( array_slice( $finding['refs'], 0, 3 ) as $ref ) {
				if ( '' !== $ref['path'] ) {
					$where[] = $ref['path'] . ( $ref['lines'] ? ':' . $ref['lines'][0] : '' );
				}
			}
			$lines[] = '- ' . $finding['title'] . ( $where ? ' (' . implode( ', ', $where ) . ')' : '' );
		}
		$lines[] = '';
		$lines[] = Advice::headline( 'ask' ) . '. ' . __( 'These are things to read, not proof that anything is wrong. Review the changes before you update:', 'patchmark' );
		$lines[] = Screen::review_url( $row['plugin'], 'update' );
		$lines[] = '';
		$lines[] = __( 'If automatic updates are on for this plugin, WordPress installs it anyway; Patchmark only warns. You can turn this email off, or get one summary a week, under Tools > Patchmark > Settings.', 'patchmark' );

		return (bool) wp_mail( $to, $subject, implode( "\n", $lines ) );
	}
}
