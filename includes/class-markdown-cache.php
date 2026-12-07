<?php

namespace Serfe\AI_Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Server-side cache for generated Markdown documents.
 *
 * Eligibility is always evaluated before a cached document is read, so a
 * visibility, password, opt-in or exclusion change takes effect immediately.
 * Files carry resource and global revisions. Content edits invalidate the
 * resource and collections, without flushing unrelated individual pages.
 * Obsolete files are replaced on demand or collected by scheduled maintenance. HTTP responses keep
 * their private, no-store policy: this cache never reaches a proxy or CDN.
 */
final class Markdown_Cache {
	// phpcs:disable WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Best-effort local cache I/O must tolerate concurrent deletion without leaking warnings into responses.
	const STATE_OPTION      = 'serfe_ai_discovery_markdown_cache';
	const PREFIX            = 'serfe_aid_md_';
	const TTL               = 86400;
	const MAX_BYTES         = 524288;
	const MAX_FILES         = 2000;
	const MAX_STORAGE_BYTES = 104857600;

	/** @var array<int, string> Site options that change generated Markdown. */
	const SITE_OPTIONS = array(
		'blogname',
		'blogdescription',
		'home',
		'siteurl',
		'permalink_structure',
		'category_base',
		'tag_base',
		'WPLANG',
		'show_on_front',
		'page_on_front',
		'page_for_posts',
		'posts_per_page',
		Settings::OPTION,
	);

	/** Register invalidation hooks for all Markdown sources. */
	public function register_hooks() {
		add_action( 'admin_init', array( $this, 'schedule_cleanup' ) );
		add_action( 'serfe_ai_discovery_cache_cleanup', array( $this, 'cleanup' ) );
		add_action( 'serfe_ai_discovery_invalidate_post', array( $this, 'post_changed' ) );
		add_action( 'save_post', array( $this, 'post_changed' ), 20, 1 );
		add_action( 'deleted_post', array( $this, 'post_changed' ), 20, 1 );
		add_action( 'trashed_post', array( $this, 'post_changed' ), 20, 1 );
		add_action( 'untrashed_post', array( $this, 'post_changed' ), 20, 1 );
		add_action( 'transition_post_status', array( $this, 'status_changed' ), 20, 3 );
		add_action( 'set_object_terms', array( $this, 'terms_assigned' ), 20, 1 );
		add_action( 'created_term', array( $this, 'term_changed' ), 20, 0 );
		add_action( 'edited_term', array( $this, 'term_changed' ), 20, 0 );
		add_action( 'delete_term', array( $this, 'term_changed' ), 20, 0 );
		add_action( 'added_post_meta', array( $this, 'meta_changed' ), 20, 3 );
		add_action( 'updated_post_meta', array( $this, 'meta_changed' ), 20, 3 );
		add_action( 'deleted_post_meta', array( $this, 'meta_changed' ), 20, 3 );
		add_action( 'woocommerce_product_set_stock_status', array( $this, 'catalog_changed' ), 20, 0 );
		add_action( 'woocommerce_variation_set_stock_status', array( $this, 'catalog_changed' ), 20, 0 );
		add_action( 'woocommerce_product_set_visibility', array( $this, 'catalog_changed' ), 20, 0 );
		add_action( 'updated_option', array( $this, 'option_changed' ), 20, 1 );
		add_action( 'added_option', array( $this, 'option_changed' ), 20, 1 );
	}

	/**
	 * Return a cached document or build, store and return a fresh one.
	 *
	 * @param string   $kind  Source kind, such as post or archive.
	 * @param string   $id    Source identifier.
	 * @param string   $url   Canonical HTML URL, including pagination.
	 * @param callable $build Generator returning Markdown.
	 * @return array{markdown: string, hit: bool}
	 */
	public static function remember( $kind, $id, $url, $build ) {
		$key    = self::key( $kind, $id, $url );
		$path   = self::path( $kind, $id, $url );
		$cached = self::read( $path, $key );
		if ( is_string( $cached ) ) {
			return array(
				'markdown' => $cached,
				'hit'      => true,
			);
		}
		$lock = self::lock( $path );
		try {
			$markdown = (string) call_user_func( $build );
			if ( is_resource( $lock ) && strlen( $markdown ) <= self::MAX_BYTES && self::key( $kind, $id, $url ) === $key ) {
				self::write( $path, $key, $url, $markdown );
			}
		} finally {
			if ( is_resource( $lock ) ) {
				flock( $lock, LOCK_UN );
				fclose( $lock );
			}
		}
		return array(
			'markdown' => $markdown,
			'hit'      => false,
		);
	}

	/** @return string Cache identity bound to revisions and locale. */
	public static function key( $kind, $id, $url ) {
		$state    = self::state();
		$revision = 'post' === $kind ? get_option( self::PREFIX . 'revision_' . (int) $id, '1' ) : get_option( self::PREFIX . 'collections', '1' );
		return self::PREFIX . hash( 'sha256', implode( '|', array( 'files-v1', $state['generation'], $revision, (string) $kind, (string) $id, (string) $url, (string) get_locale() ) ) );
	}

	/** Cache files are data, never included or executed by the plugin. */
	public static function directory() {
		return WP_CONTENT_DIR . '/cache/serfe-ai-discovery/site-' . get_current_blog_id();
	}

	/** Stable filenames replace old revisions instead of accumulating generations. */
	private static function path( $kind, $id, $url ) {
		$source = 'post' === $kind ? (string) (int) $id : substr( hash( 'sha256', (string) wp_parse_url( $url, PHP_URL_PATH ) ), 0, 32 );
		return self::directory() . '/' . ( 'post' === $kind ? 'post' : 'archive' ) . '/' . $source . '/' . hash( 'sha256', $url . '|' . get_locale() ) . '.php';
	}

	/** Reject symlinks anywhere below the configured content directory. */
	private static function safe_path( $path ) {
		$root = rtrim( WP_CONTENT_DIR, '/' ) . '/';
		if ( 0 !== strpos( $path, $root . 'cache/serfe-ai-discovery/' ) ) {
			return false;
		}
		$part = rtrim( WP_CONTENT_DIR, '/' );
		foreach ( explode( '/', substr( $path, strlen( $root ) ) ) as $segment ) {
			if ( '.' === $segment || '..' === $segment || '' === $segment ) {
				return false;
			}
			$part .= '/' . $segment;
			if ( is_link( $part ) ) {
				return false;
			}
		}
		return true;
	}

	/** Read only bounded, unexpired entries matching the current revision. */
	private static function read( $path, $key ) {
		if ( ! self::safe_path( $path ) || ! is_file( $path ) || ! is_readable( $path ) || @filesize( $path ) > self::MAX_BYTES * 6 + 4096 ) {
			return false;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Bounded local cache data; disappearing files are normal.
		$data = @file_get_contents( $path );
		if ( ! is_string( $data ) || 0 !== strpos( $data, "<?php exit; ?>\n" ) ) {
			return false;
		}
		$entry = json_decode( substr( $data, strlen( "<?php exit; ?>\n" ) ), true );
		return is_array( $entry ) && isset( $entry['schema'], $entry['key'], $entry['expires_at'], $entry['markdown'] ) && 1 === $entry['schema'] && $entry['key'] === $key && $entry['expires_at'] > time() && is_string( $entry['markdown'] ) && strlen( $entry['markdown'] ) <= self::MAX_BYTES ? $entry['markdown'] : false;
	}

	/** A site-wide nonblocking lock bounds concurrent admission without waiting. */
	private static function lock( $path ) {
		$usage = get_option( self::PREFIX . 'usage', array() );
		if ( ! is_file( $path ) && is_array( $usage ) && ( ( isset( $usage['files'] ) && $usage['files'] >= self::MAX_FILES ) || ( isset( $usage['bytes'] ) && $usage['bytes'] >= self::MAX_STORAGE_BYTES ) ) ) {
			return false;
		}
		if ( ! self::safe_path( $path ) || ! wp_mkdir_p( dirname( $path ) ) || ! self::safe_path( $path ) ) {
			return false;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Local advisory lock, no credentials or remote filesystem.
		$lock_path = dirname( self::directory() ) . '/site-' . get_current_blog_id() . '.lock';
		if ( ! self::safe_path( $lock_path ) ) {
			return false;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Local nonblocking advisory lock.
		$lock = @fopen( $lock_path, 'c' );
		if ( $lock && ! flock( $lock, LOCK_EX | LOCK_NB ) ) {
			fclose( $lock );
			return false;
		}
		return $lock;
	}

	/** Best-effort atomic persistence; failures never change the generated response. */
	private static function write( $path, $key, $url, $markdown ) {
		$usage         = get_option( self::PREFIX . 'usage', array() );
		$new           = ! is_file( $path );
		$previous_size = $new ? 0 : (int) @filesize( $path );
		if ( $new && is_array( $usage ) && ( ( isset( $usage['files'] ) && $usage['files'] >= self::MAX_FILES ) || ( isset( $usage['bytes'] ) && $usage['bytes'] >= self::MAX_STORAGE_BYTES ) ) ) {
			return;
		}
		if ( ! self::safe_path( $path ) || ! wp_mkdir_p( dirname( $path ) ) || ! self::safe_path( $path ) ) {
			return;
		}
		$root   = dirname( self::directory() );
		$guards = array(
			'index.php'  => "<?php exit;\n",
			'.htaccess'  => "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n",
			'web.config' => '<configuration><system.webServer><security><authorization><remove users="*" roles="" verbs=""/><add accessType="Deny" users="*"/></authorization></security></system.webServer></configuration>',
		);
		foreach ( $guards as $file => $contents ) {
			$guard = $root . '/' . $file;
			if ( ! self::safe_path( $guard ) ) {
				return;
			}
			if ( ! file_exists( $guard ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Fixed local protection files, best effort.
				@file_put_contents( $guard, $contents );
			}
		}
		$payload = wp_json_encode(
			array(
				'schema'        => 1,
				'key'           => $key,
				'generation'    => self::state()['generation'],
				'canonical_url' => $url,
				'created_at'    => time(),
				'expires_at'    => time() + self::TTL,
				'markdown'      => $markdown,
			),
			JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
		);
		if ( false === $payload ) {
			return;
		}
		$temp = dirname( $path ) . '/.tmp-' . bin2hex( random_bytes( 16 ) ) . '.php';
		if ( ! self::safe_path( $temp ) ) {
			return;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Exclusive same-directory temporary file with a PHP guard-compatible extension.
		$handle = @fopen( $temp, 'x' );
		if ( false === $handle ) {
			return;
		}
		$data = "<?php exit; ?>\n" . $payload;
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Atomic local cache replacement without filesystem credentials.
		$size = @fwrite( $handle, $data );
		fclose( $handle );
		if ( strlen( $data ) === $size && self::safe_path( $path ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Restrict generated data permissions.
			@chmod( $temp, 0640 );
			// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Same-directory atomic replacement.
			$written = @rename( $temp, $path );
			if ( $written ) {
				$usage          = is_array( $usage ) ? $usage : array();
				$usage['files'] = ( isset( $usage['files'] ) ? (int) $usage['files'] : 0 ) + ( $new ? 1 : 0 );
				$usage['bytes'] = max( 0, ( isset( $usage['bytes'] ) ? (int) $usage['bytes'] : 0 ) + strlen( $data ) - $previous_size );
				update_option( self::PREFIX . 'usage', $usage, false );
			}
		}
		if ( is_file( $temp ) ) {
			wp_delete_file( $temp );
		}
	}

	/** Maintenance is registered in administration, not during public page loads. */
	public function schedule_cleanup() {
		if ( ! wp_next_scheduled( 'serfe_ai_discovery_cache_cleanup' ) ) {
			wp_schedule_event( time() + 3600, 'hourly', 'serfe_ai_discovery_cache_cleanup' );
		}
	}

	/** Bounded maintenance outside request generation; never follows symlinks. */
	public function cleanup() {
		$root = self::directory();
		if ( ! self::safe_path( $root ) || ! is_dir( $root ) ) {
			return;
		}
		$files    = 0;
		$bytes    = 0;
		$seen     = 0;
		$deadline = microtime( true ) + 2;
		$iterator = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::LEAVES_ONLY, \RecursiveIteratorIterator::CATCH_GET_CHILD );
		foreach ( $iterator as $file ) {
			if ( ++$seen > 10000 || microtime( true ) > $deadline ) {
				break;
			}
			$path = $file->getPathname();
			if ( ! self::safe_path( $path ) || ! $file->isFile() ) {
				continue;
			}
			$obsolete = false;
			if ( '.php' === substr( $path, -4 ) && $file->getSize() <= self::MAX_BYTES * 6 + 4096 ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Scheduled inspection of bounded local cache data.
				$entry    = json_decode( substr( (string) @file_get_contents( $path ), strlen( "<?php exit; ?>\n" ) ), true );
				$obsolete = ! is_array( $entry ) || ! isset( $entry['generation'] ) || self::state()['generation'] !== $entry['generation'];
			}
			if ( ( $obsolete || $file->getMTime() + self::TTL < time() ) && '.lock' !== substr( $path, -5 ) ) {
				wp_delete_file( $path );
			} elseif ( '.php' === substr( $path, -4 ) ) {
				++$files;
				$bytes += $file->getSize();
			}
		}
		update_option(
			self::PREFIX . 'usage',
			array(
				'files'      => $files,
				'bytes'      => $bytes,
				'checked_at' => time(),
			),
			false
		);
	}

	/** Revision tokens do not need read-modify-write counters. */
	private static function resource_changed( $post_id ) {
		update_option( self::PREFIX . 'revision_' . (int) $post_id, uniqid( '', true ), false );
		if ( 'product_variation' === get_post_type( $post_id ) ) {
			$parent = wp_get_post_parent_id( $post_id );
			if ( $parent ) {
				update_option( self::PREFIX . 'revision_' . $parent, uniqid( '', true ), false );
			}
		}
		update_option( self::PREFIX . 'collections', uniqid( '', true ), false );
	}

	/** @return array{generation: int, invalidated_at: string, reason: string} */
	public static function state() {
		$state = get_option( self::STATE_OPTION, array() );
		$state = is_array( $state ) ? $state : array();
		return array(
			'generation'     => isset( $state['generation'] ) ? max( 1, (int) $state['generation'] ) : 1,
			'invalidated_at' => isset( $state['invalidated_at'] ) && is_string( $state['invalidated_at'] ) ? $state['invalidated_at'] : '',
			'reason'         => isset( $state['reason'] ) && is_string( $state['reason'] ) ? $state['reason'] : '',
		);
	}

	/** Advance the generation so every previously generated document is ignored. */
	public static function invalidate( $reason ) {
		static $depth = 0;
		if ( $depth > 0 ) {
			return;
		}
		++$depth;
		$state = self::state();
		update_option(
			self::STATE_OPTION,
			array(
				'generation'     => $state['generation'] + 1,
				'invalidated_at' => current_time( 'mysql' ),
				'reason'         => sanitize_key( $reason ),
			),
			true
		);
		--$depth;
	}

	/** @param int $post_id Changed post. */
	public function post_changed( $post_id ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		$type = get_post_type( $post_id );
		if ( in_array( $type, array( 'revision', 'nav_menu_item', 'customize_changeset', 'oembed_cache', 'wp_global_styles' ), true ) ) {
			return;
		}
		self::resource_changed( $post_id );
	}

	/** @param string $new_status New status. @param string $old_status Previous status. @param \WP_Post $post Post. */
	public function status_changed( $new_status, $old_status, $post ) {
		if ( $new_status !== $old_status && $post instanceof \WP_Post && 'revision' !== $post->post_type ) {
			self::resource_changed( $post->ID );
		}
	}

	/** @param int $object_id Object receiving terms. */
	public function terms_assigned( $object_id ) {
		if ( get_post( $object_id ) ) {
			self::resource_changed( $object_id );
		}
	}

	/** Term names, descriptions and slugs appear in archives and permalinks. */
	public function term_changed() {
		self::invalidate( 'taxonomy' );
	}

	/** @param mixed $meta_id Meta IDs. @param int $object_id Post ID. @param string $meta_key Meta key. */
	public function meta_changed( $meta_id, $object_id, $meta_key ) {
		if ( is_string( $meta_key ) && 0 === strpos( $meta_key, '_edit_' ) ) {
			return;
		}
		if ( get_post_type( $object_id ) ) {
			self::resource_changed( $object_id );
		}
	}

	/** Product stock and catalog visibility changes. */
	public function catalog_changed() {
		self::invalidate( 'catalog' );
	}

	/** @param string $option Changed option. */
	public function option_changed( $option ) {
		if ( self::STATE_OPTION === $option || 0 === strpos( (string) $option, '_transient' ) || 0 === strpos( (string) $option, '_site_transient' ) ) {
			return;
		}
		if ( in_array( $option, self::SITE_OPTIONS, true )
			|| preg_match( '/^woocommerce_(?:currency|price_|prices_include_tax|tax_display_shop|calc_taxes|hide_out_of_stock_items|shop_page_id|permalinks|catalog_|weight_unit|dimension_unit)/', (string) $option ) ) {
			self::invalidate( Settings::OPTION === $option ? 'settings' : 'site' );
		}
	}
}
