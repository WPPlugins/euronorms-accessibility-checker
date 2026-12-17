=== EuroNorms Accessibility Checker ===
Contributors: euronorms
Tags: accessibility, wcag, eaa, a11y, european accessibility act
Requires at least: 6.4
Tested up to: 7.2
Stable tag: 1.0.0
Requires PHP: 8.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Monitor WCAG 2.1/2.2 and European Accessibility Act compliance. Automated audits, violation tracking, and accessibility statements.

== Description ==

**EuroNorms Accessibility Checker** helps European website owners monitor accessibility compliance under the European Accessibility Act (EAA / Directive 2019/882) and WCAG 2.1/2.2.

Unlike overlay widgets that add a toolbar on top of your site, this plugin performs real automated audits against the EN 301 549 standard and helps you generate the legally required accessibility statement.

= What This Plugin Does =

* **Automated WCAG audits** — Scans your site using the axe-core engine and reports violations mapped to both WCAG 2.1 criteria and EN 301 549 clauses.
* **Accessibility statement generator** — Creates a versioned, dated accessibility statement following the structure required by EN 301 549 Annex C, published at a public URL on your site.
* **Violation tracking** — Each issue includes the affected WCAG criterion, severity level, the HTML element causing the problem, and how to fix it.
* **Regression detection** — Optional weekly or monthly scheduled scans detect when accessibility degrades after content or design changes, with email alerts.

= Why Not an Overlay? =

Accessibility overlay widgets (contrast toggles, font size adjusters) do not produce real compliance. They cannot detect missing alt text, broken heading hierarchies, keyboard traps, or ARIA misuse. Some overlay vendors have faced legal action for misleading compliance claims.

This plugin takes a different approach: it diagnoses the actual issues so you can fix them at the source. The accessibility statement it generates documents your process of continuous improvement — which is what an inspector or auditor actually asks for.

= What Automated Testing Covers =

Automated tools like this one can detect approximately 30–50% of WCAG success criteria. The remaining criteria require manual testing with assistive technologies and users with disabilities. This plugin clearly identifies which issues it found automatically and recommends professional review for complete conformance.

= Scans run on the EuroNorms.eu service =

Every feature of this plugin is available to every user. The scans themselves run on the EuroNorms.eu servers, and the service applies the limits of your EuroNorms.eu account: a free account receives the first 20 issues of each scan and can request up to 3 scans per hour; paid accounts receive every issue and can request more scans per hour. Scheduled scans count like manual scans. See [euronorms.eu/pricing](https://euronorms.eu/pricing).

== Installation ==

1. Upload the `euronorms-accessibility-checker` folder to `/wp-content/plugins/`, or install directly from the WordPress plugin directory.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **EAA Accessibility → Settings** and enter your API key. You can get a free key at [euronorms.eu](https://euronorms.eu).
4. Click **Test Connection** to verify the API key works.
5. Go to **EAA Accessibility → Dashboard** and click **Scan Now** to run your first audit.

== External Service ==

This plugin connects to the **EuroNorms.eu API** ([https://euronorms.eu/api](https://euronorms.eu/api)) to perform accessibility scans and generate accessibility statements.

**What data is sent:**

* Your website URL and the URLs of the pages being scanned.
* Accessibility statement form data (organization name, contact information, compliance status).

**What data is NOT sent:**

* No user credentials, passwords, or personal data from your visitors.
* No WordPress admin credentials or site content beyond the URLs.

**When data is sent:**

The plugin makes no requests before you provide an API key. After that, it contacts the EuroNorms.eu API only:

* when you test the connection on the Settings page;
* when you click **Scan Now**;
* when a scheduled scan runs, if you set **Scan Frequency** to Weekly or Monthly (the default is Manual only, which schedules nothing);
* when you generate an accessibility statement.

While a scan is running, the plugin also asks the API for that scan's status and results until it finishes.

* [Terms of Service](https://euronorms.eu/terms)
* [Privacy Policy](https://euronorms.eu/privacy)

== Frequently Asked Questions ==

= Does this plugin make my site fully EAA compliant? =

No. No automated tool can guarantee full compliance with the European Accessibility Act. Automated scanning detects approximately 30–50% of WCAG issues. Full conformance requires manual expert review and testing with assistive technologies. This plugin helps you identify automatically detectable issues, track your progress, and document your due diligence.

= Does an accessibility widget/overlay make me compliant? =

No. Overlay widgets add a toolbar to your site but do not fix the underlying code. They cannot remediate missing alt text, broken navigation, keyboard traps, or semantic HTML issues. Some overlay vendors have faced regulatory action for misleading compliance claims. Fix the actual issues instead.

= What is an accessibility statement and why do I need one? =

Under the European Accessibility Act and EN 301 549, organizations must publish an accessibility statement on their website. This document describes the conformance status, lists known issues, provides a feedback mechanism for users with disabilities, and references the applicable enforcement procedure. This plugin generates a statement following the structure in EN 301 549 Annex C.

= Do I need an API key? =

Yes. The scans run on the EuroNorms.eu service, which needs an account. Create a free account at [euronorms.eu](https://euronorms.eu) to get your API key.

= Does this work with WordPress multisite? =

The plugin works on individual sites within a multisite network. Network-wide activation is not currently supported.

= What PHP and WordPress versions are required? =

PHP 8.1 or higher and WordPress 6.4 or higher.

== Screenshots ==

1. Dashboard showing compliance score, issue severity breakdown, and last scan status.
2. Scan results table with WCAG criteria, EN 301 549 clauses, and severity indicators.
3. Accessibility statement form with organization details and compliance status.
4. Settings page with API key configuration and connection test.

== Changelog ==

= 1.0.0 =
* Initial release.
* Automated WCAG 2.1/2.2 scanning via EuroNorms.eu API.
* Violation display with EN 301 549 clause mapping.
* Accessibility statement generator following EN 301 549 Annex C.
* Scheduled scans with WP-Cron.
* Email regression alerts.
* Full keyboard navigation and screen reader support in admin UI.

== Upgrade Notice ==

= 1.0.0 =
Initial release. Install, add your API key from euronorms.eu, and run your first accessibility scan.
