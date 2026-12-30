=== Trakaksin - Release Tracker ===
Contributors: infinitytechcare
Tags: plugins, portfolio, updates, statistics
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Plugin and theme tracker for developers: your WordPress.org releases, ratings and support statistics in one table.

== Description ==

Trakaksin, a plugin and theme tracker for developers, displays the current WordPress.org portfolio of one author per table.

* Trakaksin > Overview: combined plugins and themes, six summary cards, a Needs attention panel, Last fetched time and protected Refresh data.
* Trakaksin > Settings: author, default type, release-gap thresholds, API access, columns, sorting and cache duration.
* Public shortcode and native dynamic Developer Portfolio block.
* Directory added date, last-updated metadata, versions, ratings, reviews, downloads, approximate active installs, compatibility and support counts.
* Locally bundled DataTables with search, sorting, pagination, row numbers and responsive details. All rows remain available without JavaScript.
* Release-gap badges, WordPress compatibility warnings, rating stars and links to plugin support forums. Scoped styles with card surfaces that fit light and dark themes.
* Transient caching, five-minute failure backoff, and clearly marked stale data for up to 14 days.
* Administrator-only cache maintenance.
* Mathematical review-target estimator using API rating counts.
* Local, readable JavaScript and CSS. No CDN assets or analytics.

Data accuracy: "Last updated" is WordPress.org metadata, not a verified version release date. "Release gap (days)" is elapsed time, not the interval between releases. "Added to directory" is not necessarily the original release date. Active installs are rounded directory estimates. Support counts cover the API's reporting window, not all-time support. Unknown values are displayed as unknown. Themes are supported through query_themes. Added-to-directory, tested-up-to and support counts are not exposed by that API and display as —. Summary totals use available values; missing metrics are not zero. Average rating is the unweighted mean of rated items, not the average of all individual reviews. The longest-since-update card uses known update dates. Summaries describe the entire portfolio and do not change with table search or paging.

== Installation ==

1. Upload the trakaksin-release-tracker directory to wp-content/plugins and activate it.
2. Open Trakaksin > Settings, enter a WordPress.org author username, and save. WordPress.org requests are enabled by default; review the service disclosure and turn them off if desired.
3. Save your display defaults.
4. Insert the Developer Portfolio block, or add [trakaksin] to a page.

== Usage ==

[trakaksin author="wordpressdotorg" type="all" columns="name,version,last_updated,rating" sort="last_updated" order="desc" search="1" links="0" page_size="25" date_format="Y-m-d"]

Defaults come from Trakaksin > Settings. type accepts plugins (default), themes or all; the block has the same control. Overview always combines both directories. Green release gaps are below 90 days, amber below 180, red at 180 or more by default. Settings enforce a red threshold above the green threshold. Compatibility compares WordPress major release series (for example 7.1 versus 7.2), ignoring patch versions. Each table shows one author. Multiple independently configured tables are supported.

SL is always displayed. Configurable columns: name, version, added, last_updated, age, rating, num_ratings, downloaded, active_installs, requires, tested, requires_php, support. Column order follows the standard order listed here. Sorting accepts any column; support sorts by unresolved count.

Enable links explicitly to link names to the appropriate plugin or theme directory and support counts to the plugin support forum. With links off, the table contains no external links. No credit or promotional links are added to public output.

[trakaksin_reviews author="wordpressdotorg" slug="classic-editor" target="4.8"]

The estimator uses exact, unrounded rating counts and a closed-form calculation. Targets must be at least 1 and strictly less than 5. Five cannot be reached exactly with a finite number of new five-star reviews if lower ratings already exist. No reviews are solicited, generated or posted.

[trakaksin] also accepts user as an alias of author and for as an alias of type. [trakaksin_reviews] also accepts url="https://wordpress.org/support/plugin/slug/reviews/" and reads it through the API, not by scraping the page.

== External services ==

This plugin contacts https://api.wordpress.org/plugins/info/1.2/ (query_plugins) and https://api.wordpress.org/themes/info/1.2/ (query_themes) when the requested portfolio type needs uncached data. Overview and Refresh data retrieve both types. Requests are enabled by default because directory retrieval is the core function; administrators can disable them in Trakaksin settings. It sends the requested author, pagination and field parameters, and a generic plugin/version User-Agent. The service necessarily sees the server IP address. No visitor identity, usage data or site URL is intentionally sent. Responses are cached for the configured duration (1–168 hours). A failed request is retried after five minutes. A separate stale cache lasts 14 days. Public visitors cannot clear caches.

The compatibility badge also contacts https://api.wordpress.org/core/version-check/1.7/ to discover the latest stable WordPress version. This request sends no author or site parameters, uses the same generic User-Agent, and exposes the server IP to WordPress.org. It runs when a nonempty table is rendered, caches success for 24 hours and falls back to the installed WordPress version for five minutes on failure. The API-access setting disables this request too. Refresh data clears this cache. No remote assets are loaded.

Service: WordPress.org Plugin Information, Themes Information and Core Version Check APIs.
Terms: https://wordpress.org/about/terms-of-service/
Privacy: https://wordpress.org/about/privacy/

Requests use WordPress's safe HTTP API with TLS verification, bounded response sizes and no redirects. Disabling API access stops future requests. Existing transients expire automatically.

== Frequently Asked Questions ==

= Is the date a verified release date? =
No. The source is WordPress.org's last_updated field. The plugin labels it accurately as Last updated. Historical version release dates cannot be reconstructed from this field.

= Can I display multiple authors? =
Each table shows one author. Add one block or shortcode per author, each with its own author attribute.

= Why do I see cached data or unknown values? =
The API may be unavailable or omit a metric. Previously fetched data is explicitly marked stale on failures, and unknown fields are never silently converted to zero.

= What are the request limits? =
The plugin fetches up to ten pages of 100 items per directory for one author (20 requests maximum for all). Portfolios beyond 1,000 items in either directory return an error rather than an incomplete table. Each page has a ten-second timeout. Initial uncached rendering can therefore be slower; subsequent requests use transients. A combined view fails visibly if either directory has no usable response or stale cache; it never silently omits one directory. Last fetched is the older of the two successful fetch times.

= Does uninstall delete my settings? =
Only if you enabled Delete settings on uninstall. The configured author's caches are cleared; caches for shortcode overrides expire within 14 days. On multisite, cleanup visits every site and respects each site’s deletion preference.

= How do extensions integrate? =
See hooks documented in source: trakaksin_loaded, trakaksin_portfolio_fetched, trakaksin_display_items, trakaksin_cache_cleared, trakaksin_admin_after_portfolio and trakaksin_table_actions. Repository and Renderer classes provide normalized data and escaped presentation.

== Screenshots ==

1. Developer Portfolio block: summary cards and every item in one table.
2. Trakaksin > Overview with the Needs attention panel.
3. Instant search, sorting and pagination.
4. Themes table and the review target calculator.
5. On phones, extra columns fold into row details.
6. Developer Portfolio block settings in the editor.
7. Trakaksin > Settings.

== Third-party libraries ==

* DataTables core (datatables.net) 3.1.8 and default styling (datatables.net-dt) 3.1.8.
* Responsive (datatables.net-responsive) 4.1.1 and default styling (datatables.net-responsive-dt) 4.1.1.
* All four packages are MIT licensed, downloaded from the official npm registry packages. The readable and minified files the plugin uses or builds from, package origin/integrity metadata and each package's License.txt are under assets/vendor/datatables/.
* Only scoped.min.css is loaded, alongside portfolio.css. scoped.css and scoped.min.css are built from the two upstream DataTables stylesheets by bin/scope-vendor.cjs (PostCSS with postcss-prefix-selector and cssnano), which prefixes every selector with .trakaksin-portfolio. The readable scoped.css and the original upstream CSS are included.
* DataTables 3 has no jQuery dependency. No CDN is used.

== Changelog ==

= 0.1.2 =
* Fixed the empty Settings screen. Styles load only where used.

= 0.1.1 =
* Renamed the plugin to Trakaksin - Release Tracker.
* Updated DataTables to 3.1.8 and Responsive to 4.1.1.

= 0.1.0 =
* Initial version.
* Plugin and theme portfolio table for one WordPress.org author, with summary cards, release-gap and compatibility badges, and a Needs attention panel.
* Developer Portfolio block and [trakaksin] shortcode.
* Locally bundled DataTables with search, sorting, pagination and responsive details.
* Cached WordPress.org API access with an administrator opt-out and clearly marked stale data.

== Upgrade Notice ==

= 0.1.2 =
Fixes the Settings screen.
