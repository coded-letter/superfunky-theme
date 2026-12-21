=== Superfunky Headless ===
Contributors: coded-letter
Tags: headless, woocommerce, wpgraphql, full-site-editing
Requires at least: 6.7
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.2.78
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

This block theme is the WordPress control plane for the Superfunky storefront.
By default it renders a minimal, headless-only shell because customer-facing output is
served by the separate headless application. When headless mode is disabled in the
Control Center, the theme also ships a complete native WordPress rendering path (see
"Native frontend theme" below) with accessible header/footer/navigation templates and
core front/home/singular/archive/search/404 routes styled to match the storefront.

== Storefront CSS controls ==

Open Superfunky > Control Center > Visual & CSS. Critical (above-the-fold) CSS
applies immediately after Site Editor global styles and WordPress Additional CSS.
Keep header, promo, hero, fonts, and initial layout rules here. Deferred
(below-the-fold) CSS is optional: enter complete top-level rules for content that
is not needed on first paint, without adding a separator.

Existing unmarked CSS, including the legacy funkycommerce_custom_css option,
stays entirely critical. A legacy standalone /* storefront:deferred */ comment
opens the following CSS in the deferred editor. This migration is read-only until
the next settings save; saving another section preserves both layers. Clearing
the deferred editor removes that layer. Legacy markers remain supported.

The existing customCss output and legacy option combine both editors with the
same marker; no GraphQL schema change is required. WordPress Additional CSS keeps
its existing position and stays critical unless it explicitly uses the marker.
With the matching storefront, static builds keep deferred styles in a
non-render-blocking stylesheet. They activate on window load or after two seconds,
with a no-JavaScript stylesheet fallback. Rebuild the storefront after saving to
publish static pages. Older storefronts apply all CSS immediately.

Both Control Center CSS fields also apply without a storefront rebuild to the native
frontend and to authorized backend previews, including previews while headless mode
is enabled. Critical CSS is printed after WordPress global styles and Additional CSS.
Deferred CSS activates on window load or after two seconds, with a no-JavaScript
fallback. If a Content Security Policy is enabled, it must permit the inline styles
and deferred-style activation script.
In native rendering and previews, nested wide content uses the Control Center content
maximum width while full-width groups remain full width. The default page template
does not add a page-title heading; add headings in page content as needed. Customized
Site Editor templates remain under the site's control and are not overwritten.
Image block corner radii are controlled by WordPress global and block styles rather
than forced preview styles.

== Product ratings monitoring ==

WooCommerce > Product Ratings shows the public rating average, total, and one-to-five
star distribution for published products. It combines approved authored ratings and
standalone guest ratings, as on the storefront; pending reviews are excluded. The
review link opens WooCommerce's review moderation screen. Guest ratings are aggregate
votes rather than individual authored reviews and are not moderated there.

== Stripe BLIK payments ==

BLIK is provided by WooCommerce Stripe, not registered as a separate theme-owned
payment gateway. Enable BLIK in WooCommerce Stripe's payment-method settings, then
enable BLIK presentation under Superfunky > Control Center > Payments. The storefront
exposes the enabled native Stripe BLIK method for PLN checkouts only. After Stripe
confirms a succeeded intent, the theme applies WooCommerce Stripe's native
charge-response handler whenever the order is still unpaid, including when webhook
processing deferred the order update.
If Stripe confirms payment but the order still cannot be reconciled automatically,
checkout reports the payment as processing, not as a failed payment, and warns the
customer not to pay again while the order is reviewed.

Stripe's native WooCommerce webhook remains the event-driven source of truth. Ensure
the webhook configured in WooCommerce Stripe is healthy and includes the payment
events required by that plugin. The theme does not register a second webhook endpoint
or require a second signing secret; its checkout reconciliation also retrieves the
PaymentIntent through WooCommerce Stripe and applies the plugin's native handler.

== 1.2.78 ==

* Adds merchant return-policy and unconditional country shipping-rate settings for storefront structured data.
* Improves generated artifact structured data, search, product ratings monitoring, native layouts and previews.

== 1.2.77 ==

* Adds per-shipping-method delivery estimates and multilingual checkout strings.

== 1.2.76 ==

* Adds translations for confirmed storefront price changes.

== 1.2.75 ==

* Adds storefront-inspired header and footer chrome to authorized headless previews.
* Improves full-width native layouts, artifact rendering and storefront translations.

== 1.2.74 ==

* Exposes WooCommerce up-sell and cross-sell product IDs on Store API products.
* Adds checkout total and tax-included storefront strings.

== 1.2.73 ==

* Marks the WooCommerce email-verified flag when a customer confirms their email.
* Brands the email confirmation page with the store logo, name and accent colour.

== 1.2.72 ==

* Applies critical and deferred Control Center CSS to authorized previews in headless mode.
* Uses the configured content maximum for normal and wide preview content while retaining full-width blocks.

== 1.2.71 ==

* Keeps native classic-menu styles intact and reproducible in packaged builds.

== 1.2.70 ==

* Applies critical and deferred custom CSS in native mode and supports full-width content layouts.
* Renders assigned classic header, mobile and footer menus in native mode, retaining the existing navigation when no menu is assigned.
* Executes permitted Custom HTML scripts in authorized backend previews and removes the default native front-page banner.

== 1.2.69 ==

* Adds an optional per-file size limit for Media Library uploads.

== 1.2.68 ==

* Adds an optional Agentic Resource Discovery manifest at `/.well-known/ard.json`.

== 1.2.67 ==

* Adds an optional `ai-catalog.json` AI optimisation document, served at `/ai-catalog.json` and `/.well-known/ai-catalog.json` and published by the storefront build.
* Accepts absolute-URL sources and query-parameter matchers in Netlify `_redirects`, and keeps rejected `_redirects`/`_headers` text in the editor with the validation notice instead of clearing it.

== 1.2.66 ==

* Uses language-specific author biographies for storefronts, with existing translation and filter fallbacks.

== 1.2.65 ==

* Uses WooCommerce Stripe's configured webhook as the only asynchronous event source; no separate theme webhook secret or endpoint is required.
* Removes new Action Scheduler BLIK retries and prevents Stripe payment locks or charge metadata-sync errors from blocking verified WooCommerce completion.

== 1.2.64 ==

* Completes an order through WooCommerce core when Stripe's charge response handler throws or does not update it, after verifying the charge matches the succeeded PaymentIntent's amount and currency; manual-review and charge-already-used cases remain held.
* Caps server-side BLIK reconciliation at five one-minute retries.

== 1.2.63 ==

== 1.2.62 ==

* Accepts Stripe's current BLIK charge identifier format while still requiring a succeeded charge tied to the verified order PaymentIntent.

== 1.2.61 ==

* Retries verified successful BLIK order reconciliation server-side for up to ten minutes so temporary Stripe payment locks or delayed processing no longer depend on the shopper's browser remaining open.

== 1.2.60 ==

* Fixes the BLIK recovery path to inspect Stripe payment locks through WooCommerce Stripe's public API, allowing verified successful charges to complete instead of failing on a protected-method call.

== 1.2.59 ==

* Completes Stripe-confirmed BLIK orders that remain pending when WooCommerce Stripe defers webhook processing.

== 1.2.58 ==

* Restricts deployment webhook calls to the explicit top admin-bar rebuild action, apart from the optional Pro periodic schedule.
* Stops settings, post, taxonomy, profile, and navigation edits from triggering immediate deployment builds while retaining artifact invalidation.

== 1.2.57 ==

* Reconciles verified Stripe BLIK charges through WooCommerce Stripe's native gateway response handler when webhook processing cannot finish the order.
* Prevents completed BLIK payments from being presented as payment failures when order reconciliation needs follow-up.
* Documents the native Stripe BLIK setup requirements in Control Center and theme settings.

== 1.2.56 ==

* Uses Superfunky branding in the theme description and default storefront credit.
* Changes the default public order-number prefix to "order".
* Publishes deferred custom CSS as a separate non-render-blocking storefront asset, with a no-JavaScript fallback.

== 1.2.55 ==

* Adds the Control Center inputs for Netlify redirects and security headers, and emits them with static storefront builds.
* Styles authenticated backend previews with the theme's compiled Tailwind utilities.
* Improves preview integration, SEO metadata, and editor-facing storefront behavior.

== 1.2.54 ==

* Excludes media attachments at the Tailwind inventory query boundary, reducing build traffic before incremental comparison.
* Supports safely paced one-time frontend extractor policy upgrades without adding work to WordPress saves.

== 1.2.53 highlights ==

* Adds signed, read-only Tailwind source inventory and explicit ten-source batch endpoints for build-owned extraction.
* Reads only IDs, versions, and requested raw stored fields through bounded direct SQL; it never renders content, parses classes, writes state, or schedules work.
* Lets Netlify reuse the previously deployed per-source class index, fetch only changed content, and remove deleted or unpublished sources.
* Keeps all Tailwind extraction and validation in Node while preserving the backend-safe 1.2.52 save path.

== 1.2.52 highlights ==

* Removes all CMS Tailwind extraction from post saves, status transitions, deletions, REST requests, and automatic cron workers.
* Clears Tailwind backfill, aggregation, and retry events left by versions 1.2.50 and 1.2.51 during a one-time lightweight upgrade cleanup.
* Restores storefront builds to the proven reviewed local Tailwind utility contract, with no CMS manifest dependency.
* Preserves the corrected editor stylesheet path, critical/deferred CSS controls, and all non-Tailwind theme improvements.

== 1.2.51 highlights ==

* Makes page saves strictly per-post: extraction writes one bounded private metadata shard and immediately returns without aggregating, validating, or publishing the complete manifest.
* Moves the bounded class union and manifest publication into debounced WP-Cron batches, then schedules Netlify only after a complete revision is available.
* Ships an incomplete baseline manifest and serves the completed precomputed JSON from a non-autoloaded option, removing runtime directory and file-permission requirements.
* Loads the compiled editor stylesheet once through the editor-style API, preventing the duplicate iframe warning and `/wp-admin/assets/dist/theme.css` 404.

== 1.2.50 highlights ==

* Extracts class and className candidates incrementally when public content is saved, unpublished, or deleted.
* Publishes a bounded, versioned JSON manifest through an atomic same-directory rename, retaining the previous valid artifact when generation fails.
* Backfills existing content asynchronously in 25-row primary-key batches and delays the Netlify webhook until a complete manifest is ready.
* Exposes manifest URL, revision, counts, progress, and errors through the existing static-generation diagnostics.

== 1.2.49 highlights ==

* Removes synchronous CMS Tailwind inventory generation and its GraphQL field from the production build path.
* Restores the proven local reviewed-utility contract used before dynamic extraction, so CSS preparation performs no WordPress requests.
* Preserves native archive pagination, critical/deferred CSS, direct static navigation, single-locale discovery, hydration safeguards, and admin-bar submission counters.

== 1.2.48 highlights ==

* Paginates within each allowlisted post type using WordPress's `type_status_date` index, avoiding large ID ranges occupied by orders, revisions, and other irrelevant records.
* Keeps every backend request bounded to one content type and at most 100 stored records.
* Preserves revision-keyed page caching and rejects content changes during extraction.

== 1.2.47 highlights ==

* Replaces the monolithic cold Tailwind inventory query with bounded, primary-key cursor pages.
* Caps each backend page at 100 CMS records and 5 MiB of class-only output, eliminating the unbounded request that timed out on storage-bound servers.
* Caches each page by content revision so later builds reuse the manifest without serving stale CMS classes.

== 1.2.46 highlights ==

* Filters post, product, media, taxonomy, and author rows to class-bearing content in SQL before PHP scans them.
* Rotates the Tailwind inventory cache so the optimized cold path is measured after updating.
* Preserves the complete source coverage, class-only parsing, and admin-bar inbox counters from 1.2.45.

== 1.2.45 highlights ==

* Removes the broad post-metadata cache prime from Tailwind manifest generation; WooCommerce metadata is not needed to extract class attributes.
* Replaces recursive WordPress block parsing with bounded raw class/className matching.
* Uses a new cache generation so the first 1.2.45 request measures the optimized path rather than reusing an incomplete 1.2.44 attempt.
* Adds right-side admin-bar icons with unread counters for newsletter and form submissions, immediately before the account menu.

== 1.2.44 highlights ==

* Replaces build-time rendered CMS crawling with one cached, class-only Tailwind manifest.
* Extracts classes from stored public content, reusable blocks/templates, media, taxonomies, authors, menus, and Control Center HTML without running content filters or shortcodes.
* Invalidates the manifest when relevant CMS content changes and regenerates it lazily on the next build request.
* Keeps the direct static navigation payload and explicit single-locale build contract from 1.2.43.

== 1.2.43 highlights ==

* Exposes a bounded direct classic-menu payload for static builds, avoiding WPGraphQL's slow per-menu-item resolver chain.
* Explicit single-locale storefront builds use their configured locale contract instead of probing WPGraphQL/Polylang.
* Browser navigation keeps its existing WPGraphQL behavior; static builds fall back to it when the optimized field is unavailable.

== 1.2.42 highlights ==

* Exposes one bounded public build inventory for attachment captions/descriptions, taxonomy descriptions, author bios, and menu descriptions/classes.
* Avoids slow WPGraphQL connection resolution for these non-rendered class sources; storefronts retain the legacy connection fallback for older themes.
* Keeps rendered extraction for pages, posts, community posts, and products so block/shortcode output remains represented.

== 1.2.41 highlights ==

* Adds separate critical and deferred CSS editors under Visual & CSS, preserving existing CSS and the legacy separator.
* Reuses identical post/product headless-field and public rating resolver results within one read-only GraphQL operation.
* Resolver reuse is scoped by operation, site, viewer and locale, capped at 256 entries / 8 MiB, and bypassed for mutations. REST voting remains uncached.
* Standard WordPress and headless rendering remain separate. Page rendering is not memoized because block-support styles accumulate during rendering.
* Companion storefront changes reuse extracted bodies, catalog cards and public responses, and request post-detail metadata in batches of two while retaining all comments.
* Focused companion JavaScript regressions and Node-only CSS contracts pass; TypeScript has no additional diagnostics against the existing baseline. PHP execution, storefront builds and production timing validation remain deferred. The under-eight-minute target is unverified.

== 1.2.40 highlights ==

* Companion storefront update preserves promotional HTML classes and safe inline styles, and keeps Recipe JSON-LD as data rather than wrapped JavaScript.
* Product category, tag, and brand archives now use CollectionPage structured data.
* Storefront builds reject missing required hydration data instead of publishing loading-only pages; backend requests and optional SEO fetching are bounded.
* Custom CSS remains critical by default. With the matching storefront update, a standalone /* storefront:deferred */ comment between complete rules moves following CSS into a non-render-blocking layer.
* These fixes are in the frontend; update/rebuild the storefront alongside the theme. No backend behavior changes in this release.

== 1.2.39 highlights ==

* Shares native WordPress posts-per-page and effective WooCommerce products-per-page settings with headless archive grids and pagination.
* Makes grid shortcodes inherit those settings by default; explicit positive page_size values remain editorial overrides.
* Defaults Products per page override to 0 (inherit WooCommerce); existing saved positive overrides remain effective in both rendering modes.
* Schedules storefront rebuilding and settings invalidation when native pagination settings change.

== 1.2.38 highlights ==

* Restores configured, debounced storefront builds for CMS changes in shadow and artifact modes so new Tailwind utilities compile.
* Includes published shared blocks/templates, navigation changes, and public Control Center content in rebuild scheduling.
* Preserves webhook opt-in, headless-mode checks, and revision/autosave guards.

== 1.2.37 highlights ==

* Keeps WordPress uploads and WebP Express conversion requests on the backend when public headless redirects are enabled.

== 1.2.36 highlights ==

* Removes the stray admin-bar badge metadata output and adds Cloudflare Pages deployment controls.
* Places Superfunky Pro before submission inboxes and preserves environment-example line breaks.

== 1.2.35 highlights ==

* Adds a Studio product layout with top-section cross-sells and a full-width long description.
* Preserves product routing in static-first mode and restores blank inquiry-copy fallbacks.
* Restores the legacy top-level Netlify status badge controls and improves Control Center plugin ordering.

== 1.2.34 highlights ==

* Adds localized author biographies for multilingual headless storefronts.
* Makes build webhook and deployment badge controls available in the free theme.
* Adds the Superfunky Pro companion entry and hardens Control Center header contrast.

== 1.2.33 highlights ==

* Documents the portable static-first SSG rollout and rollback workflow in Build & Deploy.
* Explains explicit admin-bar publishing, artifact freshness, per-site keys, and required storefront variables.

== Static-first SSG setup ==

Static-first delivery keeps WordPress as the content and artifact control plane while the
frontend host serves complete generated route documents. It is portable across static hosts;
the examples below use environment-variable names from the Superfunky storefront.

1. Configure the public Frontend URL in Build & Deploy.
2. Create a unique Artifact site key for this public site. Never share a key between sites.
3. Generate a random signing secret of at least 32 characters. Save the exact same value in
   WordPress and the frontend deployment environment.
4. Start with Generate artifacts in shadow mode. Confirm the Artifacts panel shows a healthy
   active shell, a working Action Scheduler or WP-Cron runner, and no failed/exhausted jobs
   for the current shell.
5. Switch Dynamic content delivery to Serve generated artifacts.
6. Configure the frontend deployment:

   STOREFRONT_ARTIFACT_MODE=artifact
   STOREFRONT_ARTIFACT_DELIVERY=static-first
   STOREFRONT_ARTIFACT_ORIGIN=https://wordpress.example.com
   STOREFRONT_ARTIFACT_SITE_KEY=unique-site-key
   STOREFRONT_ARTIFACT_SIGNING_SECRET=same-secret-as-wordpress
   VITE_ARTIFACT_ROUTE_HYDRATION=true

7. Configure the host build webhook in WordPress. Netlify users may also enter the Netlify
   site ID as Build status badge ID.
8. Edit and preview content in WordPress. When ready to publish, click Rebuild storefront in
   the top admin bar. Wait for the deploy badge to succeed before testing the public site.

WordPress invalidation and artifact regeneration happen automatically, but they do not replace
static-first public HTML. Settings and content changes do not trigger immediate deployment
webhooks. Pro users using legacy build-webhook mode may enable Periodic rebuilds in Build &
Deploy; otherwise, the admin-bar action is the explicit publish boundary. Until a deployment
finishes, visitors continue receiving the previous known-good static deployment.

To roll back, restore the previous static-host deployment. To return to proxy delivery, set
STOREFRONT_ARTIFACT_DELIVERY=proxy and rebuild the storefront.

== 1.2.32 highlights ==

* Adds an administrator-toolbar action for manually publishing changed WordPress content to the static storefront.
* Displays the Netlify deployment status in the toolbar when a site ID is configured.

== 1.2.31 highlights ==

* Resolves canonical storefront blog posts before WordPress rewrite and old-slug redirect handling.

== 1.2.30 highlights ==

* Resolves canonical storefront blog routes to their published WordPress posts during artifact generation.
* Keeps ready artifact markup visible while richer product, post, author, and taxonomy data hydrates in the background.
* Avoids seeding product and post caches with the artifact renderer's intentionally generic server payload.

== 1.2.29 highlights ==

* Aligns product artifact hydration keys with the storefront's canonical trailing-slash routes.
* Prevents ready product artifacts from falling through to a duplicate blocking GraphQL request.

== 1.2.28 highlights ==

* Keeps trusted CMS scripts inert in server-rendered HTML until the storefront safely decodes and executes them.
* Preserves explicit JavaScript types while preventing HTML entities from corrupting operators during artifact delivery.

== 1.2.27 highlights ==

* Discards queued regeneration work for obsolete storefront shells during atomic shell activation.
* Keeps deployment warming focused on the only shell that can serve traffic.

== 1.2.26 highlights ==

* Returns the registered React shell when a valid public artifact is not ready instead of exposing a JSON error.
* Resolves safe base and region locale aliases during artifact delivery.
* Keeps authoritative artifact delivery portable across static hosting providers.

== 1.2.25 highlights ==

* Runs artifact regeneration through WooCommerce Action Scheduler with a native WP-Cron fallback.
* Prevents broad singular-route lookups from exhausting the artifact worker.
* Reports the active artifact background runner in the Control Center.

== 1.2.24 highlights ==

* Maps the configured WooCommerce terms page and its Polylang translations into storefront legal links.
* Keeps configured legal links and static navigation available before hydration.

== 1.2.23 highlights ==

* Exposes the WooCommerce-configured shop page and its Polylang translations to the storefront route registry.
* Adds the latest Polish inquiry and overlay-search labels to the versioned storefront string catalog.

== 1.2.22 highlights ==

* Restores product search on single-language WooCommerce sites and adds localized search and inquiry labels.
* Allows inquiry forms without uploads in the free theme while retaining server-enforced Pro licensing for file uploads.
* Adds optional direct product subcategories and category, tag, and author filtering for native slider and grid shortcodes.

== 1.2.21 highlights ==

* Supports capability-gated private pages and password-protected content without exposing protected pages through public caches, feeds, search, sitemaps, or prerendering.
* Preserves safe storefront return paths through login, registration, and provider authentication while rejecting external redirects.
* Adds opaque storefront media aliases while keeping existing upload links compatible.
* Adds full-screen header search, configurable mobile-menu dimensions, and a global code-block controls setting.

== 1.2.20 highlights ==

* Recovers header controls incorrectly disabled by section-specific Control Center saves and preserves schema defaults for newly introduced fields.
* Adds true single-row and floating-island headers, three-column footers, and configurable newsletter, assistant, and Spotify combinations.
* Improves multilingual blog and product-tag shortcodes, frontend favicon handoff, archive indexing, translations, and product/hero presentation.
* Uses cart-scoped payment, shipping, and tax availability at checkout, gates translated cart recovery on its companion plugin, and blocks unavailable products from cart actions.

== 1.2.19 highlights ==

* Preserves product image aspect ratios in galleries and lightboxes and serves linked media-library PDFs through the storefront domain.
* Keeps all public archive surfaces indexable and completes translated archive, inquiry, rating, review, comment, and related-product UI.
* Adds product wishlist and description-order controls, expanded footer/header layouts, an accessible back-to-top button, and persistent free-theme attribution.

== 1.2.18 highlights ==

* Allows safe HTML links in the free-theme footer copyright field.
* Sanitizes copyright markup in WordPress and again before storefront rendering.

== 1.2.17 highlights ==

* Publishes configured llms.txt documents reliably for static storefront deployments.
* Removes empty shop and community directories from generated sitemaps while preserving real CMS pages.

== 1.2.16 highlights ==

* Adds validated H1-H6 controls to video heroes and keeps static hero heading levels consistent in native and headless rendering.
* Fixes root fragment links from nested routes, honors the interaction-sound toggle, and exposes default-language UI strings without requiring Polylang.

== 1.2.15 highlights ==

* Disables automatic paragraph and line-break insertion across WordPress-rendered content.
* Applies the same formatting policy to posts, pages, excerpts, and WooCommerce short descriptions.

== 1.2.14 highlights ==

* Preserves complete Gutenberg Custom HTML blocks through headless content formatting.
* Keeps video hero posters and direct video sources covering the full hero on mobile.

== 1.2.13 highlights ==

* Preserves Custom HTML element structure while omitting blocks rendered by the headless application.
* Prevents generated paragraphs and line breaks from separating interactive HTML controls from their content.

== 1.2.12 highlights ==

* Repairs legacy paragraph and line-break markup injected into Custom HTML CSS blocks.
* Prevents content filters from leaving paragraph wrappers around preserved script and style blocks.

== 1.2.11 highlights ==

* Restores Control Center tab switching after settings were split into safe per-section forms.
* Preserves Custom HTML scripts and styles in generated headless content.

== 1.2.10 highlights ==

* Keeps theme settings site-local and submits each Control Center section independently on multisite hosts.
* Preserves trusted Custom HTML script and style blocks while generating headless storefront content.
* Validates Layout Studio imports atomically and rejects HTML responses before script execution.

== 1.2.9 highlights ==

* Removes the paid-product licence manager from the theme.
* Keeps public signed theme updates independent while licensed products use the optional Superfunky Licensing plugin.

== 1.2.8 highlights ==

* Supplies complete internal customer data to Stripe for virtual-only purchases.
* Keeps country-agnostic Store API validation separate from payment gateway data.

== 1.2.7 highlights ==

* Prevents virtual-only Store API checkouts from requiring geographic billing fields.
* Handles cached default and country locale requirements consistently across countries.

== 1.2.6 highlights ==

* Adds a Control Center option for horizontally scrollable empty-cart recommendations
  containing either the first or all featured WooCommerce products.
* Keeps empty-cart recommendations consistent across drawer and dropdown cart layouts.
* Preserves canonical product links and requires a concrete priced variation before
  adding variable products from empty-cart recommendations.

== 1.2.5 highlights ==

* Restores backend-featured WooCommerce products in the enabled empty-cart promotion.
* Keeps hero background media full-frame and centered on mobile layouts.
* Expands the editable storefront UI-string contract across customer-facing controls,
  filters, dialogs, downloads, account, community, wishlist, and reading-list surfaces.

== 1.2.4 highlights ==

* Keeps backend UI-string overrides isolated per language, with English fallback and
  explicit admin values taking precedence over bundled and Polylang translations.
* Improves dynamic storefront media loading by limiting eager requests and avoiding
  hidden adjacent community-card image preloads.

== 1.2.3 highlights ==

* Makes the community-members role attribute an exact comma-separated whitelist
  of registered WordPress role slugs or labels and excludes roleless profiles.

== 1.2.2 highlights ==

* Makes Stripe BLIK available when shoppers select PLN in the storefront, while keeping
  presentation backend-controlled and persisting BLIK orders with PLN-denominated totals.
* Proxies externally hosted digital files through WooCommerce's signed download handler,
  with per-order/file/IP rate limiting and headless storefront download support.

== 1.2.1 highlights ==

* Adds editable 404 page content for native and headless not-found routes, with
  Polylang translation resolution and compatibility for both 404 and 4o4 slugs.

== 1.2.0 highlights ==

* Adds backend-controlled guest, optional-account, and required-account checkout modes,
  including automatic login recovery and password-setting email for checkout-created users.
* Keeps completed digital order downloads available through the secure seven-day order-key
  window even when WooCommerce attached a customer during checkout.
* Adds distraction-free checkout navigation, Home-only empty-menu fallbacks, printable PDF
  receipts, and dismissible recent-order notifications with configurable link targets.

== 1.1.20 highlights ==

* Adds the editor-ready [video-hero] module with direct MP4/WebM, YouTube, and Vimeo
  sources; poster fallback; overlays; text and CTA pills; accessible playback and
  mute controls; reduced-motion handling; and matching headless/native rendering.
* Adds a Video hero/banner block to the WordPress editor and a rendered example to
  the storefront shortcode library.
* Restores [chat_assistant] in headless page content while preserving the paid
  plugin's native WordPress renderer.
* Loads the inline headless assistant as a separate, lightweight frontend chunk only
  when [chat_assistant] is present. Pages without it make no shortcode assistant
  configuration or chat requests.
* Includes the latest atomic multilingual route and language-switch behavior from
  the synchronized storefront release line.

The WordPress theme ZIP and the headless storefront are separate deployment
artifacts. Theme updates install backend contracts, editor integrations, and native
renderers; headless React changes require a storefront rebuild and deployment.

== Headless account URLs ==

WordPress, WooCommerce, and WPGraphQL password-reset emails point to the storefront
reset form. Production defaults to https://funkycommerce.netlify.app. Override it in
wp-config.php when using another frontend:

define( 'FUNKYCOMMERCE_FRONTEND_URL', 'https://store.example.com' );

The equivalent funkycommerce_frontend_url option can be used by managed deployments.

== Navigation ==

The theme registers three classic WordPress menu locations:

* Header Menu: primary desktop navigation.
* Mobile Menu: optional mobile-specific navigation.
* Footer Menu: top-level items represent footer columns; their children are links.

WPGraphQL exposes assigned classic menus and their hierarchy through Menu and
MenuItem types. Localized installations should create one menu per location and
language, using stable slugs such as header-en, header-pl, footer-en, and footer-pl.

== Special storefront pages ==

The frontend keeps its mapped application UI for Home, Shop, Blog, Cart, Checkout,
Wishlist, Reading List, Account, Auth, and Community while also rendering supplemental
content from the corresponding WordPress page.

Pages are discovered by their route slugs, so creating and publishing a page named
home, shop, blog, cart, checkout, wishlist, reading-list, account, auth, or community
is sufficient; no WordPress reading-page or WooCommerce page assignment is required.
The conventional my-account slug remains supported for existing stores. The theme
creates editable Wishlist, Reading List, and Auth pages because WordPress and
WooCommerce do not provide those records. Their structural shortcodes remain in
WordPress as backend component references:

* [funkycommerce_wishlist]
* [funkycommerce_reading_list]
* [funkycommerce_auth]

Linked multilingual page translations are selected by their database identity, so
translated front pages remain distinct even when a translation plugin reports the same
public URI for more than one language.

Not-found routes use the published 404 page, or the WordPress-safe 4o4 alias, as their
editable content source. When Polylang is active, the frontend and native theme resolve
the translation linked to the language of the missing route. If no matching page or
translation is published, the built-in 404 content remains available.

Rendered page content also receives WordPress' block-library styles, merged block-theme
global CSS, and Additional CSS. The `themeStyles` field on Page (and the
`funkycommerceThemeStyles` root field) exposes typed color, gradient, font-family,
font-size, spacing, and content-width presets so the headless renderer stays aligned
with Site Editor customization while retaining the storefront's Tailwind shell. The
frontend queries this root field at application-layout level, keeps the CSS mounted for
every route, and writes the typed presets to their standard `--wp--preset--*` variables.

The block theme includes dedicated Single Post and Author Archive templates for direct
WordPress previews. Multilingual post records retain their WPGraphQL language and
translation identities; author archives use the selected language to filter their post
query, including explicit `?lang=en` and `?lang=pl` preview links.

== Native frontend theme ==

Native page, post, front-page, and community-post templates allow blocks marked
Full width to reach the full content area while ordinary and Wide width blocks retain
the Site Editor's configured content and wide sizes. The `fullwidth="true"` option
on supported hero and slider shortcodes uses WordPress full-width alignment.
Customized Site Editor templates take precedence over the theme's bundled templates;
existing custom templates may need the same alignment changes. Full-width blocks
nested inside a deliberately constrained block remain subject to that parent.

The theme owns a dedicated build pipeline for its native, non-headless rendering path
(template HTML/PHP, template parts, and frontend assets) that is entirely independent of
the Control Center's PHP contracts:

* `package.json` / `tailwind.config.js` / `postcss.config.js`: a Tailwind CSS v3 build
  scoped to this theme (content-scanned over `templates/`, `parts/`, and `assets/js/`,
  with Tailwind's Preflight reset disabled so it coexists with WordPress core and plugin
  CSS). Run `npm install` once, then `npm run build` to compile
  `assets/css/theme-source.css` and `assets/js/theme.js` into `assets/dist/theme.css` /
  `assets/dist/theme.js`, and to inline both compiled files into
  `parts/header.html` / `parts/footer.html` (see `build/sync-template-assets.mjs`).
  `npm run watch:css` re-compiles CSS on change during development. `npm run lint:php`
  checks the syntax of PHP files this theme package owns (currently
  `inc/frontend-theme.php`) using the `php-parser` npm package, since a native `php -l`
  binary is not guaranteed to be available in every environment this theme is built in.
* Because the compiled CSS/JS are inlined directly into the header/footer template
  parts, the native shell (sticky/collapsible announcement header, accessible primary
  navigation, dark-mode toggle, crystal-style loading overlay, footer newsletter panel,
  and lazy-loaded Spotify slot) works immediately with zero additional PHP wiring.
* `inc/frontend-theme.php` loads the compiled stylesheet and script on the native
  frontend, mirrors Control Center loader/Spotify settings via `wp_localize_script()`,
  and reflects a configured Spotify playlist embed URL into the static footer markup.
* `theme.json` exposes `settings.custom.fc.*` tokens (radius, loader size/duration/
  glow-color/glow-opacity) as `--wp--custom--fc--*` CSS custom properties, matching the
  Control Center schema's `loading` section defaults, so the loader looks correct even
  before the localized settings load. The compiled `assets/dist/theme.css` file is
  registered directly with `add_editor_style()`, giving the block editor canvas and the
  public front end visual parity without a relative `style.css` import.
* The bundled native header and footer render the assigned classic Header, Mobile,
  and Footer menus. Mobile and footer fall back to the Header menu if unassigned.
  Menu descriptions, CSS classes, link relationships, new-tab safety, nested menus,
  `expanded`/`open`/`is-open`, and `mega`/`mega-2` through `mega-14` are supported.
  The footer column layout uses its Control Center setting. Customized Site Editor
  template parts override the bundled parts and need updating separately.
* The Spotify slot (`[data-funky-spotify-slot]` in `parts/footer.html`) stays hidden
  with a placeholder until a playlist URL is configured; `assets/js/theme.js` lazily
  mounts the embed iframe via `IntersectionObserver` once an embed URL is present
  (either injected by `inc/frontend-theme.php`, or hand-edited into the template part).

== Control Center ==

Appearance > FunkyCommerce is the single configuration surface for the headless theme.
Its tabbed sections cover branding, header and footer composition, visual CSS, checkout,
store and currency presentation, payments, shipping, multilingual
content, community features, UX and sound, deployment, SEO and AI files, scripts,
security, email, forms, push notifications, and advanced integration settings. Core
values are stored together in the funkycommerce_control_center option.

The branding section's SVG favicon, ICO favicon, and Apple touch icon are passed to
storefront static generation separately from the general branding icon. Rebuild the
storefront after changing them; older storefront builds continue using the general icon.

The storefront title-search endpoint searches public content titles and permalink slugs,
not post bodies. It excludes password-protected and private-profile content and respects
WooCommerce search visibility. Taxonomy and profile suggestions use their existing
search providers. Older storefronts retain their existing search behavior.

Authorized backend previews execute Custom HTML scripts for pages, posts, or products
only when the corresponding Security setting permits scripts for that content type.
When disabled, scripts in preview content remain inert. Scripts run with the preview
page's privileges: enable them only for trusted editors and review external sources.
WordPress permissions and sanitization, browser restrictions, and any configured
Content Security Policy still apply. The setting does not change ordinary native
frontend script behavior or the headless storefront's script processing.

When headless mode is on, authorized previews use an approximate storefront-inspired
header and footer in place of the corresponding template parts. They use configured
branding, announcement, assigned classic header/mobile/footer menus, footer columns,
and supported visibility and arrangement settings. If no menu is assigned, the
original template part remains. The preview is not the React storefront: dynamic
account, cart, search, newsletter, player, and other interactive features are not
recreated. Customized template-part content is not reproduced while the approximate
shell is active. Native mode and the Site Editor retain their existing behavior.

The Premium Companions tab is the boundary for independently sold plugins. It provides
activation and future licence slots for AI Shopping Assistant, Google Maps Locations,
Slack Notifications, Discord Notifications, and Abandoned Carts. This full-suite build
treats every companion as entitled while still reporting its real activation state and
allowing each plugin to provide its own Control Center handoff.

The supplied AO Vector Search plugin is recognized as the AI Shopping Assistant
companion. Its configuration button opens the plugin-owned Vector Search screen, while
the headless storefront probes its backend-derived REST config and exposes a safe,
plain-text chat interface only when that plugin API is available.

General WordPress utilities and free lead magnets are intentionally absent from the
theme's premium panel. Guest-order assignment, admin dark mode, macOS dots, page-menu
organisation, Starter Kit, Health Check, Analytics Lite, and Migration Helper remain
separate community plugins with no duplicated theme settings.

Authentication settings are owned by the auth plugin. The deployment frontend URL
remains under Build & Deploy because password-reset links and redirects need it.
Header and footer menu assignment remains in WordPress' native menu locations.

== Admin theme sync ==

The free theme automatically applies the active Site Editor Global Styles to wp-admin
and the post editor. The selected background, text, link/accent, button, and heading
colours theme the admin shell and core controls. Selected body, heading, and button font
families are applied as well, including locally installed WordPress Font Library faces.
Changes made under Appearance > Editor > Styles are reflected on the next admin page
load and require no separate setting or paid companion. Theme styling loads after the
user profile colour scheme through WordPress's core admin colour handle. Screen Options
remain available, and hidden Quick/Bulk Edit templates stay closed until WordPress clones
them into the active list table. Boot-time security constants read their saved raw values
without loading the translated Control Center schema before WordPress theme setup.

The Runtime coverage tab distinguishes controls consumed by current runtime code from
controls that are safely stored but still awaiting implementation.

== SEO feeds and static generation ==

WordPress remains the canonical publication source for RSS 2.0, Atom, XML sitemaps, and
robots.txt. The theme adds `/feed.xml`, `/rss.xml`, and `/atom.xml` aliases, maps public
content URLs to the configured headless frontend, and publishes WooCommerce products as
Google Merchant-compatible RSS at `/product-feed.xml` and `/feed/products/`.
Atom metadata uses the public storefront URL for its site, self, author, and entry
identifiers so the mirrored `/atom.xml` document remains valid for feed readers.

The merchant feed includes stable ID, title, description, frontend product URL, image,
availability, condition, currency-aware price, brand, and SKU/MPN where available. It is
dependency-safe and returns no product document when WooCommerce is unavailable.

Store & Currency offers free-tier JSON settings for a store-wide return policy and
unconditional country shipping rates. For example, a 14-day free mail return policy
can be entered as {"countries":["PL"],"category":"finite","days":14,"method":"mail","fees":"free","url":"https://example.com/returns/"}.
An unconditional country rate and actual day ranges can be entered as
[{"country":"PL","rate":12.5,"currency":"PLN","handling":{"min":0,"max":1},"transit":{"min":1,"max":3}}].
Use {} and [] respectively to disable them. Only enter rates applying to every eligible
physical product throughout the country, without cart, postcode, or customer conditions.
These settings must match terms visible to shoppers; they do not configure WooCommerce
checkout prices. With WooCommerce active, the storefront homepage publishes the return
policy on Organization JSON-LD and known physical simple-product offers publish shipping
details whose currency matches the offer. Variable, digital, external, grouped, and unknown
products omit shipping details. Google requires both handling and transit times for its
shipping enhancement. Both ranges may be omitted, but rate-only markup is not eligible
for that enhancement. Enter separate accurate day ranges that apply throughout
the country; combined checkout estimates are not split or inferred. These fields do not
change checkout estimates.
Rebuild or invalidate static pages after changing settings. Search engines decide whether
to display rich results; validate a public page using Google's Rich Results Test.

Enabled `llms.txt`, `llms-full.txt`, brand voice, product JSON-LD, ranking signals, and
conversational FAQ settings are published as real root documents. The storefront build
mirrors these optional files plus robots.txt, all sitemap pages, RSS, Atom, and merchant
feeds into static output whenever `VITE_GRAPHQL_ENDPOINT` is configured.
The Pro ARD manifest control publishes `/.well-known/ard.json` on WordPress and in the
storefront build when enabled. Supply a JSON object with an `entries` array according to
https://agenticresourcediscovery.org/spec/; the control checks the container shape but
does not validate entry conformance or establish cryptographic trust.
The Apple Pay field accepts the complete domain-association document, not only a
Merchant ID, and the storefront publishes it unchanged at the required well-known path.

== Submission inboxes ==

Appearance > Newsletter Submissions stores explicit newsletter consent from the
storefront popup. Appearance > Form Submissions stores generic contact, enquiry, and
application forms submitted to the theme endpoint.

Both inboxes are private to administrators and support unread, read, spam, archived,
and permanently deleted states. When Akismet is active and configured, both channels
are checked before storage; suspected spam is retained in the Spam view and form
notifications are suppressed. Administrators can mark Spam or Not spam from the list or
detail screen, and those decisions train Akismet when available.

Each inbox can export the current filter or every record as UTF-8 CSV. Generic form
fields become dedicated columns, and cells that could be interpreted as spreadsheet
formulas are neutralised. Public REST endpoints validate input, apply a honeypot and
short request rate limit, and do not persist raw network addresses:

* POST /wp-json/funkycommerce/v1/newsletter-submissions
* POST /wp-json/funkycommerce/v1/form-submissions

Domain-specific auth, order, comment, review, and community forms keep using their own
APIs instead of duplicating records in the generic form inbox.

== Security hardening ==

The Security tab replaces the legacy hardening prototype with individually configurable
WordPress-native protections. Administrators can control:

* WordPress version disclosure, generic login errors, XML-RPC, self-pingbacks, and
  legacy wp_head discovery links.
* Theme/plugin editor and modification locks.
* An optional per-file Media Library upload size limit, in KB (1 KB = 1,000 bytes).
* Anonymous numeric-author enumeration and public core REST user/theme discovery.
* Baseline response headers, HSTS, CSP, and an allowlisted additional-header map.
* HTTPS redirects, configured bot identifiers, and suspicious traversal/query patterns.
* Privacy-minimized failed-login throttling, native login/registration honeypots, and a
  signed native-registration math challenge.
* A custom native WordPress login path and login-page branding, without copying or
  modifying wp-login.php.
* Apache-compatible uploads script blocking and directory-listing rules.

Potentially disruptive protections are disabled by default, including HSTS, CSP, HTTPS
forcing, bot and query filtering, the custom login path, file-modification locking, and
uploads .htaccess changes. Upload rules use a removable FunkyCommerce marker and are
removed when the theme is switched. Nginx and other web servers require equivalent
server-level upload rules.

The Media Library limit defaults to 0 (disabled) and applies to new files uploaded through
the WordPress media/editor interfaces or the core REST media endpoint, not existing
attachments, plugin/theme uploads, or third-party import mechanisms. Hosting and PHP
upload limits may be lower than the configured value.

The custom native login controls do not replace the separate headless authentication
plugin. Reserved WordPress routes cannot be saved as the login slug.

The free theme is dependency-safe: WordPress can activate and render it without
WooCommerce, Polylang, an SEO plugin, WPGraphQL, or WooGraphQL. Optional integration
fields and hooks are registered only when their owning plugin API is available. The
Control Center remains usable and supplies neutral currency, language, commerce, and
content defaults for an otherwise empty installation.

Layout Studio remains a frontend-only, session-based design-review tool and its layout
preferences are intentionally not duplicated in the Control Center. Both `/layout-studio`
and `/shortcodes` remain permanent storefront routes, but resolve to the normal not-found
surface unless the current authenticated viewer has the WordPress `manage_options`
capability.

WPGraphQL exposes the slug-resolved record through funkycommerceSpecialPage(key: ...)
and exposes headlessContent plus headlessShortcodes on Page. headlessContent omits
structural WooCommerce/custom application shortcodes and blocks, preventing duplicate
cart, checkout, account, wishlist, reading-list, or auth interfaces in React.

== Community and marketplace ==

The theme registers a GraphQL-only Community Post content type and Community Tag
taxonomy. Community posts retain featured images, tags, likes, moderated threaded
comments, and 1–5 star ratings.

Two narrow roles support frontend publishing:

* Creator: community posts only.
* Collaborator: WordPress blog articles and WooCommerce marketplace products only.

Collaborator products store their seller user ID and can be queried through
marketplaceProducts, optionally filtered by sellerId. Administrators and WooCommerce
managers can set a private platform commission percentage on each seller's user profile.
This percentage is intentionally not exposed by the public GraphQL schema.

When public community profiles are enabled, communityMembers returns every user not
individually marked private through the public-safe CommunityMemberProfile type. It exposes
only storefront profile fields and does not make private WPGraphQL User fields public.
The same type is used by Product.seller so marketplace cards and `/community/:handle`
profiles work for customers and custom roles even when they have no published blog posts.

Authenticated Collaborators can create simple or variable WooCommerce products through
createMarketplaceProduct. The mutation accepts up to three variation attributes, 100
variation combinations, and eight validated images; uploads become normal WordPress
media attachments, with the first image featured and the remainder assigned to the
product gallery.

== Customer account GraphQL ==

funkycommerceAccount returns only the authenticated customer's profile, WooCommerce
orders, and billing/shipping addresses. updateFunkycommerceAddress validates and persists
one address at a time. Unauthenticated requests fail rather than exposing account data.
The theme also bootstraps AxeWP Headless Login server authentication before WordPress
resolves the current user, including an Authorization-header compatibility fallback for
hosts that do not populate the standard PHP server variables. Authenticated storefront
requests also mirror the token through the plugin-approved X-WPGraphQL-Login-Token header
when Apache strips Authorization. The request user is restored during
graphql_process_http_request after WPGraphQL 2.6 clears its cached anonymous user and
before it creates the query context. Password login accepts either the WordPress username
or account email.

The theme does not define or expose the JWT secret. Headless Login reads it from its own
settings and generates one when none exists; successful login token issuance therefore
confirms that a signing key is configured. Account and community resolvers additionally
validate the request token directly, and funkycommerceViewer provides a resolver-time
authenticated User for role and capability checks.
