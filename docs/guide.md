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
2. In FreeScout, go to **Manage → Settings → FreemFS**. Enter a name your agents will recognize and the product ID.
3. In Freemius, open **Settings → API & Keys**. Copy the **API Bearer Authorization Token** for the same product. Paste it into the password field without the word `Bearer`.
4. Click **Add product**. In version 1.0.0 a new blank form appears below the saved product. Repeat for each product. If your form has **Save products**, add all the rows first, then save them together.

Leave an existing token field blank to keep the saved token. To correct a saved product ID, remove that entry and add the product again with its own token.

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

Check **Manage → Modules** for updates. For unattended updates, see the [optional daily checker]({{ site.repo }}#updates).

To uninstall, stop any scheduled check and remove each product in settings to delete the stored tokens. Deactivate FreemFS, run `php artisan freescout:clear-cache` and remove `Modules/FreemFS`. Clear the cache again. Removing the module leaves your Freemius accounts and licenses unchanged.

[Report a problem on GitHub]({{ site.repo }}/issues). Include your FreeScout, PHP and FreemFS versions. Remove customer information, tokens and license keys from screenshots and logs.
