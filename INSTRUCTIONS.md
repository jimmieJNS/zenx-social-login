# zenX Native Social Login — Instructions

Version v1.1.0 · Requires Zen Cart 2.2.0, 2.2.1 or 2.2.2 · Author: zenX

## What it does

Native OAuth/OIDC login for Zen Cart 2.2 — no OneAll or other intermediary. Providers: Facebook, Google, Apple, Microsoft, Amazon, PayPal, X, LinkedIn, GitHub, Yahoo, Discord, Spotify and Twitch. Buttons show on the login, create-account and My Account pages, only for providers you have enabled and saved credentials for. Reddit is intentionally omitted: its OAuth profile does not provide an email address for store accounts.

## Requirements

Zen Cart 2.2.x only. A developer app / OAuth client for each provider you want to use, with the callback (return) URL the plugin shows you added to that app. No other plugin required.

## Install

1. In your Zen Cart admin, go to **Modules > Plugin Manager**.
2. If the plugin is already listed, skip to step 4. Otherwise, upload the
   plugin folder (`JnsSocialLogin`) into your store's
   `zc_plugins/` directory, keeping the version folder inside it
   (`zc_plugins/JnsSocialLogin/v1.1.0/`).
3. In **Modules > Plugin Manager**, find the plugin in the list and click
   **Install**. The installer creates the tables and settings it needs.
4. If your admin profile does not see the new menu item, go to
   **Admin > Admins > Admin Profiles**, edit your profile, and tick the
   new page.
5. Test on a copy of your store first if you can, and take a backup
   (files + database) before installing any plugin.

## Uninstall

Go to **Modules > Plugin Manager**, select the plugin and click
**Uninstall**. Uninstalling removes the plugin's files from the store
and its admin pages. Check the plugin's own notes below for anything
it stores in the database that uninstalling does or does not remove.

## Configure

Settings live at **Tools > Social Login**. Credentials are masked and replace-only — saved values are never shown on screen, so leave a secret field blank to keep the saved value:
- **Social Login Enabled** (default on).
- **Social Login Create Account** — whether a social login can create a new store account (default on).
- **Social Login Auto-Link Verified Email** — link to an existing account when the provider has verified the email (default on).
- Per provider: enabled, Client ID and Client Secret. The page shows the exact callback URL to register, in this form: `https://yourstore.com/index.php?main_page=jns_social_login&action=callback&provider=<provider>`.
- **Facebook Graph Version** (default v23.0).
- **PayPal Environment** — `sandbox` by default; set to `live` for real PayPal logins.
- Apple also needs **Team ID**, **Key ID** and the **.p8 Private Key**. Microsoft has a **Tenant** setting (default `common`, which allows personal and work/school accounts). X has a **Request Email** setting (off by default, because the X app must enable email access first).

## How to use it

1. For each provider, create the app in that provider's developer console and copy the client ID and secret into **Tools > Social Login**.
2. Add the callback URL shown on that page to the provider's app, exactly as shown.
3. Enable the provider and test it yourself in a private browser window: log in with the provider, and check the account it creates or links.
4. If a provider does not return a name or email, the shopper is sent to a short completion form to fill in the missing details.

Day to day: nothing to do unless a provider changes its app settings. If a login stops working, check the provider's app first — expired secrets and changed callback URLs are the usual causes.

## Notes and conflicts

State CSRF protection is used for every provider and PKCE where supported. Existing accounts auto-link only on a provider-verified email. Keep your client secrets out of chat, email and screenshots.
## Tested on a clean store

Test-installed Dec 11, 2026 on a fresh Zen Cart 2.2.2 store with only the demo catalog. All 13 providers install enabled but with no credentials saved, and no social buttons show on the login page until credentials are entered — as intended. The account-creation code originally called `zen_config()`, a helper that only exists when the One-Page Checkout plugin is installed; fixed the same way as Shipping Insurance (the plugin now defines the helper itself when missing). A full OAuth login was not tested here because it needs a real developer app for each provider; test each provider yourself in a private browser window after entering its credentials.

---
*zenX plugin for Zen Cart. Install on a test copy of your store first, and keep a backup.*
