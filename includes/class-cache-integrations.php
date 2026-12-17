<?php

namespace Serfe\AI_Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Integrates with full-page and bytecode caching plugins. */
final class Cache_Integrations {
	/** @var array<int, string> Known AI agents and developer tools that should bypass HTML page cache. */
	const REJECTED_USER_AGENTS = array(
		'curl',
		'GPTBot',
		'ChatGPT-User',
		'ClaudeBot',
		'Claude-Web',
		'anthropic-ai',
		'PerplexityBot',
		'Google-Extended',
		'Bytespider',
		'CCBot',
		'cohere-ai',
		'OAI-SearchBot',
		'Applebot-Extended',
		'Diffbot',
		'FacebookBot',
	);

	/** FilesMatch pattern for W3 Total Cache Disk: Enhanced HTML entries, as used by W3TC for cached Link headers. */
	const W3TC_FILES_MATCH = '\\.html[_a-z]*$';

	/** Markers of the header block kept inside the W3 Total Cache rules file. */
	const W3TC_MARKER_BEGIN = '# BEGIN Serfe AI Discovery cached headers';
	const W3TC_MARKER_END   = '# END Serfe AI Discovery cached headers';

	/** @var array<string, bool> Link header values sent by this plugin during the current request. */
	private static $sent_link_values = array();

	/** @var string Directory, relative to the Disk: Enhanced root, of the entry being stored when it shares W3TC's rules file. */
	private static $w3tc_shared_entry_dir = '';

	/** @var array<string, bool> Link header values to store in the shared W3TC rules file. */
	private static $w3tc_shared_links = array();

	/** Register hooks for supported caching plugins. */
	public static function register_hooks() {
		add_action( 'updated_option', array( __CLASS__, 'publication_changed' ), 30, 3 );
		add_filter( 'rocket_cache_reject_uri', array( __CLASS__, 'filter_rocket_reject_uri' ) );
		add_filter( 'rocket_cache_reject_ua', array( __CLASS__, 'filter_rocket_reject_ua' ) );
		add_filter( 'rocket_config_file', array( __CLASS__, 'filter_rocket_config_file' ), 10, 1 );
		add_filter( 'rocket_htaccess_mod_rewrite', array( __CLASS__, 'filter_htaccess_bypass_markdown' ), 10, 1 );
		add_filter( 'after_rocket_htaccess_rules', array( __CLASS__, 'filter_rocket_after_htaccess_rules' ), 10, 1 );
		add_action( 'after_rocket_clean_domain', array( __CLASS__, 'on_cache_purged' ), 20, 0 );
		add_action( 'after_rocket_clean_post', array( __CLASS__, 'on_cache_purged' ), 20, 0 );
		add_action( 'rocket_after_clean_domain', array( __CLASS__, 'on_cache_purged' ), 20, 0 );

		add_filter( 'litespeed_can_cache', array( __CLASS__, 'filter_can_cache_request' ), 10, 1 );
		add_filter( 'litespeed_optm_uri_exc', array( __CLASS__, 'filter_litespeed_exclude_uri' ), 10, 1 );
		add_action( 'litespeed_purged_all', array( __CLASS__, 'on_cache_purged' ), 20, 0 );

		add_filter( 'w3tc_can_cache', array( __CLASS__, 'filter_can_cache_request' ), 10, 1 );
		add_filter( 'w3tc_can_print_comment', array( __CLASS__, 'filter_can_cache_request' ), 10, 1 );
		add_filter( 'w3tc_pagecache_rules_apache', array( __CLASS__, 'filter_htaccess_bypass_markdown' ), 10, 1 );
		add_filter( 'w3tc_pagecache_set', array( __CLASS__, 'filter_w3tc_pagecache_set' ), 10, 3 );
		add_filter( 'w3tc_pagecache_set_header', array( __CLASS__, 'filter_w3tc_pagecache_set_header' ), 20, 3 );
		add_filter( 'w3tc_pagecache_rules_apache_rewrite_cond', array( __CLASS__, 'filter_w3tc_apache_rewrite_cond' ), 10, 1 );
		add_filter( 'w3tc_pagecache_rules_nginx_rewrite_cond', array( __CLASS__, 'filter_w3tc_nginx_rewrite_cond' ), 10, 1 );
		add_filter( 'w3tc_pgcache_rules_apache_last', array( __CLASS__, 'filter_w3tc_apache_vary_accept' ), 10, 1 );
		add_action( 'w3tc_flush_all', array( __CLASS__, 'on_cache_purged' ), 20, 0 );
		add_action( 'w3tc_flush_posts', array( __CLASS__, 'on_cache_purged' ), 20, 0 );
		add_action( 'w3tc_pgcache_flush', array( __CLASS__, 'on_cache_purged' ), 20, 0 );

		add_action( 'wp_cache_cleared', array( __CLASS__, 'on_cache_purged' ), 20, 0 );
		add_action( 'cache_enabler_complete_cache_cleared', array( __CLASS__, 'on_cache_purged' ), 20, 0 );
	}

	/** Only explicit publication changes require refreshing existing HTML advertisements. */
	public static function publication_changed( $option, $old, $updated ) {
		if ( Settings::OPTION !== $option || ! is_array( $old ) || ! is_array( $updated ) ) {
			return;
		}
		foreach ( array( 'markdown_enabled', 'api_catalog_enabled' ) as $key ) {
			if ( (int) ( isset( $old[ $key ] ) ? $old[ $key ] : 0 ) !== (int) ( isset( $updated[ $key ] ) ? $updated[ $key ] : 0 ) ) {
				self::sync_rocket_config();
				self::purge_page_caches();
				break;
			}
		}
	}

	/**
	 * Return human-readable names of active page-cache plugins or drop-ins.
	 *
	 * @return array<int, string>
	 */
	public static function active_cache_plugins() {
		$plugins = array();

		if ( defined( 'WP_ROCKET_VERSION' ) || function_exists( 'rocket_clean_domain' ) ) {
			$plugins[] = 'WP Rocket';
		}
		if ( defined( 'LSCWP_V' ) || class_exists( '\LiteSpeed\Purge' ) || class_exists( '\LiteSpeed\Core' ) ) {
			$plugins[] = 'LiteSpeed Cache';
		}
		if ( self::is_w3tc_active() ) {
			$plugins[] = 'W3 Total Cache';
		}
		if ( function_exists( 'wp_cache_clear_cache' ) || defined( 'WPSC_VERSION' ) ) {
			$plugins[] = 'WP Super Cache';
		}
		if ( function_exists( 'sg_cachepress_purge_cache' ) || defined( '\SiteGround_Optimizer\VERSION' ) ) {
			$plugins[] = 'SiteGround Optimizer';
		}
		if ( function_exists( 'wpfc_clear_all_cache' ) || class_exists( 'WpFastestCache' ) ) {
			$plugins[] = 'WP Fastest Cache';
		}
		if ( class_exists( '\Cache_Enabler' ) ) {
			$plugins[] = 'Cache Enabler';
		}
		if ( class_exists( '\autoptimizeCache' ) ) {
			$plugins[] = 'Autoptimize';
		}
		if ( empty( $plugins ) && defined( 'WP_CACHE' ) && WP_CACHE ) {
			$plugins[] = 'WP_CACHE (advanced-cache.php)';
		}

		return $plugins;
	}

	/**
	 * Whether the current HTTP request negotiates or targets a Markdown representation.
	 *
	 * @return bool
	 */
	public static function is_markdown_http_request() {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? strtok( wp_unslash( $_SERVER['REQUEST_URI'] ), '?' ) : '';
		if ( preg_match( '#/\.well-known/(?:search/?|mcp/server-card\.json)$#', $path ) ) {
			return true;
		}
		if ( defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE ) {
			return true;
		}
		if ( ! class_exists( __NAMESPACE__ . '\Request_Router' ) ) {
			return false;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Path inspected only by router helpers.
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		if ( Request_Router::is_markdown_uri( $uri ) ) {
			return true;
		}
		if ( ! Request_Router::is_negotiable_uri( $uri ) ) {
			return false;
		}
		$accept = isset( $_SERVER['HTTP_ACCEPT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT'] ) ) : '';
		if ( Request_Router::accepts_markdown( $accept ) ) {
			return true;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only query parameters.
		$markdown = isset( $_GET['markdown'] ) ? sanitize_text_field( wp_unslash( $_GET['markdown'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only query parameters.
		$format = isset( $_GET['format'] ) ? sanitize_text_field( wp_unslash( $_GET['format'] ) ) : '';

		return '1' === $markdown || 'markdown' === $format;
	}

	/**
	 * Prevent LiteSpeed Cache and W3 Total Cache from caching Markdown responses or appending HTML comments.
	 *
	 * @param mixed $can_cache Whether the current request can be cached.
	 * @return bool
	 */
	public static function filter_can_cache_request( $can_cache ) {
		if ( self::is_markdown_http_request() ) {
			return false;
		}
		return (bool) $can_cache;
	}

	/**
	 * Send a Link header and remember it so supported page caches can store it with the HTML entry.
	 *
	 * @param string $value Link header value, without the field name.
	 */
	public static function send_link_header( $value ) {
		$value = trim( (string) preg_replace( '/[\r\n\x00]/', '', (string) $value ) );
		if ( '' === $value || headers_sent() ) {
			return;
		}
		header( 'Link: ' . $value, false );
		self::$sent_link_values[ $value ] = true;
	}

	/**
	 * Track the W3 Total Cache Disk: Enhanced entry that is about to be stored.
	 *
	 * In Multisite, W3TC keeps each site's static-file rules (including gzip encoding) in the
	 * .htaccess file of the directory that also stores the site's homepage entry. W3TC replaces
	 * an entry's .htaccess file when it stores headers, so headers for that entry are written to
	 * a separate block of the same file instead.
	 *
	 * @param mixed  $data       Cache entry data.
	 * @param string $page_key   W3TC page key, relative to the Disk: Enhanced directory.
	 * @param string $page_group W3TC page group.
	 * @return mixed
	 */
	public static function filter_w3tc_pagecache_set( $data, $page_key = '', $page_group = '' ) {
		self::$w3tc_shared_entry_dir = '';
		if ( '' !== (string) $page_group || ! is_string( $page_key ) || '' === $page_key ) {
			return $data;
		}

		$rules_dir = self::w3tc_rules_dir();
		$entry_dir = trim( str_replace( '\\', '/', dirname( '/' . ltrim( str_replace( '\\', '/', $page_key ), '/' ) ) ), '/' );
		if ( '' !== $rules_dir && $entry_dir === $rules_dir ) {
			self::$w3tc_shared_entry_dir = $entry_dir;
			// A purge can preserve this shared file even when the next response has no Links.
			self::$w3tc_shared_links = array();
			self::write_w3tc_shared_header_rules();
		}

		return $data;
	}

	/**
	 * Keep this plugin's Link headers in W3 Total Cache Disk: Enhanced entries.
	 *
	 * W3TC drops response headers for Disk: Enhanced by default and lets other components keep
	 * them by returning a header with a FilesMatch pattern; W3TC then writes Apache Header rules
	 * next to the cached file. Only Link values sent by this plugin in the same request are kept.
	 *
	 * @param mixed  $header          Header after earlier filters, or null when dropped.
	 * @param mixed  $header_original Original header with 'n' (name) and 'v' (value).
	 * @param string $engine          W3TC page cache engine.
	 * @return mixed
	 */
	public static function filter_w3tc_pagecache_set_header( $header, $header_original = null, $engine = '' ) {
		if ( 'file_generic' !== (string) $engine || ! is_array( $header_original ) || ! isset( $header_original['n'], $header_original['v'] ) || 0 !== strcasecmp( (string) $header_original['n'], 'Link' ) ) {
			return $header;
		}

		$value = trim( (string) $header_original['v'] );
		if ( ! isset( self::$sent_link_values[ $value ] ) ) {
			return $header;
		}

		if ( '' !== self::$w3tc_shared_entry_dir ) {
			self::$w3tc_shared_links[ $value ] = true;
			self::write_w3tc_shared_header_rules();
			return $header;
		}

		return array(
			'n'           => 'Link',
			'v'           => $value,
			'files_match' => self::W3TC_FILES_MATCH,
		);
	}

	/**
	 * Return the directory of the W3TC Apache rules file, relative to the Disk: Enhanced directory.
	 *
	 * @return string Empty when W3TC's rules file is not an .htaccess file inside that directory.
	 */
	private static function w3tc_rules_dir() {
		$path = self::w3tc_rules_path();
		if ( '' === $path ) {
			return '';
		}

		$root = rtrim( str_replace( '\\', '/', (string) constant( 'W3TC_CACHE_PAGE_ENHANCED_DIR' ) ), '/' ) . '/';
		$dir  = rtrim( str_replace( '\\', '/', dirname( $path ) ), '/' ) . '/';
		if ( 0 !== strpos( $dir, $root ) ) {
			return '';
		}

		return trim( substr( $dir, strlen( $root ) ), '/' );
	}

	/** @return string Absolute path of W3TC's Apache page cache rules file, or an empty string. */
	private static function w3tc_rules_path() {
		if ( ! defined( 'W3TC_CACHE_PAGE_ENHANCED_DIR' ) || ! class_exists( '\W3TC\Util_Rule' ) || ! method_exists( '\W3TC\Util_Rule', 'get_pgcache_rules_cache_path' ) ) {
			return '';
		}

		$path = \W3TC\Util_Rule::get_pgcache_rules_cache_path();
		if ( ! is_string( $path ) || '.htaccess' !== basename( $path ) ) {
			return '';
		}

		return $path;
	}

	/**
	 * Write the Link header block for the entry that shares W3TC's rules file.
	 *
	 * The W3TC block is preserved, or regenerated through W3TC when it is missing, so Apache
	 * keeps serving compressed cache files with the right encoding.
	 */
	private static function write_w3tc_shared_header_rules() {
		$path = self::w3tc_rules_path();
		if ( '' === $path || ! defined( 'W3TC_MARKER_BEGIN_PGCACHE_CACHE' ) || ! is_dir( dirname( $path ) ) ) {
			return;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local W3TC rules file.
		$original = is_readable( $path ) ? (string) file_get_contents( $path ) : '';
		$contents = self::remove_w3tc_header_block( $original );
		if ( false === strpos( $contents, (string) constant( 'W3TC_MARKER_BEGIN_PGCACHE_CACHE' ) ) ) {
			$generated = self::w3tc_generated_cache_rules();
			if ( '' === $generated ) {
				return;
			}
			$contents = $generated . $contents;
		}

		$block = self::w3tc_shared_header_block();
		if ( '' !== $block ) {
			$contents = rtrim( $contents, "\n" ) . "\n" . $block;
		}
		if ( $contents === $original ) {
			return;
		}

		$tmp = $path . '.' . getmypid() . '.tmp';
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- W3TC rules files are written directly, as W3TC does; a failed write must not leak warnings into the cached response.
		if ( false === @file_put_contents( $tmp, $contents ) ) {
			return;
		}
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Apache must be able to read the rules file; best effort.
		@chmod( $tmp, defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644 );
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename -- Atomic replacement of the rules file; a concurrent writer may win.
		if ( ! @rename( $tmp, $path ) ) {
			wp_delete_file( $tmp );
		}
	}

	/** @return string W3TC's page cache rules for this site, including its markers, or an empty string. */
	private static function w3tc_generated_cache_rules() {
		if ( ! class_exists( '\W3TC\Dispatcher' ) || ! method_exists( '\W3TC\Dispatcher', 'component' ) || ! method_exists( '\W3TC\Dispatcher', 'config' ) ) {
			return '';
		}

		$environment = \W3TC\Dispatcher::component( 'PgCache_Environment' );
		if ( ! is_object( $environment ) || ! method_exists( $environment, 'rules_cache_generate' ) ) {
			return '';
		}

		$rules = (string) $environment->rules_cache_generate( \W3TC\Dispatcher::config() );
		return false === strpos( $rules, (string) constant( 'W3TC_MARKER_BEGIN_PGCACHE_CACHE' ) ) ? '' : $rules;
	}

	/** @param string $contents Rules file contents. @return string Contents without this plugin's header block. */
	private static function remove_w3tc_header_block( $contents ) {
		$pattern = '/\n?' . preg_quote( self::W3TC_MARKER_BEGIN, '/' ) . '.*?' . preg_quote( self::W3TC_MARKER_END, '/' ) . '\n?/s';
		return (string) preg_replace( $pattern, "\n", (string) $contents );
	}

	/**
	 * Build Apache Header rules limited to the cache files stored directly in the shared directory.
	 *
	 * Rules in an .htaccess file also apply to subdirectories, which hold the cache files of
	 * other pages, so the block matches the request filename instead of only its basename.
	 *
	 * @return string
	 */
	private static function w3tc_shared_header_block() {
		$lines = array();
		foreach ( array_keys( self::$w3tc_shared_links ) as $value ) {
			// Values are generated by this plugin; skip anything that would need Apache escaping.
			if ( preg_match( '/[\'\\\\\r\n\x00]/', $value ) ) {
				continue;
			}
			$lines[] = "        Header add Link '" . $value . "'\n";
		}
		if ( empty( $lines ) || '' === self::$w3tc_shared_entry_dir ) {
			return '';
		}

		$cache_root = basename( str_replace( '\\', '/', (string) constant( 'W3TC_CACHE_PAGE_ENHANCED_DIR' ) ) );
		$regex      = '/' . preg_quote( $cache_root . '/' . self::$w3tc_shared_entry_dir, '#' ) . '/_index[^/]*$';

		$block  = self::W3TC_MARKER_BEGIN . "\n";
		$block .= "<IfModule mod_headers.c>\n";
		$block .= '    <If "%{REQUEST_FILENAME} =~ m#' . $regex . "#\">\n";
		$block .= "        Header unset Link\n";
		$block .= implode( '', $lines );
		$block .= "    </If>\n";
		$block .= "</IfModule>\n";
		$block .= self::W3TC_MARKER_END . "\n";

		return $block;
	}

	/**
	 * Exclude .md URLs from LiteSpeed Cache URI optimization and page caching.
	 *
	 * @param mixed $uris Excluded URI patterns.
	 * @return array<int, string>
	 */
	public static function filter_litespeed_exclude_uri( $uris ) {
		$uris    = is_array( $uris ) ? $uris : array();
		$pattern = '/(.*)\.md$';
		if ( ! in_array( $pattern, $uris, true ) ) {
			$uris[] = $pattern;
		}
		return $uris;
	}

	/**
	 * Ensure WP Rocket does not cache Markdown document URLs as static HTML.
	 *
	 * @param mixed $uris URIs rejected by WP Rocket.
	 * @return array<int, string>
	 */
	public static function filter_rocket_reject_uri( $uris ) {
		$uris    = is_array( $uris ) ? $uris : array();
		$pattern = '/(.*)\.md(?:/.*)?$';
		if ( ! in_array( $pattern, $uris, true ) ) {
			$uris[] = $pattern;
		}
		$uris[] = '/.well-known/search(.*)';
		$uris[] = '/.well-known/mcp/server-card.json';
		return array_values( array_unique( $uris ) );
	}

	/**
	 * Bypass WP Rocket HTML cache for AI agents and CLI developer tools.
	 *
	 * @param mixed $uas User agents rejected by WP Rocket.
	 * @return array<int, string>
	 */
	public static function filter_rocket_reject_ua( $uas ) {
		$uas = is_array( $uas ) ? $uas : array();
		foreach ( self::REJECTED_USER_AGENTS as $ua ) {
			if ( ! in_array( $ua, $uas, true ) ) {
				$uas[] = $ua;
			}
		}
		return $uas;
	}

	/**
	 * Inject an Apache RewriteCond so static page-cache rewrites (WP Rocket, W3 Total Cache)
	 * bypass cached HTML files when the client sends Accept: text/markdown.
	 *
	 * @param mixed $rules Mod-rewrite block generated by the cache plugin.
	 * @return string
	 */
	public static function filter_htaccess_bypass_markdown( $rules ) {
		if ( ! is_string( $rules ) || '' === trim( $rules ) || false !== stripos( $rules, 'text/markdown' ) ) {
			return is_string( $rules ) ? $rules : '';
		}

		$cond = 'RewriteCond %{HTTP:Accept} !text/markdown [NC]' . "\n";
		$pos  = strripos( $rules, 'RewriteRule ' );
		if ( false === $pos ) {
			return $rules;
		}

		return substr( $rules, 0, $pos ) . $cond . substr( $rules, $pos );
	}

	/**
	 * Skip W3 Total Cache Disk: Enhanced static files on Apache when the client accepts Markdown.
	 *
	 * The conditions are added to every rule that rewrites a request to a cached file, so the
	 * request reaches PHP. Requests that explicitly refuse Markdown (q=0) also reach PHP, where
	 * they still receive HTML.
	 *
	 * @param mixed $conditions RewriteCond lines generated by W3TC.
	 * @return string
	 */
	public static function filter_w3tc_apache_rewrite_cond( $conditions ) {
		$conditions = is_string( $conditions ) ? $conditions : '';
		if ( false !== stripos( $conditions, 'text/markdown' ) ) {
			return $conditions;
		}

		return $conditions . "    RewriteCond %{HTTP:Accept} !text/markdown [NC]\n";
	}

	/**
	 * Skip W3 Total Cache Disk: Enhanced static files on nginx when the client accepts Markdown.
	 *
	 * @param mixed $conditions Nginx rewrite-suppression blocks generated by other components.
	 * @return string
	 */
	public static function filter_w3tc_nginx_rewrite_cond( $conditions ) {
		$conditions = is_string( $conditions ) ? $conditions : '';
		if ( false !== stripos( $conditions, 'text/markdown' ) ) {
			return $conditions;
		}

		return $conditions . "if (\$http_accept ~* \"text/markdown\") {\n    set \$w3tc_rewrite 0;\n}\n";
	}

	/**
	 * Add Vary: Accept to HTML files served by Apache from the W3 Total Cache Disk: Enhanced cache.
	 *
	 * A page may also be served as Markdown at the same URL, so shared caches must not reuse a
	 * cached HTML response for a Markdown request. The always table is used because W3TC can
	 * replace Vary in the cache directory rules.
	 *
	 * @param mixed $rules Rules added by other components at the end of W3TC's core block.
	 * @return string
	 */
	public static function filter_w3tc_apache_vary_accept( $rules ) {
		$rules = is_string( $rules ) ? $rules : '';
		if ( false !== strpos( $rules, 'Header always merge Vary Accept' ) ) {
			return $rules;
		}

		$cache_root = defined( 'W3TC_CACHE_PAGE_ENHANCED_DIR' ) ? basename( str_replace( '\\', '/', (string) constant( 'W3TC_CACHE_PAGE_ENHANCED_DIR' ) ) ) : 'page_enhanced';
		$pattern    = '/' . preg_quote( $cache_root, '#' ) . '/.+\\.html[_a-z]*$';

		$rules .= "    <IfModule mod_headers.c>\n";
		$rules .= '        Header always merge Vary Accept "expr=%{REQUEST_FILENAME} =~ m#' . $pattern . "#\"\n";
		$rules .= "    </IfModule>\n";

		return $rules;
	}

	/** @return bool Whether W3 Total Cache is loaded. */
	public static function is_w3tc_active() {
		return defined( 'W3TC' ) || function_exists( 'w3tc_flush_all' ) || function_exists( 'w3tc_pgcache_flush' );
	}

	/**
	 * Return the wp-config.php code that lets Markdown requests bypass W3 Total Cache.
	 *
	 * W3TC serves cached pages from advanced-cache.php before plugins load, so only code in
	 * wp-config.php can stop it for Accept: text/markdown requests.
	 *
	 * @return string
	 */
	public static function w3tc_wp_config_snippet() {
		return "// Serfe AI Discovery: let Accept: text/markdown requests bypass the cached HTML page.\n"
			. "if ( isset( \$_SERVER['HTTP_ACCEPT'] ) && false !== stripos( \$_SERVER['HTTP_ACCEPT'], 'text/markdown' ) && ! defined( 'DONOTCACHEPAGE' ) ) {\n"
			. "\tdefine( 'DONOTCACHEPAGE', true );\n"
			. "}\n";
	}

	/**
	 * Add Apache mod_headers rules for static WP Rocket cache files so Vary and Link headers
	 * remain present even when Apache serves .html/.html_gzip directly without PHP.
	 *
	 * @param mixed $rules Custom rules appended after WP Rocket's .htaccess block.
	 * @return string
	 */
	public static function filter_rocket_after_htaccess_rules( $rules ) {
		$rules   = is_string( $rules ) ? $rules : '';
		$headers = self::cached_agent_link_header_strings( false );

		$block  = "\n<IfModule mod_headers.c>\n";
		$block .= "<FilesMatch \"index(-https)?(-webp)?\\.html(_gzip)?$\">\n";
		$block .= "Header append Vary \"Accept\"\n";
		foreach ( $headers as $header_line ) {
			$value  = substr( $header_line, strlen( 'Link: ' ) );
			$block .= 'Header add Link "' . addcslashes( $value, '"\\' ) . "\"\n";
		}
		$block .= "</FilesMatch>\n";
		$block .= "</IfModule>\n";

		return $rules . $block;
	}

	/**
	 * Inject Accept: text/markdown bypass and early Link header support into WP Rocket's domain config file.
	 *
	 * @param mixed $buffer PHP code written to wp-rocket-config/*.php.
	 * @return string
	 */
	public static function filter_rocket_config_file( $buffer ) {
		$buffer = is_string( $buffer ) ? $buffer : '';
		if ( false !== strpos( $buffer, 'serfe-ai-discovery-cache-sig:' ) ) {
			return $buffer;
		}

		$common_headers = self::cached_agent_link_header_strings( false );
		$home_headers   = self::cached_agent_link_header_strings( true );
		$home_path      = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$home_path      = '' === $home_path ? '/' : '/' . trim( $home_path, '/' ) . '/';
		if ( '//' === $home_path ) {
			$home_path = '/';
		}
		$sig = self::rocket_config_signature();

		$snippet  = "\n// serfe-ai-discovery-cache-sig:" . $sig . "\n";
		$snippet .= "if ( ! empty( \$_SERVER['HTTP_ACCEPT'] ) && false !== stripos( \$_SERVER['HTTP_ACCEPT'], 'text/markdown' ) && ! preg_match( '/text\\/markdown\\s*;\\s*q\\s*=\\s*0(?:\\.0+)?\\b/i', \$_SERVER['HTTP_ACCEPT'] ) ) {\n";
		$snippet .= "\t\$rocket_cache_reject_uri = '.*';\n";
		$snippet .= "} elseif ( function_exists( 'header_register_callback' ) && empty( \$GLOBALS['serfe_ai_discovery_rocket_cb'] ) ) {\n";
		$snippet .= "\t\$GLOBALS['serfe_ai_discovery_rocket_cb'] = true;\n";
		$snippet .= "\theader_register_callback( function () {\n";
		$snippet .= "\t\tif ( ( function_exists( 'did_action' ) && did_action( 'muplugins_loaded' ) ) || headers_sent() ) {\n";
		$snippet .= "\t\t\treturn;\n";
		$snippet .= "\t\t}\n";
		$snippet .= "\t\theader( 'Vary: Accept', false );\n";
		foreach ( $common_headers as $line ) {
			$snippet .= "\t\theader( " . var_export( $line, true ) . ", false );\n"; // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export -- Generates valid PHP string literal for WP Rocket config file.
		}
		if ( ! empty( $home_headers ) ) {
			$snippet .= "\t\t\$req_path = isset( \$_SERVER['REQUEST_URI'] ) ? (string) strtok( \$_SERVER['REQUEST_URI'], '?' ) : '';\n";
			$snippet .= "\t\t\$req_path = '' === \$req_path ? '/' : '/' . trim( \$req_path, '/' ) . '/';\n";
			$snippet .= "\t\tif ( '//' === \$req_path ) {\n";
			$snippet .= "\t\t\t\$req_path = '/';\n";
			$snippet .= "\t\t}\n";
			$snippet .= "\t\tif ( " . var_export( $home_path, true ) . " === \$req_path ) {\n"; // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export -- Generates valid PHP string literal for WP Rocket config file.
			foreach ( $home_headers as $line ) {
				$snippet .= "\t\t\theader( " . var_export( $line, true ) . ", false );\n"; // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export -- Generates valid PHP string literal for WP Rocket config file.
			}
			$snippet .= "\t\t}\n";
		}
		$snippet .= "\t} );\n";
		$snippet .= "}\n";

		return $buffer . $snippet;
	}

	/**
	 * Build the HTTP Link header strings to emit on cached HTML responses.
	 *
	 * @param bool $homepage_only True for homepage-only Link headers (api-catalog, service-desc).
	 * @return array<int, string>
	 */
	public static function cached_agent_link_header_strings( $homepage_only = false ) {
		$headers = array();
		if ( $homepage_only ) {
			if ( class_exists( __NAMESPACE__ . '\MCP_Discovery' ) && MCP_Discovery::enabled() ) {
				$headers[] = sprintf( 'Link: <%s>; rel="describedby"; type="application/json"', esc_url_raw( home_url( MCP_Discovery::PATH ) ) );
			}
			if ( class_exists( __NAMESPACE__ . '\Settings' ) && class_exists( __NAMESPACE__ . '\Discovery' ) && Settings::api_catalog_enabled() ) {
				$catalog_url = home_url( Discovery::API_CATALOG_PATH );
				$rest_url    = function_exists( 'rest_url' ) ? rest_url() : home_url( '/wp-json/' );
				$headers[]   = sprintf( 'Link: <%s>; rel="api-catalog"; type="application/linkset+json"; profile="%s"', esc_url_raw( $catalog_url ), Discovery::API_CATALOG_PROFILE );
				$headers[]   = sprintf( 'Link: <%s>; rel="service-desc"; type="application/json"', esc_url_raw( $rest_url ) );
			}
			return $headers;
		}

		if ( ! class_exists( __NAMESPACE__ . '\Readiness' ) ) {
			return $headers;
		}

		$links = ( new Readiness() )->agent_discovery_links();
		if ( ! is_array( $links ) ) {
			return $headers;
		}

		foreach ( $links as $link ) {
			if ( ! is_array( $link ) || empty( $link['url'] ) || empty( $link['rel'] ) || empty( $link['type'] ) ) {
				continue;
			}
			$headers[] = sprintf(
				'Link: <%1$s>; rel="%2$s"; type="%3$s"',
				esc_url_raw( (string) $link['url'] ),
				sanitize_key( (string) $link['rel'] ),
				sanitize_text_field( (string) $link['type'] )
			);
		}

		return $headers;
	}

	/**
	 * Compute a deterministic hash representing the current WP Rocket integration config state.
	 *
	 * @return string
	 */
	public static function rocket_config_signature() {
		$payload = array(
			'version' => '3',
			'common'  => self::cached_agent_link_header_strings( false ),
			'home'    => self::cached_agent_link_header_strings( true ),
		);
		return md5( (string) wp_json_encode( $payload ) );
	}

	/** Invalidate the plugin Markdown cache when an external cache flush is detected. */
	public static function on_cache_purged() {
		// HTML cache lifetime is independent of generated Markdown revisions.
	}

	/**
	 * Declare standard constants and fire cache-control hooks to prevent page-cache
	 * plugins from buffering, caching, or minifying Markdown responses.
	 */
	public static function disable_page_caching() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard page-cache interoperability constant.
			define( 'DONOTCACHEPAGE', true );
		}
		if ( ! defined( 'DONOTROCKETOPTIMIZE' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard WP Rocket interoperability constant.
			define( 'DONOTROCKETOPTIMIZE', true );
		}
		if ( ! defined( 'DONOTMINIFY' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard minification-plugin interoperability constant.
			define( 'DONOTMINIFY', true );
		}
		if ( function_exists( 'do_action' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official LiteSpeed Cache third-party API hook.
			do_action( 'litespeed_control_set_nocache', 'Serfe AI Discovery Markdown response' );
		}
	}

	/** Invalidate known page caches when Markdown cache is invalidated. */
	public static function purge_page_caches() {
		static $purging = false;
		if ( $purging ) {
			return;
		}
		$purging = true;

		if ( function_exists( 'rocket_clean_domain' ) ) {
			if ( function_exists( 'rocket_is_importing' ) ) {
				rocket_clean_domain();
			} else {
				// WP Rocket loads this dependency later in plugins_loaded.
				add_action( 'init', array( __CLASS__, 'purge_page_caches' ), 20, 0 );
			}
		}

		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}

		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		} elseif ( function_exists( 'w3tc_pgcache_flush' ) ) {
			w3tc_pgcache_flush();
		}

		if ( function_exists( 'do_action' ) && ( defined( 'LSCWP_V' ) || class_exists( '\LiteSpeed\Purge' ) ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official LiteSpeed Cache third-party API hook.
			do_action( 'litespeed_purge_all' );
		}
		if ( class_exists( '\LiteSpeed\Purge' ) && method_exists( '\LiteSpeed\Purge', 'purge_all' ) ) {
			\LiteSpeed\Purge::purge_all();
		}

		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache();
		}

		if ( function_exists( 'wpfc_clear_all_cache' ) ) {
			wpfc_clear_all_cache();
		}

		if ( class_exists( '\autoptimizeCache' ) && method_exists( '\autoptimizeCache', 'clearall' ) ) {
			\autoptimizeCache::clearall();
		}

		if ( class_exists( '\Cache_Enabler' ) && method_exists( '\Cache_Enabler', 'clear_total_cache' ) ) {
			\Cache_Enabler::clear_total_cache();
		}

		$purging = false;
	}

	/** Ensure WP Rocket's configuration file on disk reflects our rejection and Link header rules. */
	public static function sync_rocket_config() {
		if ( ! function_exists( 'rocket_generate_config_file' ) ) {
			return;
		}

		$config_files = array();
		if ( function_exists( 'get_rocket_config_file' ) ) {
			$rocket_config = get_rocket_config_file();
			if ( is_array( $rocket_config ) && isset( $rocket_config[0] ) && is_array( $rocket_config[0] ) ) {
				$config_files = $rocket_config[0];
			}
		} elseif ( function_exists( 'get_rocket_config_file_path' ) ) {
			$config_files[] = (string) get_rocket_config_file_path();
		} elseif ( defined( 'WP_ROCKET_CONFIG_PATH' ) ) {
			$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
			if ( '' !== $host ) {
				$config_files[] = WP_ROCKET_CONFIG_PATH . strtolower( $host ) . '.php';
			}
		}

		$expected_sig = 'serfe-ai-discovery-cache-sig:' . self::rocket_config_signature();
		$in_sync      = ! empty( $config_files );

		foreach ( $config_files as $config_file ) {
			if ( '' === $config_file || ! file_exists( $config_file ) ) {
				$in_sync = false;
				break;
			}
			$contents = (string) file_get_contents( $config_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local configuration file.
			if ( false === strpos( $contents, '\.md' ) || false === strpos( $contents, 'GPTBot' ) || false === strpos( $contents, $expected_sig ) ) {
				$in_sync = false;
				break;
			}
		}

		if ( $in_sync ) {
			return;
		}

		rocket_generate_config_file();
		if ( function_exists( 'flush_rocket_htaccess' ) && ( ! function_exists( 'is_multisite' ) || ! is_multisite() ) ) {
			flush_rocket_htaccess();
		}
	}
}
