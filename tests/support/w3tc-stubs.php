<?php
/**
 * Minimal W3 Total Cache stubs for the Disk: Enhanced Link header tests.
 */

namespace W3TC;

/** Stub of W3TC's rule path helper. */
class Util_Rule {
	/** @return string Path configured by the test. */
	public static function get_pgcache_rules_cache_path() {
		return (string) $GLOBALS['w3tc_test_rules_path'];
	}
}

/** Stub of W3TC's page cache environment. */
class PgCache_Environment {
	/** @param mixed $config W3TC configuration. @return string */
	public function rules_cache_generate( $config ) {
		return W3TC_MARKER_BEGIN_PGCACHE_CACHE . "\nAddEncoding gzip .html_gzip\n" . W3TC_MARKER_END_PGCACHE_CACHE . "\n";
	}
}

/** Stub of W3TC's component dispatcher. */
class Dispatcher {
	/** @param string $name Component name. @return object|null */
	public static function component( $name ) {
		return 'PgCache_Environment' === $name ? new PgCache_Environment() : null;
	}

	/** @return array<string, mixed> */
	public static function config() {
		return array();
	}
}
