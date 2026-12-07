<?php

define( 'ABSPATH', dirname( __DIR__ ) . '/' );

function __( $text ) {
	return $text;
}

function home_url( $path = '' ) {
	return 'https://example.com' . $path;
}

function get_option( $option ) {
		if ( isset( $GLOBALS['readiness_test_options'][ $option ] ) ) {
			return $GLOBALS['readiness_test_options'][ $option ];
		}
	return 'date_format' === $option ? 'd/m/Y' : 'H:i';
}

function get_transient( $key ) {
	return isset( $GLOBALS['readiness_test_transients'][ $key ] ) ? $GLOBALS['readiness_test_transients'][ $key ] : false;
}

function wp_timezone() {
	return new DateTimeZone( 'America/Argentina/Buenos_Aires' );
}

function wp_date( $format, $timestamp, $timezone ) {
	return ( new DateTimeImmutable( '@' . $timestamp ) )->setTimezone( $timezone )->format( $format );
}

function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}

require_once dirname( __DIR__ ) . '/includes/class-discovery-files.php';
require_once dirname( __DIR__ ) . '/includes/class-readiness.php';

use Serfe\AI_Discovery\Readiness;

$GLOBALS['readiness_test_transients'] = array();

$failures = array();
$tests    = 0;
$assert_same = function ( $expected, $actual, $name ) use ( &$failures, &$tests ) {
	$tests++;
	if ( $expected !== $actual ) {
		$failures[] = $name . ': expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true );
	}
};

$assert_same(
	true,
	Readiness::valid_oauth_metadata(
		array(
			'resource'              => 'https://example.com/wp-json/serfe/v1/',
			'authorization_servers' => array( 'https://login.example.com' ),
		)
	),
	'Accepts OAuth metadata with a resource and HTTPS authorization server'
);
$assert_same(
	false,
	Readiness::valid_oauth_metadata( array( 'resource' => 'https://example.com', 'authorization_servers' => array( 'http://login.example.com' ) ) ),
	'Rejects OAuth metadata with a non-HTTPS authorization server'
);

$valid_catalog = array(
	'linkset' => array(
		array(
			'anchor' => 'https://example.com/.well-known/api-catalog',
			'item'   => array(
				array( 'href' => 'https://example.com/wp-json/', 'type' => 'application/json' ),
			),
		),
	),
);
$assert_same( true, Readiness::valid_api_catalog( $valid_catalog ), 'Accepts a valid RFC 9727 API catalog' );
$assert_same( false, Readiness::valid_api_catalog( array() ), 'Rejects an invalid API catalog' );
$assert_same( '12/10/2026 20:30', Readiness::format_checked_at( '2026-10-12 20:30:00' ), 'Formats check timestamps with the WordPress date and time settings' );
$assert_same(
	array(
		array(
			'url'  => 'https://example.com/llms.txt',
			'rel'  => 'describedby',
			'type' => 'text/plain',
		),
		array(
			'url'  => 'https://example.com/sitemap.xml',
			'rel'  => 'related',
			'type' => 'application/xml',
		),
	),
	Readiness::agent_discovery_links_from_checks(
		array(
			'status' => 'pass',
			'url'    => 'https://example.com/llms.txt',
		),
		array(
			'status' => 'pass',
			'url'    => 'https://example.com/sitemap.xml',
		)
	),
	'Builds RFC 8288 Link header values from validated resources'
);
$assert_same(
	array(),
	Readiness::agent_discovery_links_from_checks( array( 'status' => 'fail' ), array( 'status' => 'fail' ) ),
	'Does not announce unavailable discovery resources'
);
$readiness = new Readiness();
$assert_same( array(), $readiness->agent_discovery_links(), 'Cache miss omits optional Link headers without probing public URLs' );
$GLOBALS['readiness_test_transients'][ Readiness::LINK_HEADERS_CACHE_KEY ] = array(
	array( 'url' => 'https://example.com/llms.txt', 'rel' => 'describedby', 'type' => 'text/plain' ),
);
$assert_same(
	$GLOBALS['readiness_test_transients'][ Readiness::LINK_HEADERS_CACHE_KEY ],
	$readiness->agent_discovery_links(),
	'Returns previously verified Link headers from the cache'
);
$assert_same( 86400, Readiness::LINK_HEADERS_CACHE_TTL, 'Keeps verified Link headers for 24 hours' );
$GLOBALS['readiness_test_options'][ Readiness::LINK_HEADERS_OPTION ] = array(
	'links' => $GLOBALS['readiness_test_transients'][ Readiness::LINK_HEADERS_CACHE_KEY ],
	'expires_at' => time() + 3600,
);
$GLOBALS['readiness_test_transients'] = array();
$assert_same( $GLOBALS['readiness_test_options'][ Readiness::LINK_HEADERS_OPTION ]['links'], $readiness->agent_discovery_links(), 'Transient cleanup preserves persisted discovery links' );
$GLOBALS['readiness_test_options'][ Readiness::LINK_HEADERS_OPTION ]['expires_at'] = time() - 1;
$assert_same( array(), $readiness->agent_discovery_links(), 'Expired verification is not advertised on dynamic responses' );
$assert_same( true, Readiness::is_same_origin_url( 'https://example.com/sitemap.xml' ), 'Allows same-origin validation' );
$assert_same( false, Readiness::is_same_origin_url( 'https://other.example/sitemap.xml' ), 'Rejects external validation' );
$assert_same( false, Readiness::is_same_origin_url( 'https://example.com:8443/sitemap.xml' ), 'Rejects a different port' );
$assert_same( false, Readiness::is_same_origin_url( 'http://example.com/sitemap.xml' ), 'Rejects a different scheme' );
$assert_same( false, Readiness::is_same_origin_url( 'https://user@example.com/sitemap.xml' ), 'Rejects credentials in validation URL' );
$assert_same( true, Readiness::is_wordpress_playground_url( 'https://playground.wordpress.net/scope:patient-trendy-state/' ), 'Detects a scoped WordPress Playground URL' );
$assert_same( true, Readiness::is_wordpress_playground_url( 'https://preview.playground.wordpress.net/' ), 'Detects a WordPress Playground subdomain' );
$assert_same( false, Readiness::is_wordpress_playground_url( 'https://example.com/' ), 'Does not misidentify a normal public site as WordPress Playground' );

$valid_skill = array(
	'skills'  => array(
		array(
			'name'        => 'public-catalog',
			'type'        => 'skill-md',
			'description' => 'Use the public catalog.',
			'url'         => '/.well-known/agent-skills/public-catalog/SKILL.md',
			'digest'      => 'sha256:aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa',
		),
	),
);
$assert_same( true, Readiness::validate_skills_index( $valid_skill )['valid'], 'Accepts a valid Agent Skills index without fetching its schema' );
$valid_skill['skills'][0]['digest'] = 'sha256:not-a-digest';
$assert_same( false, Readiness::validate_skills_index( $valid_skill )['valid'], 'Rejects an invalid Agent Skills digest' );
$assert_same(
	'Cached HTML was returned. Clear your site or server page cache and run the checks again.',
	Readiness::cache_clear_notice( 'Cached HTML was returned.' ),
	'Formats cache clear notice when no cache plugin is active'
);

if ( $failures ) {
	fwrite( STDERR, implode( "\n", $failures ) . "\n" );
	exit( 1 );
}

echo "All {$tests} readiness tests passed.\n";
