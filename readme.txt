=== Serfe AI Discovery ===
Tags: ai, llms-txt, robots-txt, markdown, ai-agents
Requires at least: 6.2
Tested up to: 7.2
Stable tag: 1.2.1
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Prepare your WordPress site for AI discovery with llms.txt, Markdown, crawler controls, and actionable readiness checks.

== Description ==

**Make your website easier for AI search engines and agents to discover and understand.**

Your content already tells visitors what makes your business valuable. Serfe AI Discovery helps you present that same public information in formats that compatible AI tools can find and use, without replacing your website design or your SEO strategy.

Bring your AI discovery essentials together in one WordPress dashboard: publish a curated guide to your site, offer cleaner versions of your content, communicate crawler preferences, and check that your public discovery resources work.

= A practical step toward AEO and GEO =

Serfe AI Discovery provides a technical foundation for Answer Engine Optimization (AEO) and Generative Engine Optimization (GEO). It complements useful content, established SEO practices, and your broader digital strategy.

It does not guarantee that ChatGPT, Claude, Gemini, Perplexity, or another platform will crawl, cite, recommend, or rank your website. Each platform decides what it supports and how it uses public information. `llms.txt` is an emerging convention, and support varies.

= Turn your content into an AI-ready foundation =

* **Guide discovery to what matters.** Create and publish `llms.txt`, a reviewed guide to your key pages, products, and public resources.
* **Make content easier to work with.** Offer Markdown versions of eligible pages, posts, products, and archives while keeping your regular website unchanged for visitors.
* **Help agents find relevant answers.** Enable public keyword search alongside Markdown so compatible agents can locate eligible content on your site.
* **Manage crawler preferences with confidence.** Review and publish `robots.txt` instructions alongside your existing SEO setup.
* **Connect your public capabilities.** Advertise your WordPress REST API through an optional API Catalog and announce an existing MCP server when you have one.
* **Replace guesswork with checks.** Use Discovery Checks to review public resources, identify configuration issues, and confirm the results of your changes.

= Built to complement your WordPress stack =

Keep the tools you already rely on. Compatibility checks cover supported integration points with popular plugins including **WooCommerce, Yoast SEO, Rank Math, WP Rocket, and W3 Total Cache**.

* **WooCommerce:** make eligible public products and catalog archives available in Markdown, without publishing carts, checkout, customer accounts, or private orders.
* **Yoast SEO and Rank Math:** work alongside your SEO configuration, with guidance for existing robots.txt responses and sitemap discovery.
* **WP Rocket and W3 Total Cache:** coordinate supported cache exclusions, discovery signals, and cache refreshes. Some hosting and cache configurations require the setup steps described in Technical Notes.

Compatibility applies to the supported features, not every combination of plugin settings, extensions, hosting, or proxies. Discovery Checks helps you verify your own site's public responses.

= Your content. Your choices. =

Start with the features you need and enable more when you are ready. Markdown and the API Catalog require explicit opt-in, and you review discovery files before publishing them. Markdown publication is limited to eligible public content, with exclusions for content types and paths.

No required external service, no telemetry to Serfe, and no need to change how visitors browse your site.

== Installation ==

1. Install and activate Serfe AI Discovery through the WordPress Plugins screen.
2. Open the AI Discovery menu and review your site's current status.
3. Draft and review your `llms.txt` guide before publishing it.
4. Enable Markdown for the public content you want to make available.
5. Review crawler preferences and optionally enable the API Catalog or discovery for an existing MCP server.
6. Run Discovery Checks, follow any configuration guidance, and review the public result.

== Frequently Asked Questions ==

= Does this replace my SEO plugin? =

No. Serfe AI Discovery complements plugins such as Yoast SEO and Rank Math. Your SEO plugin continues handling its existing responsibilities; AI Discovery adds tools for AI-facing content access and discovery.

= Will this change my website's appearance? =

No. Your HTML pages remain the main experience for visitors. Markdown provides an alternative representation for compatible tools.

= Can I choose what to publish? =

Yes. Markdown starts disabled, and you can exclude supported content types or paths. You also control discovery-file publication and optional API Catalog and MCP discovery features.

= Does the plugin create an MCP server? =

No. It helps compatible agents discover a server you already operate, using the official WordPress MCP Adapter integration or a custom Streamable HTTP endpoint. It does not create tools, grant permissions, or manage the server's authentication.

= How do I know whether my site is ready? =

Run Discovery Checks to review the public resources and responses on your site. For a public website, you can also open [Is It Agent-Ready](https://isitagentready.com/) for an independent external check.

= Where can I get help? =

Visit the [GitHub repository](https://github.com/Serfe/serfe-ai-discovery) for documentation, issue reporting, and contributions. For professional help with AI readiness and a broader GEO strategy, explore [Serfe's services](https://www.serfe.com/?utm_source=serfe-ai-discovery&utm_medium=wordpress-org&utm_campaign=geo-assessment&utm_content=listing-services).

== Screenshots ==

1. Overview brings your discovery status and recommended checks together.
2. Markdown lets you choose eligible public content and review its alternative URLs.
3. Robots.txt helps you review crawler preferences and publish changes deliberately.
4. AI Files (llms.txt) helps you draft, review, and publish a guide to your public content.

== Translations ==

Bundled administration translations are available for Spanish (Spain), Spanish (Argentina), and Portuguese (Brazil). Approved WordPress.org language packs take priority when available.

Contribute through the official translation projects: [Spanish](https://translate.wordpress.org/locale/es/default/wp-plugins/serfe-ai-discovery/), [Spanish (Argentina)](https://translate.wordpress.org/locale/es-ar/default/wp-plugins/serfe-ai-discovery/), and [Portuguese (Brazil)](https://translate.wordpress.org/locale/pt-br/default/wp-plugins/serfe-ai-discovery/).

== Technical Notes ==

= Publication and access boundaries =

Requires WordPress 6.2+ and PHP 7.4+; tested up to WordPress 7.2. Markdown is an alternative representation of eligible public content, not a way to bypass access controls. Private, unpublished, password-protected, excluded, and supported sensitive WooCommerce content is not published. Administrators can preview an explicit Markdown URL without making private content public. Review exclusions when using third-party membership or access-control plugins; their restrictions are not automatically supported.

Crawler preferences in `robots.txt` are not access controls and cannot universally prevent AI training. Protect sensitive information with authentication and permissions. The plugin does not implement OAuth, an Agent Skills index, or Agentic Commerce.

= Caching and hosting =

Markdown is available through explicit `.md` URLs and HTTP content negotiation. Generated Markdown is cached independently of HTML page caches, with eligibility checked before serving it. Purge HTML caches after changing discovery publication settings.

For W3 Total Cache, negotiated requests require the `wp-config.php` snippet shown in Discovery Checks because its PHP cache can respond before plugins load. With Disk: Enhanced, regenerate W3TC's web-server rules too; nginx requires a reload after its configuration changes. On Apache, preserving cached Link headers requires `Link` in W3TC's page-header list and the necessary `.htaccess` overrides. W3TC-generated nginx cache locations do not preserve these Link headers or add `Vary: Accept`; the cache-filling response can also retain W3TC's own Vary value. Review shared-cache behavior for your hosting setup. Explicit `.md` URLs do not need the negotiation snippet.

On WordPress Multisite, discovery-file publication uses virtual responses per site rather than writing to the shared filesystem. Settings remain configurable per site. See the [project documentation](https://github.com/Serfe/serfe-ai-discovery) for integration details and limitations.

= External services and privacy =

No third-party service is required, and the plugin sends no telemetry or site content to Serfe. Discovery Checks request public resources on your own site. Administrator-registered service health URLs may also be requested when an administrator starts a check; saving a custom MCP endpoint does not contact it or store authentication secrets.

The optional Is It Agent-Ready button opens an external website in a new tab only when selected. That visit is handled by your browser and is subject to the external service's terms and privacy policy. Checks require publicly reachable resources; authentication-protected sites cannot be fully validated.
