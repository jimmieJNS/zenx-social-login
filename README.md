# zenX Native Social Login (v1.1.0)

Native OAuth/OIDC customer login, no intermediary: Facebook, Google, Apple, Microsoft, Amazon, PayPal, X, LinkedIn, GitHub, Yahoo, Discord, Spotify and Twitch. Buttons show only for providers you configure; accounts can be created and auto-linked by verified email (both toggleable). Requires PHP cURL and HTTPS.

Requirements: Zen Cart 2.2.0–2.2.2, PHP 8.x. Encapsulated plugin — no core files are edited.

## Install

1. Back up your store files and database.
2. Unzip the package and copy the `JnsSocialLogin` folder into your store so the plugin files sit at exactly `zc_plugins/JnsSocialLogin/v1.1.0/` (i.e. `zc_plugins/JnsSocialLogin/v1.1.0/manifest.php` must exist). Do not copy the `admin/` or `catalog/` folders into your store root — encapsulated plugins load from `zc_plugins/` only.
3. In Zen Cart admin go to **Modules > Plugin Manager**, find **zenX Native Social Login** (v1.1.0), and click **Install**, then make sure it shows as enabled/installed.
4. Grant the plugin's admin page (if any) to other admin profiles under Admin Access if needed; the superuser profile is granted automatically.

## Configure

Tools > Social Login: enter each provider's client ID/secret (stored in configuration, shown masked), enable/disable providers, set the callback/redirect URI shown on that page in each provider's developer console. Keys: `JNS_SOCIAL_ENABLED`, `JNS_SOCIAL_ALLOW_CREATE_ACCOUNT`, `JNS_SOCIAL_AUTO_LINK_VERIFIED_EMAIL`, per-provider `JNS_SOCIAL_<PROVIDER>_ENABLED/_CLIENT_ID/_CLIENT_SECRET`, plus `JNS_SOCIAL_FACEBOOK_GRAPH_VERSION`, `JNS_SOCIAL_PAYPAL_ENVIRONMENT` (default sandbox), `JNS_SOCIAL_APPLE_TEAM_ID/_KEY_ID/_PRIVATE_KEY`, `JNS_SOCIAL_MICROSOFT_TENANT` (default common), `JNS_SOCIAL_X_REQUEST_EMAIL` (hidden group `zenX Social Login`).

## Upgrade

1. Back up files and database.
2. Copy the new version folder alongside the old one (`zc_plugins/JnsSocialLogin/<new-version>/`), then in **Modules > Plugin Manager** install/upgrade to the new version. Do not uninstall first — uninstalling removes settings (see below).
3. After Plugin Manager shows the new version installed, the old version folder may be deleted.
4. Reinstalling this same version (v1.1.0): replace the files in `zc_plugins/JnsSocialLogin/v1.1.0/` and re-run Install in Plugin Manager if prompted; existing data and settings are preserved (installers are idempotent and never overwrite existing configuration values).

## Uninstall

In **Modules > Plugin Manager**, click **Uninstall** for zenX Native Social Login, then optionally delete the `zc_plugins/JnsSocialLogin/v1.1.0/` folder. No core files were edited, so nothing else needs reverting.

### Data retained on uninstall

`<DB_PREFIX>jns_social_login_identities` (provider-to-customer links), customer accounts/address book rows created by social signup, and the `zenX Social Login` configuration group. All `JNS_SOCIAL_*` keys (including stored client secrets) and the admin page registration are removed — copy secrets elsewhere first if you may reinstall.

## Purge (delete retained data permanently)

Only do this after uninstalling, with a fresh database backup. In the SQL below replace `<DB_PREFIX>` with your store's table prefix from `includes/configure.php` (`DB_PREFIX`, often empty — then just remove the placeholder).

```sql
DROP TABLE IF EXISTS `<DB_PREFIX>jns_social_login_identities`;
DELETE FROM `<DB_PREFIX>configuration` WHERE configuration_key LIKE 'JNS_SOCIAL_%';
DELETE FROM `<DB_PREFIX>configuration_group` WHERE configuration_group_title = 'zenX Social Login';
-- Customer accounts created via social login are ordinary customers; delete them in admin if unwanted.
```

Also remove any leftover admin-page rows if present: `DELETE FROM `<DB_PREFIX>admin_pages` WHERE page_key LIKE 'toolsJns%';` — only for this plugin's page key, and only if you are sure no other zenX plugin uses it.

## External services

Only the providers you configure, contacted server-side (cURL) and via customer redirect during login: Facebook (`facebook.com`, `graph.facebook.com`), Google (`accounts.google.com`, `oauth2.googleapis.com`, `openidconnect.googleapis.com`), Apple (`appleid.apple.com`), Microsoft (`login.microsoftonline.com`, `graph.microsoft.com`), Amazon (`amazon.com`, `api.amazon.com`), PayPal (`paypal.com` / sandbox), X (`x.com`, `api.x.com`), LinkedIn (`linkedin.com`, `api.linkedin.com`), GitHub (`github.com`, `api.github.com`), Yahoo (`api.login.yahoo.com`), Discord (`discord.com`), Spotify (`accounts.spotify.com`, `api.spotify.com`), Twitch (`id.twitch.tv`, `api.twitch.tv`). Each provider receives the usual OAuth data (client id, redirect URI, authorization code/token exchange) and returns profile/email per its scopes. No OneAll or other intermediary; unconfigured providers are never contacted.

## Notes

Table name honors `DB_PREFIX`. Provider apps must be registered by you; review each provider's terms/privacy requirements.

## License

GPL-2.0 — see LICENSE.
