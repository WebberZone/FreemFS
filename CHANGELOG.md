# FreemFS changelog

## [1.0.3](https://github.com/WebberZone/FreemFS/releases/tag/v1.0.3) · December 24, 2026

- Extended the cache for successful lookups, including empty matches, from 15 minutes to 24 hours. **Refresh** still checks Freemius immediately.

## [1.0.2](https://github.com/WebberZone/FreemFS/releases/tag/v1.0.2) · December 24, 2026

- Redesigned the conversation sidebar with the FreemFS mailbox illustration, color-coded license status and separate rows for production and local or staging sites.

## [1.0.1](https://github.com/WebberZone/FreemFS/releases/tag/v1.0.1) · December 24, 2026

- Added a single form for adding, editing and removing multiple products. Click **Save products** to apply all changes together.
- Allowed administrators to save product names and IDs before adding Bearer tokens. Ticket lookups skip products without tokens.
- Kept existing tokens when their fields are left blank.
- Rejected duplicate product IDs, incomplete submissions and outdated forms before saving any changes.

Upgrading from 1.0.0 keeps your saved products and encrypted tokens.

## [1.0.0](https://github.com/WebberZone/FreemFS/releases/tag/v1.0.0) · December 24, 2026

- Added admin-managed products and encrypted product Bearer tokens.
- Added asynchronous conversation lookups across all customer email addresses, with a 15-minute cache and manual refresh.
- Added plan, licence, expiry, activation counts, subscription billing and dashboard links.
- Added distinct empty, rate-limit and failure states and mocked API tests.
- Adjusted desktop sidebar height when licence results arrive on short conversations.
