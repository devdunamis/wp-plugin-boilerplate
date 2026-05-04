=== WP Plugin Boilerplate ===
Contributors: devdunamis
Tags: boilerplate, plugin development, scaffolding, webhooks, rest
Requires at least: 6.0
Tested up to: 6.6
Requires PHP: 8.0
Stable tag: 1.0.0
License: MIT
License URI: https://opensource.org/licenses/MIT

An opinionated starting point for serious WordPress plugins. Native APIs, prepared statements, capability checks, idempotent webhooks, schema migrations.

== Description ==

This is the structure I reach for whenever I start a new custom plugin — distilled from production work across multiple WordPress SaaS platforms.

It's not a framework. It's a set of opinions, expressed as code, about how a WordPress plugin should be organized when it has to do real work and run reliably in production.

What's included:

* Versioned schema migrations (idempotent, runs on admin_init)
* `$wpdb` wrapper that forces prepared statements
* HMAC-SHA512 webhook handler with idempotency at the schema layer
* WP-Cron jobs structured for safety under concurrent execution
* Capability-gated admin pages
* Zero external dependencies — no Composer, no npm, no build step

== Installation ==

1. Clone or download into `wp-content/plugins/`
2. Find-and-replace identifier prefixes (see README.md)
3. Activate

== Changelog ==

= 1.0.0 =
* Initial release.
