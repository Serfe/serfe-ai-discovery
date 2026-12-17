# Changelog

Notable user-facing changes in public releases of Serfe AI Discovery.

## [Unreleased]

## [1.2.1] - 2026-12-17

### Changed
- Add consistent campaign parameters to Serfe website links to distinguish plugin, WordPress.org listing, and documentation referrals without sending site or user identifiers.
- Refocus the README on plugin benefits, its origins, basic configuration, and practical MCP discovery setup; group advanced hosting and cache guidance in a separate technical reference.

## [1.2.0] - 2026-12-17

### Added
- Custom MCP Streamable HTTP endpoints alongside official Adapter detection, without storing authentication secrets or probing external endpoints.
- HTML discovery links for the enabled homepage API Catalog, REST service description and MCP Server Card, and verified llms.txt and sitemap resources, so these signals remain available when a proxy strips HTTP Link headers.
- Public keyword search for agents, enabled with Markdown, with HTML and Markdown discovery metadata and dedicated checks.
- Opt-in MCP Server discovery for published HTTP servers from the official WordPress MCP Adapter, with a dedicated settings tab and public v1 Server Card.

### Changed
- Separate MCP discovery status, configuration and validation; show activation and deactivation actions according to the current state.
- Validate stable WordPress 7.2 integration with PHP 8.1 and 8.6 instead of the release candidate.
- Store generated Markdown in guarded files under `wp-content/cache/serfe-ai-discovery`, independently of transient cleanup and HTML page-cache purges. Editing content invalidates its document and collections without flushing unrelated pages.
- Persist verified discovery links separately from diagnostic transients and revalidate them in scheduled maintenance. Administrator-run checks retry missing homepage headers once after synchronizing supported cache integrations.
- Move WP Rocket configuration inspection out of public plugin boot into administrative and discovery refresh events.

### Fixed
- Remove obsolete Multisite homepage discovery header rules when the page cache is regenerated without those Links, preserving W3 Total Cache's shared gzip rules.
- Keep MCP Server Card descriptions within the current v1 schema length limit.
- Keep Link headers on HTML served from the W3 Total Cache Disk: Enhanced page cache on Apache, including the API Catalog and Markdown alternate links.
- Let `Accept: text/markdown` requests bypass W3 Total Cache static page cache rules on Apache and nginx, add `Vary: Accept` to HTML served from its Disk: Enhanced cache on Apache, and show the `wp-config.php` code needed for its PHP page cache in Discovery Checks.
- Keep public-only eligibility checks before every Markdown cache read and search result; protected content is not exposed by an authenticated search request.

## [1.1.3] - 2026-12-07

### Changed
- Confirmed compatibility with WordPress 7.2 RC5 on PHP 8.1 and 8.6.

### Fixed
- Prevented a fatal error during early taxonomy changes, such as WPML upgrades, when WP Rocket has not finished loading.
- Removed synchronous llms.txt and sitemap requests from public Link-header cache misses. Run Discovery Checks to refresh verified links for 24 hours.

## [1.1.2] - 2026-11-04

### Fixed
- Added Docker loopback support for local discovery-file publication and checks when canonical localhost URLs use explicit ports.

### Changed
- Refined plugin administration with accessible navigation, clearer advanced Markdown controls, and responsive data tables.
- Clarified that "Is It Agent-Ready" is an optional external validation tool.

## [1.1.1] - 2026-11-02

### Added
- Added complete bundled administration translations for Spanish (Spain), Spanish (Argentina), and Portuguese (Brazil), with approved WordPress.org language packs taking priority when available.

### Changed
- Refined the WordPress.org listing and documentation to explain AI Discovery as a technical foundation for AEO and GEO within broader SEO, without guaranteeing AI visibility or citations.
- Updated the Help & Support Serfe services banner with a dark blue gradient.

## [1.1.0] - 2026-10-21

### Added
- Added Markdown support for editor-saved Gutenberg image, gallery, and video blocks, plus compatible third-party blocks that contain saved public HTML or text.

## [1.0.13] - 2026-10-20

### Added
- Expanded WooCommerce Markdown output with public product pricing and variation details.
- Added optional Content Signals integration with WordPress virtual `robots.txt`, plus configuration guidance for supported SEO plugins.
- Added `llms.txt` starter templates based on eligible public site content, with scheduled regeneration support.
- Added page-cache detection, cache diagnostics, and an administrator-initiated cache purge action in Discovery Checks.

### Changed
- Improved compatibility with popular page-cache plugins for Markdown negotiation and HTTP `Link` headers.
- Improved Content Signals controls for communicating crawler and AI-training preferences to compatible services.
- Improved canonical root discovery-file handling and administrator guidance for multilingual WordPress configurations.
- Refined local Agent Skills index validation and documentation of same-origin diagnostic requests.
- Simplified manual and advanced file-management workflows for `robots.txt` and `llms.txt`.

## [1.0.12] - 2026-10-15

### Added
- Added direct Settings and Community Support links from the WordPress Plugins screen.
- Added manual Content Signals options for `robots.txt`, including workflows involving supported SEO plugins (Yoast, RankMath, AIOSEO) and common AI bots.

### Changed
- Improved WordPress Multisite support with per-site virtual `robots.txt` and `llms.txt` responses, without writing to the shared filesystem.
- Refined the controls for managing physical discovery files.

### Fixed
- Improved request validation for Markdown content negotiation.
- Improved `.md` URL handling on WordPress Multisite subdirectory installations.

## [1.0.11] - 2026-10-14

### Added
- First public release of Serfe AI Discovery.
- Opt-in Markdown for eligible public pages, posts, archives, WooCommerce products, and supported custom post types, available through `.md` URLs and `Accept: text/markdown` negotiation.
- HTTP `Link` headers for Markdown alternatives and verified discovery resources.
- Discovery Checks covering `robots.txt`, `llms.txt`, XML sitemaps, Markdown, the optional API Catalog, and supported agent-facing discovery resources.
- Administration tools for `robots.txt` and `llms.txt`, including validation and safeguards for managing existing files.
- An optional RFC 9727 API Catalog for public WordPress REST API discovery.
- Publication controls and exclusions to keep private, restricted, and transactional content out of Markdown responses.
- Server-side Markdown caching and automatic invalidation on relevant public-content changes.
- Documentation, GitHub community support, and administrator guidance.
