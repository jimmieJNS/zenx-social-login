<?php
/**
 * @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE
 */
return [
    'pluginVersion' => 'v1.1.5',
    'pluginName' => 'zenX Native Social Login',
    'pluginDescription' => 'Native OAuth/OIDC login for zenX: Facebook, Google, Apple, Microsoft, Amazon, PayPal, X, LinkedIn, GitHub, Yahoo, Discord, Spotify and Twitch. No OneAll or other intermediary. Credentials are managed masked in Tools > Social Login; buttons show only for configured providers.',
    'pluginAuthor' => 'zenX',
    'pluginId' => 0,
    'zcVersions' => ['v200', 'v201', 'v210', 'v221', 'v222', 'v223'],
    'changelog' => 'v1.1.5 2026-12-30: direct-access guards on plugin PHP files (typing a plugin file URL now shows Illegal Access instead of a server error); uninstall configuration-group cleanup. v1.1.4 2026-12-23: compatibility widened to Zen Cart 2.0.0-2.2.3 (manifest zcVersions now v200/v201/v210/v221/v222/v223; installer configuration key writes/deletes now fall back to direct DB writes on 2.0.0; zen_config() calls replaced with a local defined()-based helper (zen_config only exists where a plugin provides it / in newer cores); no settings or data changes). v1.1.3 2026-12-21: admin layout only (Jimmie style: General tab, one tab per provider, Help tab, search, expand/collapse, sticky save bar, unsaved-changes warning, status badges/cards, labels left with help and fields right, dark/light) - no configuration, data or login behavior changes; v1.1.2 2026-12-17: renamed to zenX (ZenxSocialLogin folder, zenx_social_login admin/catalog pages, zenx-social-* classes/ids/session keys; legacy catalog page kept as alias so provider-registered redirect URIs keep working, ZENX_SOCIAL_* settings dual-read legacy JNS_ keys), with installer migration from the pre-rename registration, admin page and stored setting helpers - settings, tables and data preserved, delete the old plugin folder after installing; v1.1.1 2026-12-17: database tables renamed to zenx_ prefix (installer migrates legacy table names preserving data; uninstall/purge lists zenx_ tables only). v1.1.0 universal providers 2026-12-10; v1.0.0 initial release',
    'pluginGroups' => [],
];
