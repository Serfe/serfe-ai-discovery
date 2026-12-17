# Technical Reference

Advanced hosting, cache, and integration details for Serfe AI Discovery. Start with the [setup guide](../README.md) for installation, basic configuration, and MCP discovery.

## Discovery Verification and HTML Caches

Optional `llms.txt` and sitemap Link headers use persisted verification state, independent of disposable diagnostic transients. Run Discovery Checks to initialize it. Daily scheduled checks reverify resources; the last verification remains usable for at most seven days on dynamic responses. No public cache miss probes URLs. Administrator checks synchronize supported integrations and retry missing homepage headers once, purging only the WP Rocket homepage when necessary. External caches can retain older headers until refreshed. WP Rocket configuration inspection runs in administration and verification events, not public plugin boot.

## W3 Total Cache Link Headers


Discovery signals are also included as `<link>` elements in the HTML `<head>`, independently of HTTP headers: the enabled API Catalog (including its profile), REST service description and MCP Server Card on the homepage, verified `llms.txt` and sitemap resources on normal HTML pages, and the existing Markdown alternate on eligible enabled content. This fallback remains in cached HTML when cPanel, a CDN or a reverse proxy strips `Link` response headers. WordPress core remains responsible for its own REST, JSON alternate and shortlink elements; the plugin does not duplicate them. Themes must call `wp_head()`, and caches must be purged after changing publication settings. HTML links do not replace `Vary: Accept` or the W3TC negotiation bypass described below.

With the W3 Total Cache **Disk: Enhanced** page cache, the web server serves cached HTML files directly, without PHP, and W3TC does not store response headers by default. Without this integration, cached pages lose the plugin's Link headers (`llms.txt`, sitemap, Markdown alternate and, on the homepage, API Catalog, REST service description and MCP Server Card). The HTML `<link rel="alternate" type="text/markdown">` element is part of the cached HTML and is not affected. Other W3TC engines (Disk: Basic, Redis, Memcached, APCu) store the headers listed in **Page Cache → Specify page headers** and replay them from PHP.

How it works on Apache:

- Link headers are sent through `Cache_Integrations::send_link_header()`, which records the values sent by the plugin during the request.
- When W3TC stores a Disk: Enhanced entry, the plugin keeps those values through W3TC's `w3tc_pagecache_set_header` filter, the mechanism W3TC uses for its own preload Link headers. Other Link headers, such as those of WordPress core, are still dropped.
- W3TC writes the `Header` rules to an `.htaccess` file in the entry's directory, for example `wp-content/cache/page_enhanced/example.com/sample-page/.htaccess`, and removes it when it purges that entry.
- In Multisite, W3TC keeps each site's static-file rules, including the gzip encoding of `.html_gzip` files, in the `.htaccess` file of the directory that also stores the site's homepage entry. Letting W3TC store headers there would replace those rules, so the homepage headers are written by the plugin to a separate block of that file, between `# BEGIN Serfe AI Discovery cached headers` and `# END Serfe AI Discovery cached headers`. The block only matches the homepage files, not the subdirectories of other pages. W3TC's own block is kept, or regenerated through W3TC when the file is missing. W3TC only rewrites the content between its own markers.

Requirements and limitations:

- `Link` must remain in W3TC's **Specify page headers** list. It is included by default; W3TC shows the field as read-only while Disk: Enhanced is selected, but still applies the stored list.
- Apache must allow `.htaccess` overrides for `mod_headers` in the cache directory, as W3TC already requires for its own rules.
- Pages cached before this integration was active keep serving without the headers until they are purged or regenerated.
- Nginx does not read `.htaccess` files and W3TC does not generate header rules for it, so cached pages served by nginx do not include these headers.

## W3 Total Cache Markdown Negotiation


`Accept: text/markdown` requests must bypass two W3 Total Cache layers before they reach the plugin:

- **Web server rules (Disk: Enhanced):** Apache or nginx serves cached HTML files without PHP. The plugin adds an `Accept: text/markdown` condition through W3TC's `w3tc_pagecache_rules_apache_rewrite_cond` and `w3tc_pagecache_rules_nginx_rewrite_cond` filters, so those requests reach PHP. W3TC writes the Apache rules itself when it manages `.htaccess` (on the next administration page load, or when its Page Cache settings are saved); on nginx, reload nginx after W3TC updates its configuration file. Requests that refuse Markdown with `q=0` also skip the static file, and PHP still returns HTML.
- **PHP page cache (every W3TC engine):** `advanced-cache.php` returns the cached page before WordPress loads plugins, and W3TC provides no hook at that point. Only `wp-config.php` runs earlier, so negotiation requires this code above the line that contains `That's all, stop editing!`:

```php
// Serfe AI Discovery: let Accept: text/markdown requests bypass the cached HTML page.
if ( isset( $_SERVER['HTTP_ACCEPT'] ) && false !== stripos( $_SERVER['HTTP_ACCEPT'], 'text/markdown' ) && ! defined( 'DONOTCACHEPAGE' ) ) {
	define( 'DONOTCACHEPAGE', true );
}
```

The code does not depend on the plugin files and has no effect on other requests. When W3TC is active and Markdown is enabled, **Discovery Checks** shows the same code. Without it, direct `.md` URLs still work and negotiated requests receive the cached HTML.

On Apache, HTML files served from the Disk: Enhanced cache also receive `Vary: Accept` (`Header always merge`, so W3TC's own `Vary` rules do not remove it), and shared caches do not reuse cached HTML for Markdown requests. Nginx cache locations generated by W3TC do not expose a filter for this header.

## Persistent Markdown Cache


Generated documents are guarded data files under `WP_CONTENT_DIR/cache/serfe-ai-discovery/site-{blog-id}`. Eligibility is checked before every read. Content and metadata changes invalidate the affected document and collections; global configuration changes invalidate all documents. Regeneration happens on the next Markdown request, not while saving a page. HTML page-cache purges and transient cleanup do not invalidate Markdown.

Entries expire after 24 hours and are limited to 512 KiB of Markdown each. Approximate per-site admission limits are 2,000 entries and 100 MiB, reconciled by bounded hourly WP-Cron maintenance. Concurrent admission may temporarily overshoot these approximate limits. Maintenance does not run inside the Markdown generator or ordinary HTML callbacks. Configure a system cron for reliable WordPress scheduled maintenance on low-traffic sites.

Files have an immediate PHP exit guard and JSON-escaped payloads; the plugin reads them as data, never includes them. Apache and IIS access-denial files provide additional protection. Nginx administrators should deny HTTP access to this cache directory. No location under a document root can protect data if the server is misconfigured to return PHP source. Files contain only otherwise eligible public representations, but old files can outlive a visibility change until maintenance; they must not be served statically.

Missing directories, unwritable storage, corrupt entries and concurrent deletion degrade to generation without persistence. A nonblocking per-site lock serializes persistence and admission accounting without waiting for another generator. Contending misses generate without persisting; cache hits never acquire this lock. HTTP Markdown responses remain `private, no-store`.

Custom integrations can invalidate a source with `do_action( 'serfe_ai_discovery_invalidate_post', $post_id )`. Direct SQL changes that bypass WordPress hooks require explicit invalidation. HTML caches continue to be managed by their own plugins.

## Search for Agents


Enabling Markdown also publishes `GET /.well-known/search?q={query}`. The endpoint uses bounded native WordPress keyword search, not semantic search or an external AI service. It returns up to ten eligible public results from a candidate window of thirty, with canonical URLs and short plain-text extracts. It never renders shortcodes or full page templates to build results. A limited candidate window can produce fewer results than an unrestricted site search.

HTML pages advertise `agent:endpoint`, `agent:method`, `agent:instructions` and `agent:documentation`; Markdown documents carry the corresponding `agent:` front matter. Queries must be nonempty and at most 300 bytes. Unsupported methods return 405; invalid queries return 400. Results are not stored as arbitrary query-keyed files or HTML page-cache entries. Password-protected, private, excluded and ineligible sources are omitted, including explicit Yoast per-post noindex exclusions. Existing content restrictions must still be represented by the plugin's eligibility policy or configured exclusions; third-party access plugins are not automatically supported.

## MCP Server Discovery


The **MCP Server** tab supports the official WordPress MCP Adapter and custom Streamable HTTP endpoints. Status, configuration and validation are separate; enable/disable actions alternate with state. Custom endpoints require a public HTTPS URL (same-site HTTP is allowed for development), a name and an exact version. Credentials, query parameters and fragments are rejected to prevent publishing secrets. Authentication remains on the server; no credentials are stored. Saving never contacts the endpoint, and custom protocol compatibility remains unverified. Administrators explicitly select a registered HTTP server and enable discovery; no server, tool, permission or authentication setting is created or changed. Disabling discovery withdraws our document without disabling the MCP server.

The public `/.well-known/mcp/server-card.json` endpoint follows the current [v1 Server Card schema](https://static.modelcontextprotocol.io/schemas/v1/server-card.schema.json), with server identity and a `streamable-http` remote. Older scanner guidance describes `serverInfo`, capabilities and an older draft; those claims are intentionally not fabricated. Tools and negotiated capabilities depend on authenticated runtime access and are not part of the current static card schema. Official selections resolve against live Adapter HTTP routes and return 404 if unavailable. Custom cards contain administrator-declared metadata; disabling the official Adapter does not withdraw custom discovery. Protected endpoints are reported separately from public card verification; checks never execute MCP tools.

## Safety & Routing


The plugin enforces security and routing boundaries for Markdown responses:
- Internal WordPress routes (`/wp-admin`, `/wp-json`, `/wp-content`, `/wp-includes`, `/xmlrpc.php`) are **never** routed as Markdown.
- Markdown responses include `X-Robots-Tag: noindex, follow` and estimated token metrics (`X-Markdown-Tokens`).
- HTML pages that advertise Markdown and negotiated Markdown responses include `Vary: Accept`.
- Markdown responses use `Cache-Control: private, no-store` so shared caches do not retain them.

## Extending Discovery Checks

These filters register diagnostic targets; they do not implement services or publish an MCP Server Card. Configure card publication in **AI Discovery > MCP Server**.

Developers can register custom endpoints (such as Model Context Protocol or Agentic Commerce) via WordPress filters:

```php
// Register Model Context Protocol (MCP) endpoint
add_filter( 'serfe_agent_readiness_mcp', function () {
    return array(
        'endpoint'   => 'https://example.com/mcp',
        'health_url' => 'https://example.com/mcp/health', // Optional 2xx health check
    );
} );

// Register OAuth Protected Resource Metadata
add_filter( 'serfe_agent_readiness_oauth_protected_resource', function () {
    return array(
        'metadata_url' => 'https://example.com/.well-known/oauth-protected-resource',
    );
} );

// Register Agentic Commerce endpoint
add_filter( 'serfe_agent_readiness_agentic_commerce', function () {
    return array(
        'endpoint'   => 'https://example.com/agentic-commerce',
        'health_url' => 'https://example.com/agentic-commerce/health',
    );
} );
```
