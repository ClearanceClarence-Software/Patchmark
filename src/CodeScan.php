<?php
/**
 * Reads one source file: what it declares, which hooks and routes it registers, and code that
 * deserves a second look.
 *
 * @package Patchmark
 */

namespace ClearanceClarence\Patchmark;

defined( 'ABSPATH' ) || exit;

/**
 * PHP is read with the tokenizer, so a word in a comment or a method that happens to be called
 * exec() is not mistaken for a call. Other text files only get a light scan for addresses.
 */
final class CodeScan {

	/**
	 * Functions worth a second look, by signal.
	 */
	const CALLS = array(
		'shell'   => array( 'shell_exec', 'exec', 'system', 'passthru', 'proc_open', 'popen', 'pcntl_exec' ),
		'dynamic' => array( 'create_function', 'assert' ),
		'decode'  => array( 'base64_decode', 'str_rot13', 'gzinflate', 'gzuncompress', 'gzdecode', 'hex2bin', 'convert_uudecode' ),
		'users'   => array( 'wp_create_user', 'wp_insert_user', 'add_role', 'wp_set_auth_cookie', 'wp_set_current_user', 'grant_super_admin' ),
		'remote'  => array( 'wp_remote_get', 'wp_remote_post', 'wp_remote_request', 'wp_remote_head', 'wp_safe_remote_get', 'wp_safe_remote_post', 'wp_safe_remote_request', 'curl_init', 'curl_exec', 'curl_multi_exec', 'fsockopen', 'pfsockopen', 'stream_socket_client', 'download_url' ),
		'writes'  => array( 'file_put_contents', 'fwrite', 'fputs', 'move_uploaded_file', 'wp_upload_bits', 'unlink', 'rename', 'copy', 'rmdir' ),
	);

	/**
	 * Functions that call the function named by their first argument.
	 */
	const CALLERS = array( 'call_user_func', 'call_user_func_array', 'array_map', 'register_shutdown_function', 'register_tick_function', 'forward_static_call', 'forward_static_call_array' );

	/**
	 * Functions that call the function named by their second argument.
	 */
	const CALLERS_SECOND = array( 'array_filter', 'array_walk', 'usort', 'uasort', 'uksort', 'preg_replace_callback' );

	/**
	 * Functions that open a file or an address, by name.
	 */
	const OPENERS = array( 'file_get_contents', 'fopen', 'file', 'readfile', 'copy' );

	/**
	 * Files where "<?php" is part of the text: documentation, templates and translations.
	 */
	const PROSE_EXT = array( 'md', 'markdown', 'txt', 'rst', 'html', 'htm', 'pot', 'po', 'twig', 'tpl', 'mustache', 'hbs', 'vue', 'svelte', 'xml', 'json', 'map', 'lock', 'js', 'mjs', 'cjs', 'jsx', 'ts', 'tsx', 'css', 'scss', 'sass', 'less', 'yml', 'yaml', 'neon', 'dist', 'log', 'csv', 'tsv', 'sql', 'sh' );

	/**
	 * Extensions a PHP include normally names.
	 */
	const INCLUDE_EXT = array( 'php', 'phtml', 'inc', 'html', 'htm', 'tpl', 'twig', 'mustache', 'hbs' );

	/**
	 * What a plugin declares or creates, compared between versions.
	 */
	const SYMBOLS = array( 'functions', 'classes', 'methods', 'hooks', 'routes', 'shortcodes', 'post_types', 'blocks', 'cron', 'admin_pages', 'tables', 'options', 'capabilities' );

	/**
	 * Admin page functions, by the position of their menu slug argument.
	 */
	const ADMIN_PAGES = array(
		'add_menu_page'       => 4,
		'add_submenu_page'    => 5,
		'add_options_page'    => 4,
		'add_management_page' => 4,
		'add_theme_page'      => 4,
		'add_plugins_page'    => 4,
		'add_users_page'      => 4,
		'add_dashboard_page'  => 4,
		'add_posts_page'      => 4,
		'add_media_page'      => 4,
		'add_pages_page'      => 4,
		'add_comments_page'   => 4,
		'add_links_page'      => 4,
	);

	/**
	 * Hosts that are only ever documentation or schema references. WordPress's own domains
	 * and their subdomains are matched by QUIET_SUFFIX instead.
	 */
	const QUIET_HOSTS = array( 'www.w3.org', 'w3.org', 'schema.org', 'json-schema.org', 'www.gnu.org', 'gnu.org', 'opensource.org', 'creativecommons.org', 'php.net', 'www.php.net', 'secure.php.net', 'developer.mozilla.org', 'example.com', 'www.example.com', 'example.org', 'example.net', 'localhost', 'semver.org', 'keepachangelog.com', 'ogp.me', 'purl.org', 'xmlns.com', 'ns.adobe.com' );

	/**
	 * WordPress's own domains and their subdomains.
	 */
	const QUIET_SUFFIX = '/(^|\.)(wordpress|wp|w)\.org$/';

	/**
	 * Result of a scan.
	 *
	 * @param string $code Source.
	 * @param string $rel  Path, for the file type.
	 * @return array{signals: array<string, int[]>, hosts: array<string, int>, symbols: array<string, string[]>}
	 */
	public static function scan( $code, $rel ) {
		$ext  = Comparison::ext( $rel );
		$code = (string) $code;
		if ( in_array( $ext, array( 'php', 'phtml', 'inc', 'php5', 'php7', 'phps' ), true ) ) {
			return self::php( $code );
		}
		// PHP in a file that isn't PHP: an image, a font, a data file. The web server won't
		// run it, but an include will.
		$at = in_array( $ext, self::PROSE_EXT, true ) ? false : stripos( $code, '<?php' );
		if ( false !== $at ) {
			$out                        = self::php( $code );
			$out['signals']['embedded'] = array( substr_count( $code, "\n", 0, $at ) + 1 );
			return $out;
		}
		$out = self::empty_result();
		if ( in_array( $ext, array( 'js', 'mjs', 'cjs', 'jsx', 'ts', 'tsx' ), true ) ) {
			$out['hosts'] = self::hosts( $code );
			foreach ( self::lines_matching( $code, '/\beval\s*\(|\bnew\s+Function\s*\(/' ) as $line ) {
				$out['signals']['eval'][] = $line;
			}
			foreach ( self::lines_matching( $code, '/\bsendBeacon\s*\(/' ) as $line ) {
				$out['signals']['beacon'][] = $line;
			}
		} elseif ( in_array( $ext, array( 'json', 'html', 'htm', 'xml', 'ini', 'yml', 'yaml', 'htaccess' ), true ) ) {
			$out['hosts'] = self::hosts( $code );
			// Blocks registered from a folder name themselves in block.json.
			if ( 'block.json' === basename( $rel ) ) {
				$block = json_decode( (string) $code, true );
				if ( is_array( $block ) && isset( $block['name'] ) && is_string( $block['name'] ) && preg_match( '#^[a-z0-9-]+/[a-z0-9-]+$#', $block['name'] ) ) {
					$out['symbols']['blocks'][] = $block['name'];
				}
			}
		}
		return $out;
	}

	/**
	 * Tokenizer pass over PHP.
	 *
	 * @param string $code Source.
	 * @return array
	 */
	private static function php( $code ) {
		$out    = self::empty_result();
		$tokens = token_get_all( $code );
		$count  = count( $tokens );

		$call_map = array();
		foreach ( self::CALLS as $signal => $names ) {
			foreach ( $names as $name ) {
				$call_map[ $name ] = $signal;
			}
		}

		$namespace  = '';
		$class      = '';
		$class_end  = -1;
		$depth      = 0;
		$line       = 1;
		$code_index = array(); // Indexes of the tokens that are not whitespace or comments.

		for ( $i = 0; $i < $count; $i++ ) {
			$t = $tokens[ $i ];
			if ( is_array( $t ) ) {
				$line = $t[2];
				if ( T_WHITESPACE !== $t[0] && T_COMMENT !== $t[0] && T_DOC_COMMENT !== $t[0] ) {
					$code_index[] = $i;
				}
			} else {
				$code_index[] = $i;
			}
		}

		// Minified PHP is rare in plugins and common in injected code.
		foreach ( preg_split( '/\R/', $code ) as $no => $text_line ) {
			if ( strlen( $text_line ) > 4000 && substr_count( $text_line, ';' ) > 20 ) {
				$out['signals']['longline'][] = $no + 1;
			}
		}

		// Tables, from the SQL wherever it is built: "CREATE TABLE {$wpdb->prefix}shop_orders (".
		if ( preg_match_all( '/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?[`\'"]?(?:\{?\$[\w>\-]+\}?|[\'"]\s*\.\s*\$[\w>\-]+\s*\.\s*[\'"])?`?([A-Za-z_][A-Za-z0-9_]*)/i', $code, $tables ) ) {
			$out['symbols']['tables'] = $tables[1];
		}

		$chr_lines = array();
		$n         = count( $code_index );
		$k         = -1;
		while ( ++$k < $n ) {
			$t    = $tokens[ $code_index[ $k ] ];
			$id   = is_array( $t ) ? $t[0] : null;
			$text = is_array( $t ) ? $t[1] : $t;
			$line = is_array( $t ) ? $t[2] : $line;
			$prev = $k > 0 ? $tokens[ $code_index[ $k - 1 ] ] : null;
			$next = $k + 1 < $n ? $tokens[ $code_index[ $k + 1 ] ] : null;

			// Braces, to know when a class body ends.
			if ( '{' === $text || T_CURLY_OPEN === $id || T_DOLLAR_OPEN_CURLY_BRACES === $id ) {
				++$depth;
			} elseif ( '}' === $text ) {
				--$depth;
				if ( $depth === $class_end ) {
					$class     = '';
					$class_end = -1;
				}
			}

			if ( T_NAMESPACE === $id ) {
				$namespace = self::read_name( $tokens, $code_index, $k + 1 );
				continue;
			}

			if ( in_array( $id, self::class_tokens(), true ) && ! self::is_member_access( $prev ) && is_array( $next ) && T_STRING === $next[0] ) {
				// "class Foo" but not "Foo::class" or "new class".
				$class                       = ltrim( $namespace . '\\' . $next[1], '\\' );
				$class_end                   = $depth;
				$out['symbols']['classes'][] = $class;
				continue;
			}

			if ( T_FUNCTION === $id && is_array( $next ) && T_STRING === $next[0] ) {
				$name = $next[1];
				if ( '' === $class ) {
					$out['symbols']['functions'][] = ltrim( $namespace . '\\' . $name, '\\' );
				} elseif ( self::is_public( $tokens, $code_index, $k ) ) {
					$out['symbols']['methods'][] = $class . '::' . $name;
				}
				continue;
			}

			if ( T_EVAL === $id ) {
				$out['signals']['eval'][] = $line;
				continue;
			}

			if ( '`' === $text ) {
				$out['signals']['shell'][] = $line;
				// Skip to the closing backtick.
				while ( $k + 1 < $n && '`' !== $tokens[ $code_index[ $k + 1 ] ] ) {
					++$k;
				}
				++$k;
				continue;
			}

			if ( in_array( $id, array( T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE ), true ) ) {
				if ( self::statement_uses_input( $tokens, $code_index, $k + 1 ) ) {
					$out['signals']['include_input'][] = $line;
				} elseif ( self::includes_odd_file( $tokens, $code_index, $k + 1 ) ) {
					$out['signals']['include_odd'][] = $line;
				}
				continue;
			}

			// $_GET['f']( … ): the visitor names the function.
			if ( T_VARIABLE === $id && self::is_input( $text ) && self::is_called( $tokens, $code_index, $k + 1 ) ) {
				$out['signals']['input_call'][] = $line;
				continue;
			}

			// $f( $_POST['x'] ): a function chosen at runtime, fed by the visitor.
			if ( T_VARIABLE === $id && '(' === $next && ! self::is_member_access( $prev ) && '$this' !== $text && self::statement_uses_input( $tokens, $code_index, $k + 2 ) ) {
				$out['signals']['variable_call'][] = $line;
				continue;
			}

			// 'sys' . 'tem': a function name split up so a search for it finds nothing.
			if ( T_CONSTANT_ENCAPSED_STRING === $id && '.' === $next && '.' !== $prev ) {
				$joined = self::joined_literals( $tokens, $code_index, $k );
				if ( null !== $joined && ( isset( $call_map[ $joined ] ) || in_array( $joined, array( 'eval', 'assert', 'create_function', 'base64_decode', 'gzinflate', 'str_rot13', 'call_user_func', 'call_user_func_array' ), true ) ) ) {
					$out['signals']['obfuscated'][] = $line;
				}
			}

			if ( T_CONSTANT_ENCAPSED_STRING === $id || T_ENCAPSED_AND_WHITESPACE === $id ) {
				foreach ( self::hosts( $text ) as $host => $unused ) {
					if ( ! isset( $out['hosts'][ $host ] ) ) {
						$out['hosts'][ $host ] = $line;
					}
				}
				if ( strlen( $text ) > 1000 && preg_match( '/^[\'"]?[A-Za-z0-9+\/=\s]{1000,}[\'"]?$/', $text ) ) {
					$out['signals']['blob'][] = $line;
				}
				// "\x65\x76\x61\x6c": names spelled in escapes so they can't be searched for.
				if ( preg_match_all( '/\\\\(?:x[0-9a-fA-F]{2}|[0-7]{3})/', $text ) >= 8 ) {
					$out['signals']['obfuscated'][] = $line;
				}
				continue;
			}

			$is_name = T_STRING === $id || ( defined( 'T_NAME_FULLY_QUALIFIED' ) && T_NAME_FULLY_QUALIFIED === $id );
			if ( ! $is_name || ! is_string( $next ) || '(' !== $next || ( is_array( $prev ) && T_FUNCTION === $prev[0] ) ) {
				continue;
			}
			if ( self::is_member_access( $prev ) ) {
				// $wp_filesystem->put_contents() writes a file like file_put_contents() does.
				if ( 'put_contents' === strtolower( $text ) ) {
					$out['signals']['writes'][] = $line;
				}
				// A role's add_cap() method, which grants a capability.
				if ( 'add_cap' === strtolower( $text ) ) {
					$out['signals']['capability'][] = $line;
					$cap                            = self::first_argument( $tokens, $code_index, $k + 2 );
					if ( null !== $cap ) {
						$out['symbols']['capabilities'][] = $cap;
					}
				}
				continue;
			}

			// A plain function call. "\exec(" counts the same as "exec(".
			$name = strtolower( ltrim( $text, '\\' ) );
			if ( isset( $call_map[ $name ] ) ) {
				$out['signals'][ $call_map[ $name ] ][] = $line;
			}
			if ( 'unserialize' === $name && self::statement_uses_input( $tokens, $code_index, $k + 1 ) ) {
				$out['signals']['unserialize_input'][] = $line;
			}

			// call_user_func( 'system', … ) is system( … ) under another name.
			$position = in_array( $name, self::CALLERS, true ) ? 1 : ( in_array( $name, self::CALLERS_SECOND, true ) ? 2 : 0 );
			if ( $position ) {
				$callback = self::nth_argument( $tokens, $code_index, $k + 2, $position );
				$callback = null === $callback ? '' : strtolower( ltrim( $callback, '\\' ) );
				if ( isset( $call_map[ $callback ] ) ) {
					$out['signals'][ $call_map[ $callback ] ][] = $line;
				} elseif ( 1 === $position && self::argument_uses_input( $tokens, $code_index, $k + 2 ) ) {
					$out['signals']['input_call'][] = $line;
				}
			}

			// file_get_contents( 'https://…' ) and friends are requests too.
			if ( in_array( $name, self::OPENERS, true ) ) {
				$target = self::nth_argument( $tokens, $code_index, $k + 2, 1 );
				if ( null !== $target && preg_match( '#^(https?|ftps?|ssh2\.\w+)://#i', $target ) ) {
					$out['signals']['remote'][] = $line;
				}
			}

			if ( 'chr' === $name ) {
				$chr_lines[ $line ] = isset( $chr_lines[ $line ] ) ? $chr_lines[ $line ] + 1 : 1;
				if ( 6 === $chr_lines[ $line ] ) {
					$out['signals']['obfuscated'][] = $line; // chr(101).chr(118).chr(97)… spells a name.
				}
			}
			if ( 'strrev' === $name ) {
				$out['signals']['decode'][] = $line;
			}
			if ( isset( self::ADMIN_PAGES[ $name ] ) ) {
				$slug = self::nth_argument( $tokens, $code_index, $k + 2, self::ADMIN_PAGES[ $name ] );
				if ( null !== $slug ) {
					$out['symbols']['admin_pages'][] = $slug;
				}
			}
			// The hook name comes after a timestamp, which is rarely a plain string.
			$cron_arg = array(
				'wp_schedule_event'        => 3,
				'wp_schedule_single_event' => 2,
			);
			if ( isset( $cron_arg[ $name ] ) ) {
				$hook = self::nth_argument( $tokens, $code_index, $k + 2, $cron_arg[ $name ] );
				if ( null !== $hook ) {
					$out['symbols']['cron'][] = $hook;
				}
			}
			if ( 'preg_replace' === $name ) {
				$pattern = self::first_argument( $tokens, $code_index, $k + 2 );
				// The /e modifier ran the replacement as PHP (removed in PHP 7, still seen in malware).
				if ( null !== $pattern && preg_match( '/^(.).*\1[a-zA-Z]*e[a-zA-Z]*$/s', $pattern ) ) {
					$out['signals']['eval'][] = $line;
				}
			}

			$first = self::first_argument( $tokens, $code_index, $k + 2 );
			if ( null === $first ) {
				continue;
			}
			if ( in_array( $name, array( 'do_action', 'apply_filters', 'do_action_ref_array', 'apply_filters_ref_array', 'do_action_deprecated', 'apply_filters_deprecated' ), true ) ) {
				$out['symbols']['hooks'][] = $first;
			} elseif ( 'add_shortcode' === $name ) {
				$out['symbols']['shortcodes'][] = $first;
			} elseif ( 'register_rest_route' === $name ) {
				$second = self::nth_argument( $tokens, $code_index, $k + 2, 2 );
				if ( null !== $second ) {
					$out['symbols']['routes'][] = '/' . trim( $first, '/' ) . '/' . ltrim( $second, '/' );
				}
			} elseif ( in_array( $name, array( 'add_option', 'update_option', 'add_site_option', 'update_site_option' ), true ) ) {
				$out['symbols']['options'][] = $first;
			} elseif ( 'register_post_type' === $name ) {
				$out['symbols']['post_types'][] = $first;
			} elseif ( 'register_block_type' === $name && preg_match( '#^[a-z0-9-]+/[a-z0-9-]+$#', $first ) ) {
				$out['symbols']['blocks'][] = $first;
			}
		}

		foreach ( $out['symbols'] as $key => $list ) {
			$out['symbols'][ $key ] = array_values( array_unique( $list ) );
		}
		return $out;
	}

	/**
	 * Empty result.
	 *
	 * @return array
	 */
	private static function empty_result() {
		return array(
			'signals' => array(),
			'hosts'   => array(),
			'symbols' => array_fill_keys( self::SYMBOLS, array() ),
		);
	}

	/**
	 * Tokens that open a class-like declaration.
	 *
	 * @return int[]
	 */
	private static function class_tokens() {
		$ids = array( T_CLASS, T_INTERFACE, T_TRAIT );
		if ( defined( 'T_ENUM' ) ) {
			$ids[] = T_ENUM;
		}
		return $ids;
	}

	/**
	 * Whether a token is ->, ?-> or ::.
	 *
	 * @param mixed $token Token.
	 * @return bool
	 */
	private static function is_member_access( $token ) {
		if ( ! is_array( $token ) ) {
			return false;
		}
		$ids = array( T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_NEW );
		if ( defined( 'T_NULLSAFE_OBJECT_OPERATOR' ) ) {
			$ids[] = T_NULLSAFE_OBJECT_OPERATOR;
		}
		return in_array( $token[0], $ids, true );
	}

	/**
	 * Whether the method declared at $k is public (no private or protected before it).
	 *
	 * @param array $tokens Tokens.
	 * @param int[] $index  Code token indexes.
	 * @param int   $k      Position of the function keyword.
	 * @return bool
	 */
	private static function is_public( array $tokens, array $index, $k ) {
		for ( $j = $k - 1; $j >= 0 && $j >= $k - 4; $j-- ) {
			$t = $tokens[ $index[ $j ] ];
			if ( ! is_array( $t ) ) {
				break;
			}
			if ( T_PRIVATE === $t[0] || T_PROTECTED === $t[0] ) {
				return false;
			}
			if ( ! in_array( $t[0], array( T_PUBLIC, T_STATIC, T_ABSTRACT, T_FINAL ), true ) ) {
				break;
			}
		}
		return true;
	}

	/**
	 * Reads a (possibly qualified) name starting at $k.
	 *
	 * @param array $tokens Tokens.
	 * @param int[] $index  Code token indexes.
	 * @param int   $k      Start.
	 * @return string
	 */
	private static function read_name( array $tokens, array $index, $k ) {
		$name  = '';
		$parts = array( T_STRING, T_NS_SEPARATOR );
		if ( defined( 'T_NAME_QUALIFIED' ) ) {
			$parts[] = T_NAME_QUALIFIED;
			$parts[] = T_NAME_FULLY_QUALIFIED;
		}
		$n = count( $index );
		for ( ; $k < $n; $k++ ) {
			$t = $tokens[ $index[ $k ] ];
			if ( ! is_array( $t ) || ! in_array( $t[0], $parts, true ) ) {
				break;
			}
			$name .= $t[1];
		}
		return trim( $name, '\\' );
	}

	/**
	 * The first argument when it is a plain string, or a string with variables written out as
	 * {$var} (dynamic hook names such as "save_post_{$post_type}").
	 *
	 * @param array $tokens Tokens.
	 * @param int[] $index  Code token indexes.
	 * @param int   $k      Position after the opening parenthesis.
	 * @return string|null
	 */
	private static function first_argument( array $tokens, array $index, $k ) {
		return self::nth_argument( $tokens, $index, $k, 1 );
	}

	/**
	 * The nth argument when it is a string.
	 *
	 * @param array $tokens Tokens.
	 * @param int[] $index  Code token indexes.
	 * @param int   $k      Position after the opening parenthesis.
	 * @param int   $nth    1-based argument number.
	 * @return string|null
	 */
	private static function nth_argument( array $tokens, array $index, $k, $nth ) {
		$n     = count( $index );
		$arg   = 1;
		$depth = 0;
		for ( ; $k < $n && $arg < $nth; $k++ ) {
			$t = $tokens[ $index[ $k ] ];
			if ( '(' === $t || '[' === $t ) {
				++$depth;
			} elseif ( ')' === $t || ']' === $t ) {
				if ( 0 === $depth-- ) {
					return null;
				}
			} elseif ( ',' === $t && 0 === $depth ) {
				++$arg;
			}
		}
		if ( $k >= $n ) {
			return null;
		}

		$t = $tokens[ $index[ $k ] ];
		if ( is_array( $t ) && T_CONSTANT_ENCAPSED_STRING === $t[0] ) {
			$next = $k + 1 < $n ? $tokens[ $index[ $k + 1 ] ] : null;
			if ( ',' === $next || ')' === $next ) {
				$inner = substr( $t[1], 1, -1 );
				// Single quotes only escape \\ and \', so a regex such as \d+ stays as written.
				return "'" === $t[1][0] ? str_replace( array( '\\\\', "\\'" ), array( '\\', "'" ), $inner ) : stripcslashes( $inner );
			}
			return null;
		}
		if ( '"' === $t ) {
			// "prefix_{$var}_suffix": keep the literal parts and write variables as {$var}.
			$text = '';
			for ( $k++; $k < $n; $k++ ) {
				$p = $tokens[ $index[ $k ] ];
				if ( '"' === $p ) {
					return '' === $text ? null : $text;
				}
				$text .= is_array( $p ) ? $p[1] : $p;
				if ( strlen( $text ) > 200 ) {
					return null;
				}
			}
		}
		return null;
	}

	/**
	 * Whether a variable is one the visitor fills in.
	 *
	 * @param string $name Variable name, with the dollar sign.
	 * @return bool
	 */
	private static function is_input( $name ) {
		return in_array( $name, array( '$_GET', '$_POST', '$_REQUEST', '$_COOKIE', '$_FILES' ), true );
	}

	/**
	 * Whether the tokens from $k on are array subscripts followed by a call: ['f']( … ).
	 *
	 * @param array $tokens Tokens.
	 * @param int[] $index  Code token indexes.
	 * @param int   $k      Position after the variable.
	 * @return bool
	 */
	private static function is_called( array $tokens, array $index, $k ) {
		$n     = count( $index );
		$depth = 0;
		$limit = $k + 30;
		for ( ; $k < $n && $k < $limit; $k++ ) {
			$t = $tokens[ $index[ $k ] ];
			if ( '[' === $t ) {
				++$depth;
			} elseif ( ']' === $t ) {
				--$depth;
			} elseif ( 0 === $depth ) {
				return '(' === $t;
			}
		}
		return false;
	}

	/**
	 * Whether the first argument of a call reads visitor input.
	 *
	 * @param array $tokens Tokens.
	 * @param int[] $index  Code token indexes.
	 * @param int   $k      Position after the opening parenthesis.
	 * @return bool
	 */
	private static function argument_uses_input( array $tokens, array $index, $k ) {
		$n     = count( $index );
		$depth = 0;
		$limit = $k + 30;
		for ( ; $k < $n && $k < $limit; $k++ ) {
			$t = $tokens[ $index[ $k ] ];
			if ( '(' === $t || '[' === $t ) {
				++$depth;
			} elseif ( ')' === $t || ']' === $t ) {
				if ( 0 === $depth-- ) {
					return false;
				}
			} elseif ( ',' === $t && 0 === $depth ) {
				return false;
			} elseif ( is_array( $t ) && T_VARIABLE === $t[0] && self::is_input( $t[1] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * String literals joined with dots, starting at $k, as one lowercase string. Null when
	 * there is only one, or something other than a literal is joined in.
	 *
	 * @param array $tokens Tokens.
	 * @param int[] $index  Code token indexes.
	 * @param int   $k      Position of the first literal.
	 * @return string|null
	 */
	private static function joined_literals( array $tokens, array $index, $k ) {
		$n     = count( $index );
		$text  = '';
		$parts = 0;
		for ( ; $k < $n; $k += 2 ) {
			$t = $tokens[ $index[ $k ] ];
			if ( ! is_array( $t ) || T_CONSTANT_ENCAPSED_STRING !== $t[0] ) {
				return null;
			}
			$text .= substr( $t[1], 1, -1 );
			++$parts;
			if ( strlen( $text ) > 40 ) {
				return null;
			}
			if ( $k + 1 >= $n || '.' !== $tokens[ $index[ $k + 1 ] ] ) {
				break;
			}
		}
		return $parts > 1 ? strtolower( $text ) : null;
	}

	/**
	 * Whether an include names a file that is not PHP or a template (an image, a text file),
	 * or an address.
	 *
	 * @param array $tokens Tokens.
	 * @param int[] $index  Code token indexes.
	 * @param int   $k      Position after the include keyword.
	 * @return bool
	 */
	private static function includes_odd_file( array $tokens, array $index, $k ) {
		$n     = count( $index );
		$limit = $k + 40;
		$last  = null;
		$first = true;
		for ( ; $k < $n && $k < $limit; $k++ ) {
			$t = $tokens[ $index[ $k ] ];
			if ( ';' === $t ) {
				break;
			}
			if ( is_array( $t ) && T_CONSTANT_ENCAPSED_STRING === $t[0] ) {
				$last = substr( $t[1], 1, -1 );
				if ( $first && preg_match( '#^(https?|ftps?|data|php|expect|zip|phar)://|^data:#i', $last ) ) {
					return true;
				}
			}
			if ( '(' !== $t ) {
				$first = false;
			}
		}
		if ( null === $last || ! preg_match( '/\.([A-Za-z0-9]{1,5})$/', $last, $m ) ) {
			return false;
		}
		return ! in_array( strtolower( $m[1] ), self::INCLUDE_EXT, true );
	}

	/**
	 * Whether the statement from $k on reads $_GET, $_POST, $_REQUEST, $_COOKIE or $_FILES.
	 *
	 * @param array $tokens Tokens.
	 * @param int[] $index  Code token indexes.
	 * @param int   $k      Start.
	 * @return bool
	 */
	private static function statement_uses_input( array $tokens, array $index, $k ) {
		$depth = 0;
		$n     = count( $index );
		$limit = $k + 40;
		for ( ; $k < $n && $k < $limit; $k++ ) {
			$t = $tokens[ $index[ $k ] ];
			if ( ';' === $t || ( ')' === $t && 0 === $depth-- ) ) {
				return false;
			}
			if ( '(' === $t ) {
				++$depth;
			}
			if ( is_array( $t ) && T_VARIABLE === $t[0] && in_array( $t[1], array( '$_GET', '$_POST', '$_REQUEST', '$_COOKIE', '$_FILES', '$_SERVER' ), true ) ) {
				return '$_SERVER' !== $t[1];
			}
		}
		return false;
	}

	/**
	 * Hosts named in http(s) URLs.
	 *
	 * @param string $text Text.
	 * @return array<string, int> Host => line.
	 */
	public static function hosts( $text ) {
		$out  = array();
		$text = (string) $text;
		if ( ! preg_match_all( '#https?://([a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)+)#i', $text, $m, PREG_OFFSET_CAPTURE ) ) {
			return $out;
		}
		$line = 1;
		$seen = 0;
		foreach ( $m[1] as $match ) {
			$host = strtolower( $match[0] );
			if ( in_array( $host, self::QUIET_HOSTS, true ) || preg_match( self::QUIET_SUFFIX, $host ) || preg_match( '/\.(test|local|localhost|invalid|example)$/', $host ) ) {
				continue;
			}
			if ( ! preg_match( '/[a-z]/', $host ) && ! self::is_public_ip( $host ) ) {
				continue; // A version number or a loopback address, not somewhere to connect to.
			}
			if ( ! isset( $out[ $host ] ) ) {
				// Lines are counted from the previous match on, so a file full of URLs stays fast.
				$line        += substr_count( $text, "\n", $seen, $match[1] - $seen );
				$seen         = $match[1];
				$out[ $host ] = $line;
			}
		}
		return $out;
	}

	/**
	 * Whether a host is an IPv4 address on the public internet.
	 *
	 * @param string $host Host.
	 * @return bool
	 */
	public static function is_public_ip( $host ) {
		return false !== filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
	}

	/**
	 * Line numbers where a pattern matches.
	 *
	 * @param string $text    Text.
	 * @param string $pattern Regex.
	 * @return int[]
	 */
	private static function lines_matching( $text, $pattern ) {
		$out = array();
		if ( preg_match_all( $pattern, (string) $text, $m, PREG_OFFSET_CAPTURE ) ) {
			$line = 1;
			$seen = 0;
			foreach ( $m[0] as $match ) {
				$line += substr_count( $text, "\n", $seen, $match[1] - $seen );
				$seen  = $match[1];
				$out[] = $line;
			}
		}
		return $out;
	}
}
