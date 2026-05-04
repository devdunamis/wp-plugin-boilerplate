# wp-plugin-boilerplate

> An opinionated starting point for serious WordPress plugins. Native APIs, prepared statements, capability checks, idempotent webhooks, schema migrations. No build pipeline. No frameworks.

This is the structure I reach for whenever I start a new custom plugin — distilled from production work across [ChurchVault](https://dunamiscodevisuals.com/work/churchvault.html), [Vault Core](https://dunamiscodevisuals.com/work/vaultcore.html), and [Kisses & Huggs Club](https://dunamiscodevisuals.com/work/khc.html).

It's not a framework. It's a set of opinions, expressed as code, about how a WordPress plugin should be organized when it has to do real work — handle payments, manage tenants, run cron jobs, expose REST endpoints — and run reliably in production.

## What's in here

```
wp-plugin-boilerplate/
├── plugin.php              # Plugin header + bootstrap
├── includes/
│   ├── class-installer.php # Schema migrations, versioned
│   ├── class-database.php  # $wpdb wrappers, prepared by default
│   ├── class-rest.php      # REST routes with HMAC verification
│   ├── class-cron.php      # WP-Cron jobs, idempotent
│   ├── class-admin.php     # Admin menu, capability-gated
│   └── helpers.php         # Small pure functions
├── assets/
│   ├── admin.css
│   └── admin.js
├── readme.txt              # WordPress.org-style readme
├── LICENSE                 # MIT
└── README.md               # This file
```

## Engineering principles, expressed in code

### 1. The database is the guard, not the application

Every constraint that *must* hold is enforced at the schema layer. Composite UNIQUE keys for idempotency, foreign-key-style indexes, NOT NULL where it matters. Application code can be naive; the database refuses bad data.

```php
// includes/class-installer.php
CREATE TABLE {$wpdb->prefix}wpb_events (
  event_id      INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  external_ref  VARCHAR(64) NOT NULL,
  event_type    VARCHAR(40) NOT NULL,
  payload       LONGTEXT NOT NULL,
  processed_at  DATETIME DEFAULT NULL,

  -- The line that does the real work:
  -- A second insert with the same (ref, type) fails atomically.
  UNIQUE KEY uniq_event_ref (external_ref, event_type)
);
```

### 2. Every $wpdb call is prepared

There is no acceptable reason to concatenate user input into SQL. Ever. The boilerplate's `Database` class wraps `$wpdb` and forces prepared statements at the type system level — you cannot accidentally bypass it.

```php
// includes/class-database.php
public function get_rows( string $sql, array $args = [] ): array {
    if ( ! empty( $args ) ) {
        $sql = $this->wpdb->prepare( $sql, ...$args );
    }
    return $this->wpdb->get_results( $sql, ARRAY_A ) ?: [];
}
```

### 3. Webhooks are idempotent by default

Webhook handlers receive payloads under unreliable network conditions — duplicates happen. The boilerplate handles this by writing to an event-log table first (which rejects duplicates at the schema layer) and only processing if the insert succeeded.

```php
// includes/class-rest.php
public function handle_webhook( WP_REST_Request $req ): WP_REST_Response {
    $signature = $req->get_header( 'x-signature' );
    $body      = $req->get_body();

    // 1. Verify HMAC signature
    if ( ! $this->verify_signature( $body, $signature ) ) {
        return new WP_REST_Response( [ 'error' => 'invalid signature' ], 401 );
    }

    // 2. Try to log — fails atomically if duplicate
    $logged = $this->db->insert_ignore( 'wpb_events', [
        'external_ref' => $payload['id'],
        'event_type'   => $payload['type'],
        'payload'      => wp_json_encode( $payload ),
    ] );

    if ( ! $logged ) {
        // Already seen this event. Acknowledge but skip.
        return new WP_REST_Response( [ 'status' => 'duplicate' ], 200 );
    }

    // 3. Process
    do_action( 'wpb_webhook_event', $payload );

    return new WP_REST_Response( [ 'status' => 'ok' ], 200 );
}
```

### 4. Schema migrations are versioned and idempotent

The plugin tracks its own schema version in `wp_options`. On every admin page load, the installer checks the version and runs any missing migrations in order. Plugin can be activated, deactivated, and reactivated freely. Updates are deploy-safe.

### 5. Capability checks at every privileged surface

Admin pages, REST routes, AJAX handlers — every one of them checks `current_user_can()` or its REST equivalent before doing anything. Defense in depth is the only correct posture.

### 6. No build pipeline. No framework. No lock-in.

Vanilla PHP, vanilla JS where needed, native WordPress APIs end-to-end. Every change is a file edit. The plugin will run on any WordPress 6.x install on PHP 8+, today and three years from now, without dependency rot.

## How to use this

```bash
git clone https://github.com/devdunamis/wp-plugin-boilerplate.git my-plugin
cd my-plugin

# Find-and-replace these strings across the codebase:
#   wpb_           → your_plugin_prefix_
#   WPB_           → YOUR_PLUGIN_PREFIX_
#   wp-plugin-boilerplate → your-plugin-name
#   WP_Plugin_Boilerplate → Your_Plugin_Name
```

Then upload to `wp-content/plugins/` and activate.

## License

MIT — use it, fork it, ship with it. Attribution appreciated but not required.

## About

Built and maintained by [Dunamis Okunowo](https://dunamiscodevisuals.com) — a solo WordPress engineer based in Ibadan, Nigeria, working on production SaaS platforms for African and global clients.

📧 [dev@dunamiscodevisuals.com](mailto:dev@dunamiscodevisuals.com)
🌐 [dunamiscodevisuals.com](https://dunamiscodevisuals.com)
🐦 [LinkedIn](https://www.linkedin.com/in/pastordunamis/)
