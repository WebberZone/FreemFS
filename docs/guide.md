---
layout: guide
title: Setup guide
description: Install FreemFS, connect multiple Freemius products and troubleshoot missing customer licenses in FreeScout.
permalink: /guide/
---
# Set up FreemFS

You need administrator access to a self-hosted FreeScout installation running 1.8.256 or later and access to the Freemius dashboard for each product. Check that PHP has cURL enabled and your server can reach `api.freemius.com` over HTTPS.

## Install the module

1. Download [FreemFS.zip]({{ site.repo }}/releases/latest/download/FreemFS.zip). GitHub’s source archives have a different folder structure.
2. Extract the ZIP into your FreeScout installation’s `Modules` directory. You should see `Modules/FreemFS/module.json`.
3. Open **Manage → Modules** and activate **FreemFS**. If it’s missing, check the folder name and run `php artisan freescout:clear-cache` from the FreeScout root as the application user.

## Connect your products

1. In the [Freemius dashboard](https://dashboard.freemius.com/), select the product. Open **Settings → Information** and copy the product ID.
2. In FreeScout, go to **Manage → Settings → FreemFS**. Enter a name your agents will recognize and the product ID. If you already have products, click **Add product** to open a new row.
3. In Freemius, open **Settings → API & Keys**. Copy the **API Bearer Authorization Token** for the same product. Paste it into the password field without the word `Bearer`.
4. Click **Add product** for each additional product. Use **Remove row** to discard an unsaved row.
5. Click **Save products** once. You can leave new token fields blank and enter the tokens later. Only products with a saved token appear in ticket lookups.

To rename a product, edit its name and leave the token field blank. FreemFS keeps the existing token. To replace it, enter the new token and save.

To remove a saved product, select **Remove on save** and click **Save products**. Saved IDs are read-only. To correct an ID, remove the entry and add the product again with its own token.

If another administrator saves changes while you have the page open, FreemFS rejects your outdated form. Review the latest settings and reapply your changes.

## Check a ticket

Open a conversation from a customer with a known license. FreemFS checks every email address on the customer record for an exact, case-insensitive match. Each product loads separately, so you can start reading the conversation while the checks run.

An active license can have a canceled subscription. Check the expiration date before telling the customer they’ve lost access. A lifetime license has no expiration date. Click the matched email to open the customer in Freemius.

## Troubleshooting

- **No Freemius account found.** Check whether the purchase email appears on the FreeScout customer record and whether you connected the right product.
- **Freemius lookup failed.** Check the product ID and token belong together. Verify outbound HTTPS access from your server. A failed lookup for one product leaves other results visible.
- **Rate limit reached.** Wait before trying again. Repeated refreshes make more API requests.
- **An old plan still appears.** Click **Refresh** after a purchase, renewal or cancellation. FreemFS caches successful results, including empty matches, for 15 minutes.

## Privacy and access

Only agents who can view the conversation can request its results. FreeScout sends customer email addresses to Freemius as query parameters for each configured product. Review your privacy notice and exclude sensitive requests from proxy and application tracing.

FreemFS uses GET requests to Freemius. The token itself can authorize changes, so keep it private. FreeScout encrypts saved tokens with its application key. Back up that key separately from the database. The result cache can contain email addresses and account summaries.

## Updates and removal

Check **Manage → Modules** for updates. [Version 1.0.2]({{ site.repo }}/blob/main/CHANGELOG.md) keeps your existing products and encrypted tokens when you upgrade from 1.0.0 or 1.0.1. Look for the mailbox icon in the conversation sidebar. Each license lists production and local or staging sites separately.

### Automatic updates

The optional checker installs updates without asking for confirmation. Enable it only if you trust the release source. FreeScout clears its application cache during an update.

1. Download [check-update.php]({{ site.repo }}/blob/main/tools/check-update.php) separately from the module ZIP. Save it outside the web root, for example at `/usr/local/lib/freemfs/check-update.php`.
2. As the FreeScout application user, run the command below from your FreeScout directory. Adjust the paths for your server. This first run can install an update.

   ```sh
   cd /var/www/freescout && /usr/bin/php /usr/local/lib/freemfs/check-update.php
   ```

3. Add the following line to the same user's crontab to run the check daily at 04:17 in the cron timezone.

   ```cron
   17 4 * * * cd /var/www/freescout && /usr/bin/php /usr/local/lib/freemfs/check-update.php
   ```

The checker compares your installed version with the latest stable release. If you see `Current` followed by the version number, you're up to date. For a newer compatible release, it runs FreeScout's module updater. Monitor the job output and exit status for failures.

### Removal

To uninstall, stop any scheduled check and remove each product in settings to delete the stored tokens. Deactivate FreemFS, run `php artisan freescout:clear-cache` and remove `Modules/FreemFS`. Clear the cache again. Removing the module leaves your Freemius accounts and licenses unchanged.

[Report a problem on GitHub]({{ site.repo }}/issues). Include your FreeScout, PHP and FreemFS versions. Remove customer information, tokens and license keys from screenshots and logs.
