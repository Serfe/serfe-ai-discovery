<?php

namespace WP\MCP\Core;

/** Static-analysis contract for the optional official adapter. */
class McpAdapter {
	public static function instance(): self {}
	/** @return array<string, McpServer> */
	public function get_servers(): array {}
}

class McpServer {
	public function get_server_route_namespace(): string {}
	public function get_server_route(): string {}
	public function get_server_name(): string {}
	public function get_server_version(): string {}
}

namespace WP\MCP\Transport;

class HttpTransport {}
