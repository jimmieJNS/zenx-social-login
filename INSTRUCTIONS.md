# zenX Native Social Login — Instructions

## Install
1. Copy `ZenxSocialLogin` into `zc_plugins/` so the plugin lives at
   `zc_plugins/ZenxSocialLogin/v1.1.3/`.
2. Admin > Modules > Plugin Manager > install **zenX Native Social Login**.
3. Admin > Tools > zenX Social Login shows the exact callback URI to
   register with each provider. Create a developer app with each
   provider you want (Facebook, Google, Apple, Microsoft, Amazon,
   PayPal, X, LinkedIn, GitHub, Yahoo, Discord, Spotify, Twitch),
   register the callback URI there, then paste that provider's client
   ID/secret into Tools > zenX Social Login. Credentials are stored
   masked/replace-only. Apple also needs Team ID, Key ID and the .p8
   private key; Microsoft has a tenant setting (default `common`).
4. Buttons appear on login / create-account / My Account only for
   enabled providers with credentials saved. With no credentials, no
   buttons show and normal login is unchanged.

## Notes
State CSRF protection is used for every provider, PKCE where
supported, and existing accounts auto-link only on provider-verified
email (configurable). Test each provider you enable with a real
account before announcing it — provider app review/approval is
between you and the provider.

## Uninstall / purge
Uninstall removes the admin page and settings and keeps the
`zenx_social_login_identities` table (linked accounts). To purge
completely after uninstalling, drop that table (add your DB_PREFIX).

## License
GPL-2.0 — see LICENSE.

## v1.1.4 (2026-12-23)

Compatibility widened to Zen Cart 2.0.0-2.2.3 (PHP 8.0+). Installer configuration key writes/deletes now fall back to direct DB writes on 2.0.0; zen_config() calls replaced with a local defined()-based helper (zen_config only exists where a plugin provides it / in newer cores). No settings or data changes; upgrade via Plugin Manager as usual and delete the old version folder afterwards.


## v1.1.5 (2026-12-30)

- Direct-access guards: opening a plugin PHP file by its web address now shows "Illegal Access" instead of a server error.
- Uninstall now removes the plugin's Configuration section once its settings are deleted (a shared section is kept while another plugin still uses it), so no empty section is left behind.
