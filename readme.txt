=== Serfe AI Discovery ===
Contributors: serfe, leomantaras
Tags: ai discovery, geo, ai agents, markdown, agentic-commerce
Requires at least: 6.2
Tested up to: 7.2
Stable tag: 1.2.1
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Make WordPress AI-ready: configure, publish, and validate AI discovery signals with llms.txt, Markdown, and practical checks.

== Description ==

**Make WordPress AI-ready.**

Serfe AI Discovery is a free, open-source toolkit that helps businesses prepare their WordPress websites for AI-powered search and agents. Bring your public content, crawler preferences, and discovery signals together, and check your setup from one WordPress dashboard.

Your website already explains your services, expertise, and products to people. Help compatible automated systems find that same information through a site guide, cleaner content formats, and links to available resources, without redesigning your website or replacing your SEO plugin.

**Configure. Publish. Validate. Improve.** No AI API keys, subscriptions, or required external processing services.

= What this adds to your business =

* **A clearer path to your content.** Point compatible systems toward the pages and resources that explain your business.
* **One place to manage AI discovery.** Bring configuration, publication, and checks into your existing WordPress workflow.
* **A practical starting point for your team.** Give marketing and technical teams a shared view of what is enabled, what is publicly available, and what needs attention.
* **Control without a provider subscription.** Choose the features you need and keep your content on your own site, with no required AI processing service or telemetry to Serfe.

= Who it is for =

* **Businesses and professional services:** make service pages, expertise, and useful customer information easier for compatible systems to access.
* **WooCommerce stores:** offer cleaner representations of public products and catalog pages while keeping the normal shopping experience unchanged.
* **Publishers and content teams:** give eligible articles and resource libraries an alternative format and a public keyword search endpoint.
* **Agencies and developers:** use a repeatable toolkit to configure discovery across client sites and investigate issues before building custom integrations.

= A practical foundation for AEO, GEO, and the Agentic Web =

Answer Engine Optimization (AEO) and Generative Engine Optimization (GEO) build on useful content, technical accessibility, and a clear digital presence. Serfe AI Discovery supports that work by making your public content easier for compatible systems to discover and access.

It also helps you prepare for the Agentic Web: an evolving ecosystem in which software agents find information and connect to services on behalf of people. Start with your content today and announce existing API or MCP services when your business is ready.

= What Serfe AI Discovery does =

* **llms.txt site guide:** create, customize, review, and publish a guide to your key pages, products, and public resources.
* **Markdown content:** publish clean alternatives for eligible pages, posts, products, and archives. Support explicit `.md` URLs and requests using `Accept: text/markdown`, while leaving your visitor-facing pages unchanged.
* **Search for agents:** offer public keyword search alongside Markdown, without a separate AI search service.
* **robots.txt management:** review crawler instructions, sitemap references, and supported Content Signals options alongside your existing SEO setup.
* **Discovery links:** connect content and resources through HTTP Link headers and HTML links, helping compatible clients find what your site makes available.
* **API Catalog:** optionally publish a directory pointing to your existing WordPress REST API.
* **MCP server discovery:** announce an existing server through the official WordPress MCP Adapter integration or a custom Streamable HTTP endpoint.
* **Discovery Checks:** review public files, content responses, and supported discovery resources, with guidance to help resolve configuration issues.

= Discovery Checks: move from configuration to confidence =

Publishing a file is only the beginning. **Discovery Checks** helps you review what your website actually makes available: discovery files, sitemap signals, Markdown responses, API discovery, and supported agent-facing resources.

Use the results to identify configuration gaps, follow setup guidance, and check again after changes. It is a practical diagnostic workflow for site owners and their technical teams, not just another file generator.

= Built for the WordPress tools you already use =

Keep the plugins your team already knows. Serfe AI Discovery complements your existing stack rather than replacing it:

* **WooCommerce:** Markdown support for eligible public products and supported catalog archives, with transactional and customer-account content excluded.
* **Yoast SEO and Rank Math:** supported integration points for existing robots.txt responses and sitemap discovery. Guidance for **All in One SEO (AIOSEO)** robots.txt management is also included.
* **WP Rocket, W3 Total Cache, and LiteSpeed Cache:** dedicated integration points help keep Markdown separate from HTML page caching. Available behavior depends on the cache engine and server configuration; Discovery Checks helps identify additional setup steps.
* **WordPress Multisite:** per-site configuration and virtual discovery files, without writing each site's files to a shared root.

These integrations cover specific features, not every combination of plugins and hosting. The FAQ explains how to check your site's actual responses.

= Start with the essentials, expand when you need to =

Prepare your site guide, review crawler preferences, enable Markdown for the content you choose, and run Discovery Checks. Add API Catalog or MCP discovery only when you have services to announce. You remain in control of publication and can exclude content types or paths from Markdown.

The plugin provides a technical foundation, not a promise of citations or recommendations from ChatGPT, Claude, Gemini, Perplexity, or other platforms. See the FAQ for practical setup instructions and expectations.

= About Serfe =

Serfe AI Discovery grew out of implementing discovery features separately for client websites. We brought those pieces together into a reusable, open-source toolkit so more WordPress teams could benefit from a common foundation.

Developed by [Serfe](https://www.serfe.com/en/?utm_source=serfe-ai-discovery&utm_medium=wordpress-org&utm_campaign=ai-discovery&utm_content=listing-about), a software development company building web applications and integrations. For help connecting AI readiness with your broader digital strategy, explore [Serfe's professional services](https://www.serfe.com/en/?utm_source=serfe-ai-discovery&utm_medium=wordpress-org&utm_campaign=geo-assessment&utm_content=listing-services).

Contributions, ideas, and feedback are welcome in the [GitHub repository](https://github.com/Serfe/serfe-ai-discovery).

== Installation ==

1. In WordPress, open **Plugins > Add New Plugin**, search for **Serfe AI Discovery**, and install and activate it. You can also upload the plugin ZIP downloaded from WordPress.org.
2. Open **AI Discovery > Overview** to review your starting point.
3. Prepare your site guide in **AI Files (llms.txt)**, review crawler preferences in **Robots.txt**, and enable **Markdown** for the public content you want to share.
4. Optionally enable **API Catalog** or discovery for an existing server in **MCP Server**.
5. Run **Discovery Checks**, follow the guidance, and verify the results after refreshing any page caches.

Start with the features that meet your needs. The questions below explain how to use each area and resolve common setup issues.

== Frequently Asked Questions ==

= How is this different from an llms.txt generator? =

`llms.txt` is one part of the toolkit. Serfe AI Discovery also manages crawler preferences, publishes Markdown alternatives, offers public keyword search, advertises available APIs and existing MCP servers, and checks your site's discovery responses. You can configure, publish, and validate these features from one WordPress dashboard.

= Is the plugin free? Do I need an AI API key? =

The plugin is free and open source. Its features do not require an AI API key, a paid subscription, or an external AI processing service. Optional professional services from Serfe are separate from the plugin.

= Where should I start in Overview? =

Open **AI Discovery > Overview** to see feature status and available discovery information. Decide which features you need, configure them in their tabs, then run **Discovery Checks** to review the public result. A disabled optional feature is not automatically a problem; you do not need an MCP server or API Catalog to start using Markdown and discovery files.

= How do I create and customize llms.txt? =

Open **AI Discovery > AI Files (llms.txt)**. Use the starter template to prepare a guide based on eligible public site content, then edit it to highlight your most useful resources. Review the text and links before selecting **Publish file**; inserting a template alone does not publish it.

Think of this file as a concise introduction to your site, not a copy of every page. After publication, open your public `/llms.txt` URL and run Discovery Checks. Support for this emerging convention varies between platforms.

= What if robots.txt or llms.txt already exists? =

Review the existing content in the corresponding tab before replacing it. The plugin provides a confirmation workflow for taking over an existing physical file or virtual response, such as one managed by an SEO plugin. Keep useful existing rules and links rather than replacing them without review.

Where a previous version was backed up by the plugin, use the restore option if you need to recover it. After changing publication, refresh page caches and check the public URL again.

= How do I manage crawler preferences in robots.txt? =

Open **AI Discovery > Robots.txt**, inspect the current instructions, and review your sitemap references and crawler preferences before publishing. Content Signals options provide additional ways to communicate preferences to compatible services; the interface includes guidance for supported SEO setups.

These instructions express preferences, not permissions or access controls. Use authentication and appropriate access restrictions to protect sensitive information; `robots.txt` cannot universally prevent AI training.

= Does this replace Yoast SEO or Rank Math? =

No. Keep your SEO plugin for its existing responsibilities. Serfe AI Discovery adds AI-facing content formats and discovery tools, with supported integration points for Yoast SEO and Rank Math. If another plugin already controls `robots.txt`, review the current response and takeover guidance before changing who manages it.

= How do I enable Markdown without changing my website? =

Open **AI Discovery > Markdown** and enable publication. Your normal pages remain HTML for visitors; Markdown is an alternative representation for compatible tools. Eligible published posts, pages, publicly queryable custom post types, and supported archives can be represented, including supported WooCommerce content.

For a post at `https://example.com/sample-post/`, try `https://example.com/sample-post.md`. Clients can also request the original URL with the HTTP header `Accept: text/markdown`. See the caching question below if these two methods behave differently.

= Can I exclude specific pages or protect restricted content? =

In **Markdown > Advanced Settings**, configure exclusions for supported content types or exact URL paths. Check a public URL without an administrator session to confirm the visitor-facing result.

Private, unpublished, password-protected, excluded, and supported sensitive WooCommerce content is not published. Third-party membership and access-control rules are not automatically supported; review and configure exclusions before enabling Markdown on those sites. Administrators can preview eligible public content through explicit Markdown URLs while publication is disabled; that does not enable public access.

= Why does Markdown look different from my page? =

Markdown focuses on saved public content rather than reproducing your layout. It does not execute shortcodes or dynamic blocks to recreate interactive components. Review a few representative pages after enabling it, especially if your site relies on page builders or dynamically generated content.

= How do agents search my public content? =

Enabling Markdown also enables the public keyword search endpoint at `/.well-known/search?q=your-query`. Discovery metadata in HTML and Markdown points compatible agents toward it.

Search uses native WordPress keyword matching and returns a bounded set of eligible public results with links and short extracts. It is not semantic search, a chatbot, or an external AI service, and it does not replace your visitor-facing search interface.

= What does API Catalog do, and how do I enable it? =

Open **AI Discovery > API Catalog** and enable publication if you want compatible clients to find your WordPress REST API through `/.well-known/api-catalog`. Think of it as a directory entry for an existing service.

It does not create API operations, change permissions, or make protected data public. Run Discovery Checks after enabling it to review the catalog and REST API responses.

= Do I need an MCP server, and does the plugin create one? =

MCP (Model Context Protocol) lets compatible clients connect to tools and resources provided by a server. You only need MCP discovery if you already operate such a server and want to announce it. The other plugin features work without one.

Serfe AI Discovery does not create an MCP server, tools, permissions, or authentication. It publishes discovery information for an existing server that you explicitly select.

= How do I announce a server from the WordPress MCP Adapter? =

First install and configure the official WordPress MCP Adapter using its [site-owner connection guide](https://github.com/WordPress/mcp-adapter/blob/trunk/docs/getting-started/site-owners.md). Once the Adapter has a registered, published HTTP server, open **AI Discovery > MCP Server**, select it, and enable discovery. The integration supplies the URL, name, and version.

Run Discovery Checks to review the public Server Card at `/.well-known/mcp/server-card.json`. If no server is listed, check that the official Adapter is active and has a registered HTTP server. Configure authentication and available abilities through your server setup, not AI Discovery.

= How do I announce a custom MCP server? =

In **AI Discovery > MCP Server**, choose the custom endpoint option and enter its Streamable HTTP connection URL, server name, and exact server software version, not the MCP protocol version. Save, enable discovery, and run Discovery Checks.

Use a public HTTPS URL without embedded credentials, query parameters, or fragments; same-site HTTP is allowed for local development. Do not enter tokens or secrets. Saving this configuration does not contact the endpoint. A valid public Server Card confirms discovery publication, not protocol compatibility or authenticated access; verify those separately with a compatible MCP client.

= How do I use Discovery Checks to improve my setup? =

Open **AI Discovery > Discovery Checks** after configuring a feature, run the checks, and review the findings and suggested actions. Use them to investigate unavailable files, missing discovery links, Markdown responses, and API or MCP discovery. After applying a change, refresh relevant caches and run the checks again.

Some checks relate to optional services your site may not offer. The plugin can inspect supported discovery resources for existing MCP, OAuth, Agent Skills, and Agentic Commerce implementations; it does not implement those services or execute MCP tools.

= Why might an external scanner show a different result? =

Scanners can test different URLs, headers, or discovery conventions. A CDN, firewall, page cache, or authentication requirement can also change what each request receives. Compare the exact URL and response, refresh relevant caches, and rerun the checks before treating a difference as a plugin fault.

For a public site, the optional [Is It Agent-Ready](https://isitagentready.com/) button opens an independent external check in your browser. It is not required to use the plugin. Discovery checks do not measure whether an AI platform will recommend your business.

= Does the plugin work with caching plugins? =

Supported integrations include WP Rocket and W3 Total Cache, but behavior depends on the cache engine and hosting configuration. After changing publication settings, purge your HTML page cache and any relevant CDN cache, then run Discovery Checks. Generated Markdown has its own cache; clearing an HTML cache is not the same as regenerating Markdown.

If direct `.md` URLs work but requests using `Accept: text/markdown` return HTML, a cache may be answering before WordPress loads the plugin. With W3 Total Cache, follow the `wp-config.php` guidance shown in Discovery Checks. Disk: Enhanced also requires refreshed web-server rules; nginx configuration changes require a reload by the server administrator.

Discovery headers and shared-cache behavior also depend on server support. For Apache requirements, nginx limitations, and full setup instructions, consult the [technical reference](https://github.com/Serfe/serfe-ai-discovery/blob/trunk/docs/technical-reference.md). Do not assume every cache configuration is covered by an integration.

= Can I use it with WooCommerce or WordPress Multisite? =

Yes. WooCommerce support includes eligible public products and supported catalog archives, while carts, checkout, customer accounts, and private orders are excluded. Enable Markdown and review representative product and archive URLs before rolling it out across your catalog.

On Multisite, configure features for each site. Discovery files use per-site virtual responses rather than writing to the shared filesystem. Check public URLs for each site, particularly when using different domains or subdirectory paths.

= Does the plugin send my content to an AI provider or to Serfe? =

No content is sent to an AI provider for processing, and the plugin sends no telemetry to Serfe. Discovery Checks requests public resources on your site; administrator-registered service health URLs may also be requested when an administrator starts a check.

Optional external links open only when selected and are subject to the destination's policies. Serfe links include fixed campaign labels identifying the link's placement, not user or site identifiers. Resources behind authentication cannot be fully validated as public discovery resources.

= Will this improve my visibility in ChatGPT, Claude, Gemini, or Perplexity? =

The plugin helps improve the technical foundation: accessible public content, clearer discovery signals, and checks you can act on. It complements your content, SEO, AEO, and GEO strategy; it does not guarantee crawling, citations, rankings, recommendations, or inclusion in AI-generated answers. Each platform decides which conventions it supports and how it uses information.

= Where can I get help or contribute? =

Use the [WordPress.org support forum](https://wordpress.org/support/plugin/serfe-ai-discovery/) for usage questions and the [GitHub repository](https://github.com/Serfe/serfe-ai-discovery) for documentation, reproducible bugs, ideas, and contributions. Include your plugin, WordPress, and PHP versions and the affected feature, without sharing credentials or private content.

Report vulnerabilities privately following the repository's [security policy](https://github.com/Serfe/serfe-ai-discovery/blob/trunk/SECURITY.md).

== Screenshots ==

1. Overview brings your discovery status and recommended checks together.
2. Markdown lets you choose eligible public content and review its alternative URLs.
3. Robots.txt helps you review crawler preferences and publish changes deliberately.
4. AI Files (llms.txt) helps you draft, review, and publish a guide to your public content.

== Translations ==

Bundled administration translations are available for Spanish (Spain), Spanish (Argentina), and Portuguese (Brazil). Approved WordPress.org language packs take priority when available.

Contribute through the official translation projects: [Spanish](https://translate.wordpress.org/locale/es/default/wp-plugins/serfe-ai-discovery/), [Spanish (Argentina)](https://translate.wordpress.org/locale/es-ar/default/wp-plugins/serfe-ai-discovery/), and [Portuguese (Brazil)](https://translate.wordpress.org/locale/pt-br/default/wp-plugins/serfe-ai-discovery/).

== Changelog ==

= 1.2.1 =

* Standardized Serfe website referral links.
* Improved documentation for getting started and connecting an existing MCP server.

See the [full changelog](https://github.com/Serfe/serfe-ai-discovery/blob/trunk/CHANGELOG.md) for earlier releases.

== Upgrade Notice ==

= 1.2.1 =

No configuration changes are required for this update.
