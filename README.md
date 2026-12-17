# Serfe AI Discovery

> AI discovery for WordPress: publish `llms.txt`, `robots.txt` signals, Markdown, and Link headers.

[![WordPress](https://img.shields.io/badge/WordPress-6.2%20to%207.2-blue.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-blue.svg)](https://php.net/)
[![License](https://img.shields.io/badge/License-GPLv2%2B-green.svg)](LICENSE)

---

![Serfe AI Discovery Banner](assets/banner-1544x500.png)

## Plugin Objective

Traditional SEO plugins optimize your website for search engines like Google and Bing. **Serfe AI Discovery** complements your broader SEO strategy by making public content structured and discoverable for the **Agentic Web**: AI agents, LLMs, and conversational engines.

By serving clean `.md` representations of your public content alongside machine-readable discovery endpoints (`robots.txt`, `llms.txt`, and RFC 9727 API Catalogs), the plugin bridges the gap between WordPress and AI consumers.

AI Discovery is a practical technical foundation for Answer Engine Optimization (AEO) and Generative Engine Optimization (GEO). Those disciplines also rely on useful, authoritative content, technical accessibility, and each platform's own systems. This plugin focuses on a key foundation: making the public content and discovery signals that AI agents can access clearer and easier to validate.

---

## What It Does

- **Clean Markdown Content**: Serves structured Markdown with YAML front matter for eligible public URLs via `.md` suffix or HTTP content negotiation (`Accept: text/markdown`).
- **RFC 8288 Link Headers**: Automatically advertises alternate Markdown versions, verified `llms.txt` (`rel="describedby"`), and XML sitemaps (`rel="related"`).
- **Machine-Readable API Catalog**: Exposes an optional RFC 9727 Linkset at `/.well-known/api-catalog` pointing to the WordPress REST API.
- **Root Discovery Management**: Provides safe, in-admin editing and validation for `robots.txt` and `llms.txt`. On Multisite, each site serves and stores its own virtual file without writing to the shared filesystem.
- **Agent Readiness Checks**: Offers bounded, read-only local diagnostics for AI and agent compatibility.

### Quick Example

```text
# Standard browser request:
https://example.com/sample-post/      → Returns HTML

# Explicit Markdown request:
https://example.com/sample-post.md    → Returns Markdown (Content-Type: text/markdown)
```

Content negotiation is also supported:

```bash
curl -H "Accept: text/markdown" https://example.com/sample-post/
```

Eligible HTML pages include a link to their Markdown alternative:
```html
<link rel="alternate" type="text/markdown" href="https://example.com/sample-post.md">
```

---

## Requirements

- **WordPress:** 6.2 or later. Supported versions are validated by the blocking integration matrix in the source-checks workflow.
- **PHP:** 7.4 or higher. The source-checks workflow defines the tested PHP versions.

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

---

## Translations

Serfe AI Discovery uses English as its source language and includes local translation catalogs for Spanish (Spain), Spanish (Argentina), and Portuguese (Brazil). The bundled catalogs work immediately when the corresponding WordPress site language is selected.

If WordPress.org provides an approved language pack for the active locale, WordPress gives that community-maintained translation priority; the bundled catalog remains the fallback. You can contribute through the official projects for [Spanish](https://translate.wordpress.org/locale/es/default/wp-plugins/serfe-ai-discovery/), [Spanish (Argentina)](https://translate.wordpress.org/locale/es-ar/default/wp-plugins/serfe-ai-discovery/), or [Portuguese (Brazil)](https://translate.wordpress.org/locale/pt-br/default/wp-plugins/serfe-ai-discovery/).

---

## Supported Content

| Content Type | Exposure Details |
|---|---|
| **Posts & Pages** | Published posts, pages, and blog archives (with taxonomy and pagination). |
| **WooCommerce** | Public products, shop archives, categories, and tags (respecting price, stock, and visibility). |
| **Custom Post Types** | Publicly queryable CPTs and their archives. |

### Excluded by Default
- Drafts, private, password-protected, or non-public content.
- WooCommerce transactional pages (cart, checkout, account).
- Dynamic blocks, shortcodes, feeds, and embeds (only static, saved content is exposed).

---

## Usage & Settings

Access the plugin from the WordPress admin menu under **AI Discovery**:

- **Overview**: High-level status of active features, discovery files, and recent checks.
- **Markdown**: Instant master toggle to enable/disable Markdown publication. Includes **Advanced Settings** to exclude specific post types or exact URL paths (one per line).
- **Robots.txt & llms.txt**: 
  - Review and edit root discovery files directly.
  - Safe takeover mechanism with checksum verification when replacing virtual responses (e.g. from Yoast or Rank Math).
  - One-click automatic backup and rollback.
  - Read-only validator checking sitemap declarations and crawl policies.
- **API Catalog**: Enable or disable the RFC 9727 public API catalog linkset.
- **Help & Support**: Community support via GitHub and Serfe Professional Services (GEO Assessment consultation).

---

## Agents Discovery

Under **AI Discovery → Discovery Checks**, administrators can run read-only checks that request the site's own public endpoints. Checks verify:
- Availability and basic response checks for `robots.txt` and `llms.txt`.
- XML Sitemap detection and Link headers.
- Markdown content negotiation (`Accept: text/markdown`).
- API Catalog and REST API availability.
- Optional MCP, OAuth Protected Resource, Agent Skills, and Agentic Commerce discovery resources.

### Extending Readiness Signals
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

---

## Installation

1. Download the source ZIP from the [Serfe AI Discovery repository](https://github.com/Serfe/serfe-ai-discovery) using **Code → Download ZIP**.
2. In WordPress, go to **Plugins → Add New → Upload Plugin** and upload the downloaded ZIP.
3. Activate the plugin.
4. Go to **AI Discovery → Markdown** and turn on the master toggle.
5. Visit any public post with `.md` appended to verify.

> **Note:** Using this plugin does not guarantee that an AI model will crawl, cite, recommend, or mention your website. Providers such as OpenAI, Anthropic, Google, and Perplexity use their own evolving criteria to decide what they discover and include in their responses.

---

## Safety & Routing

The plugin enforces security and routing boundaries for Markdown responses:
- Internal WordPress routes (`/wp-admin`, `/wp-json`, `/wp-content`, `/wp-includes`, `/xmlrpc.php`) are **never** routed as Markdown.
- Markdown responses include `X-Robots-Tag: noindex, follow` and estimated token metrics (`X-Markdown-Tokens`).
- HTML pages that advertise Markdown and negotiated Markdown responses include `Vary: Accept`.
- Markdown responses use `Cache-Control: private, no-store` so shared caches do not retain them.

---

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

## Collaboration & Support

Contributions are welcome!
- **Contributing**: Read [CONTRIBUTING.md](CONTRIBUTING.md) for guidelines and local verification steps.
- **Community Support**: Check [SUPPORT.md](SUPPORT.md) or [open an issue](https://github.com/Serfe/serfe-ai-discovery/issues).
- **Security**: Report vulnerabilities privately following instructions in [SECURITY.md](SECURITY.md).

---

## Development & Testing

Run the self-contained test suites locally:

```bash
# Run unit & compatibility tests
for t in tests/*.php; do php "$t"; done

# Install development dependencies
composer install

# WordPress Coding Standards (PHPCS)
vendor/bin/phpcs --standard=phpcs.xml.dist

# Static Analysis (PHPStan)
vendor/bin/phpstan analyse --configuration=phpstan.neon.dist --no-progress
```

For live HTTP checks against a running WordPress site:
```bash
tests/http-smoke.sh https://example.com/sample-post/
```

---

## Version

For the latest published version and release notes, see [GitHub Releases](https://github.com/Serfe/serfe-ai-discovery/releases) and [CHANGELOG.md](CHANGELOG.md).

---

## About Serfe

Serfe is a software development company that specializes in building high-quality, scalable web applications and integrations. We are committed to open-source and helping organizations embrace modern web standards, including the emerging Agentic Web.

Learn more at [serfe.com](https://www.serfe.com).

---

## License

This plugin is licensed under the [GNU General Public License v2.0 or later](LICENSE). The Serfe name and logos remain subject to their trademark rights.
