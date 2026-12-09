<?php

namespace Serfe\AI_Discovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Explicit discovery of HTTP servers registered by the official MCP Adapter. */
final class MCP_Discovery {
	const OPTION = 'serfe_ai_discovery_mcp_server';
	const CONFIG = 'serfe_ai_discovery_mcp_config';
	const PATH   = '/.well-known/mcp/server-card.json';

	/** No adapter initialization on ordinary HTML requests. */
	public function register_hooks() {
		add_action( 'admin_post_serfe_ai_discovery_mcp', array( $this, 'save' ) );
		add_action( 'template_redirect', array( $this, 'serve' ), -10 );
		add_action( 'deactivated_plugin', array( $this, 'adapter_deactivated' ), 20, 1 );
	}

	/** Withdraw our selection and cached homepage signals when the adapter is disabled. */
	public function adapter_deactivated( $plugin ) {
		if ( 'mcp-adapter/mcp-adapter.php' !== $plugin || 'custom' === get_option( self::OPTION, '' ) ) {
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
		if ( 'custom' === $id ) {
			$config = get_option( self::CONFIG, array() );
			$custom = self::validate_custom( $config );
			return is_wp_error( $custom ) ? null : $custom;
		}
		$servers = self::servers();
		return isset( $servers[ $id ] ) ? $servers[ $id ] : null;
	}

	/** Lightweight publication signal; never initializes REST or contacts an endpoint. */
	public static function enabled() {
		$id = get_option( self::OPTION, '' );
		return 'custom' === $id ? null !== self::selected() : ( is_string( $id ) && '' !== $id && self::available() );
	}

	/** Public metadata only: query strings and userinfo could accidentally disclose secrets. */
	public static function validate_custom( $input ) {
		$url   = isset( $input['url'] ) && is_string( $input['url'] ) ? trim( $input['url'] ) : '';
		$parts = wp_parse_url( $url );
		$local = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] ) || ! in_array( $parts['scheme'], array( 'http', 'https' ), true ) || ( 'https' !== $parts['scheme'] && $parts['host'] !== $local ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['query'] ) || isset( $parts['fragment'] ) || preg_match( '/[\s<>"{}\\\\]/', $url ) || strlen( $url ) > 2048 ) {
			return new \WP_Error( 'mcp_url', __( 'Use a public HTTPS endpoint without credentials, query parameters or fragments. Same-site HTTP is allowed for local development.', 'serfe-ai-discovery' ) );
		}
		foreach ( array(
			'name'    => 100,
			'version' => 255,
		) as $key => $limit ) {
			if ( empty( $input[ $key ] ) || ! is_string( $input[ $key ] ) || strlen( $input[ $key ] ) > $limit || sanitize_text_field( $input[ $key ] ) !== $input[ $key ] ) {
				return new \WP_Error( 'mcp_metadata', __( 'Provide a server name and an exact version, without HTML.', 'serfe-ai-discovery' ) );
			}
		}
		if ( preg_match( '/[~^*<>=|\s]|(?:^|\.)x(?:\.|$)/i', $input['version'] ) ) {
			return new \WP_Error( 'mcp_version', __( 'Use an exact server version, not a version range.', 'serfe-ai-discovery' ) );
		}
		return array(
			'id'      => 'custom',
			'name'    => $input['name'],
			'version' => $input['version'],
			'url'     => $url,
		);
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
			'description' => 'MCP server. Access and capabilities are determined at runtime.',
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
		$id = isset( $_POST['server'] ) && is_string( $_POST['server'] ) ? sanitize_text_field( wp_unslash( $_POST['server'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked above.
		$operation = isset( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : 'enable';
		if ( 'disable' === $operation ) {
			$id = '';
		} elseif ( 'custom' === $id ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked above; validate each value below.
			$input  = isset( $_POST['custom'] ) && is_array( $_POST['custom'] ) ? wp_unslash( $_POST['custom'] ) : array();
			$custom = self::validate_custom( $input );
			if ( is_wp_error( $custom ) ) {
				wp_die( esc_html( $custom->get_error_message() ) );
			}
			update_option( self::CONFIG, $custom, false );
		} elseif ( '' !== $id && ! isset( self::servers()[ $id ] ) ) {
			wp_die( esc_html__( 'Select a published HTTP server from the official MCP Adapter.', 'serfe-ai-discovery' ) );
		}
		update_option( self::OPTION, $id, false );
		Cache_Integrations::sync_rocket_config();
		if ( function_exists( 'rocket_clean_home' ) ) {
			rocket_clean_home();
		}
		delete_transient( Readiness::CACHE_KEY );
		delete_option( Readiness::REPORT_OPTION );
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

	/** Status, configuration and verification are deliberately separate actions. */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$servers = self::servers();
		$id      = get_option( self::OPTION, '' );
		$active  = is_string( $id ) && '' !== $id;
		$server  = self::selected();
		$config  = get_option( self::CONFIG, array() );
		echo '<div class="serfe-mcp"><h2>' . esc_html__( 'MCP Server', 'serfe-ai-discovery' ) . '</h2>';
		echo '<p>' . esc_html__( 'Publish connection details so agents can find your existing MCP server. This does not create a server or change its permissions.', 'serfe-ai-discovery' ) . '</p>';
		echo '<ol class="serfe-mcp-steps"><li>' . esc_html__( 'Choose your server', 'serfe-ai-discovery' ) . '</li><li>' . esc_html__( 'Enable discovery', 'serfe-ai-discovery' ) . '</li><li>' . esc_html__( 'Run checks', 'serfe-ai-discovery' ) . '</li></ol>';
		echo '<section class="serfe-mcp-panel"><h3>' . esc_html__( 'Discovery status', 'serfe-ai-discovery' ) . '</h3>';
		echo '<p><strong class="serfe-mcp-status ' . ( $server ? 'is-enabled' : 'is-disabled' ) . '">' . esc_html( $server ? __( 'Enabled', 'serfe-ai-discovery' ) : ( $active ? __( 'Selected server unavailable', 'serfe-ai-discovery' ) : __( 'Disabled', 'serfe-ai-discovery' ) ) ) . '</strong></p>';
		if ( $server ) {
			echo '<p class="description">' . esc_html__( 'Agents discover this connection URL through your public Server Card.', 'serfe-ai-discovery' ) . '</p><p class="serfe-mcp-endpoint"><code>' . esc_html( $server['url'] ) . '</code></p>';
			printf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( home_url( self::PATH ) ), esc_html__( 'View public Server Card', 'serfe-ai-discovery' ) );
		} else {
			echo '<p>' . esc_html__( 'No Server Card is published. Configure a server below, then enable discovery.', 'serfe-ai-discovery' ) . '</p>';
		}
		if ( $active ) {
			$this->form_open();
			echo '<input type="hidden" name="operation" value="disable">';
			echo '<p class="description">' . esc_html__( 'Disabling removes this plugin\'s public card, not your MCP server. Your custom endpoint details are kept for reuse.', 'serfe-ai-discovery' ) . '</p>';
			submit_button( __( 'Disable MCP Server Discovery', 'serfe-ai-discovery' ), 'secondary' );
			echo '</form>';
		}
		echo '</section><section class="serfe-mcp-panel"><h3>' . esc_html__( 'Server configuration', 'serfe-ai-discovery' ) . '</h3>';
		echo '<p>' . esc_html( self::available() ? __( 'Official MCP Adapter is active.', 'serfe-ai-discovery' ) : __( 'Official Adapter not detected. You can still use a custom endpoint.', 'serfe-ai-discovery' ) ) . '</p>';
		$this->form_open();
		echo '<input type="hidden" name="operation" value="save">';
		echo '<label for="serfe-mcp-server"><strong>' . esc_html__( 'Server source', 'serfe-ai-discovery' ) . '</strong></label>';
		echo '<p id="serfe-mcp-source-hint" class="description">' . esc_html__( 'Choose a detected Adapter server, or select Custom MCP endpoint to connect a server you already operate.', 'serfe-ai-discovery' ) . '</p>';
		echo '<select id="serfe-mcp-server" name="server" aria-controls="serfe-mcp-custom serfe-mcp-official" aria-describedby="serfe-mcp-source-hint">';
		foreach ( $servers as $item ) {
			printf( '<option value="%s" %s>%s</option>', esc_attr( $item['id'] ), selected( $id, $item['id'], false ), esc_html( $item['name'] ) );
		}
		printf( '<option value="custom" %s>%s</option></select>', selected( 'custom' === $id || ! $servers, true, false ), esc_html__( 'Custom MCP endpoint', 'serfe-ai-discovery' ) );
		echo '<div id="serfe-mcp-official" class="serfe-mcp-hint"><strong>' . esc_html__( 'Automatic configuration', 'serfe-ai-discovery' ) . '</strong><p>' . esc_html__( 'The Adapter supplies the URL, name and version automatically. No custom fields are needed. Save your selection, then run checks.', 'serfe-ai-discovery' ) . '</p>';
		echo '<h4>' . esc_html__( 'Connect your AI client', 'serfe-ai-discovery' ) . '</h4><ol>';
		foreach ( array(
			__( 'Create an Application Password', 'serfe-ai-discovery' ),
			__( 'Add your site to your AI client', 'serfe-ai-discovery' ),
			__( 'Test the connection', 'serfe-ai-discovery' ),
		) as $step ) {
			echo '<li>' . esc_html( $step ) . '</li>';
		}
		echo '</ol><p>' . esc_html__( 'Follow the official MCP Adapter documentation for requirements, authentication and instructions for your client.', 'serfe-ai-discovery' ) . '</p>';
		printf( '<p><a href="%s" target="_blank" rel="noopener noreferrer">%s</a></p></div>', esc_url( 'https://github.com/WordPress/mcp-adapter/blob/trunk/docs/getting-started/site-owners.md' ), esc_html__( 'MCP Adapter: connection guide for site owners', 'serfe-ai-discovery' ) );
		echo '<div id="serfe-mcp-custom" class="serfe-mcp-custom"><h4>' . esc_html__( 'Your server details', 'serfe-ai-discovery' ) . '</h4>';
		echo '<p class="description">' . esc_html__( 'To connect your AI client, follow your MCP provider\'s instructions for setup, authentication and connection testing. This plugin only publishes discovery metadata.', 'serfe-ai-discovery' ) . '</p>';
		$hints    = array(
			'url'     => __( 'Paste the Streamable HTTP connection URL supplied by your server, not its homepage or Server Card URL.', 'serfe-ai-discovery' ),
			'name'    => __( 'Use the name reported by your MCP server. Agents see this name in the public card.', 'serfe-ai-discovery' ),
			'version' => __( 'Use the version reported by your server, for example 1.2.3. This is not the MCP protocol version.', 'serfe-ai-discovery' ),
		);
		$examples = array(
			'url'     => 'https://mcp.example.com/mcp',
			'name'    => 'Example MCP Server',
			'version' => '1.2.3',
		);
		foreach ( array(
			'url'     => __( 'Public endpoint URL', 'serfe-ai-discovery' ),
			'name'    => __( 'Server name', 'serfe-ai-discovery' ),
			'version' => __( 'Exact server version', 'serfe-ai-discovery' ),
		) as $key => $label ) {
			printf( '<div class="serfe-mcp-field"><label for="serfe-mcp-%1$s">%2$s</label><input id="serfe-mcp-%1$s" name="custom[%1$s]" type="%3$s" value="%4$s" maxlength="%5$d" placeholder="%6$s" aria-describedby="serfe-mcp-%1$s-hint"><p id="serfe-mcp-%1$s-hint" class="description">%7$s</p></div>', esc_attr( $key ), esc_html( $label ), 'url' === $key ? 'url' : 'text', esc_attr( isset( $config[ $key ] ) ? $config[ $key ] : '' ), 'url' === $key ? 2048 : ( 'name' === $key ? 100 : 255 ), esc_attr( $examples[ $key ] ), esc_html( $hints[ $key ] ) );
		}
		echo '<p class="description">' . esc_html__( 'Streamable HTTP only. Use a public HTTPS URL, without tokens, credentials or query parameters. Authentication stays on your server; clients supply their own credentials.', 'serfe-ai-discovery' ) . '</p></div>';
		echo '<p class="description">' . esc_html__( 'Connection metadata is public. Saving does not contact the endpoint or verify MCP compatibility.', 'serfe-ai-discovery' ) . '</p>';
		submit_button( $active ? __( 'Save changes', 'serfe-ai-discovery' ) : __( 'Enable MCP Server Discovery', 'serfe-ai-discovery' ) );
		echo '</form></section><section class="serfe-mcp-panel"><h3>' . esc_html__( 'Validate discovery', 'serfe-ai-discovery' ) . '</h3>';
		echo '<p>' . esc_html__( 'Run checks after saving. A valid public card does not prove authenticated protocol access. No MCP tools are executed.', 'serfe-ai-discovery' ) . '</p>';
		echo '<div class="serfe-mcp-hint"><strong>' . esc_html__( 'What should I expect?', 'serfe-ai-discovery' ) . '</strong><p>' . esc_html__( 'The Server Card check confirms that your public JSON matches the saved configuration. Protocol access can remain unverified when authentication is required or the endpoint is custom; this is separate from card publication.', 'serfe-ai-discovery' ) . '</p></div>';
		printf( '<form method="post" action="%s"><input type="hidden" name="action" value="serfe_ai_discovery_readiness_refresh"><input type="hidden" name="return_tab" value="mcp-server">', esc_url( admin_url( 'admin-post.php' ) ) );
		wp_nonce_field( 'serfe_ai_discovery_readiness_refresh' );
		submit_button( __( 'Run checks', 'serfe-ai-discovery' ), 'secondary' );
		echo '</form>';
		$report = Readiness::saved_report();
		if ( ! $server || empty( $report['checks'] ) ) {
			echo '<p class="description">' . esc_html__( 'No current MCP results. Enable discovery and run checks to validate the saved configuration.', 'serfe-ai-discovery' ) . '</p>';
		}
		$status_labels = array(
			'pass'    => __( 'Passed', 'serfe-ai-discovery' ),
			'fail'    => __( 'Failed', 'serfe-ai-discovery' ),
			'unknown' => __( 'Not verified', 'serfe-ai-discovery' ),
			'na'      => __( 'Not applicable', 'serfe-ai-discovery' ),
		);
		foreach ( isset( $report['checks'] ) ? $report['checks'] : array() as $check ) {
			if ( $server && isset( $check['id'] ) && in_array( $check['id'], array( 'mcp', 'mcp_card' ), true ) ) {
				echo '<div class="serfe-mcp-result"><strong>' . esc_html( $check['label'] ) . ' &middot; ' . esc_html( isset( $status_labels[ $check['status'] ] ) ? $status_labels[ $check['status'] ] : $status_labels['unknown'] ) . '</strong><p>' . esc_html( $check['detail'] ) . '</p></div>';
			}
		}
		echo '<p class="description">' . esc_html__( 'Uses the current MCP Server Card v1 schema. Older scanner guidance requests serverInfo and static capabilities; capabilities are negotiated at runtime and are not advertised here.', 'serfe-ai-discovery' ) . '</p></section></div>';
	}

	/** Every configuration action shares the same capability-protected handler. */
	private function form_open() {
		printf( '<form method="post" action="%s"><input type="hidden" name="action" value="serfe_ai_discovery_mcp">', esc_url( admin_url( 'admin-post.php' ) ) );
		wp_nonce_field( 'serfe_ai_discovery_mcp' );
	}
}
