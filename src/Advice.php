<?php
/**
 * Plain words for people who are not developers.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * A finding says what the code does. This says what that means for someone deciding whether
 * to update: when it is normal, when it is not, and what to do. It also turns a list of
 * findings into one of three verdicts.
 */
final class Advice {

	/**
	 * What to make of a finding, or '' when its own text already says it.
	 *
	 * @param string $id Finding ID.
	 * @return string
	 */
	public static function of( $id ) {
		$map = self::map();
		if ( isset( $map[ $id ] ) ) {
			return $map[ $id ];
		}
		return 0 === strpos( $id, 'surface-' ) ? __( 'Normal when the changelog mentions a new feature that needs it. Otherwise ask what it is for.', 'patchmark' ) : '';
	}

	/**
	 * Advice by finding ID.
	 *
	 * @return array<string, string>
	 */
	private static function map() {
		static $map = null;
		if ( null !== $map ) {
			return $map;
		}
		$map = array(
			// The header.
			'downgrade'              => __( 'Fine if you are rolling back on purpose. If you expected a newer version, you have the wrong zip.', 'patchmark' ),
			'same-version'           => __( 'Someone changed files without changing the version number. Find out who and why before replacing.', 'patchmark' ),
			'name'                   => __( 'Make sure this zip is for the plugin you think it is. A different name usually means a different plugin.', 'patchmark' ),
			'author'                 => __( 'Plugins are sold and handed over, and new owners have added unwanted code before. Check the plugin’s page for news about the change.', 'patchmark' ),
			'update-uri'             => __( 'Only accept this if the plugin’s author has announced it. If you don’t recognize the address, don’t update.', 'patchmark' ),
			'php'                    => __( 'Don’t update until your host has moved the site to a newer PHP version.', 'patchmark' ),
			'wp'                     => __( 'Update WordPress first, then this.', 'patchmark' ),
			'dependencies'           => __( 'Install and activate the plugins it needs first.', 'patchmark' ),
			'main-file'              => __( 'WordPress will see this as a new plugin and deactivate the old one. Reactivate it after updating and check that your settings are still there.', 'patchmark' ),
			'parent-missing'         => __( 'Install the parent theme first, or the site will break.', 'patchmark' ),
			// Files.
			'server-config'          => __( 'Common in security, caching and redirect plugins. In any other plugin, ask the author why it is there.', 'patchmark' ),
			'odd-php'                => __( 'There is rarely an honest reason to disguise a PHP file. Don’t update until the author has explained it.', 'patchmark' ),
			'php-in-assets'          => __( 'Often an empty index.php that only hides the folder, which is harmless. Open the file: anything longer than a line or two deserves a question.', 'patchmark' ),
			'executables'            => __( 'Some plugins bundle a tool for images or PDFs. If this plugin has no such feature, ask the author.', 'patchmark' ),
			'rewrite'                => __( 'Normal after a big new version. It does mean the changelog matters more than the diff: read it.', 'patchmark' ),
			// Code.
			'code-embedded'          => __( 'This is how backdoors are hidden. Don’t update, and report it to the plugin’s author or to WordPress.org.', 'patchmark' ),
			'code-input_call'        => __( 'This lets a visitor choose what the server runs. Don’t update without a developer’s opinion.', 'patchmark' ),
			'code-include_odd'       => __( 'Don’t update until a developer has looked at the file that is included.', 'patchmark' ),
			'code-eval'              => __( 'A few page builders and code-snippet plugins need this. In any other plugin it is a strong warning sign: ask a developer or the author.', 'patchmark' ),
			'code-include_input'     => __( 'A classic security hole. Ask a developer before updating.', 'patchmark' ),
			'code-unserialize_input' => __( 'A known way into a site. Ask a developer before updating.', 'patchmark' ),
			'code-shell'             => __( 'Expected in backup, image and deployment plugins. In anything else, ask the author what it runs.', 'patchmark' ),
			'code-blob'              => __( 'Sometimes an embedded image or font. If it sits in a PHP file next to code that decodes it, ask a developer.', 'patchmark' ),
			'code-variable_call'     => __( 'Usually harmless plumbing. Worth a developer’s minute if the plugin handles logins, payments or uploads.', 'patchmark' ),
			'code-dynamic'           => __( 'Old-fashioned more often than dangerous. Fine in a plugin you have trusted for years.', 'patchmark' ),
			'code-users'             => __( 'Expected in membership, shop and login plugins. In a plugin that has nothing to do with accounts, don’t update before asking.', 'patchmark' ),
			'code-decode'            => __( 'Very common and usually harmless. It only matters together with other findings.', 'patchmark' ),
			'code-obfuscated'        => __( 'Honest code doesn’t hide its own names. Don’t update without a developer’s opinion.', 'patchmark' ),
			'code-longline'          => __( 'Often a bundled library. If the file is the plugin’s own code, someone made it hard to read on purpose.', 'patchmark' ),
			'code-capability'        => __( 'Normal when the changelog mentions new roles or permissions. Otherwise ask what changed.', 'patchmark' ),
			'code-beacon'            => __( 'Usually analytics. Check that your privacy policy covers it, or that it can be turned off.', 'patchmark' ),
			'code-remote'            => __( 'Most plugins talk to some service. Only a concern if you don’t recognize where it connects.', 'patchmark' ),
			'code-writes'            => __( 'Normal for caching, backup, export and upload features.', 'patchmark' ),
			'hosts'                  => __( 'Look at the names. A service you know, or the author’s own site, is fine. An address you can’t place is worth a search.', 'patchmark' ),
			'hosts-ip'               => __( 'Ask the author what this address is. Don’t update if nobody can tell you.', 'patchmark' ),
			// The integrity check.
			'integrity-php'          => __( 'If nobody on your team changed this plugin, treat the site as possibly hacked: reinstall the plugin from WordPress.org and change your passwords.', 'patchmark' ),
			'integrity-files'        => __( 'Often a translation or a leftover file. Look at each one; reinstalling the plugin from WordPress.org removes the doubt.', 'patchmark' ),
		);
		return $map;
	}

	/**
	 * One of three verdicts for a set of findings.
	 *
	 * @param int $danger Serious findings.
	 * @param int $warn   Findings to check.
	 * @return string ask, look or ok.
	 */
	public static function level( $danger, $warn ) {
		if ( $danger > 0 ) {
			return 'ask';
		}
		return $warn > 0 ? 'look' : 'ok';
	}

	/**
	 * The verdict as a headline.
	 *
	 * @param string $level ask, look or ok.
	 * @return string
	 */
	public static function headline( $level ) {
		if ( 'ask' === $level ) {
			return __( 'Ask a developer before updating', 'patchmark' );
		}
		if ( 'look' === $level ) {
			return __( 'Worth a look before updating', 'patchmark' );
		}
		return __( 'Looks like a normal update', 'patchmark' );
	}

	/**
	 * The verdict with its reason, as one sentence for a flag or an email.
	 *
	 * @param int $danger Serious findings.
	 * @param int $warn   Findings to check.
	 * @return string
	 */
	public static function sentence( $danger, $warn ) {
		$level = self::level( $danger, $warn );
		if ( 'ask' === $level ) {
			/* translators: 1: verdict, 2: number of findings. */
			return sprintf( _n( '%1$s: %2$d serious finding.', '%1$s: %2$d serious findings.', $danger, 'patchmark' ), self::headline( $level ), $danger );
		}
		if ( 'look' === $level ) {
			/* translators: 1: verdict, 2: number of findings. */
			return sprintf( _n( '%1$s: %2$d thing to check.', '%1$s: %2$d things to check.', $warn, 'patchmark' ), self::headline( $level ), $warn );
		}
		/* translators: %s: verdict. */
		return sprintf( __( '%s: nothing unusual found.', 'patchmark' ), self::headline( $level ) );
	}
}
