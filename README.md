# zenX Native Social Login

Native OAuth/OIDC for Zen Cart 2.2. No OneAll or other intermediary.
Providers: Facebook, Google, Apple, Microsoft, Amazon, PayPal, X, LinkedIn,
GitHub, Yahoo, Discord, Spotify and Twitch.

Tools > zenX Social Login stores credentials masked/replace-only and shows exact
callback URIs. Buttons render on login, create-account and My Account only for
enabled providers with credentials saved. Apple additionally needs Team ID,
Key ID and the .p8 private key; Microsoft has a tenant setting (default
common); X email scope is optional because the X app must enable email access.

State CSRF protection is used for every provider, PKCE where supported, and
existing accounts auto-link only on provider-verified email (configurable).
Providers that do not return a name/email send the customer to a short
completion form. Reddit is intentionally omitted: its OAuth profile does not
provide an email address for store accounts.

## Admin layout (v1.1.3)

Tools > zenX Social Login is laid out with a General tab, one tab per
provider, and a Help tab, with settings search, expand/collapse, a sticky
save bar and an unsaved-changes warning. Layout only: settings, credentials
and login behavior are unchanged.

## Callback page name (v1.1.2 rename)

The catalog page is `main_page=zenx_social_login`. The pre-rename page
`main_page=jns_social_login` is kept as an identical alias, and callback
URIs shown in admin still use it, so redirect URIs already registered
with providers keep working with no provider-side changes. You may
register the `zenx_social_login` callback instead; both run the same
handler. Settings are stored as `ZENX_SOCIAL_*` on fresh installs;
pre-rename `JNS_SOCIAL_*` rows are dual-read and preserved.
