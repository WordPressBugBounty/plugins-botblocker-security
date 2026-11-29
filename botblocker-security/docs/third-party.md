
== Third-Party Libraries ==

BotBlocker Security uses the following open-source libraries (thank you to the authors):

* DataTables 2.1.4 with Buttons 3.1.1, FixedHeader 4.0.1, Responsive 3.0.2 - [https://datatables.net/](https://datatables.net/)
* JSZip 3.10.1 (bundled with DataTables) - [https://github.com/Stuk/jszip](https://github.com/Stuk/jszip)
* jsVectorMap 3.1.0 (jVectorMap) - [https://github.com/alex-pex/jvectormap](https://github.com/alex-pex/jvectormap)
* jsVectorMap world.js 3.1.0 (enqueued) - [https://github.com/alex-pex/jvectormap](https://github.com/alex-pex/jvectormap)
* jsVectorMap world-merc.js 3.1.0 (bundled, not enqueued) - [https://github.com/alex-pex/jvectormap](https://github.com/alex-pex/jvectormap)
* MobileDetect 3.74.3 - [https://github.com/serbanghita/Mobile-Detect/tree/3.74.x](https://github.com/serbanghita/Mobile-Detect/tree/3.74.x)
* MobileDetect 4.8.10 - [https://github.com/serbanghita/Mobile-Detect/tree/4.8.x](https://github.com/serbanghita/Mobile-Detect/tree/4.8.x)
* SypexGeo PHP 8 port (based on 2.2.3) - [https://github.com/GLOBUS-studio/SypexGeo](https://github.com/GLOBUS-studio/SypexGeo)
* Chart.js 4.5.0 - [https://www.chartjs.org/](https://www.chartjs.org/)
* Toastify JS 1.12.0 - [https://github.com/apvarun/toastify-js](https://github.com/apvarun/toastify-js)
* Font Awesome Free 6.7.2 - [https://fontawesome.com/](https://fontawesome.com/)
* Google2FA 8.x (PHP below 8.1) and 9.x (PHP 8.1+) - [https://github.com/antonioribeiro/google2fa](https://github.com/antonioribeiro/google2fa)
* Constant Time Encoding (bundled with Google2FA 8.x/9.x) - [https://github.com/paragonie/constant_time_encoding](https://github.com/paragonie/constant_time_encoding)

Note: the enqueued DataTables bundle is 2.1.4. The readable copy `admin/js/datatables/datatables.js` reports 2.3.4. Align both versions before release.

== External services ==

This plugin can connect to the following external services. Some are used only when the related add-on or setting is enabled.

**BotBlocker Cloud API**

* Service: [botblocker.top](https://botblocker.top/), [api.botblocker.top](https://api.botblocker.top/), [globus.studio](https://globus.studio/), [api.globus.studio](https://api.globus.studio/)
* Fallback API hosts: `botblocker-security.top`, `wordpress-security.top`
* Purpose: cloud threat intelligence, license and account checks, product and add-on catalog, news, plans, setup materials, support, security notifications.
* Sends: request fingerprints (IP address, User-Agent, HTTP headers), site URL, administrator email, license key, plugin version, support message, deactivation feedback. Exact fields depend on the feature.
* When: when the related feature or admin screen is used.
* Terms: [https://botblocker.top/terms-of-service/](https://botblocker.top/terms-of-service/)
* Privacy: [https://botblocker.top/privacy-policy/](https://botblocker.top/privacy-policy/)

**Google reCAPTCHA**

* Service: [https://www.google.com/recaptcha/](https://www.google.com/recaptcha/)
* Purpose: CAPTCHA rendering and verification when configured.
* Sends: visitor IP address, reCAPTCHA token, verification response.
* When: when a protected form or challenge with reCAPTCHA is loaded or submitted.
* Terms: [https://policies.google.com/terms](https://policies.google.com/terms)
* Privacy: [https://policies.google.com/privacy](https://policies.google.com/privacy)

**hCaptcha**

* Service: [https://www.hcaptcha.com/](https://www.hcaptcha.com/)
* Purpose: CAPTCHA rendering and verification when the hCaptcha add-on is enabled.
* Sends: visitor IP address, hCaptcha token, verification response.
* When: when a protected form or challenge with hCaptcha is loaded or submitted.
* Terms: [https://www.hcaptcha.com/terms](https://www.hcaptcha.com/terms)
* Privacy: [https://www.hcaptcha.com/privacy](https://www.hcaptcha.com/privacy)

**Cloudflare Turnstile**

* Service: [https://www.cloudflare.com/products/turnstile/](https://www.cloudflare.com/products/turnstile/)
* Purpose: CAPTCHA rendering and verification when the Turnstile add-on is enabled.
* Sends: visitor IP address, Turnstile token, verification response.
* When: when a protected form or challenge with Turnstile is loaded or submitted.
* Terms: [https://www.cloudflare.com/website-terms/](https://www.cloudflare.com/website-terms/)
* Privacy: [https://www.cloudflare.com/privacypolicy/](https://www.cloudflare.com/privacypolicy/)

**ip2c.org**

* Service: [https://ip2c.org/](https://ip2c.org/)
* Purpose: country lookup fallback for IPv4 addresses.
* Sends: visitor IP address.
* When: when local and cloud country lookup does not return a result.
* Terms: not published separately; see [https://about.ip2c.org/](https://about.ip2c.org/)
* Privacy: [https://about.ip2c.org/#privacygdpr](https://about.ip2c.org/#privacygdpr)

**Freemius**

* Service: [https://freemius.com/](https://freemius.com/)
* Purpose: licensing, checkout, and account management.
* Sends: license and account data, site URL, plugin version, email address.
* When: when licensing, checkout, or account features are used.
* Terms: [https://freemius.com/terms/](https://freemius.com/terms/)
* Privacy: [https://freemius.com/privacy/](https://freemius.com/privacy/)

**Telegram**

* Service: [https://telegram.org/](https://telegram.org/)
* Purpose: optional notifications when the Telegram add-on is configured.
* Sends: bot token, chat ID, notification text.
* When: when a configured notification is sent.
* Terms: [https://telegram.org/tos](https://telegram.org/tos)
* Privacy: [https://telegram.org/privacy](https://telegram.org/privacy)

**Pusher**

* Service: [https://pusher.com/](https://pusher.com/)
* Purpose: optional weekly digest and real-time notifications when the Pusher add-on is configured.
* Sends: app key, channel name, report payload.
* When: when a configured digest or notification is sent.
* Terms: [https://bird.com/legal/terms](https://bird.com/legal/terms)
* Privacy: [https://bird.com/legal/privacy](https://bird.com/legal/privacy)

**GLOBUS AI WebSocket**

* Service: [https://ai.globus.studio/](https://ai.globus.studio/)
* Purpose: optional anti-spam analysis when the AI anti-spam add-on is configured.
* Sends: comment text, language, API key.
* When: when a comment is checked by the configured anti-spam add-on.
* Terms: [https://globus.studio/terms-of-use/](https://globus.studio/terms-of-use/)
* Privacy: [https://globus.studio/privacy-policy/](https://globus.studio/privacy-policy/)

**Google Fonts**

* Service: [https://fonts.google.com/](https://fonts.google.com/)
* Purpose: font loading for admin setup screens and a front-end preconnect.
* Sends: standard browser and connection data.
* When: when the setup screen loads, or when the preconnect is sent.
* Terms: [https://developers.google.com/fonts/terms](https://developers.google.com/fonts/terms)
* Privacy: [https://policies.google.com/privacy](https://policies.google.com/privacy)

Site owners remain responsible for their own notices, legal basis, retention, and data-subject requests. No plugin can guarantee legal compliance.
