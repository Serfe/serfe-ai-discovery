<?php

define( 'ABSPATH', __DIR__ . '/' );

function home_url( $path = '' ) { return 'https://example.com' . $path; }
function __( $message ) { return $message; }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_-]/', '', strtolower( $value ) ); }
function get_option( $key, $default = false ) { return isset( $GLOBALS['mcp_options'][$key] ) ? $GLOBALS['mcp_options'][$key] : $default; }
function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }
class WP_Error { public function __construct( $code, $message ) {} }
function is_wp_error( $value ) { return $value instanceof WP_Error; }

require dirname( __DIR__ ) . '/includes/class-mcp-discovery.php';
require dirname( __DIR__ ) . '/includes/class-agent-search.php';

use Serfe\AI_Discovery\MCP_Discovery;
use Serfe\AI_Discovery\Agent_Search;

$failures = array();
$check = function ( $condition, $message ) use ( &$failures ) {
	if ( ! $condition ) { $failures[] = $message; }
};
$check( false === MCP_Discovery::available(), 'A missing adapter must not be detected' );
$check( array() === MCP_Discovery::servers(), 'A missing adapter has no published servers' );
$check( null === MCP_Discovery::selected(), 'Discovery is opt-in' );
$card = MCP_Discovery::card( array( 'id' => 'test-server', 'name' => 'Public MCP', 'version' => '1.0', 'url' => 'https://example.com/wp-json/mcp/test' ) );
$check( 'com.example/test-server' === $card['name'], 'Card name uses reverse DNS' );
$check( 'https://example.com/wp-json/mcp/test' === $card['remotes'][0]['url'], 'Card advertises the real endpoint' );
$check( ! isset( $card['capabilities'] ), 'Negotiated capabilities must not be represented as static facts' );
$check( 'https://static.modelcontextprotocol.io/schemas/v1/server-card.schema.json' === $card['$schema'], 'Card declares the v1 schema' );
$metadata = Agent_Search::metadata();
$check( 'https://example.com/.well-known/search?q={query}' === $metadata['endpoint'], 'Search uses a literal URI-template placeholder' );
$check( 'GET' === $metadata['method'], 'Search advertises only the implemented method' );
$check( isset( $metadata['instructions'], $metadata['documentation'] ), 'Search supplies instructions and documentation' );
$custom = array( 'url' => 'https://mcp.example.org/mcp', 'name' => 'Custom server', 'version' => '1.2.3' );
$check( ! is_wp_error( MCP_Discovery::validate_custom( $custom ) ), 'Valid custom endpoint accepted' );
foreach ( array( 'https://user:secret@example.org/mcp', 'https://example.org/mcp?token=secret', 'https://example.org/mcp#token', 'file:///etc/passwd', 'http://external.example.org/mcp', 'https://example.org/{token}' ) as $url ) {
    $bad = $custom; $bad['url'] = $url;
    $check( is_wp_error( MCP_Discovery::validate_custom( $bad ) ), 'Unsafe or secret-bearing URL rejected: ' . $url );
}
$bad = $custom; $bad['version'] = '^1.0';
$check( is_wp_error( MCP_Discovery::validate_custom( $bad ) ), 'Version ranges rejected' );
$GLOBALS['mcp_options'][ MCP_Discovery::OPTION ] = 'custom';
$GLOBALS['mcp_options'][ MCP_Discovery::CONFIG ] = $custom;
$check( MCP_Discovery::enabled(), 'Custom discovery works without the official adapter' );
$check( $custom['url'] === MCP_Discovery::selected()['url'], 'Custom selection retains its endpoint' );
$check( strlen( MCP_Discovery::card( MCP_Discovery::selected() )['description'] ) <= 100, 'Description meets v1 schema length limit' );
$GLOBALS['mcp_options'][ MCP_Discovery::OPTION ] = '';
$check( ! MCP_Discovery::enabled(), 'Disabling discovery preserves configuration but withdraws publication' );
if ( $failures ) {
	fwrite( STDERR, implode( "\n", $failures ) . "\n" );
	exit( 1 );
}
echo "All 22 agent discovery checks passed.\n";
