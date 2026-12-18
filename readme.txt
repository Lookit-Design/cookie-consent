=== Lookit Cookie Consent ===
Contributors: lookitdesign
Tags: cookie, consent, iubenda, gdpr, ccpa
Requires at least: 5.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A customizable cookie consent popup that records consent to the iubenda Consent Database.

== Description ==

A lightweight, customizable cookie consent popup that records consent directly to iubenda's Consent Database REST API, so you do not need iubenda's own front-end banner. Configure everything from Settings, Cookie Consent in your WordPress admin.

Features:
* Customizable body text (HTML supported)
* Customizable button labels
* Three display styles: Panel, Small card, and Corner pill
* Brand color pickers (accent, background, text)
* Optional logo image
* Configurable cookie duration
* Records consent to the iubenda Consent Database
* Sends each visitor's choice to Google Consent Mode v2, Microsoft Clarity (Consent API v2) and Matomo (cookie consent), with a denied-by-default state before any tag loads
* Keyboard accessible (Escape = reject)
* Mobile responsive
* Admin preview button

== External Services ==

This plugin connects to the iubenda Consent Database API (https://www.iubenda.com) to record each visitor's cookie consent choice. When a visitor accepts or rejects cookies, the plugin sends their consent choice, their granular preference selections, a subject identifier, and their IP address to iubenda using the public API key you configure in the plugin settings. No data is sent until a visitor interacts with the consent popup, and nothing is sent if no iubenda key is configured.

* Service: iubenda Consent Database (https://www.iubenda.com)
* Data sent: consent choice, granular preferences, subject ID, and IP address
* When: when a visitor accepts or rejects cookies in the popup
* Terms of Service: https://www.iubenda.com/en/terms-and-conditions
* Privacy Policy: https://www.iubenda.com/privacy-policy/

== Installation ==

1. Upload the `lookit-cookie-consent` folder to `/wp-content/plugins/`
2. Activate the plugin in WordPress Admin, Plugins
3. Go to Settings, Cookie Consent to configure
4. Add your iubenda public API key in the settings to enable consent recording

== Changelog ==

= 3.3.0 =
* New "Consent signals" settings (all on by default): send Google Consent Mode v2, Microsoft Clarity Consent API v2 and Matomo cookie consent signals.
* Prints a denied-by-default consent state early in the page head (or the visitor's saved choice for returning visitors), before analytics and ad tags load.
* Every choice (Accept all, Reject all, Save and continue, Escape, or a later change) updates Google, Clarity and Matomo. Changing from granted to denied withdraws consent.
* Fires a "lookit_cc_consent" DOM event on document with the visitor's choice, for other scripts to listen to.
* Optional Clarity CMP source ID field.
* The visitor's choice is saved and applied immediately, then recorded to the iubenda Consent Database in the background. A record that fails is retried on the next page load (up to 3 times), so a failed call no longer brings the popup back or switches tracking tools back to no consent.
* Settings descriptions note that each signal is safe to leave on: it has no effect on a site that does not use that tool.
* Matomo cookie consent (on by default): Matomo tracks without cookies until the visitor allows measurement, then remembers consent for the plugin's cookie duration; withdrawing consent removes Matomo's cookies.
* The settings screen now shows the current plugin version.
* Tested up to WordPress 7.2.
* Upgrading from an older version keeps the consent signals on. Before this fix, the one-time settings migration re-saved older settings without the new signal keys, which switched all three signals off.
* Includes the v3.2.3 WP Rocket fix, which was released as a zip but never added to GitHub: the popup's inline style blocks (lookit-cc-critical, lookit-cc-styles) are excluded from WP Rocket "Remove Unused CSS" via the rocket_rucss_inline_atts_exclusions filter, so the popup no longer renders unstyled in the footer.

= 3.2.2 =
* Set the Secure flag on the consent cookie over HTTPS, and require manage_options before rendering the settings screen.

= 3.2.1 =
* Plugin Check compliance pass: unified the text domain to the plugin slug, added a Text Domain header, escaped all front-end output, added wp_unslash()/sanitization to all input, switched to wp_safe_redirect(), guarded debug logging behind WP_DEBUG_LOG, added an External Services disclosure, aligned the readme name with the plugin header, and set Tested up to 7.0.

= 3.2.0 =
* New "Display Style" setting with three layouts: Panel (full popup, default), Small card (compact, stacked buttons), and Corner pill (minimal one-line strip that expands to the full card via the Customize link).
* Card and pill styles reuse the existing consent + iubenda recording logic, only the layout changes. Sale/sharing/targeted-advertising toggles stay hidden behind "Customize" in all styles.
* Existing installs are unaffected: display style defaults to Panel.

= 1.0.0 =
* Initial release
