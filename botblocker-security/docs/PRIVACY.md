# Privacy Policy

**Plugin:** BotBlocker Security - Firewall & Bot Protection
**Effective date:** 2026-03-05
**Last updated:** 2026-03-05

---

## 1. Visitor Data

BotBlocker processes limited **technical request data** needed for security: IP address, HTTP headers, User-Agent string, and protocol metadata. This data can be personal data under applicable law.

Most analysis is local. When the optional Cloud Threat Intelligence feature is enabled by the site administrator, request fingerprints are sent to the BotBlocker API for reputation scoring (see Section 3). The plugin is designed to minimize the data it processes, but site owners remain responsible for legal basis, notices, retention, and data-subject requests.

## 2. Site Administrator Data

BotBlocker may transmit the following data to the BotBlocker cloud service (`botblocker.top`):

| Data point | Purpose |
|---|---|
| Site administrator email address | Delivery of critical security advisories, vulnerability disclosures, and plugin update notifications |
| Site URL | Identification of the installation for support and security alert context |

The plugin may send this data for the purposes above.

No other administrator personal data is intentionally collected or transmitted.

## 3. Cloud Threat Intelligence (Optional)

When Cloud Threat Intelligence is enabled, request fingerprints (IP address, User-Agent, HTTP headers) are sent to the BotBlocker API for real-time reputation scoring. These values can be personal data. They are used solely for threat classification. For IPv4 country fallback, the IP address may be sent to ip2c.org.

## 4. Third-Party Services

BotBlocker can integrate with the following external services:

* **Google reCAPTCHA** (v2 / v3) - subject to the [Google Privacy Policy](https://policies.google.com/privacy)
* **hCaptcha** - subject to the [hCaptcha Privacy Policy](https://www.hcaptcha.com/privacy) and [Terms](https://www.hcaptcha.com/terms)
* **Cloudflare Turnstile** - subject to the [Cloudflare Privacy Policy](https://www.cloudflare.com/privacypolicy/) and [Website Terms](https://www.cloudflare.com/website-terms/)
* **ip2c.org** (IPv4 country fallback) - subject to the [ip2c.org Privacy Policy](https://about.ip2c.org/#privacygdpr)
* **BotBlocker Cloud API** (`botblocker.top`, `api.botblocker.top`, `globus.studio`, `api.globus.studio`) - operated by the plugin author
* **Freemius** (licensing, checkout, and account management) - subject to the [Freemius Privacy Policy](https://freemius.com/privacy/) and [Terms](https://freemius.com/terms/)
* **Telegram** (optional notifications) - subject to the [Telegram Privacy Policy](https://telegram.org/privacy)
* **Pusher** (optional notifications) - subject to the [Pusher Privacy Policy](https://bird.com/legal/privacy) and [Terms](https://bird.com/legal/terms)
* **GLOBUS AI** (optional anti-spam analysis) - subject to the [GLOBUS Privacy Policy](https://globus.studio/privacy-policy/) and [Terms](https://globus.studio/terms-of-use/)
* **Google Fonts** (admin setup screens and front-end preconnect) - subject to the [Google Privacy Policy](https://policies.google.com/privacy)

Services are used for the features described above. This list covers the services the plugin is designed to call. A current list with data fields and legal links is maintained in `docs/third-party.md`.

## 5. Data Retention

* **Security logs** (IP, User-Agent, block reason) are stored locally in the WordPress database. Retention period is configurable by the administrator.
* **Administrator email and site URL** sent for security notifications are stored on the BotBlocker cloud service and retained for as long as the subscription is active.

## 6. Opt-Out & Data Removal

* The administrator may opt out of security notifications at any time by contacting **support@botblocker.top**.
* Upon plugin uninstallation (deletion via WordPress), all locally stored data - including logs, settings, and activation flags - is permanently removed.

## 7. Legal Basis Considerations (GDPR)

Site owners determine the legal basis for their processing. Security processing may rely on legitimate interests where the controller's assessment supports it. BotBlocker provides settings for data minimization, retention, and optional Cloud features; it does not make that assessment for the site owner.

## 8. CCPA Considerations

BotBlocker does not sell personal information. The plugin does not use visitor data for advertising. Site owners remain responsible for CCPA notices, opt-out requests, service-provider terms, and verification. This section describes plugin behavior; it is not a guarantee that a site is compliant.

## 9. Contact

For privacy-related questions or data removal requests:

* **Email:** support@botblocker.top
* **Web:** https://botblocker.top/contacts/
