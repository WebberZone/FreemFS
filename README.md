# FreemFS – Freemius integration for FreeScout

A conversation sidebar for FreeScout 1.8.256. Each configured product uses its own Freemius Bearer token. No developer credentials, core patches, migrations, queue workers or additional Composer packages are needed.

## Install

1. Use HTTPS, disable production debugging and request-body tracing, and keep FreeScout’s APP_KEY stable and private. PHP needs cURL with trusted CA certificates and outbound HTTPS access to api.freemius.com. Use a persistent FreeScout cache driver.
2. Extract the ZIP into the FreeScout Modules directory. Check that the path is `Modules/FreemFS/module.json` with no extra directory level.
3. Activate **FreemFS** under Manage → Modules. If needed, run `php artisan freescout:clear-cache` from the FreeScout root as its usual application user.
4. As an administrator, open Manage → Settings → **FreemFS**. Use Add product to create as many rows as needed. For each product, get its ID from Settings → Information and its API Bearer Authorization Token from Settings → API & Keys in the Freemius developer dashboard. Paste only the token into each password field and choose Save products once. Rows saved without a token remain inactive until configured.
5. Open a conversation. Refresh repeats the lookups. Check a known subscription, a secondary address and an address with no account.

Leave the token blank to retain it when renaming a product. To change the ID remove the product and add it again with its own token. Removing a product has no effect on Freemius.

## Behaviour and privacy

FreeScout stores encrypted tokens in the freemfs_products option using its application key. The settings form submits a new token to FreeScout by local POST with CSRF protection. Saved tokens never populate the form. Protect database backups and the application key separately. The module does not log credentials. Exclude the settings request body and outgoing Authorization header from external tracing.

Each product loads independently after the sidebar renders. FreeScout checks the conversation view policy before reading customer data or cache entries. Every distinct nonblank email on the customer record is sent to each configured product as a query parameter. Matching is case-insensitive and exact. Only FreeScout makes authenticated calls, using GET over HTTPS without redirects. Requests have a one-second connect timeout, three seconds total per call and a twelve-second budget per product. Paged collections use 50 records per page and fail if 100 full pages are reached.

Successful summaries, including misses, are cached for 15 minutes per customer, address list and product configuration. The cache contains matched emails and account summaries, not raw API responses or licence keys. Refresh clears the corresponding entries. A failed lookup suppresses that product’s incomplete results and shows an error alongside any successful products. A match without purchases still shows its account link.

Sites are activation counts, split into production and local/staging. A null expiry means lifetime. Dates without a timezone are interpreted as UTC. Licence cancellation and expiry are independent of subscription renewal. Subscriptions are matched by licence ID and all returned subscriptions are shown. Missing plans fall back to their IDs.

## Remove

Remove each product in settings to delete its encrypted token, then deactivate the module under Manage → Modules. Run `php artisan freescout:clear-cache` before deleting the FreemFS directory, then clear the cache again. Deactivation alone retains settings. Cached summaries expire after 15 minutes. To clear them immediately, use FreeScout’s application-wide cache clear command above. Existing backups may retain old encrypted settings.

## Verification

Run `php Tests/run.php` from this directory. Tests use fake responses and need no network, credentials or FreeScout installation.

The [API guide](https://freemius.com/help/api/) and [OpenAPI specification](https://api.freemius.com/v1/openapi.json) document product Bearer auth, users.json with email, user licences and subscriptions, and plans.json. The [FreeScout sidebar](https://github.com/freescout-help-desk/freescout/blob/1.8.256/resources/views/conversations/partials/customer_sidebar.blade.php) provides conversation.before_prev_convs. The [settings controller](https://github.com/freescout-help-desk/freescout/blob/1.8.256/app/Http/Controllers/SettingsController.php) supplies the settings filters.

Local checks used the tagged FreeScout source, temporary SQLite tables, dummy credentials and Chrome with mocked responses. No live Freemius requests with credentials were made. The dashboard link follows the route seen in [presswizards/Freemius](https://github.com/presswizards/Freemius), which was not confirmed in current official documentation or a signed-in dashboard. Chrome checks used FreeScout’s real customer sidebar partial with a stub customer profile, FreeScout styles and mocked API responses at 1366 and 390 pixels, both with and without the local [FreeHelp 1.0.3](https://github.com/zackkatz/FreeHelp/blob/7aa866ae34af6295ac56beed2c96ce7953248447/Providers/FreeHelpServiceProvider.php) styles and JavaScript. Delayed results, mixed success and error, long account lists and Refresh passed. FreeHelp can remove the new-tab target from dashboard links after jQuery requests. FreeHelp is optional. Full-page navigation, the installed server’s configuration and end-to-end module installation and removal were not tested.

## Licence

AGPL-3.0-only. See LICENSE.

## Releases and updates

Run `./build.sh` after updating the version in module.json and the changelog. Attach both `dist/module.json` and `dist/FreemFS.zip` to the same stable GitHub release and mark it latest. Publish both assets together. The ZIP must contain the FreemFS directory. GitHub’s automatic source archives have a different layout.

Keep this release channel compatible with FreeScout 1.8.256. Its native manual updater does not enforce the minimum version for third-party modules. The build rejects a changed minimum. Publish incompatible versions separately.

FreeScout can check the release from Manage → Modules. For unattended checks, install tools/check-update.php outside the web root and run it daily as the FreeScout application user from the FreeScout root. The script checks the latest stable release over HTTPS and runs `freescout:module-update freemfs` only for a newer compatible version. The native updater clears application caches during updates. Check exit status and logs for failures. Remove the scheduled job before uninstalling. Protect GitHub release permissions because published releases can run code on installations with automatic updates enabled.
