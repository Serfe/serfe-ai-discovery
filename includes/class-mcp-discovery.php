<?php

namespace Serfe\AI_Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Explicit discovery of HTTP servers registered by the official MCP Adapter. */
final class MCP_Discovery {
	const OPTION = 'serfe_ai_discovery_mcp_server';
	const PATH   = '/.well-known/mcp/server-card.json';

	/** No adapter initialization on ordinary HTML requests. */
	public function register_hooks() {
		add_action( 'admin_post_serfe_ai_discovery_mcp', array( $this, 'save' ) );
		add_action( 'template_redirect', array( $this, 'serve' ), -10 );
		add_action( 'deactivated_plugin', array( $this, 'adapter_deactivated' ), 20, 1 );
	}

	/** Withdraw our selection and cached homepage signals when the adapter is disabled. */
	public function adapter_deactivated( $plugin ) {
		if ( 'mcp-adapter/mcp-adapter.php' !== $plugin ) {
			return;
		}
		update_option( self::OPTION, '', false );
		Cache_Integrations::sync_rocket_config();
		if ( function_exists( 'rocket_clean_home' ) ) {
			rocket_clean_home();
		}
	}

	/** The plugin constant distinguishes the official plugin from bundled libraries. */
	public static function available() {
		return defined( 'WP_MCP_VERSION' ) && class_exists( '\WP\MCP\Core\McpAdapter' );
	}

	/** Initialize REST only on administration/check/card requests and inspect actual routes. */
	public static function servers() {
		if ( ! self::available() ) {
			return array();
		}
		$routes  = rest_get_server()->get_routes();
		$servers = array();
		foreach ( \WP\MCP\Core\McpAdapter::instance()->get_servers() as $id => $server ) {
			$route = '/' . trim( $server->get_server_route_namespace(), '/' ) . '/' . trim( $server->get_server_route(), '/' );
			if ( empty( $routes[ $route ] ) ) {
				continue;
			}
			foreach ( $routes[ $route ] as $handler ) {
				if ( ! empty( $handler['methods']['POST'] ) && isset( $handler['callback'][0] ) && $handler['callback'][0] instanceof \WP\MCP\Transport\HttpTransport ) {
					$servers[ $id ] = array(
						'id'      => $id,
						'name'    => $server->get_server_name(),
						'version' => $server->get_server_version(),
						'url'     => rest_url( ltrim( $route, '/' ) ),
					);
					break;
				}
			}
		}
		return $servers;
	}

	/** Resolve only the explicitly selected, currently registered HTTP server. */
	public static function selected() {
		$id = get_option( self::OPTION, '' );
		if ( ! is_string( $id ) || '' === $id ) {
			return null;
		}
		$servers = self::servers();
		return isset( $servers[ $id ] ) ? $servers[ $id ] : null;
	}

	/** Current v1 Server Card; primitives and negotiated capabilities are intentionally omitted. */
	public static function card( $server ) {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$host = implode( '.', array_reverse( explode( '.', $host ) ) );
		return array(
			'$schema'     => 'https://static.modelcontextprotocol.io/schemas/v1/server-card.schema.json',
			'name'        => $host . '/' . sanitize_key( $server['id'] ),
			'title'       => substr( $server['name'], 0, 100 ),
			'version'     => $server['version'],
			'description' => 'WordPress MCP Adapter server. Access and capabilities are determined by the server at runtime.',
			'remotes'     => array(
				array(
					'type' => 'streamable-http',
					'url'  => $server['url'],
				),
			),
		);
	}

	/** Changes discovery only, never adapter activation, permissions or tools. */
	public function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage MCP discovery.', 'serfe-ai-discovery' ) );
		}
		check_admin_referer( 'serfe_ai_discovery_mcp' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked above.
		$id      = isset( $_POST['server'] ) && is_string( $_POST['server'] ) ? sanitize_text_field( wp_unslash( $_POST['server'] ) ) : '';
		$servers = self::servers();
		if ( '' !== $id && ! isset( $servers[ $id ] ) ) {
			wp_die( esc_html__( 'Select a published HTTP server from the official MCP Adapter.', 'serfe-ai-discovery' ) );
		}
		update_option( self::OPTION, $id, false );
		Cache_Integrations::sync_rocket_config();
		if ( function_exists( 'rocket_clean_home' ) ) {
			rocket_clean_home();
		}
		if ( '' !== $id ) {
			( new Readiness() )->inspect( true );
		}
		wp_safe_redirect(
			add_query_arg(
				array(
					'page' => Settings::PAGE,
					'tab'  => 'mcp-server',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/** Read-only endpoint, withdrawn immediately when the adapter/server disappears. */
	public function serve() {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		if ( (string) wp_parse_url( $uri, PHP_URL_PATH ) !== (string) wp_parse_url( home_url( self::PATH ), PHP_URL_PATH ) ) {
			return;
		}
		Cache_Integrations::disable_page_caching();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Cache-Control: private, no-store' );
		header( 'X-Content-Type-Options: nosniff' );
		if ( ! in_array( $_SERVER['REQUEST_METHOD'], array( 'GET', 'HEAD' ), true ) ) {
			header( 'Allow: GET, HEAD' );
			status_header( 405 );
			exit;
		}
		$server = self::selected();
		status_header( $server ? 200 : 404 );
		if ( $server && 'HEAD' !== $_SERVER['REQUEST_METHOD'] ) {
			echo wp_json_encode( self::card( $server ), JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON response.
		}
		exit;
	}

	/** Dedicated administration, with explicit selection when multiple servers exist. */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$servers = self::servers();
		$id      = get_option( self::OPTION, '' );
		echo '<h2>' . esc_html__( 'MCP Server', 'serfe-ai-discovery' ) . '</h2>';
		echo '<p>' . esc_html__( 'Discovery publishes connection metadata only. It does not activate servers, expose tools or change authentication.', 'serfe-ai-discovery' ) . '</p>';
		echo '<p>' . esc_html( self::available() ? __( 'Official MCP Adapter is active.', 'serfe-ai-discovery' ) : __( 'Official MCP Adapter is not active. Install and activate it to configure discovery.', 'serfe-ai-discovery' ) ) . '</p>';
		echo '<p>' . esc_html( isset( $servers[ $id ] ) ? __( 'Discovery enabled. Run checks to verify public availability.', 'serfe-ai-discovery' ) : __( 'Discovery disabled or the selected HTTP server is unavailable.', 'serfe-ai-discovery' ) ) . '</p>';
		if ( $servers ) {
			printf( '<form method="post" action="%s"><input type="hidden" name="action" value="serfe_ai_discovery_mcp">', esc_url( admin_url( 'admin-post.php' ) ) );
			wp_nonce_field( 'serfe_ai_discovery_mcp' );
			echo '<label>' . esc_html__( 'Published HTTP server', 'serfe-ai-discovery' ) . ' <select name="server">';
			foreach ( $servers as $server ) {
				printf( '<option value="%s" %s>%s</option>', esc_attr( $server['id'] ), selected( $id, $server['id'], false ), esc_html( $server['name'] . ' — ' . $server['url'] ) );
			}
			echo '</select></label>';
			submit_button( __( 'Enable MCP Server Discovery', 'serfe-ai-discovery' ) );
			echo '</form>';
		} elseif ( self::available() ) {
			echo '<p>' . esc_html__( 'No compatible HTTP server is published by the official MCP Adapter.', 'serfe-ai-discovery' ) . '</p>';
		}
		if ( $id ) {
			printf( '<form method="post" action="%s"><input type="hidden" name="action" value="serfe_ai_discovery_mcp"><input type="hidden" name="server" value="">', esc_url( admin_url( 'admin-post.php' ) ) );
			wp_nonce_field( 'serfe_ai_discovery_mcp' );
			submit_button( __( 'Disable MCP Server Discovery', 'serfe-ai-discovery' ), 'secondary' );
			echo '</form>';
		}
		printf( '<p><a href="%s">%s</a></p>', esc_url( home_url( self::PATH ) ), esc_html__( 'MCP Server Card', 'serfe-ai-discovery' ) );
		printf( '<form method="post" action="%s"><input type="hidden" name="action" value="serfe_ai_discovery_readiness_refresh"><input type="hidden" name="return_tab" value="mcp-server">', esc_url( admin_url( 'admin-post.php' ) ) );
		wp_nonce_field( 'serfe_ai_discovery_readiness_refresh' );
		submit_button( __( 'Run checks', 'serfe-ai-discovery' ), 'secondary' );
		echo '</form>';
		$report = Readiness::saved_report();
		foreach ( isset( $report['checks'] ) ? $report['checks'] : array() as $check ) {
			if ( isset( $check['id'] ) && in_array( $check['id'], array( 'mcp', 'mcp_card' ), true ) ) {
				echo '<p><strong>' . esc_html( $check['label'] ) . ':</strong> ' . esc_html( $check['detail'] ) . '</p>';
			}
		}
	}
}
