=== BotBlocker Security - Complete security platform ===
Contributors: globusstudio, alukashevych, alexandrkinakh
Tags: security, firewall, anti-spam, vulnerabilities, brute force
Requires at least: 5.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.7.15
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Complete security for every day: block bots, brute-force, viruses, spam, fake crawlers. Firewall, 2FA, no-malware, proactive defense.

== Description ==
 
**BotBlocker Security is a complete security platform that blocks 99% of attacks before WordPress loads.** Firewall, bot detection, rate limiting, CAPTCHA, 2FA, analytics, notifications and tools in one plugin - no separate firewall, CAPTCHA, 2FA or anti-spam stack. No bloat, no monthly fees for core protection.

If your site is hit by login brute force, spam comments, fake Googlebots, scrapers or XML-RPC floods, you are not alone: bots generate over 47% of web traffic. Most security plugins react after WordPress boots, wasting CPU and memory on every bad request. **BotBlocker stops them at the door, then shows exactly what it blocked and why.**

It also protects logins with 2FA, adds CAPTCHA to forms, stops comment spam, scans for malware, sends security headers, forces HTTPS and can show a cookie notice. Modules you do not need stay off.

Intercepting traffic before themes and plugins run also shields vulnerabilities across your stack: zero-days in contact forms, sliders or outdated e-commerce extensions never reach the vulnerable code. **First and last line of defense, every day.**

= Why site owners switch to BotBlocker =

* **Faster than the competition.** Runs on early init through three interception layers, before themes and plugins. Server load drops during attacks instead of spiking. Zero database queries for returning visitors - pre-generated PHP files with SHA-256 integrity.
* **One plugin, the whole security stack.** Firewall, bot detection, rate limiting, CAPTCHA, 2FA, anti-spam and analytics are in the free core. PRO adds malware scanning, security headers, HTTPS, a cookie notice, behavioral analysis and speed options.
* **Smarter bot detection.** User-Agent signatures (largest blacklist among WordPress plugins) plus additional bot signatures, header checks (AdBlock, incognito, Canvas/WebGL, device APIs) and weighted anti-detect scoring that catches headless Chrome, Puppeteer, Selenium and PhantomJS even when they spoof user-agent strings.
* **Smarter CAPTCHA.** Multiple modes including Silent Auto-Verify - zero clicks for humans, hard wall for bots. Proprietary CAPTCHAs defeat AI-based solvers that crack reCAPTCHA for $2-3 per 1,000.
* **Honest free version.** Full firewall, all CAPTCHA modes, 2FA, logging, Multisite, Redis/Memcached, shortcodes, command palette, Telegram alerts, analytics, diagnostics. No nag screens, no crippled features.
* **Privacy-first.** Minimal data collection. Supports your GDPR/CCPA work; no plugin can guarantee legal compliance. See the [Privacy Policy](https://botblocker.top/privacy-policy/).
* **Works with everything.** Cloudflare, WP Rocket, LiteSpeed, WooCommerce, Elementor, multisite, IPv6, PHP 7.4 to 8.5.

= 🛡️ Core Firewall (Free) =

* **Three-Layer Architecture** - intercepts traffic at wp-config.php (before WordPress), in the MU-plugin phase and in the main shield. Known threats are blocked before WordPress, plugins or themes load.
* **Web Application Firewall (WAF)** with real-time rule updates via the BotBlocker Threat Defense Feed
* **User-Agent + additional bot signatures** - largest blacklist among WordPress plugins, covering Scrapy, Selenium, Puppeteer, PhantomJS, curl, wget, Python, Java, Perl, SQL injection tools
* **Brute force protection** with progressive lockouts - 5 attempts per 15 minutes, escalating bans
* **Rate Limiting** - sliding window velocity per IP. 30 req/min triggers CAPTCHA; 50/min blocks IP for 10 min. Subnet aggregation catches distributed attacks. Floor protection prevents false positives.
* **Anti-spam** for comments, registration, contact forms
* **XML-RPC and REST API** locked down by default with allowlist for trusted services
* **HTTP method-level hardening** - CONNECT and TRACE blocked (XST attack prevention). OPTIONS handled for CORS preflight.
* **Fake crawler detection** via FCrDNS (dual-direction DNS verification), ASN tokens, and published IP ranges - 95% effective, impossible to spoof without controlling the provider's DNS zone.
* **LLM / AI crawler management** - allow or block GPTBot, ChatGPT-User, ClaudeBot, PerplexityBot, Bytespider via CIDR-verified IP ranges (1,435 synced from cloud).
* **Country, ASN, IP range, User-Agent, Referer** blocking rules with instant enforcement. ASN database: 3.6M verified records. Geo-blocking with visual country selector and import/export.
* **Cloudflare-aware** real-IP resolution and origin bypass protection
* **TLS fingerprinting (JA3/JA4)** - detects bots by TLS handshake signature, cross-validates against User-Agent. Opt-in, requires server module.
* **RKN (Roskomnadzor) blocking** - 852 CIDR ranges, cloud-synced, auto-updated with self-healing tamper recovery
* **Full IPv6 support** - separate tables and logic for IPv4 and IPv6
* **Live traffic monitor** with attack map, country, ASN, device, browser, block reason
* **Built-in caching** via Redis and Memcached - free, auto-disable on connection failure

= 🔍 Bot Detection & Anti-Detect (Free) =

**13 HTTP header checks** run on every visitor, catching bots others miss:

* **Empty User-Agent** / **UA Anomalies** / **Empty Accept-Language**
* **PTR/DNS Mismatch** - forward/reverse DNS mismatch, impossible to fake
* **Geo vs Language Mismatch** - language claimed differs from visitor's country
* **Incognito/Private Mode** detection
* **AdBlock/uBlock** detection in visitor's browser
* **Canvas & WebGL Fingerprinting** - JS consistency verification
* **WhatsApp Preview** / **OPTIONS Preflight** - legitimate traffic whitelisted

**Anti-Detect Challenge Page** activates when header checks raise suspicion - silent browser fingerprinting before any CAPTCHA appears:

* **9 weighted signals:** navigator (×2), fake plugins (×3), font rendering (×2), WebGL (×2), Chromium properties (×3), JS jitter, touch events (×2), language (×3), incognito (×2)
* **Critical signal combinations trigger immediate block**
* Cookie capability test + sessionStorage retry counter
* HMAC-signed responses resist DDoS provider interference
* Circuit Breaker: 3 failures → 30-second cooldown → auto-retry
* CAPTCHA appears only if auto-verification fails

= 🎯 CAPTCHA System - All Modes Free =

**CAPTCHA modes, all free:** Silent Auto-Verify (recommended - zero clicks, silent JS fingerprint check), Simple Button, Color Buttons, Image CAPTCHA (Eagle, Horse, Raccoon, Dog, Cat packs), reCAPTCHA v2 (+ Button), Dynamic Shapes (60fps Canvas), Dynamic Digits, Hold Button (hold in the green zone).

* **Hybrid Mode** - internal CAPTCHA + invisible reCAPTCHA v3, two-layer defense
* **DDoS Resilience Mode** - HMAC-signed responses prevent forged challenge bypass
* **Session Token Verification** - cookie-less fingerprint for restricted hosting
* **CAPTCHA Diagnostics** - failure reason codes (token decrypt, transient, hash, mode mismatch)
* **Image Delivery:** Inline Base64 (single request, recommended) or Separate Requests (cache-friendly)

= 🔒 Login Security & 2FA (Free) =

* **Two-Factor Authentication** (Google Authenticator, Authy, 1Password, Bitwarden) - TOTP, 10 backup codes
* **CAPTCHA modes** on login, registration, lost password, and custom forms
* **Hybrid Mode** - internal CAPTCHA + reCAPTCHA v3 two-layer invisible defense on login
* **Hide login URL** *(PRO)*
* **Configurable lockout escalation** - failed CAPTCHA = short ban, repeat = 24-hour ban

= 💳 Payment Gateway Bypass (Free) =

Auto-detects 25+ e-commerce platforms (WooCommerce, Easy Digital Downloads, SureCart, MemberPress, Paid Memberships Pro, Give, Dokan, CartFlows, FunnelKit and more) and 150+ payment providers (Stripe, PayPal, Mollie, Adyen, Braintree, Square, Razorpay, Klarna, Paddle, Authorize.Net, YooKassa, LiqPay and more), plus form plugin webhooks (Contact Form 7, WPForms, Gravity Forms, Ninja Forms, Fluent Forms).

**Detection layers - path patterns, query keys, action names, signature headers - ensure zero false positives.** Webhooks, IPN callbacks, and payment notifications never get blocked.

= 📊 Visibility & Control (Free) =

* **Visual dashboard** - KPI cards (Requests, Blocked, Search engines passed, Protection score), hourly bar chart, donut charts (Hosting, Device, Browser, OS)
* **Dashboard social proof card** - live WordPress.org rating, installs and ratings, link to WP.org (cached 12h)
* **Inline IP rule widget** - add IP allow/block rules via AJAX. Bulk import with 4 one-click buttons (IPv4/IPv6 whitelist/blacklist)
* **Protection Status Checklist** - per-feature toggles with "Enable remaining" bulk action
* **Health Score gauge** - parameters across categories, levels from Critical (<25) to Secure (≥85), real-time updates
* **Security presets** - Light, Medium, Strong, Strong API, Full and Emergency - one-click configuration. Plus Default for new installs
* **Setup Wizard** - under 5 minutes, including Google reCAPTCHA setup
* **⌘K Command Palette** - Ctrl+K / ⌘K on any admin page to search every setting, tab and action. 30+ quick actions
* **Interactive analytics** - 8 KPI metrics, donut charts, traffic line chart, world map, top IPs and countries rankings
* **55 diagnostic event codes** across 12 log categories - exact block reason for every decision
* **Detailed event log** - IP, country, ASN, User-Agent, browser, OS, device, exact block reason
* **17 interface languages** - English, Deutsch, Español, Français, Polski, Русский, Українська, العربية, עברית, Italiano, 日本語, 한국어, Nederlands, Português, Svenska, Türkçe, 中文 + POT
* **Admin page header bar** - "Blocked today: X · Total: Y" on every admin page
* **Admin bar toolbar node** - protection status + Dashboard + Settings links
* **Configurable retention** with timezone/DST awareness, Daily Summary with incremental aggregation
* **X-Robots-Tag control** - SEO directives (noindex, nofollow, noarchive, nosnippet, noimageindex, notranslate, unavailable_after) on allowed pages; block and challenge pages always carry noindex, so search engines never index security barriers
* **Clean uninstall** - drops all database tables, options, transients, cron hooks, MU-plugin files, uploads/botblocker/. Departure feedback dialog. Zero leftover data

= 📬 Notifications & Alerts (Free) =

* **Email reports** - daily / twice-weekly / monthly security summaries. Critical server load warnings and Cloud API expiry alerts.
* **Telegram Bot integration (add-on)** - weekly security summaries via @BotFather: requests, allowed, blocked, suspicious, search/fake bots, timezone, protection mode, security score, block rate. Connection test button. Add-ons → Telegram Notifications.
* **Admin Dashboard Alerts** - cloud lost, missing runtime files, API expired, hits exhausted, ASN/addon update failed, addon incompatible, cache incompatibility

= 🧩 Shortcodes & Developer Tools (Free) =

**Shortcodes** for frontend dashboards, client portals, and status pages.
* **WP Connectors (WordPress 6.7+)** - native WordPress Connector on the Connections admin page
* **Custom verification endpoint** (`bbcs-verify`) - decoupled from permalink structure
* **WordPress Admin → Tools → Site Health → Info** integration
* **Plugin update changelog injection** - changelog displayed in the plugin update screen
* **Floating support widget** - submit support tickets from dashboard without leaving site

= 🔧 Tools & Diagnostics (Free) =

**15 maintenance and diagnostic actions** built into the admin panel:

**Export Data & Settings** Full JSON backup of settings, rules, IP lists
**Import Data & Settings** Restore from JSON backup
**Reinstall Database** Factory-reset all BotBlocker tables
**Repair & Optimize DB** WordPress database repair and optimization
**Clear All Visitor Data** Purge hits, counters, and statistics
**Clear Transients** Remove expired WordPress transients
**Update ASN Database** Download latest 3.6M-record ASN geolocation database
**Update RU-Gov List** Download latest 852-range RKN CIDR blocklist
**Sync LLM Providers** Refresh 1,435 AI crawler IP ranges from cloud
**Clear Visitor Cookies** Reset all BotBlocker cookies - forces re-verification
**Reset URL Rewrite Rules** Fix 404 errors after permalink changes
**Clear Object Cache** Flush WordPress + Redis/Memcached caches
**Site Health** Open WordPress Site Health diagnostic
**Clear Debug Log** / **Download Debug Log** Purge or download wp-content/debug.log

= 🚀 PRO Adds (Premium / Pro / Ultimate) =

* **Cloud Threat Intelligence** - 5M+ attack IPs cross-checked globally. Behavioral and heuristic detection catches unknown attack patterns before signatures exist. VPN, Tor, proxy, ASN and hosting reputation checks.
* **Early Init Mode** - filtering before WordPress Core loads via wp-config.php boot code. Saves 30-100ms and 5-20MB RAM per blocked request. Multisite-aware, auto-disables if Cloud API inactive. Self-healing runtime files.
* **Hide Login URL** - custom admin URL slug. Four behaviors on default URL: 403, 404, home redirect, custom redirect. Reserved slug detection prevents page conflicts.
* **Security Headers** - MU-plugin deployment before plugins load. HSTS, CSP with custom domain whitelist, X-Frame-Options, X-Content-Type-Options, Permissions-Policy. Auto-detects reCAPTCHA Google + BotBlocker API domains in CSP.
* **Speed Up WordPress** - 14 frontend and server optimizations: disable emojis, jQuery Migrate, dashicons, global styles, embeds, RSS feeds, XML-RPC, hide WP version, shortlinks, self-pingbacks.
* **Malware Scanner** - 25+ detection patterns: eval() chains, base64 obfuscation, injected scripts, webshell markers. Deobfuscation preprocessor. Scans files (core, plugins, themes, uploads, custom paths) + database (posts, wp_options, users, cron). Truth Source comparator. Scheduled background scanning (hourly to 5 days). Severity: Critical to Info. Confidence: Review to Confirmed.
* **HTTPS Protocol** - HTTP→HTTPS 301 redirect. Mixed content auto-fix via output buffering. SSL detection behind 7 proxy headers (Cloudflare, load balancers).
* **Cookie Alert** - lightweight first-party cookie consent banner. Custom text, policy link, button label, position, theme, custom CSS. WP accessibility: aria-label, role attributes. 1-year cookie lifetime.
* **Behavioral Analysis Engine** - 3-layer AI bot detection. Free: RPM velocity + subnet pressure. Pro: multi-signal scoring (velocity, URI diversity, session depth, timing, referer consistency). Reputation: IP/subnet tracking with lazy decay. 3 quick presets.
* **Cron Jobs** - advanced WordPress cron management, monitoring, and debugging
* **Truth Source** - file integrity verification against known-good WordPress core, plugin, theme references. Detects modified, added, missing files. Per-file and wildcard ignores. Scheduled background scanning.
* **XMLRPC Tunnel** - secure XML-RPC via IP-allowlisted endpoints. IPv4/IPv6/CIDR/wildcard entry formats. Multi-header real-IP resolution. Auto-block non-allowlisted access.
* **Priority support** - 24-hour response time

Four plans to match your traffic: **Premium** ($12/month, 25k cloud checks), **Pro** ($50/month, 100k cloud checks), **Ultimate** ($100/month, 250k cloud checks + emergency 24h support). Annual billing includes 1 month free. 30-day refund policy. Licensed per domain via Freemius.

[Compare plans →](https://botblocker.top/pricing/)

= ⚡ Performance & Compatibility =

* **Zero database queries** for returning visitors - 11 runtime PHP files with SHA-256 integrity, loaded via `include`
* Measured overhead: **+3-15ms** TTFB for cached visitors, **+50-200ms** first-time PTR lookups, **+2-4MB** memory
* **100+ configurable settings** without affecting performance
* Redis and Memcached support - free, auto-disables gracefully on connection failure
* **Cache plugin compatibility** - automatic `DONOTCACHEPAGE` and cache-bypass headers (`Cache-Control: no-store`, `X-LiteSpeed-Cache-Control: no-cache`, `X-Accel-Expires: 0`, `CDN-Cache-Control: no-store, private`, `Surrogate-Control: no-store, max-age=0`) for PHP caches, Nginx, CDN edge and surrogate caches. Works with WP Super Cache, W3 Total Cache, WP Rocket, LiteSpeed, Hummingbird, WP Fastest Cache, Cache Enabler, Swift Performance.
* **CDN and WAF compatibility** - Cloudflare, Sucuri, Incapsula, AWS CloudFront, Fastly, KeyCDN, StackPath. Multi-header real-IP resolution (CF-Connecting-IP, X-Forwarded-For, X-Real-IP)
* **DDoS Protection Compatibility** - auto-detects JS-challenges from DDoS-Guard, Stormwall, Qrator. HMAC-signed AJAX responses, Circuit Breaker with retry/backoff. The only WordPress plugin that works correctly behind aggressive DDoS protection without manual configuration.
* **Fatal Error Hive Mode** - during PHP fatal errors from other plugins or themes, renders an emergency page instead of a white screen, preserving the security barrier.
* **Multisite Support** - network activation, per-site data, settings, cleanup. Free on all plans.
* **PHP 7.4 – 8.5**, tested across every supported PHP version. **WordPress 5.9 – 7.2**. Linux and Windows.
* **50+ OS versions detected** - Windows 95–11, macOS, Android, iOS, Chrome OS, Linux distros, HarmonyOS, Fire OS, KaiOS, Tizen, FreeBSD, gaming consoles
* **50+ browsers identified** - Opera, Edge, Vivaldi, Brave, Samsung Internet, UC Browser, Yandex, DuckDuckGo, Tor, Headless Chrome, Lynx/ELinks, and more
* Data protection: limited technical request data, documented handling and retention controls; supports GDPR/CCPA work but does not make a site compliant.

== Installation ==

= 60-second setup =

1. In WordPress admin, go to **Plugins → Add New** and search for "BotBlocker Security"
2. Click **Install Now**, then **Activate**
3. Open **BotBlocker** in the admin menu and follow the Setup Wizard with compatibility test and Google reCAPTCHA setup

Default settings protect most sites immediately. For advanced configuration, the security presets (Light / Medium / Strong / Strong API / Full / Emergency) give you one-click protection tuned to your needs.

== Frequently Asked Questions ==

= Is BotBlocker Security really free? =

Yes. The free version includes: three-layer firewall, all CAPTCHA modes, anti-detect scoring, FCrDNS bot verification, rate limiting, 2FA with backup codes, anti-spam, brute-force protection, XML-RPC and REST API protection, live traffic monitor, Telegram alerts, shortcodes, diagnostic tools, command palette, Redis/Memcached, Multisite support, and DDoS compatibility. PRO adds cloud threat intelligence, Early Init Mode, premium addons (Hide Login, Security Headers, Speed Up, Malware Scanner, Behavioral Analysis, and more), and priority support. Premium starts at $12/month.

= Will it slow down my site? =

No. Measured overhead is +3-15ms for verified visitors with zero database queries - all rules load from pre-generated PHP files with SHA-256 integrity. Under attack, server load typically **drops** because bad requests are rejected at the earliest interception layer, before WordPress, PHP, or database code runs. FULL mode saves 30-100ms and 5-20MB RAM per blocked request.

= Does it work with Cloudflare or a CDN? =

Yes. BotBlocker reads proxy headers (CF-Connecting-IP, X-Forwarded-For, X-Real-IP) to find the real client IP and blocks attempts to bypass Cloudflare by hitting your origin directly. Fully compatible with Cloudflare, Sucuri, Incapsula, AWS CloudFront, Fastly, KeyCDN, and StackPath.

Cloudflare Business+ users can also enable TLS fingerprinting (JA3/JA4) for bot detection - see `docs/TLS-FINGERPRINTING.md`.

= Does it work with WooCommerce and payment gateways? =

Yes. Auto-detection for e-commerce platforms and payment providers. Stripe, PayPal, Mollie, Adyen, Razorpay, YooKassa, and other webhooks are automatically recognized and never blocked. Detection layers (path patterns, query keys, action names, signature headers) ensure zero interference with payment processing. Bypass modes (full/partial), settings and hardening recommendations: see `docs/PAYMENT-BYPASS.md`.

= Does it work with caching plugins? =

Yes. BotBlocker automatically sets `DONOTCACHEPAGE` and multiple cache-bypass headers (`Cache-Control: no-store`, `X-LiteSpeed-Cache-Control`, `X-Accel-Expires`, `CDN-Cache-Control`, `Surrogate-Control`) on verification pages so PHP-based caches, Nginx reverse proxies, CDN edges, and surrogate caches never store security barriers. Works out of the box with WP Super Cache (PHP mode), W3 Total Cache, WP Rocket, LiteSpeed Cache, Hummingbird, WP Fastest Cache, Cache Enabler, and Swift Performance. Server-level caches (Nginx FastCGI, Varnish) need a cookie-based bypass rule - see `docs/CACHE-COMPATIBILITY.md`.

= Does it work behind DDoS-Guard, Stormwall, or similar services? =

Yes. Since version 1.6.13, BotBlocker auto-detects JS-challenges from external DDoS protection services. HMAC-signed AJAX responses let the plugin distinguish its own responses from DDoS-provider challenge pages. Circuit Breaker prevents retry storms (3 failures → 30-second cooldown). BotBlocker is the only WordPress security plugin that works correctly behind aggressive DDoS protection without manual whitelisting. See `docs/DDOS-COMPATIBILITY.md`.

= Will it lock me out? =

No. BotBlocker auto-detects your server IP during setup and lets you allowlist admin IPs and trusted services. WP-Cron and internal WordPress calls always pass. If you ever get locked out, a hashed Secret URL (generated in the admin panel and sent to the admin email) provides emergency access - no FTP required.

= Does it collect visitor data? =

It processes limited technical request data needed for security, such as IP address, request headers, User-Agent, and similar connection metadata. Data handling depends on enabled features; see the [Privacy Policy](https://botblocker.top/privacy-policy/) for local processing, optional external services, retention, and recipients. This data can be personal data. The plugin is designed to minimize it, but your site remains responsible for legal basis, notices, retention, and data-subject requests.

= Does it support IPv6? =

Yes. Every feature works with IPv4, IPv6, or dual-stack setups. Separate database tables and logic for each protocol family.

= Does it support multisite? =

Yes, since version 1.6.15. Network activation, per-site data isolation, per-site settings, and per-site cleanup on uninstall. Free on all plans.

= Will it conflict with Wordfence, Sucuri, or other security plugins? =

BotBlocker is designed to coexist. It operates very early in the request lifecycle and typically works alongside other plugins. The only thing to avoid is enabling the same CAPTCHA twice on the same form. Most users replace their previous security stack entirely.

= Which CAPTCHA should I choose? =

**Silent Auto-Verify** is the recommended default. Real users pass with zero clicks via JavaScript fingerprint checks behind the scenes - they see nothing. Bots see "Access denied." For login pages, combine Silent Mode with reCAPTCHA v3 in Hybrid Mode for two-layer invisible defense. Shapes CAPTCHA (60fps Canvas with moving geometric figures) is the strongest against AI-based CAPTCHA solvers - it requires real-time computer vision, making it roughly 100x more expensive to crack than standard reCAPTCHA.

= How does BotBlocker verify search engine bots? =

Through **FCrDNS** (Forward-confirmed Reverse DNS) - the same method used by Cloudflare Bot Management, DataDome, and Akamai Bot Manager. Googlebot is verified via PTR (.googlebot.com) + ASN (15169). YandexBot uses triple verification (PTR + ASN 13238 + IP CIDR). Facebook gets dual verification (PTR + ASN 32934). Multi-resolver DNS fallback for reliability. 95% effective against fake crawlers - you cannot spoof FCrDNS without controlling the provider's DNS zone.

= Does BotBlocker use honeypots? =

Yes - several kinds, layered at different levels:

* **Challenge page decoys.** CAPTCHA modes render invisible decoy buttons with generated class names and styles (`display:none` on random per-request hashes). Clicking a decoy submits a wrong challenge hash and the request is rejected. Decoys are re-generated per request, so bot patterns cannot be hardcoded.
* **Hidden autofill trap.** The check page contains a CSS-hidden text input with a rotating per-request name (salt + time hash). Blind automation that fills every form field trips the trap and is rejected server-side before any token is verified.
* **Submit-timing signal.** The page records load time and reports the submit delta; sub-300ms submissions (without human interaction time) are rejected. Disabled in Silent Auto-Verify mode, where legitimate browsers submit immediately.
* **Challenge token layer.** Every CAPTCHA mode uses a signed challenge nonce + answer hash; any wrong, stale, or forged token fails verification regardless of the honeypots above.

The server-side honeypot validation runs in both protection modes (FULL and FRONTEND) and on both verification endpoints (AJAX verification and the `/bbcs-verify/` endpoint), before any cookie or token is issued.

= Can I block AI crawlers (ChatGPT, Claude, Perplexity)? =

Yes. GPTBot, ChatGPT-User, OAI-SearchBot, ClaudeBot, Claude-SearchBot, and PerplexityBot are verified via 1,435 CIDR ranges synced from the cloud API. You can allow or block each provider independently. Bytespider (ByteDance) is verified via PTR (.bytedance.com). Trusted AI crawlers pass; impersonators are blocked.

= Can I get Telegram notifications? =

Yes. Free. Connect a Telegram bot via @BotFather, then open Add-ons → Telegram Notifications and enter the Bot Token and Chat ID. You'll receive weekly security summaries: total requests, allowed, blocked, suspicious, search bots, fake bots, plus timezone, protection mode, security score, and block rate. A connection test button verifies setup instantly.

= Can I display security stats on the frontend of my site? =

Yes. Shortcodes let you embed counters, charts, health gauges, top IPs/countries, system status, and more on any page. Perfect for client dashboards, status pages, and public security transparency reports.

= What is the Health Score? =

A 44-parameter security assessment displayed as a visual gauge (0-100). Five levels: Critical (<25), Weak (25-49), Moderate (50-69), Strong (70-84), Secure (≥85). Three categories weighted: core protection (75%), cloud extended (25%), neutral indicators. The score updates in real-time as you change settings - a built-in guide to improving your site's security posture.

= Does the PRO version include a trial? =

No traditional trial. Instead, the free version includes the full firewall, all CAPTCHA modes, anti-detect scoring, rate limiting, FCrDNS verification, 2FA, Multisite, Redis/Memcached, Telegram alerts, shortcodes, and live traffic monitoring - enough to protect most sites permanently. A limited-time Premium promo (14 days, no credit card) is available inside the plugin to try cloud features. PRO plans start at $12/month with a 30-day refund policy.

= What happens when I delete the plugin? =

Clean uninstall: all database tables are dropped, WordPress options deleted, transients cleared, cron hooks removed, MU-plugin files cleaned, and the uploads/botblocker/ directory deleted. On multisite, per-site cleanup runs in batches of 50. Uninstall feedback dialog collects your reason for leaving. Zero leftover data - no orphaned rows, no stale cron jobs.

= Is my visitors' data collected or stored? =

It does not require visitor accounts. It processes limited technical request data for security; the fields and recipients are described in the [Privacy Policy](https://botblocker.top/privacy-policy/). This data can be personal data, and the site owner remains responsible for legal basis, notices, retention, and data-subject requests.

= Where can I find documentation and support? =

* Product site: [https://botblocker.top/products/](https://botblocker.top/products/)
* Pricing and PRO plans: [https://botblocker.top/pricing/](https://botblocker.top/pricing/)
* Documentation: [https://docs.botblocker.top/en/](https://docs.botblocker.top/en/)
* Contact/support: [https://botblocker.top/contacts/](https://botblocker.top/contacts/)
* Community: [https://botblocker.top/community/](https://botblocker.top/community/)

= What license is BotBlocker Security under? =

GPLv2 or later. See LICENSE.txt for details.

= Who develops BotBlocker Security? =

Developed and maintained by GLOBUS.studio. Concept, architecture & code - Yevhen Leonidov ([https://leonidov.dev/](https://leonidov.dev/)). Code, code review - Andrii Lukashevych. Code, translations - Aleksandr Kinakh.

= Where can I find the glossary? =

New to website security? The words BotBlocker uses, in plain language, are in the [glossary](https://docs.botblocker.top/en/glossary/).

= Which external services does BotBlocker use? =

This plugin can connect to the following external services. Some are used only when the related add-on or setting is enabled.

Site owners remain responsible for their own notices, legal basis, retention, and data-subject requests. No plugin can guarantee legal compliance.

= BotBlocker Cloud API =

* Service: [botblocker.top](https://botblocker.top/), [api.botblocker.top](https://api.botblocker.top/), [globus.studio](https://globus.studio/), [api.globus.studio](https://api.globus.studio/)
* Reserve API hosts: `botblocker-security.top`, `wordpress-security.top`
* Purpose: cloud threat intelligence, license and account checks, product and add-on catalog, news, plans, setup materials, support, security notifications.
* Data: request fingerprints (IP address, User-Agent, HTTP headers), site URL, administrator email, license key, plugin version, support message, deactivation feedback. Exact fields depend on the feature.
* When: when the related feature or admin screen is used.
* Terms: [Terms of Service](https://botblocker.top/terms-of-service/)
* Privacy: [Privacy Policy](https://botblocker.top/privacy-policy/)

= Google reCAPTCHA =

* Service: [google.com/recaptcha](https://www.google.com/recaptcha/)
* Purpose: CAPTCHA rendering and verification when configured.
* Data: visitor IP address, reCAPTCHA token, verification response.
* When: when a protected form or challenge with reCAPTCHA is loaded or submitted.
* Terms: [Google Terms](https://policies.google.com/terms)
* Privacy: [Google Privacy Policy](https://policies.google.com/privacy)

= hCaptcha =

* Service: [hcaptcha.com](https://www.hcaptcha.com/)
* Purpose: CAPTCHA rendering and verification when the hCaptcha add-on is enabled.
* Data: visitor IP address, hCaptcha token, verification response.
* When: when a protected form or challenge with hCaptcha is loaded or submitted.
* Terms: [hCaptcha Terms](https://www.hcaptcha.com/terms)
* Privacy: [hCaptcha Privacy Policy](https://www.hcaptcha.com/privacy)

= Cloudflare Turnstile =

* Service: [Cloudflare Turnstile](https://www.cloudflare.com/products/turnstile/)
* Purpose: CAPTCHA rendering and verification when the Turnstile add-on is enabled.
* Data: visitor IP address, Turnstile token, verification response.
* When: when a protected form or challenge with Turnstile is loaded or submitted.
* Terms: [Cloudflare Website Terms](https://www.cloudflare.com/website-terms/)
* Privacy: [Cloudflare Privacy Policy](https://www.cloudflare.com/privacypolicy/)

= Telegram =

* Service: [telegram.org](https://telegram.org/)
* Purpose: optional notifications when the Telegram add-on is configured.
* Data: bot token, chat ID, notification text.
* When: when a configured notification is sent.
* Terms: [Telegram Terms](https://telegram.org/tos)
* Privacy: [Telegram Privacy Policy](https://telegram.org/privacy)

= Pusher =

* Service: [pusher.com](https://pusher.com/)
* Purpose: optional weekly digest and real-time notifications when the Pusher add-on is configured.
* Data: app key, channel name, report payload.
* When: when a configured digest or notification is sent.
* Terms: [Pusher Terms](https://bird.com/legal/terms)
* Privacy: [Pusher Privacy Policy](https://bird.com/legal/privacy)

== Screenshots ==

1. Dashboard with live traffic, blocked attacks and the current protection score
2. Live visitor log with IP, PTR, ASN, country, device, browser and block status
3. Reports and logs with request context, block reasons and traffic charts
4. Rules and IP lists for allow and deny control by IP, network, user agent or path
5. GEO rules with country, ASN and network controls
6. Bot detection checks for automation that pretends to be a browser
7. Rate limiting with Captcha and block thresholds, sliding window and subnet aggregation
8. CAPTCHA challenge page with the hold-to-verify human check
9. Two-Factor Authentication setup for wp-admin roles, with backup codes
10. Hide Admin URL add-on with a custom login endpoint and disabled-login behavior
11. Malware Scanner findings with severity, confidence, file, indicator and action
12. Firewall Export with Apache, nginx, fail2ban and iptables rule downloads
13. Layered protection chain: Early Init, MU-plugin and the main BotBlocker engine
14. Security Headers add-on with CSP, HSTS, permissions and cross-origin controls
15. Speed Up add-on with frontend cleanup and WordPress optimization toggles
16. Telegram add-on for the weekly security report
17. Add-on marketplace with install, update and enable controls
18. Setup Wizard protection levels, with the recommended preset selected
19. System Status checklist with the protection score and active layers

== Changelog ==

= 1.7.15 =
Ignore country headers that do not come from your Cloudflare addresses
Stop writing the plugin version into the protected uploads folder on new installs, where nginx servers can show it to anyone
Add a store mode to Page Cache that excludes shop pages, caps the cache lifespan and checks readiness on e-commerce sites
Add an optional end date for a country block
Add a Background check time limit setting for the challenge page, now 30 seconds by default instead of a fixed 20, so visitors on slow connections are no longer cut off
Run missed scheduled tasks on sites without working WP-Cron in a background request instead of slowing down the request that found them
Warn on the Path rules tab that a short token can also match longer request paths
Stop sending Google Fonts preconnect hints on public pages
Fix installed add-on icons, scripts, styles and images being rejected with 403 by the protected uploads rules
Match IP range rules and trusted proxy ranges typed with a host address, such as 198.51.100.77/24, over the whole network in Early Init, and ignore ranges with an invalid prefix
Match IP range rules typed with a host address, such as 198.51.100.77/24, over the whole network in the early MU block, the same way as the main shield
Show an expired license as Expired instead of Active PRO right after Refresh, and treat it as inactive on PRO-only screens and presets
Report block and challenge responses as not receiving the add-on header set in the effective security headers ability
Make the setup wizard preselect Balanced protection instead of Strong
Show the protection level you picked in the setup wizard summary, with the same names as the level cards

= 1.7.14 =
Keep the admin address hidden from anonymous visitors even when the request carries an admin-hash parameter; only a pending admin e-mail change keeps its confirmation link working
Stop accepting the proxy header from an address BotBlocker does not trust, so a spoofed header can no longer put a visitor into the XML-RPC allowlist
Let Cookie Alert expose its notice configuration and consent-cookie name through a read-only WP Ability, enabled from the add-on settings
Expose Cron Jobs Manager state to automation through a read-only ability
Let Forced Inclusions expose the MU-plugins and drop-ins it manages through a read-only WP Ability, enabled from the add-on settings
Let hCaptcha expose whether both provider keys are configured, plus the selected widget theme and size, through a read-only WP Ability enabled from the add-on settings. It never returns either key
Let HTTPS Protocol expose its redirect, mixed content and proxy trust flags through a read-only WP Ability, enabled from the add-on settings
Let Pusher Digest expose its on/off state, channel, cluster and whether credentials are stored through a read-only WP Ability enabled in its settings. It never returns a credential
Reinstall broken add-ons from the current channel in one click and see the result for each add-on
Let Privileged Session Manager expose the active session count of privileged users through a read-only WP Ability enabled in its settings. It never returns names, addresses or tokens
Let Speed Up expose its performance switches through a read-only WP Ability, enabled from the add-on settings
Let Telegram Notifications expose whether weekly reports are on and the bot token and chat ID are stored through a read-only WP Ability enabled in its settings. It never returns either value
Let Cloudflare Turnstile expose whether both keys are set and its widget theme and size through a read-only WP Ability enabled in its settings. It never returns either key
Show add-ons in the Free vs BotBlocker PRO table on the PRO page: PRO add-ons, each free add-on with its PRO options listed one per row, and the fully free add-ons in one row
Require a PRO license of the matching tier for paid add-ons, which switch off with settings kept when it lapses. Free and freemium add-ons need no license; cards show a Free, Free | Pro or Pro label
Leave HSTS off on a fresh Security Headers activation until the administrator enables it, so the add-on does not duplicate a header the server or CDN already sends
Lock PRO features and add-ons reliably on the exact license expiry date even without background jobs, and give paid features premium, pro or ultimate levels
Stop showing the "Save only stores the keys" warning on the reCAPTCHA v2 page once visitors already see reCAPTCHA v2; offer a switch to the other reCAPTCHA v2 style instead
Move Redis and Memcached into the Cache for visitors checks card and add APCu to the card and Setup Wizard. Check availability before enabling a backend and show a warning when the check fails
Remove deployed runtime files when BotBlocker switches off a failed add-on, so Early Init, Security Headers and Page Cache stop running through those files
Fix add-on installs failing with "Failed to scan extraction directory" on hosts with an unreadable temp folder: packages now unpack in the plugin uploads folder
Check the published SHA-256 checksum of an add-on package before installing or updating it, so a package swapped on the host or CDN is refused. Packages without a checksum install as before
Lock the APCu switch on the Integrations page when APCu is installed but turned off in PHP, and explain how to turn it on
Report the collected no-referer signal in the behavior ability output instead of always returning zero
Allow only one of Redis, Memcached or APCu at a time, so enabling one cache backend turns the others off
Honor "Allow Empty Accept-Language in Verification" in the early bot gate, so the Strong API preset no longer refuses API clients, webhooks and payment callbacks that send no Accept-Language header
Show an invalid JSON error when an uploaded add-on ZIP contains a malformed add-on manifest
Fix Form CAPTCHA to verify a challenge-bound hash instead of static answers, and add a Protected form actions setting that rejects listed forms sent without a token
Rebuild the temporary bans file from the database and raise the missing-files alert when the file lost its signature, instead of leaving every temporary ban quietly inactive
Save an IP or path rule with an empty expiry as a permanent rule and reject a date it cannot read, instead of creating a rule that stops working at once
Generate 4 checksum bytes in license keys instead of one, so a key cannot be forged by brute-forcing 256 candidates offline. Keys already stored stay valid
Report a successful protection switch instead of an execution error, so agents no longer retry a change that already landed

= 1.7.13 =
Add WP Abilities to list, install, update, enable, disable and delete add-ons, with the PRO gate, confirmation tokens, dry-run and rate limiting
Add an Azerbaijani translation of the admin interface, selectable in the language switcher
Add Belarusian interface translation with its own language-switcher entry
Show a live preview of the selected Captcha mode on the Captcha settings page, so you see what visitors get before you save
Add an MCP Abilities shortcut to the dashboard that opens the WP Abilities API panel, where security management, attack analysis and other BotBlocker actions can be published to MCP and AI clients
Add a strict "Trust Only Gateway Endpoints" payment option, off in every preset, that allows the payment bypass only on known gateway paths; custom callback paths may stop working
Turn on Google reCAPTCHA v2 from Integrations in either flow: checkbox only, or checkbox followed by a "Go to website" button
Support right-to-left locales in the admin interface, shield and 2FA pages, HTML email and the anti-spam notice, while IP addresses and user agents stay left to right
Turn Rate Limit and Brute Force protection on or off from the Status card in the sidebar
Make add-on cards show their state at a glance: green for enabled, red for disabled, own accents for updates and conflicts, and a muted dashed style for available ones
Show add-on cards on the Marketplace page by state: enabled first, then installed but disabled, then available to install, sorted by name inside each group
Show the Add-ons shortcut on the dashboard as a large primary tile that lists key add-on features such as early init, admin hiding, malware scanning and page cache
Allow setting the page cache lifespan in minutes, hours or days instead of hours only
Show BotBlocker as a complete security platform in the plugin listing, setup wizard and user guide, with bot filtering as the strongest layer
Send only the frontend header set to cached pages, so a cached answer never gets the looser admin CSP, and refresh the stored set when the header settings change
Send the management-links and Cloud API expiry emails in the site language instead of always in English
Move the setup wizard compatibility check to the last step and test pages as a new visitor sees them, showing why a page failed and asking you to solve the CAPTCHA visitors get
Ask for Google reCAPTCHA keys on the Setup Wizard Captcha step instead of a separate step, and let reCAPTCHA v3 run as an extra check next to any Captcha mode
Fix missing Update button on installed add-on cards when the catalog loads in the background
Reject unknown IP rule values and malformed rows on import, ignore imported read-only flags, and make IPv6 rules round-trip cleanly through export and import
Fix other add-ons' settings pages showing empty while AI Anti-Spam is active
Make default settings and fallbacks match the Balanced preset, so a missing settings row no longer gives stricter rate limits or another CAPTCHA mode than the admin screens show
Allow only network administrators to apply behavior presets on a network-active multisite, since presets write network-wide settings
Block pages show a live unlock countdown for short bans, rounded days or weeks for longer bans, and a message for permanent bans
Fix the missing unlock countdown on the block page for temporary bans
Fix PHP 8.6 deprecation notices from the admin language selector
Return a 403 status instead of an empty 200 response when an early block finds no valid visitor IP address
Make the page cache state ability follow the same rules as the cache, including cookies, URL masks, multisite prefixes and permalink style, and let the purge ability accept a relative path
Update the cleanup schedule when the cache settings are saved, so a shorter lifespan takes effect right away
Fix a WP-CLI sync that left the cache disabled in its config, so pages were stored but never served
Update the cached footer stamp when the site timezone or the date and time format changes
Keep the cache enable switch when settings are saved while the Early Init gate is off, so the cache resumes when the gate is back
Never cache the custom login address configured by the Hide Admin URL add-on, so the login form with its nonce cannot be served from the page cache
Make the page cache use the WordPress mobile detection when it keeps separate mobile pages, so each device gets the variant WordPress would choose
Send the security headers on early cache hits, so a cached page keeps HSTS, CSP, nosniff, Referrer-Policy and the other headers set by BotBlocker and the Security Headers add-on
Update the cache when the site address changes, so a moved site serves its new host and drops pages stored for the old one
Keep timed rule expiries in the site timezone, show the browser time next to it when the zones differ, and default new rules to tomorrow
Keep the selected Rules tab visible on narrow screens when opening a direct link or switching tabs
Fix image uploads failing on WordPress 7.2 when the Security Headers add-on is enabled
Show the add-on CAPTCHA name, such as Cloudflare Turnstile, on the Protection Test page instead of Unknown

= 1.7.12 =
Reject HTML, SVG and other active markup uploads that would run in the site origin
Send the baseline browser-protection headers on allowed pages and on user-enumeration refusals
Add Enable all, Read-only and Disable all buttons to the WordPress abilities page
Add diagnostic abilities that explain BotBlocker decisions, such as request simulation, decision trace, rate limits, fingerprint, geo and cache checks, plus add-on abilities with their own switch
Add an all group to the get-settings ability so a client can read every non-secret setting instead of only the curated groups
Add the Privileged Session Manager add-on to list active sessions of users with selected capabilities under Tools and revoke them one by one, per user or in bulk, with every revoke logged
Show detected CDN and edge-cache providers such as Cloudflare, CloudFront, Fastly, Akamai and Bunny on the Cache tab
Add a "Visitors get in, but are asked to verify too often" reason to the deactivation survey, with a link to set up reCAPTCHA, hCaptcha or Cloudflare Turnstile
Add Auto-trust Verified Edges, on by default, to trust a CDN or proxy edge after repeated verified traffic without creating allow rules
Add administrator abilities for edge identity, stored edge evidence, ban decisions, auto-trust removal and cloud license push, with explicit confirmation on the destructive paths
Add a file limit for the disk cache, active by default and adjustable on the Cache tab, so hosts with an inode limit stay safe; the least recently written entries are removed first
Add Hide PHP Version, on by default, to drop the X-Powered-By header from site, REST and block pages, and send nosniff, same-origin framing and no-referrer headers on REST and 404 responses
Add Hide User Enumeration, on by default: author archives, author feeds and the users REST route answer 404 to anyone who cannot list users, and the users sitemap and oEmbed author names are removed
Turn on Google reCAPTCHA v2 or v3 in one click from Integrations after pasting the keys, and see which check visitors get now
Add the Strong API preset (Strong with empty Accept-Language allowed, user enumeration hidden and reCAPTCHA off), and stop any preset from turning on reCAPTCHA when the site has no reCAPTCHA keys
Add a Clear PTR cache button and a matching ability that reset saved reverse-DNS answers
Add a Test installed headers button that marks redundant header groups and explains why to disable them
Add Medium and Emergency presets: Medium sits between Balanced and Strong, and Emergency (PRO) tightens limits during an attack and restores your settings after six hours unless you change them first
Add a set-setting ability that turns one allow-listed protection switch on or off through the same save path as the settings form, with confirmation, dry run and PRO license checks
Return the reverse-DNS answer in the visitor log and event details abilities
Make the abilities state what they actually did: no reverse-DNS check in the simulator, real ability counters, and only genuinely missing runtime files
Make Balanced (formerly Light) the default for new sites and the setup wizard; it now allows missing Accept-Language, classic proxies, HTTP/1.0 and WooCommerce payment callbacks
Shorten the deactivation survey and give each reason a short follow-up question with a fix to try, such as the setup wizard when settings feel too complex
Update the MCP ability contract to revision 2 with full schema descriptions, consistent field names and stable error codes; scripts that read renamed fields or send removed inputs need updating
Show every enabled ability to MCP clients, including visitor logs and abilities that change rules or settings; access still needs an administrator, and setting PII_OFF to false in wp-config undoes it
Make security presets carry the whole protection set, so switching profiles fully resets the previous one while risky detection options stay off and credentials and 2FA keep their value
Keep PTR/DNS anomaly blocking switched off in every security preset
Stop the PTR/DNS anomaly check from refusing visitors without a reverse DNS record; it now blocks only a reverse name that exists but fails validation
Return each ability error with its own HTTP status (400, 404, 409, 429, 503) instead of the core 500 fallback, and show the current protection state in a set-protection dry run
Stop activation waiting on network requests or replaying migrations after a fresh install, allowlist the server's own public IP, and refresh the BotBlocker server list weekly
Open pending first-time setup on the next admin page when the activation response is lost or activation runs through a command-line tool or hosting installer
Let installed add-ons be turned on and configured without PRO; only installing and updating add-ons needs a license
Stop treating visitors behind a CDN or proxy missing from the Proxy list as fake bots, and stop denying PageSpeed Insights
Stop counting versioned stylesheets and scripts as page views, and keep counting pages whose address query happens to end in .css
Fix database health reporting every table as missing, also on restricted hosts, and load the health score ability on REST and MCP requests
Let read-only abilities run over REST GET without an input object
Show the error when a task run from the Cron page fails instead of treating it as completed
Keep the blue setting highlight visible when reduced motion is enabled
Keep saved toggles when a partial settings form leaves them out instead of switching them off
Answer rejected media uploads with a client error instead of a server error
Fix a fatal error when BotBlocker is activated or deactivated through the WordPress REST API or remote site managers
Show each result and failure reason in the setup wizard compatibility check instead of leaving every row on Checking
Reset an address's rate-limit counter when its IP rule is deleted or all IP rules are cleared, so an unblocked visitor is not throttled again right away
Make the add or update IP rule, set CAPTCHA mode and clear cache abilities require the confirmation token they publish, and declare every required input in the ability schemas
Fix the MCP ability contract: document every confirmation token and parameter, make rule ids family-aware, unify rule fields, reject unknown export groups and label dry runs
Fix the apply-preset ability reporting presets as unavailable on REST and MCP requests
Stop saving failed reverse-DNS lookups and drop the ones already stored, so a crawler is not treated as fake for a day
Stop a solved challenge from exempting visitors from rate limiting; passed visitors are now counted against their own higher Passed Visitor Block and Captcha thresholds
Fix the admin sidebar rating stars so they match the rating shown next to them
Show the Role value in every Proxy rules row instead of leaving the column empty and triggering a DataTables warning on the Rules page
Keep Security Headers from breaking sites with an oversized header block: domains are de-duplicated and size-capped, the admin is warned, and updates apply without an admin visit
Stop block and denied pages from advertising unsafe-url, and every barrier page now sends nosniff, Referrer-Policy and frame-ancestors plus X-Frame-Options regardless of the iframe traffic setting
Stop blocked User-Agents from slipping past the signature list with fullwidth letters, combining marks, homoglyphs, percent or double-percent encoding
Send the Vary Cookie header once on every allowed response, including allowed addresses and verified search engines, when the setting is on

= 1.7.11 =
Mask the Telegram bot token field in the add-on settings
Add WordPress Abilities for health, license, audit, masked event and user views, targeted IP/country/ASN rules, threat-data refresh, export and presets, plus add-on abilities on Integrations
Add a Dashboard Notifications card with PRO tips and active alerts, counted in the admin menu badge
Add the Hide WordPress add-on that removes readme.html and closes the debug.log on Apache and LiteSpeed, with an nginx-aware warning
Add CSP domain management from WordPress Abilities, with confirmation, dry run and per-domain validation
Move the run malware scan and scan results abilities into the Malware Scanner add-on, with their switches in the add-on settings
Fix the endless CAPTCHA loop for visitors who open a site on a hostname other than its configured address, such as the domain without www
Allow blob workers on public pages so the WordPress emoji loader and client-side media features are not blocked by Content-Security-Policy

= 1.7.10 =
Support the WordPress.com platform: Jetpack connections are allowed by default
Let WP-CLI commands run without being blocked by the firewall

= 1.7.9 =
Allow REST API requests that use trusted application passwords
Return a proper REST response for REST API requests blocked by the firewall
Remove data of inactive add-ons when the plugin is uninstalled
Fix several issues in the page cache add-on, including multisite support
UI improvements in the admin area

= 1.7.8 =
Add WordPress Abilities for protection, secure and CAPTCHA modes, IP rules, blocked IPs, recent events, settings, self-test and cache clearing, each with its own toggle, off by default
Load the license from the Cloud with live status
Track 2FA verification per session and enforce it on every site of a multisite network
Fix file cache writes on Windows when the cache file is briefly locked
Load shortcode code only on pages that use BotBlocker shortcodes
Escape debug output

= 1.7.7 =
Enable Freemius licensing by default, with PRO checkout on the PRO page and an already-have-a-license link
Activate any license key through one endpoint and keep the Cloud connection in sync with the Freemius license
Mark expired licenses, turn PRO features off on expiry and title warnings as Expiring Soon
Disconnect from the Cloud when a license ends and reconnect after license activation
Add the Form CAPTCHA (shortcode) add-on
Add the page cache add-on with Early Init cache pass support
Stop WP Fastest Cache from serving cached pages to denied requests
Add a CAPTCHA self-test flow for admin verdicts
Ask what broke and offer a pause instead of deactivating the plugin
Fix Early Init cache pass for visitors allowed by IP rules and apply IP rules to proxy-resolved addresses
Fix Early Init data directory scoping on multisite and stop wp-config rewrites on Windows health checks
Fix Button check fallback text in hCaptcha and Turnstile
Never ban an already allowed IP for a wrong answer
Fix utm_referrer redirect URLs that contain a plain ampersand and keep admin menu screen IDs stable
Fix suspicious hits loss and stop Clear transients from flushing other plugins' transients
Keep cron retries queued by admin-run tasks
Update the antispam add-on and translations

= 1.7.6 =
Add hCaptcha and Cloudflare Turnstile CAPTCHA add-ons
Add Firewall Export add-on
Add APCu object cache support
Add WordPress Abilities API integration for AI assistants and automation
Lock PRO settings when no license is active and add PRO badges
Warn when a security recovery link is used
Send X-Robots-Tag on protected pages to keep block pages out of search results
Malware scanner: finding details, ignore actions, and scheduled scan alerts
Align default behavioral analysis settings with the Strong preset
Show the simple CAPTCHA challenge instead of blocking visitors when a CAPTCHA provider returns an error
Whitelist WooCommerce shop managers
Fix minor bugs and improve stability

= 1.7.5 =
Real-time block alerts now delivered in the background for Pusher and Telegram add-ons
Add-on Tools page extension filters (bbcs_tools_nav_groups / bbcs_tools_tabpanels) for third-party add-ons
Cross-platform add-on packaging with forward-slash ZIP entries
Fix minor bugs and improve stability
Audit log
Add new layer of honeypot

= 1.7.4 =
Speed up admin UI for faster dashboard loading
Add new security options for tighter protection
Add early-stage country blocking at the earliest interception layer
Fix minor bugs and improve stability

= 1.7.3 =
Fix cron reliability on free hosting
Minor bug fixes and improvements.

= 1.7.2 =
Fix minor bugs, improve background task management, optimize for WordPress 7.0.2

= 1.7.1 =
Fix minor bugs

= 1.7 =
Add completely redesigned admin interface with modern multipage layout, KPI cards and command palette integration
Add Toastify notification system
Add new setup wizard
Add new addon marketplace page with one-click install
Add 10 new interface languages: Arabic, Hebrew, Italian, Japanese, Korean, Dutch, Portuguese (Brazil), Swedish, Turkish, Chinese (Simplified) - 17 languages total
Add Behavioral Analysis Engine addon with real-time pattern detection and scoring
Add Cookie Alert addon 
Add Cron Jobs addon
Add Truth Source addon 
Add XMLRPC Tunnel addon 
Add rate limiting system
Add TLS fingerprinting (JA3/JA4) 
Add Telegram Bot integration 
Add hot bans system
Add core rate limit trait
Add malware scanner pre-processor
Add malware truth source verification comparing scanned files against known-good WordPress references
Add HTTPS Protocol addon 
Add short-term bans with configurable duration and automatic expiration
Add session token verification improvements for restricted hosting environments
Add KPI polling with real-time dashboard statistics updates

= 1.6.21 =
Add LLM/AI Crawler Whitelist system with dedicated database, admin management UI, and cloud-synced coverage for OpenAI, Claude, Gemini, Perplexity, and other AI crawlers
Add Daily Summary Statistics pipeline with incremental aggregation for fast multi-day analytics
Add Geo-Blocking - block entire countries from admin dashboard with import/export support
Add DDoS Resilience Mode - HMAC-signed verification responses prevent forged challenge bypass
Add Session Token Verification - cookie-less browser fingerprint for restricted hosting environments
Add Data File Tampering Detection - automatic recovery from corrupted runtime data files
Add Addon Traffic Decision Pipeline - 6 interception points for addons to control visitor flow at each stage
Add Centralized Alert System - admin alerts for cloud connection, ASN database, file integrity, and cache plugin conflicts
Add RKN (Roskomnadzor) IP Blocking - cloud-synced Russian government blocklist with CIDR matching, scheduled auto-update, self-healing, and manual refresh from admin tools
Improve verified crawler coverage - WhatsApp, Bluesky (Cardyb), BingPreview with updated Yandex CIDRs and ASN tokens
Improve multisite support - per-site early init bootstrap generation, addon lifecycle fixes across network sites
Improve compatibility - WordPress Plugin Check compliance, nonce_user_logged_out guard for third-party plugin conflicts, WP-Cron and core update screen bypass

= 1.6.20 =
Add WordPress 7.0 compatibility and Connections support for BotBlocker Security
Fix WordPress 7.0 REST OPTIONS permission checks from wp-admin pages
Add ASN allow, block, dark, and gray rule handling with safer crawler verification
Improve anti-detect checks for critical browser fingerprint mismatch combinations
Fix Geo country rule sanitization and Cloud API contact email validation
Improve plugin update notices when remote changelog data is unavailable

= 1.6.19 =
Add new security rules to block emerging threats with updated ASN coverage
Update coverage for new bots and crawlers
Add coverage for 20+ payment providers in the Payment Gateway Bypass whitelist
Add HEAD request support for security checks and blocking
Fix minor bugs and UI glitches in admin panel
Fix language selection issue
Fix setup wizard issue with some hosting environments
Update translation files

= 1.6.18 =
Add new ASN database with auto-update
Add Payment Gateway Bypass: dedicated whitelist for legitimate payment callbacks (webhooks, IPN, postbacks) so checkout notifications are never blocked
Add auto-detection for 25+ e-commerce platforms (WooCommerce, EDD, SureCart, MemberPress, RCP, PMPro, Give, Dokan, WCFM, CartFlows, FunnelKit, etc.)
Add built-in coverage for 30+ payment providers: Stripe, PayPal, Mollie, Adyen, Braintree, Square, Razorpay, CloudPayments, WayForPay, LiqPay, Fondy, PayU, Klarna, Paystack, Flutterwave, GoCardless, Paddle, Authorize.Net, 2Checkout and more
Add new "Payment Gateways" tab in Advanced Settings

= 1.6.17 =
Fix third-party library compatibility issues affecting some hosting environments
Fix minor bugs and plugin incompatibilities with popular WordPress plugins
Improve legacy browser support
Improve Security Headers addon with stricter defaults and additional directives
Improve shared hosting compatibility with enhanced environment detection and fallback logic
Improve statistics and reporting 
Add updated ASN tables
Add cookie diagnostics tool
Add cache compatibility
Update vulnerability signature database
Update translation files

= 1.6.16 =
Add new CAPTCHA mode: Silent Auto-Verify - real users pass automatically with zero interaction, bots see "Access denied"
Add Silent Auto-Verify as the new recommended default in the setup wizard
Add Security Headers addon support (HSTS, CSP, X-Frame-Options, Permissions-Policy - coming soon to the addon marketplace)
Add updated LLM and AI bot whitelist
Add improved ASN validation with extended provider database and stricter hosting/VPN detection
Add improved PTR record verification with multi-resolver fallback for more accurate fake-crawler detection
Add cache compatibility for Swift Performance, Cache Enabler, and Starter Templates caching
Fix CAPTCHA challenge token race condition in extended secure mode (SECURE_MODE_FULL)
Fix GD library fallback - now correctly falls back to Simple Button (mode 0) instead of Color Buttons when GD and reCAPTCHA are both unavailable
Fix CAPTCHA timeout handling for Silent Auto-Verify mode to prevent potential redirect loops
Fix 2FA backup code validation edge case on PHP 8.5
Improve challenge token security with mode-specific transient TTL (1 hour for Silent Auto-Verify)
Improve silent mode retry logic with sessionStorage-based counter surviving page reloads
Improve setup wizard UI - removed duplicate "Recommended" badge from Image Recognition
Update translation files

= 1.6.15 =
Add multisite support
Add LLM whitelist for trusted crawlers and services
Add new security rules to block emerging threats
Add compatibility improvements for WordPress 6.9.4
Fix minor bugs and UI glitches in admin panel
Update translation files

= 1.6.14 =
Add automatic DDoS protection service compatibility (DDoS-Guard, Stormwall, etc.)
Add docs/DDOS-COMPATIBILITY.md documentation
Update cache compatibility layer
Update 2FA libraries
Update translation files

= 1.6.13 =
Improve support for shared hosting environments with dynamic self-IP detection and allowlist management
Improve statistics sammary generation
Update browser detection
Update OS detection
Add privacy readme file
Update translation files

= 1.6.12 =
Add new mode of image CAPTCHA: Image Delivery Mode (for high-traffic sites with caching)
Improve compatibility with Firefox and Safari browsers
Fix minor issues with CAPTCHA rendering in some environments
Fix lagacy mode of Image CAPTCHA
Update translation mode

= 1.6.11 =
Add new captcha type: hold button
Add cache compatibility layer: no-cache headers, DONOTCACHEPAGE, MU-phase cookie check
Add Vary: Cookie header option (Settings → Cookies → Cache Compatibility)
Add cache plugin incompatibility detection and admin alerts
Add docs/CACHE-COMPATIBILITY.md with Nginx, Varnish, Apache, Cloudflare config examples
Add new security rules to block emerging threats
Import data security improvements
Update libraries and dependencies
Improve translation files
Fix minor bugs

= 1.6.10 =
Fix captcha verification issue in some environments
Fix minor UI glitches in admin panel
Add OpenAI, Claude, and Gemini user agent detection

= 1.6.9 =
Add 2FA support for admin users
Add setup wizard improvements
Add PRO features
Fix performance issue in some environments
Improve translation files
Update libraries
Update admin CSS styles

= 1.6.8 =
Fix cookie setting issue in some environments
Fix minor UI glitches in admin panel
Fix translation string issues

= 1.6.7 =
Add extended secure mode
Fix gauge chart rendering issue in some environments
Add missing translation strings
Add PHP 8.5 compatibility improvements

= 1.6.6 =
Fixed issue with cloud status page description not displaying correctly.
Fixed minor UI glitches in admin panel.
Add compatibility improvements for WordPress 6.9
Improved translation files.

= 1.6.5 =
Minor bug fixes and improvements. Enhanced compatibility with WordPress 6.8

= 1.6.4 =
Improved compatibility with various hosting environments. Minor bug fixes and performance optimizations.

= 1.6.3 =
Bug fixes and improvements. Plugin now uses upload directory for better compatibility.

= 1.6.2 =
Major update: migrated to Chart.js for faster statistics rendering. Updated libraries and fixed minor bugs.

= 1.6.1 =
Maintenance release with bug fixes, updated libraries, and license improvements.

= 1.6.0 =
Significant performance improvements and extended detection layers for enhanced security.

= 🤝 Trusted by =

* 3,000+ active installations
* Translated into all supported languages
* Tested up to WordPress 7.2 and PHP 8.5
* Developed and maintained by GLOBUS.studio

> "Replaced two security plugins and a CAPTCHA plugin with one. Site is faster and the spam stopped overnight." - WordPress.org user

**BotBlocker Security - Complete security platform for your WordPress site.**
