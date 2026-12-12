<?php
/**
 * Removes what Patchmark saved: the update log, the results of checking updates ahead of time,
 * its options, and each user's light or dark theme choice.
 *
 * @package Patchmark
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_metadata( 'user', 0, 'patchmark_theme', '', true );

require_once __DIR__ . '/src/Precheck.php';
require_once __DIR__ . '/src/Log.php';
ClearanceClarence\Patchmark\Log::drop();
