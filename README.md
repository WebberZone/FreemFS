# FreemFS – Freemius integration for FreeScout

FreemFS shows a customer’s Freemius licenses and subscriptions in the FreeScout conversation sidebar. You can check which plan they bought, whether it renews and how many sites they’ve activated while you read their ticket.

[Download FreemFS 1.0.2](https://github.com/WebberZone/FreemFS/releases/latest/download/FreemFS.zip) · [See an example](https://webberzone.github.io/FreemFS/) · [Setup guide](https://webberzone.github.io/FreemFS/guide/) · [Changelog](CHANGELOG.md)

## What agents see

FreemFS checks every email address on the customer record against each connected product. It matches the full address, ignoring case. For each match, the sidebar links to the customer in Freemius and lists their plans, licenses, expiration dates, activation counts and subscriptions.

A customer can cancel an annual renewal and still have an active license. FreemFS shows the two statuses separately. Production activations appear alongside a separate count for local and staging sites.

The mailbox icon marks the FreemFS panel. Each license shows its status in text and color, with separate counts for production and local or staging sites. Billing shows whether a subscription renews. A canceled subscription can still have an active license until it expires.

Each product loads independently after the conversation opens. Results, including empty matches, are cached for 15 minutes. **Refresh** requests fresh data. If a lookup fails, the sidebar identifies the affected product and keeps the other results visible.

## Install and configure

You need self-hosted FreeScout 1.8.256 or later, PHP cURL, HTTPS and outbound access to `api.freemius.com`. FreemFS uses FreeScout’s existing dependencies and cache. It requires no core edits or database migrations.

1. Extract the release asset **FreemFS.zip** into the FreeScout root’s `Modules` directory. Check that `Modules/FreemFS/module.json` exists. GitHub’s automatic source ZIP has a different layout.
2. As an administrator, activate **FreemFS** under **Manage → Modules**.
3. In the [Freemius dashboard](https://dashboard.freemius.com/), select the product. Get its ID from **Settings → Information** and its API Bearer Authorization Token from **Settings → API & Keys**.
4. Open **Manage → Settings → FreemFS**. Enter the first product’s name, ID and token without the `Bearer` prefix. Click **Add product** for each additional row, then **Save products** once. You can save a name and ID now and add the token later. FreemFS skips products without tokens.
5. Open a ticket from a known customer. If there’s no match, check their purchase email is on the customer record. If there’s a lookup error, check the product ID and token belong together.

Leave the token field blank to keep an existing token. To remove a saved product, select **Remove on save** and click **Save products**. To correct a saved ID, remove the entry and add it again with the correct ID and token.

## Data and permissions

- Only administrators can change settings. FreeScout checks the agent’s conversation access before returning cached or fresh results.
- The module sends customer email addresses to Freemius in HTTPS query parameters. Each product uses its own Bearer token. The [Freemius API](https://freemius.com/help/api/) calls use GET with redirects disabled.
- Treat tokens as write-capable credentials. FreeScout encrypts them in `freemfs_products` using its application key. Keep `APP_KEY` private and back it up separately. Disable production debugging and exclude request bodies, authorization headers and customer email addresses from logs.
- The cache contains matched email addresses and account summaries. FreemFS excludes raw API responses and license keys. Each product lookup has a 12-second budget, with up to three seconds per request.

## Updates

Open **Manage → Modules** to check for a new release. When you upgrade from 1.0.0, FreemFS keeps your products and encrypted tokens. For optional unattended updates, copy [check-update.php](tools/check-update.php) outside the web root and schedule it as the FreeScout application user. Adjust both paths in this example for your server.

```cron
17 4 * * * cd /var/www/freescout && /usr/bin/php /usr/local/lib/freemfs/check-update.php
```

The checker reads the latest stable release manifest, checks compatibility and runs `php artisan freescout:module-update freemfs` only when a newer version is available. FreeScout clears application caches during an update. Monitor the job’s exit status and output. Only enable automatic installation if you trust the release source.

## Remove FreemFS

Stop the scheduled check if you installed it. Remove the products in settings to delete the encrypted tokens. Deactivate the module and run `php artisan freescout:clear-cache` before deleting `Modules/FreemFS`. Clear the cache again. Deactivation alone keeps your settings.

## Development

Run `php Tests/run.php` for the mocked API tests. No credentials are required. Run `./build.sh` for the tests, PHP syntax checks and ZIP validation. The release assets are `dist/FreemFS.zip` and `dist/module.json`. Publish both together. Keep this release channel compatible with FreeScout 1.8.256 because the native third-party installer can skip the minimum version check.

The Jekyll site lives in `docs/`. Run `jekyll serve --source docs --destination docs/_site` and open [the local site](http://localhost:4000/FreemFS/).

[Report issues](https://github.com/WebberZone/FreemFS/issues) with the relevant versions and steps to reproduce. Redact credentials, customer data and license keys.

## License

[GNU Affero General Public License v3.0 only](LICENSE)
