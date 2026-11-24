<?php

define( 'ABSPATH', dirname( __DIR__ ) . '/' );

$GLOBALS['early_rocket_hooks']  = array();
$GLOBALS['early_rocket_purges'] = 0;

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['early_rocket_hooks'][ $hook ] = $callback;
}

function rocket_clean_domain() {
	if ( ! function_exists( 'rocket_is_importing' ) ) {
		throw new RuntimeException( 'WP Rocket purge called before its API was ready.' );
	}
	++$GLOBALS['early_rocket_purges'];
}

require_once dirname( __DIR__ ) . '/includes/class-cache-integrations.php';

Serfe\AI_Discovery\Cache_Integrations::purge_page_caches();

if ( 0 !== $GLOBALS['early_rocket_purges'] || ! isset( $GLOBALS['early_rocket_hooks']['init'] ) ) {
	throw new RuntimeException( 'Early WP Rocket purge was not deferred.' );
}

if ( ! function_exists( 'rocket_is_importing' ) ) {
	function rocket_is_importing() {
		return false;
	}
}

call_user_func( $GLOBALS['early_rocket_hooks']['init'] );
if ( 1 !== $GLOBALS['early_rocket_purges'] ) {
	throw new RuntimeException( 'Deferred WP Rocket purge did not run.' );
}

Serfe\AI_Discovery\Cache_Integrations::purge_page_caches();
if ( 2 !== $GLOBALS['early_rocket_purges'] ) {
	throw new RuntimeException( 'Ready WP Rocket purge did not run immediately.' );
}

echo "Early WP Rocket purge test passed.\n";
