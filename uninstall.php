<?php
/**
 * Removes what Patchmark saved: each user's light or dark theme choice. Reviews are never stored.
 *
 * @package Patchmark
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_metadata( 'user', 0, 'patchmark_theme', '', true );
