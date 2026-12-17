# Serfe AI Discovery

**Make your WordPress website easier for AI search engines and agents to discover and understand.**

[![WordPress](https://img.shields.io/badge/WordPress-6.2%2B-blue.svg)](https://wordpress.org/plugins/serfe-ai-discovery/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-blue.svg)](https://php.net/)
[![License](https://img.shields.io/badge/License-GPLv2%2B-green.svg)](LICENSE)

![Serfe AI Discovery Banner](assets/banner-1544x500.png)

Your content already tells visitors what makes your business valuable. Serfe AI Discovery helps you present that same public information in formats that compatible AI tools can find and use, without replacing your website design or your SEO strategy.

Bring your AI discovery essentials together in one WordPress dashboard: publish a curated guide to your site, offer cleaner versions of your content, communicate crawler preferences, and check that your public discovery resources work.

**[Install from WordPress.org](https://wordpress.org/plugins/serfe-ai-discovery/)** | [Basic configuration](#basic-configuration) | [MCP setup](#connect-an-existing-mcp-server) | [Support](SUPPORT.md)

## Why We Built It

Serfe AI Discovery grew out of work on client websites. We were implementing AI discovery features separately for different projects: publishing site guides, making public content available in Markdown, configuring discovery signals, and checking the results.

Rather than keep rebuilding those pieces for each client, we brought them together in a reusable WordPress plugin and made it open source. The goal is practical: give site owners a common foundation for AI discovery, with controls they can manage from WordPress, while leaving room for each site's content, integrations, and broader strategy.

## A Practical Step Toward AEO and GEO

Serfe AI Discovery provides a technical foundation for **Answer Engine Optimization (AEO)** and **Generative Engine Optimization (GEO)**. It complements useful content, established SEO practices, and your broader digital strategy by making public information easier to access and validate.

It does not guarantee that ChatGPT, Claude, Gemini, Perplexity, or another platform will crawl, cite, recommend, or rank your website. Each platform decides what it supports and how it uses public information. `llms.txt` is an emerging convention, and support varies.

## Turn Your Content Into an AI-Ready Foundation

| What you want to achieve | How the plugin helps |
|---|---|
| Guide discovery to what matters | Draft, review, and publish `llms.txt` with your key pages, products, and public resources. |
| Make content easier to work with | Offer Markdown versions of eligible posts, pages, products, and archives while keeping the visitor experience unchanged. |
| Help agents find relevant information | Enable public keyword search alongside Markdown, without an external AI service. |
| Communicate crawler preferences | Review and publish `robots.txt` instructions alongside your existing SEO setup. |
| Connect your public capabilities | Optionally advertise the WordPress REST API and an existing MCP server. |
| Replace guesswork with checks | Run Discovery Checks to identify configuration issues and review your site's public responses. |

**Your content. Your choices.** Markdown and the API Catalog require explicit opt-in. You review discovery files before publishing, choose exclusions, and enable MCP discovery only when you have a server to announce. No required external service and no telemetry to Serfe.

## Built to Complement Your WordPress Stack

Compatibility checks cover supported integration points with popular plugins:

- **WooCommerce:** eligible public products and catalog archives are available in Markdown; carts, checkout, customer accounts, and private orders are not published.
- **Yoast SEO and Rank Math:** work alongside your SEO configuration, with guidance for existing `robots.txt` responses and sitemap discovery.
- **WP Rocket and W3 Total Cache:** coordinate supported cache exclusions, discovery signals, and cache refreshes. Some configurations require an additional hosting setup step.

Compatibility does not mean every combination of settings, extensions, hosting, or proxies is supported. Run Discovery Checks on your own site; advanced cache requirements are grouped in the [technical reference](docs/technical-reference.md).

## Installation

Requires **WordPress 6.2+** and **PHP 7.4+**. See the [WordPress.org listing](https://wordpress.org/plugins/serfe-ai-discovery/) for current release metadata and the source-checks workflow for the tested integration matrix.

1. In WordPress, open **Plugins > Add New Plugin** and search for **Serfe AI Discovery**.
2. Install and activate the plugin.
3. Open **AI Discovery** to review your site's status and configure the features you need.

For a manual installation, download the installable ZIP from [WordPress.org](https://wordpress.org/plugins/serfe-ai-discovery/) and use **Plugins > Add New Plugin > Upload Plugin**. GitHub's automatic source archives are not the recommended installation package.

## Basic Configuration

Start with your public content. MCP is optional and is not required for Markdown, `llms.txt`, or crawler preferences.

1. **Review Overview.** Check which discovery resources already exist before changing publication settings.
2. **Publish a useful site guide.** Under **AI Files (llms.txt)**, draft and review links to your most useful public pages, products, and resources before publishing.
3. **Enable Markdown deliberately.** Open **Markdown**, enable publication, and use **Advanced Settings** to exclude content types or exact URL paths you do not want exposed through this feature.
4. **Review crawler preferences.** Use **Robots.txt** to inspect the current response. Review any takeover confirmation carefully if a physical file or another plugin already manages it.
5. **Advertise APIs if useful.** Enable **API Catalog** if you want compatible agents to discover your WordPress REST API. This publishes a directory, not new API permissions.
6. **Verify the result.** Run **Discovery Checks**, follow any hosting or cache guidance, purge HTML caches after publication changes, and check your public responses again.

### Try Your Public Content

For an eligible published post at `https://example.com/sample-post/`:

```bash
# Read the explicit Markdown alternative.
curl https://example.com/sample-post.md

# Request Markdown at the original URL (may require page-cache setup).
curl -H 'Accept: text/markdown' https://example.com/sample-post/

# Search eligible public content when Markdown is enabled.
curl 'https://example.com/.well-known/search?q=services'
```

Normal browser requests continue to receive HTML. Search uses bounded native WordPress keyword matching, not semantic or AI-powered search.

## Connect an Existing MCP Server

**MCP (Model Context Protocol)** lets compatible clients connect to tools and resources provided by a server. Serfe AI Discovery helps clients **discover a server you already operate**; it does not implement that server, create tools, grant permissions, or configure authentication.

### Option A: Official WordPress MCP Adapter

1. Install and configure the [official WordPress MCP Adapter](https://github.com/WordPress/mcp-adapter), following its [connection guide for site owners](https://github.com/WordPress/mcp-adapter/blob/trunk/docs/getting-started/site-owners.md).
2. Make sure the Adapter has a registered, published **HTTP server**. Configure its available abilities, permissions, and authentication according to the Adapter and your site's requirements.
3. Open **AI Discovery > MCP Server** and select that server. The integration supplies its connection URL, name, and version automatically.
4. Enable discovery, then run **Discovery Checks**.

If no server is listed, confirm the official Adapter is active and that an HTTP server is registered. Activating AI Discovery alone does not create one.

### Option B: Custom Streamable HTTP Server

1. Deploy your MCP server and verify its connection and authentication with a compatible MCP client.
2. Open **AI Discovery > MCP Server** and choose the custom endpoint option.
3. Enter the **Streamable HTTP connection URL**, **server name**, and **exact server version**. Use the server software's version, not the MCP protocol version.
4. Save the configuration, enable discovery, and run **Discovery Checks**.

Use a public HTTPS connection URL, not the server homepage or Server Card URL. Same-site HTTP is allowed for local development. URLs must not include embedded credentials, query parameters, or fragments; do not paste tokens or other secrets. Authentication stays on the MCP server, and clients supply their credentials separately.

### Verify Discovery Separately From Access

When enabled and available, the plugin publishes a public Server Card at:

```text
https://example.com/.well-known/mcp/server-card.json
```

The card describes the server identity and its Streamable HTTP connection. Saving custom settings does not contact the endpoint, and a valid card does **not** prove MCP protocol compatibility, authenticated access, or tool availability. Test those separately with your client; Discovery Checks never executes MCP tools.

Disabling discovery withdraws the plugin's card without disabling your server. Treat the card's metadata and connection URL as public information.

## Publication and Privacy

- Markdown supports eligible public posts, pages, publicly queryable custom post types, and supported archives, including WooCommerce catalogs. It uses saved content; dynamic blocks and shortcodes are not executed to reproduce a full interactive page.
- Private, unpublished, password-protected, excluded, and supported sensitive WooCommerce content is not published. Third-party membership and access-control restrictions are not automatically supported; review exclusions before enabling Markdown.
- `robots.txt` communicates preferences; it is not access control and cannot universally prevent AI training. Protect sensitive information with authentication and permissions.
- On Multisite, discovery files use per-site virtual responses rather than writing to the shared filesystem.
- Discovery Checks requests public site resources. Administrator-registered service health URLs may also be requested when an administrator starts a check. Authentication-protected sites cannot be fully validated.

## Technical Reference

The [technical reference](docs/technical-reference.md) groups advanced cache configuration, W3 Total Cache's negotiation snippet and hosting limitations, persistent Markdown storage, discovery formats, and developer extension filters. Most sites should start with the basic configuration and the guidance shown by Discovery Checks.

## Translations

Bundled administration translations are available for **Spanish (Spain)**, **Spanish (Argentina)**, and **Portuguese (Brazil)**. Approved WordPress.org language packs take priority when available.

Contribute through the official projects for [Spanish](https://translate.wordpress.org/locale/es/default/wp-plugins/serfe-ai-discovery/), [Spanish (Argentina)](https://translate.wordpress.org/locale/es-ar/default/wp-plugins/serfe-ai-discovery/), and [Portuguese (Brazil)](https://translate.wordpress.org/locale/pt-br/default/wp-plugins/serfe-ai-discovery/).

## Contributing and Support

- **Development:** see [CONTRIBUTING.md](CONTRIBUTING.md) for setup, coding standards, and test commands.
- **Community support:** read [SUPPORT.md](SUPPORT.md) or [open an issue](https://github.com/Serfe/serfe-ai-discovery/issues).
- **Security:** report vulnerabilities privately using [SECURITY.md](SECURITY.md).
- **Releases:** find the installable version on [WordPress.org](https://wordpress.org/plugins/serfe-ai-discovery/) and release notes in [CHANGELOG.md](CHANGELOG.md).

## About Serfe

[Serfe](https://www.serfe.com/?utm_source=serfe-ai-discovery&utm_medium=documentation&utm_campaign=ai-discovery&utm_content=readme-about) builds web applications and integrations and helps organizations prepare for the emerging Agentic Web. For professional help with AI readiness and a broader GEO strategy, explore [Serfe's services](https://www.serfe.com/?utm_source=serfe-ai-discovery&utm_medium=documentation&utm_campaign=geo-assessment&utm_content=readme-services).

## License

Licensed under the [GNU General Public License v2.0 or later](LICENSE). The Serfe name and logos remain subject to their trademark rights.
