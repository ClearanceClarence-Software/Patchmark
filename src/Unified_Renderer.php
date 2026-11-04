<?php
/**
 * Unified diff output for WordPress's Text_Diff.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Text_Diff_Renderer', false ) ) {
	require_once ABSPATH . WPINC . '/Text/Diff.php';
	require_once ABSPATH . WPINC . '/Text/Diff/Renderer.php';
}

/**
 * "@@ -1,3 +1,4 @@" blocks with three lines of context.
 */
final class Unified_Renderer extends \Text_Diff_Renderer {

	// phpcs:disable PSR2.Classes.PropertyDeclaration.Underscore, PSR2.Methods.MethodDeclaration.Underscore -- Text_Diff_Renderer's names.

	/**
	 * Context before a change.
	 *
	 * @var int
	 */
	public $_leading_context_lines = 3;

	/**
	 * Context after a change.
	 *
	 * @var int
	 */
	public $_trailing_context_lines = 3;

	/**
	 * Block header.
	 *
	 * @param int $xbeg Old start.
	 * @param int $xlen Old length.
	 * @param int $ybeg New start.
	 * @param int $ylen New length.
	 * @return string
	 */
	public function _blockHeader( $xbeg, $xlen, $ybeg, $ylen ) {
		if ( 0 === $xlen ) {
			--$xbeg; // An empty range names the line before it, as in GNU diff.
		}
		if ( 0 === $ylen ) {
			--$ybeg;
		}
		if ( 1 !== $xlen ) {
			$xbeg .= ',' . $xlen;
		}
		if ( 1 !== $ylen ) {
			$ybeg .= ',' . $ylen;
		}
		return "@@ -$xbeg +$ybeg @@";
	}

	/**
	 * Unchanged lines.
	 *
	 * @param array $lines Lines.
	 * @return string
	 */
	public function _context( $lines ) {
		return $this->_lines( $lines, ' ' );
	}

	/**
	 * Added lines.
	 *
	 * @param array $lines Lines.
	 * @return string
	 */
	public function _added( $lines ) {
		return $this->_lines( $lines, '+' );
	}

	/**
	 * Removed lines.
	 *
	 * @param array $lines Lines.
	 * @return string
	 */
	public function _deleted( $lines ) {
		return $this->_lines( $lines, '-' );
	}

	/**
	 * Changed lines.
	 *
	 * @param array $orig   Old lines.
	 * @param array $closed New lines.
	 * @return string
	 */
	public function _changed( $orig, $closed ) {
		return $this->_deleted( $orig ) . $this->_added( $closed );
	}

	// phpcs:enable
}
