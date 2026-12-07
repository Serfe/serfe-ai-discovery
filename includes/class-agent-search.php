<?php

namespace Serfe\AI_Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Bounded, public-only keyword search without external services or an extra index. */
final class Agent_Search {
	const PATH = '/.well-known/search';

	/** Register lightweight discovery and route callbacks. */
	public function register_hooks() {
		add_action( 'template_redirect', array( $this, 'serve' ), -10 );
		add_action( 'wp_head', array( $this, 'render_meta' ) );
	}

	/** Markdown opt-in also covers public search. */
	public static function enabled() {
		$choices = Settings::choices();
		return 1 === (int) $choices['markdown_enabled'];
	}

	/** Identical advertisements in HTML and Markdown. */
	public static function metadata() {
		return array(
			'instructions'  => __( 'Search public site content with keywords. Results are returned in Markdown.', 'serfe-ai-discovery' ),
			'endpoint'      => home_url( self::PATH ) . '?q={query}',
			'method'        => 'GET',
			'documentation' => 'https://github.com/Serfe/serfe-ai-discovery#search-for-agents',
		);
	}

	/** No database search is performed while advertising the endpoint. */
	public function render_meta() {
		if ( ! self::enabled() ) {
			return;
		}
		foreach ( self::metadata() as $name => $value ) {
			printf( '<meta name="agent:%s" content="%s">' . "\n", esc_attr( $name ), esc_attr( $value ) );
		}
	}

	/** Add fresh discovery metadata without changing cached source documents. */
	public static function advertise( $markdown ) {
		if ( ! self::enabled() || 0 !== strpos( $markdown, "---\n" ) ) {
			return $markdown;
		}
		$block = "agent:\n";
		foreach ( self::metadata() as $name => $value ) {
			$block .= '  ' . $name . ': ' . wp_json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n";
		}
		return "---\n" . $block . substr( $markdown, 4 );
	}

	/** Search a fixed candidate window, then enforce the publication policy. */
	public static function results( $query ) {
		$search = new \WP_Query(
			array(
				's'                   => $query,
				'post_type'           => Settings::supported_post_types(),
				'post_status'         => 'publish',
				'has_password'        => false,
				'posts_per_page'      => 30,
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
			)
		);
		$policy = new Discovery( new Product_Generator() );
		$items  = array();
		foreach ( $search->posts as $post ) {
			if ( ! $policy->post_is_eligible( $post ) || '1' === (string) get_post_meta( $post->ID, '_yoast_wpseo_meta-robots-noindex', true ) ) {
				continue;
			}
			$text    = '' !== $post->post_excerpt ? $post->post_excerpt : $post->post_content;
			$text    = wp_html_excerpt( wp_strip_all_tags( strip_shortcodes( $text ), true ), 600, '...' );
			$items[] = '## ' . self::plain( $post->post_title ) . "\n\n" . esc_url_raw( get_permalink( $post ) ) . "\n\n" . self::plain( $text );
			if ( count( $items ) >= 10 ) {
				break;
			}
		}
		return '# Search results for: ' . self::plain( $query ) . "\n\n" . ( $items ? implode( "\n\n", $items ) : __( 'No public results found.', 'serfe-ai-discovery' ) ) . "\n";
	}

	/** Escape plain labels so content cannot inject Markdown links or HTML. */
	private static function plain( $text ) {
		return preg_replace( '/([\\\\`*_{}\[\]()<>#!|])/', '\\\\$1', preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $text ) ) );
	}

	/** The route is public, read-only, and never stored in page caches. */
	public function serve() {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		if ( rtrim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' ) !== rtrim( (string) wp_parse_url( home_url( self::PATH ), PHP_URL_PATH ), '/' ) ) {
			return;
		}
		Cache_Integrations::disable_page_caching();
		header( 'Cache-Control: private, no-store' );
		header( 'Content-Type: text/markdown; charset=utf-8' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Robots-Tag: noindex' );
		if ( ! self::enabled() ) {
			status_header( 404 );
			exit;
		}
		if ( 'GET' !== $_SERVER['REQUEST_METHOD'] ) {
			header( 'Allow: GET' );
			status_header( 405 );
			exit;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only search.
		$query = isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['q'] ) ) ) : '';
		if ( '' === $query || strlen( $query ) > 300 ) {
			status_header( 400 );
			echo esc_html__( 'Provide a search query of at most 300 bytes.', 'serfe-ai-discovery' );
			exit;
		}
		status_header( 200 );
		echo self::results( $query ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped Markdown, not HTML.
		exit;
	}
}
