<?php
if (!defined('IS_ADMIN_FLAG') && !is_file('includes/application_top.php')) { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
/** Tools > Social Login. Native OAuth; secrets are replace-only and never rendered. */
require 'includes/application_top.php';
global $db, $messageStack;

function zenx_social_e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function zenx_social_current($key, $default = '') {
    if (defined($key)) return (string)constant($key);
    // Dual-read pre-rename legacy JNS_ configuration keys.
    if (strpos((string)$key, 'ZENX_') === 0) {
        $legacy = 'JNS_' . substr((string)$key, 5);
        if (defined($legacy)) return (string)constant($legacy);
    }
    return (string)$default;
}
function zenx_social_save($key, $value) {
    global $db;
    // Dual-write: keep any pre-rename legacy JNS_ row in sync.
    if (strpos((string)$key, 'ZENX_') === 0) {
        $legacy = 'JNS_' . substr((string)$key, 5);
        $db->Execute("UPDATE " . TABLE_CONFIGURATION . " SET configuration_value='"
            . zen_db_input($value) . "', last_modified=NOW() WHERE configuration_key='"
            . zen_db_input($legacy) . "'");
    }
    $db->Execute("INSERT INTO " . TABLE_CONFIGURATION
        . " (configuration_title, configuration_key, configuration_value, configuration_description,"
        . " configuration_group_id, sort_order, date_added) VALUES ('" . zen_db_input($key) . "','"
        . zen_db_input($key) . "','" . zen_db_input($value) . "','Managed in Tools > Social Login.',903,10,NOW())"
        . " ON DUPLICATE KEY UPDATE configuration_value=VALUES(configuration_value), last_modified=NOW()");
}
$providers = [
    'facebook' => ['Facebook', 'App ID', 'App Secret', 'Create a Facebook Login app. Email access may require app review.'],
    'google' => ['Google', 'OAuth Web Client ID', 'Client Secret', 'Create a Google OAuth web client.'],
    'apple' => ['Apple', 'Services ID', '', 'Needs an Apple Developer account: primary App ID, Services ID, website domain/return URL, and a Sign in with Apple .p8 key.'],
    'microsoft' => ['Microsoft', 'Application (client) ID', 'Client Secret Value', 'Register an app in Microsoft Entra ID. Tenant common allows personal and work/school accounts.'],
    'amazon' => ['Amazon', 'Client ID', 'Client Secret', 'Create a Login with Amazon security profile and add the return URL under Web Settings.'],
    'paypal' => ['PayPal', 'REST Client ID', 'REST Secret', 'Enable Log in with PayPal on a PayPal REST app. Identity scopes may require approval.'],
    'x' => ['X', 'OAuth 2.0 Client ID', 'OAuth 2.0 Client Secret', 'Create an X developer app with user authentication. Email is optional and must be enabled in the X app first.'],
    'linkedin' => ['LinkedIn', 'Client ID', 'Primary Client Secret', 'Add the Sign In with LinkedIn using OpenID Connect product to the LinkedIn app.'],
    'github' => ['GitHub', 'OAuth App Client ID', 'OAuth App Client Secret', 'Create a GitHub OAuth App.'],
    'yahoo' => ['Yahoo', 'Client ID', 'Client Secret', 'Create a Yahoo app with OpenID Connect email/profile permissions.'],
    'discord' => ['Discord', 'OAuth2 Client ID', 'OAuth2 Client Secret', 'Create a Discord application and add the redirect under OAuth2.'],
    'spotify' => ['Spotify', 'Client ID', 'Client Secret', 'Create a Spotify developer app. Development-mode user limits may apply until extended quota is granted.'],
    'twitch' => ['Twitch', 'Client ID', 'Client Secret', 'Register a Twitch application and add the OAuth redirect URL.'],
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string)($_SESSION['securityToken'] ?? ''), (string)($_POST['securityToken'] ?? ''))) {
        $messageStack->add_session('Security token mismatch. Please try again.', 'error');
        zen_redirect(zen_href_link(FILENAME_ZENX_SOCIAL_LOGIN));
    }
    zenx_social_save('ZENX_SOCIAL_ENABLED', !empty($_POST['enabled']) ? '1' : '0');
    zenx_social_save('ZENX_SOCIAL_ALLOW_CREATE_ACCOUNT', !empty($_POST['allow_create']) ? '1' : '0');
    zenx_social_save('ZENX_SOCIAL_AUTO_LINK_VERIFIED_EMAIL', !empty($_POST['auto_link']) ? '1' : '0');
    foreach ($providers as $provider => $meta) {
        $p = strtoupper($provider);
        zenx_social_save("ZENX_SOCIAL_{$p}_ENABLED", !empty($_POST[$provider . '_enabled']) ? '1' : '0');
        if (!empty($_POST[$provider . '_clear'])) {
            zenx_social_save("ZENX_SOCIAL_{$p}_CLIENT_ID", '');
            zenx_social_save("ZENX_SOCIAL_{$p}_CLIENT_SECRET", '');
            if ($provider === 'apple') {
                zenx_social_save('ZENX_SOCIAL_APPLE_TEAM_ID', '');
                zenx_social_save('ZENX_SOCIAL_APPLE_KEY_ID', '');
                zenx_social_save('ZENX_SOCIAL_APPLE_PRIVATE_KEY', '');
            }
        } else {
            $id = trim((string)($_POST[$provider . '_client_id'] ?? ''));
            $secret = trim((string)($_POST[$provider . '_client_secret'] ?? ''));
            if ($id !== '') zenx_social_save("ZENX_SOCIAL_{$p}_CLIENT_ID", $id);
            if ($secret !== '') zenx_social_save("ZENX_SOCIAL_{$p}_CLIENT_SECRET", $secret);
        }
    }
    foreach (['apple_team_id' => 'ZENX_SOCIAL_APPLE_TEAM_ID',
              'apple_key_id' => 'ZENX_SOCIAL_APPLE_KEY_ID',
              'apple_private_key' => 'ZENX_SOCIAL_APPLE_PRIVATE_KEY'] as $field => $key) {
        $value = trim((string)($_POST[$field] ?? ''));
        if ($value !== '' && empty($_POST['apple_clear'])) zenx_social_save($key, $value);
    }
    $tenant = trim((string)($_POST['microsoft_tenant'] ?? 'common'));
    zenx_social_save('ZENX_SOCIAL_MICROSOFT_TENANT',
        preg_match('/^[A-Za-z0-9.-]+$/', $tenant) ? $tenant : 'common');
    zenx_social_save('ZENX_SOCIAL_X_REQUEST_EMAIL', !empty($_POST['x_request_email']) ? '1' : '0');
    $version = trim((string)($_POST['facebook_graph_version'] ?? 'v23.0'));
    if (preg_match('/^v\d+\.\d+$/', $version)) zenx_social_save('ZENX_SOCIAL_FACEBOOK_GRAPH_VERSION', $version);
    zenx_social_save('ZENX_SOCIAL_PAYPAL_ENVIRONMENT',
        ($_POST['paypal_environment'] ?? 'sandbox') === 'live' ? 'live' : 'sandbox');
    $db->Execute("DELETE FROM " . TABLE_DB_CACHE);
    $messageStack->add_session('Social Login settings saved. Secrets remain masked.', 'success');
    zen_redirect(zen_href_link(FILENAME_ZENX_SOCIAL_LOGIN));
}
$callbackBase = rtrim((string)HTTP_SERVER, '/') . '/' . ltrim((string)DIR_WS_CATALOG, '/')
    . 'index.php?main_page=jns_social_login&action=callback&provider='; // legacy callback page, see README
// Presentation-only summary for the status badges (no values are printed).
$zxslMaster = zenx_social_current('ZENX_SOCIAL_ENABLED') === '1';
$zxslConfigured = 0;
$zxslLive = 0;
foreach ($providers as $zxslProvider => $zxslMeta) {
    $zxslP = strtoupper($zxslProvider);
    $zxslHas = trim(zenx_social_current("ZENX_SOCIAL_{$zxslP}_CLIENT_ID")) !== ''
        && ($zxslProvider === 'apple'
            ? trim(zenx_social_current('ZENX_SOCIAL_APPLE_TEAM_ID')) !== ''
                && trim(zenx_social_current('ZENX_SOCIAL_APPLE_KEY_ID')) !== ''
                && trim(zenx_social_current('ZENX_SOCIAL_APPLE_PRIVATE_KEY')) !== ''
            : trim(zenx_social_current("ZENX_SOCIAL_{$zxslP}_CLIENT_SECRET")) !== '');
    if ($zxslHas) {
        $zxslConfigured++;
        if (zenx_social_current("ZENX_SOCIAL_{$zxslP}_ENABLED", '1') === '1') $zxslLive++;
    }
}
?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<meta charset="<?php echo CHARSET; ?>">
<title>Social Login</title>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
<style>
.zxsl{--zx-card:#fff;--zx-text:#1c2b3a;--zx-muted:#5b6b7b;--zx-border:#cfdbe6;--zx-head:#eef4fa;--zx-accent:#1769c2;--zx-input:#fff}
.zxsl h1{margin-bottom:8px}
.zxsl-badges{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 12px}
.zxsl-badge{display:inline-block;padding:3px 11px;border-radius:999px;font-weight:700;font-size:12px;border:1px solid var(--zx-border);background:var(--zx-head);color:var(--zx-text)}
.zxsl-badge.on{background:#e9f9ef;color:#147a39;border-color:#1a9e4b}
.zxsl-badge.off{background:#eef2f6;color:#43586b}
.zxsl-badge.warn{background:#fff4e5;color:#92400e;border-color:#d97706}
.zxsl-card{background:var(--zx-card);color:var(--zx-text);border:1px solid var(--zx-border);border-radius:10px;padding:14px 16px;margin:0 0 14px}
.zxsl-card p{color:var(--zx-text)}
.zxsl-toolbar{position:sticky;top:0;z-index:30;background:var(--zx-card);border:1px solid var(--zx-border);border-radius:10px;padding:10px 12px;margin:0 0 14px;box-shadow:0 2px 8px rgba(0,0,0,.08)}
.zxsl-tabs{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 10px}
.zxsl-tab{appearance:none;border:1px solid var(--zx-accent);background:var(--zx-card);color:var(--zx-accent);border-radius:999px;padding:7px 15px;font-weight:700;cursor:pointer}
.zxsl-tab:hover{background:var(--zx-head)}
.zxsl-tab.active{background:var(--zx-accent);color:#fff}
.zxsl-tools{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.zxsl-tools input[type=search]{flex:1 1 220px;max-width:420px;padding:7px 10px;border:1px solid var(--zx-border);border-radius:8px;background:var(--zx-input);color:var(--zx-text)}
.zxsl-unsaved{display:none;font-weight:700;color:#92400e}
.zxsl-unsaved.show{display:inline}
.zxsl-pane{display:none}
.zxsl-pane.active{display:block}
.zxsl.show-all .zxsl-pane{display:block}
.zxsl h2.zxsl-sec{font-size:17px;margin:0 0 4px;padding:8px 12px;background:var(--zx-head);color:var(--zx-text);border:1px solid var(--zx-border);border-radius:8px}
.zxsl-sec-help{color:var(--zx-muted);margin:8px 2px 12px}
.zxsl-row{display:grid;grid-template-columns:290px 1fr;gap:8px 18px;padding:10px 2px;border-bottom:1px solid var(--zx-border);align-items:start}
.zxsl-row:last-child{border-bottom:0}
.zxsl-label{font-weight:700;color:var(--zx-text)}
.zxsl-help{display:block;font-weight:400;color:var(--zx-muted);font-size:12px;margin-top:3px;line-height:1.45}
.zxsl-field input[type=text],.zxsl-field input[type=password],.zxsl-field select,.zxsl-field textarea{max-width:100%;padding:7px 9px;border:1px solid var(--zx-border);border-radius:8px;background:var(--zx-input);color:var(--zx-text)}
.zxsl-field label{font-weight:400;color:var(--zx-text);margin-right:14px}
.zxsl-empty{display:none}
@media(max-width:760px){.zxsl-row{grid-template-columns:1fr}}
@media (prefers-color-scheme:dark){
.zxsl{--zx-card:#232b35;--zx-text:#e8eef5;--zx-muted:#a9b8c7;--zx-border:#3d4c5e;--zx-head:#2b3644;--zx-accent:#5b9bd9;--zx-input:#1b222c}
.zxsl-badge.on{background:#14301f;color:#7ee2a3;border-color:#1a9e4b}
.zxsl-badge.off{background:#2b3644;color:#c3d2e0}
.zxsl-badge.warn{background:#3a2a12;color:#f5c177;border-color:#d97706}
.zxsl-tab.active{background:#2f6fb3;color:#fff}
.zxsl-unsaved{color:#f5c177}
}
html[data-theme="dark"] .zxsl,body.dark .zxsl{--zx-card:#232b35;--zx-text:#e8eef5;--zx-muted:#a9b8c7;--zx-border:#3d4c5e;--zx-head:#2b3644;--zx-accent:#5b9bd9;--zx-input:#1b222c}
html[data-theme="dark"] .zxsl .zxsl-badge.on,body.dark .zxsl .zxsl-badge.on{background:#14301f;color:#7ee2a3}
html[data-theme="dark"] .zxsl .zxsl-badge.warn,body.dark .zxsl .zxsl-badge.warn{background:#3a2a12;color:#f5c177}
html[data-theme="dark"] .zxsl .zxsl-tab.active,body.dark .zxsl .zxsl-tab.active{background:#2f6fb3;color:#fff}
</style>
<noscript><style>.zxsl-pane{display:block}</style></noscript>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<div class="container-fluid zxsl" id="zxslWrap">
<h1>zenX Social Login <span class="zxsl-badge">v1.1.5</span></h1>
<div class="zxsl-badges">
<span class="zxsl-badge <?php echo $zxslMaster ? 'on' : 'off'; ?>">Social login <?php echo $zxslMaster ? 'ON' : 'off'; ?></span>
<span class="zxsl-badge <?php echo $zxslConfigured > 0 ? 'on' : 'warn'; ?>"><?php echo (int)$zxslConfigured; ?> of <?php echo count($providers); ?> providers configured</span>
<span class="zxsl-badge <?php echo $zxslLive > 0 ? 'on' : 'off'; ?>"><?php echo (int)$zxslLive; ?> showing buttons</span>
<span class="zxsl-badge">Secrets masked, replace-only</span>
</div>
<div class="zxsl-card">
<p style="margin:0">Native universal OAuth/OIDC — no OneAll or other intermediary. Buttons appear on Login,
Create Account and My Account only for enabled providers with credentials saved, so a store
can turn on only the providers it has registered. IDs, secrets and keys are replace-only
here: saved values are never shown.</p>
</div>

<div class="zxsl-toolbar">
<nav class="zxsl-tabs" role="tablist" aria-label="Social Login sections">
<button type="button" class="zxsl-tab" role="tab" data-zxsl-tab="general">General</button>
<?php foreach ($providers as $provider => $meta) { ?>
<button type="button" class="zxsl-tab" role="tab" data-zxsl-tab="<?php echo zenx_social_e($provider); ?>"><?php echo zenx_social_e($meta[0]); ?></button>
<?php } ?>
<button type="button" class="zxsl-tab" role="tab" data-zxsl-tab="help">Help</button>
</nav>
<div class="zxsl-tools">
<input type="search" id="zxslSearch" placeholder="Search settings…" aria-label="Search settings">
<button type="button" class="btn btn-default" id="zxslExpand">Expand all</button>
<button type="button" class="btn btn-default" id="zxslCollapse" style="display:none">Collapse to tabs</button>
<span class="zxsl-unsaved" id="zxslUnsaved">Unsaved changes</span>
<button type="submit" form="zxslSettingsForm" class="btn btn-primary" style="margin-left:auto">Save Social Login Settings</button>
</div>
</div>

<form id="zxslSettingsForm" method="post" action="<?php echo zen_href_link(FILENAME_ZENX_SOCIAL_LOGIN); ?>">
<input type="hidden" name="securityToken" value="<?php echo zenx_social_e($_SESSION['securityToken'] ?? ''); ?>">

<section class="zxsl-pane zxsl-card" id="general" role="tabpanel">
<h2 class="zxsl-sec">General</h2>
<p class="zxsl-sec-help">Master switch and account behavior for every provider. Each provider has its own tab for its credentials and callback URI.</p>
<div class="zxsl-row"><div class="zxsl-label">Enable social login<span class="zxsl-help">Master switch. Buttons show only for enabled providers with credentials saved.</span></div>
<div class="zxsl-field"><label><input type="checkbox" name="enabled" value="1"<?php echo zenx_social_current('ZENX_SOCIAL_ENABLED') === '1' ? ' checked' : ''; ?>> Enable social login</label></div></div>
<div class="zxsl-row"><div class="zxsl-label">Create account for new social customer<span class="zxsl-help">When a social customer has no store account yet, create one for them.</span></div>
<div class="zxsl-field"><label><input type="checkbox" name="allow_create" value="1"<?php echo zenx_social_current('ZENX_SOCIAL_ALLOW_CREATE_ACCOUNT', '1') === '1' ? ' checked' : ''; ?>> Create a store account for a new social customer</label></div></div>
<div class="zxsl-row"><div class="zxsl-label">Auto-link verified email<span class="zxsl-help">Link to an existing store account only when the provider verifies the same email.</span></div>
<div class="zxsl-field"><label><input type="checkbox" name="auto_link" value="1"<?php echo zenx_social_current('ZENX_SOCIAL_AUTO_LINK_VERIFIED_EMAIL', '1') === '1' ? ' checked' : ''; ?>> Link to an existing store account when the provider verifies the same email</label></div></div>
</section>

<?php foreach ($providers as $provider => $meta) {
    [$label, $idLabel, $secretLabel, $help] = $meta;
    $p = strtoupper($provider);
    $hasId = trim(zenx_social_current("ZENX_SOCIAL_{$p}_CLIENT_ID")) !== '';
    $hasSecret = trim(zenx_social_current("ZENX_SOCIAL_{$p}_CLIENT_SECRET")) !== '';
    $configured = $hasId && ($provider === 'apple'
        ? trim(zenx_social_current('ZENX_SOCIAL_APPLE_TEAM_ID')) !== ''
            && trim(zenx_social_current('ZENX_SOCIAL_APPLE_KEY_ID')) !== ''
            && trim(zenx_social_current('ZENX_SOCIAL_APPLE_PRIVATE_KEY')) !== ''
        : $hasSecret);
    $providerOn = zenx_social_current("ZENX_SOCIAL_{$p}_ENABLED", '1') === '1';
?>
<section class="zxsl-pane zxsl-card" id="<?php echo zenx_social_e($provider); ?>" role="tabpanel">
<h2 class="zxsl-sec"><?php echo zenx_social_e($label); ?>
<span class="zxsl-badge <?php echo $configured ? 'on' : 'warn'; ?>"><?php echo $configured ? 'credentials saved' : 'credentials needed'; ?></span>
<span class="zxsl-badge <?php echo $providerOn ? 'on' : 'off'; ?>"><?php echo $providerOn ? 'enabled' : 'disabled'; ?></span></h2>
<p class="zxsl-sec-help"><?php echo zenx_social_e($help); ?></p>
<div class="zxsl-row"><div class="zxsl-label">Enable <?php echo zenx_social_e($label); ?><span class="zxsl-help">The <?php echo zenx_social_e($label); ?> button shows only when this is on and credentials are saved.</span></div>
<div class="zxsl-field"><label><input type="checkbox" name="<?php echo $provider; ?>_enabled" value="1"<?php echo $providerOn ? ' checked' : ''; ?>> Enable <?php echo zenx_social_e($label); ?></label></div></div>
<div class="zxsl-row"><div class="zxsl-label">Redirect / callback URI<span class="zxsl-help">Register this exact URI with <?php echo zenx_social_e($label); ?>.</span></div>
<div class="zxsl-field"><input type="text" class="form-control" readonly value="<?php echo zenx_social_e($callbackBase . $provider); ?>"></div></div>
<div class="zxsl-row"><div class="zxsl-label"><label for="<?php echo $provider; ?>_client_id"><?php echo zenx_social_e($idLabel); ?><?php echo $hasId ? ' (saved — leave blank to keep)' : ''; ?></label><span class="zxsl-help">Replace-only: the saved value is never shown. Leave blank to keep it.</span></div>
<div class="zxsl-field"><input type="password" class="form-control" id="<?php echo $provider; ?>_client_id" name="<?php echo $provider; ?>_client_id" value="" autocomplete="new-password" placeholder="<?php echo $hasId ? 'Saved. Enter a new value only to replace it.' : 'Enter client ID'; ?>"></div></div>
<?php if ($secretLabel !== '') { ?>
<div class="zxsl-row"><div class="zxsl-label"><label for="<?php echo $provider; ?>_client_secret"><?php echo zenx_social_e($secretLabel); ?><?php echo $hasSecret ? ' (saved — leave blank to keep)' : ''; ?></label><span class="zxsl-help">Replace-only: the saved value is never shown. Leave blank to keep it.</span></div>
<div class="zxsl-field"><input type="password" class="form-control" id="<?php echo $provider; ?>_client_secret" name="<?php echo $provider; ?>_client_secret" value="" autocomplete="new-password" placeholder="<?php echo $hasSecret ? 'Saved. Enter a new value only to replace it.' : 'Enter client secret'; ?>"></div></div>
<?php } ?>
<?php if ($provider === 'apple') {
    $hasTeam = trim(zenx_social_current('ZENX_SOCIAL_APPLE_TEAM_ID')) !== '';
    $hasKey = trim(zenx_social_current('ZENX_SOCIAL_APPLE_KEY_ID')) !== '';
    $hasPrivate = trim(zenx_social_current('ZENX_SOCIAL_APPLE_PRIVATE_KEY')) !== '';
?>
<div class="zxsl-row"><div class="zxsl-label"><label for="apple_team_id">Apple Team ID<?php echo $hasTeam ? ' (saved — leave blank to keep)' : ''; ?></label><span class="zxsl-help">Replace-only: leave blank to keep the saved value.</span></div>
<div class="zxsl-field"><input type="password" class="form-control" id="apple_team_id" name="apple_team_id" value="" autocomplete="new-password"></div></div>
<div class="zxsl-row"><div class="zxsl-label"><label for="apple_key_id">Apple Key ID<?php echo $hasKey ? ' (saved — leave blank to keep)' : ''; ?></label><span class="zxsl-help">Replace-only: leave blank to keep the saved value.</span></div>
<div class="zxsl-field"><input type="password" class="form-control" id="apple_key_id" name="apple_key_id" value="" autocomplete="new-password"></div></div>
<div class="zxsl-row"><div class="zxsl-label"><label for="apple_private_key">Apple .p8 Private Key<?php echo $hasPrivate ? ' (saved — leave blank to keep)' : ''; ?></label><span class="zxsl-help">Paste the full .p8 PEM contents only when setting or replacing it.</span></div>
<div class="zxsl-field"><textarea class="form-control" id="apple_private_key" name="apple_private_key" rows="4" autocomplete="off" placeholder="Paste the full .p8 PEM contents only when setting or replacing it."></textarea></div></div>
<?php } if ($provider === 'microsoft') { ?>
<div class="zxsl-row"><div class="zxsl-label"><label for="microsoft_tenant">Microsoft tenant</label><span class="zxsl-help">common = personal + work/school, consumers = personal only, organizations = work/school only, or a tenant ID/domain.</span></div>
<div class="zxsl-field"><input type="text" class="form-control" id="microsoft_tenant" name="microsoft_tenant" value="<?php echo zenx_social_e(zenx_social_current('ZENX_SOCIAL_MICROSOFT_TENANT', 'common')); ?>" style="max-width:320px"></div></div>
<?php } if ($provider === 'x') { ?>
<div class="zxsl-row"><div class="zxsl-label">Request email from X<span class="zxsl-help">Enable “Request email from users” in the X app first.</span></div>
<div class="zxsl-field"><label><input type="checkbox" name="x_request_email" value="1"<?php echo zenx_social_current('ZENX_SOCIAL_X_REQUEST_EMAIL') === '1' ? ' checked' : ''; ?>> Request confirmed email from X (enable “Request email from users” in the X app first)</label></div></div>
<?php } if ($provider === 'facebook') { ?>
<div class="zxsl-row"><div class="zxsl-label"><label for="facebook_graph_version">Facebook Graph API version</label><span class="zxsl-help">Graph API version used for Facebook login, for example v23.0.</span></div>
<div class="zxsl-field"><input type="text" class="form-control" id="facebook_graph_version" name="facebook_graph_version" value="<?php echo zenx_social_e(zenx_social_current('ZENX_SOCIAL_FACEBOOK_GRAPH_VERSION', 'v23.0')); ?>" style="max-width:180px"></div></div>
<?php } if ($provider === 'paypal') { $env = zenx_social_current('ZENX_SOCIAL_PAYPAL_ENVIRONMENT', 'sandbox'); ?>
<div class="zxsl-row"><div class="zxsl-label"><label for="paypal_environment">PayPal environment</label><span class="zxsl-help">Sandbox for testing, Live for real customers.</span></div>
<div class="zxsl-field"><select class="form-control" id="paypal_environment" name="paypal_environment" style="max-width:220px">
<option value="sandbox"<?php echo $env !== 'live' ? ' selected' : ''; ?>>Sandbox</option>
<option value="live"<?php echo $env === 'live' ? ' selected' : ''; ?>>Live</option>
</select></div></div>
<?php } ?>
<div class="zxsl-row"><div class="zxsl-label">Clear saved credentials<span class="zxsl-help">Check and save to remove the saved <?php echo zenx_social_e($label); ?> credentials. This cannot be undone.</span></div>
<div class="zxsl-field"><label><input type="checkbox" name="<?php echo $provider; ?>_clear" value="1"> Clear saved <?php echo zenx_social_e($label); ?> credentials</label></div></div>
</section>
<?php } ?>

<section class="zxsl-pane zxsl-card" id="help" role="tabpanel">
<h2 class="zxsl-sec">Help</h2>
<p class="zxsl-sec-help">Registering providers and how the buttons decide to show.</p>
<div class="zxsl-row"><div class="zxsl-label">Callback URIs<span class="zxsl-help">Register each exact callback URI, shown on that provider's tab, with that provider.</span></div>
<div class="zxsl-field"><p style="margin:0">Register each exact callback URI with that provider. Some providers require app review, a paid developer account, or quota approval before public use; their buttons stay hidden until credentials are saved here.</p></div></div>
<div class="zxsl-row"><div class="zxsl-label">When buttons show<span class="zxsl-help">Buttons appear on Login, Create Account and My Account only for enabled providers with credentials saved.</span></div>
<div class="zxsl-field"><p style="margin:0">With no credentials saved, no buttons show and normal login is unchanged.</p></div></div>
<div class="zxsl-row"><div class="zxsl-label">Saved secrets<span class="zxsl-help">IDs, secrets and keys are replace-only here: saved values are never shown.</span></div>
<div class="zxsl-field"><p style="margin:0">Leave a credential field blank to keep the saved value; type a new value only to replace it, or use that provider's clear checkbox to remove it.</p></div></div>
<div class="zxsl-row"><div class="zxsl-label">Reddit<span class="zxsl-help">Reddit is omitted because its OAuth profile does not provide an email address for store accounts.</span></div>
<div class="zxsl-field"><p style="margin:0">Reddit is not offered as a provider.</p></div></div>
</section>

<p class="zxsl-empty" id="zxslNoMatch">No settings match that search.</p>
<button type="submit" class="btn btn-primary">Save Social Login Settings</button>
</form>
</div>
<script>
(function(){
  var wrap=document.getElementById('zxslWrap');
  var tabs=[].slice.call(document.querySelectorAll('.zxsl-tab'));
  var panes=[].slice.call(document.querySelectorAll('.zxsl-pane'));
  var search=document.getElementById('zxslSearch');
  var expandBtn=document.getElementById('zxslExpand');
  var collapseBtn=document.getElementById('zxslCollapse');
  var current='general';
  function show(id){
    if(!panes.some(function(p){return p.id===id;})) id='general';
    current=id;
    wrap.classList.remove('show-all');
    expandBtn.style.display=''; collapseBtn.style.display='none';
    panes.forEach(function(p){p.style.display='';p.classList.toggle('active',p.id===id);});
    tabs.forEach(function(t){var on=t.getAttribute('data-zxsl-tab')===id;t.classList.toggle('active',on);t.setAttribute('aria-selected',on?'true':'false');});
  }
  tabs.forEach(function(t){t.addEventListener('click',function(){
    var id=t.getAttribute('data-zxsl-tab');
    if(search.value){search.value='';applySearch('');}
    if(history.replaceState) history.replaceState(null,'','#'+id); else location.hash=id;
    show(id);
  });});
  expandBtn.addEventListener('click',function(){
    wrap.classList.add('show-all');
    panes.forEach(function(p){p.classList.add('active');});
    expandBtn.style.display='none'; collapseBtn.style.display='';
  });
  collapseBtn.addEventListener('click',function(){show(current);});
  function applySearch(q){
    q=(q||'').trim().toLowerCase();
    var rows=[].slice.call(document.querySelectorAll('.zxsl-row'));
    if(!q){
      rows.forEach(function(r){r.style.display='';});
      document.getElementById('zxslNoMatch').style.display='none';
      show(current);
      return;
    }
    wrap.classList.add('show-all');
    expandBtn.style.display='none'; collapseBtn.style.display='';
    var any=false;
    panes.forEach(function(p){
      var hit=false;
      [].slice.call(p.querySelectorAll('.zxsl-row')).forEach(function(r){
        var m=r.textContent.toLowerCase().indexOf(q)>-1;
        r.style.display=m?'':'none';
        if(m) hit=true;
      });
      var headHit=(p.querySelector('.zxsl-sec')||{textContent:''}).textContent.toLowerCase().indexOf(q)>-1;
      if(headHit){hit=true;[].slice.call(p.querySelectorAll('.zxsl-row')).forEach(function(r){r.style.display='';});}
      p.classList.toggle('active',hit);
      p.style.display=hit?'':'none';
      if(hit) any=true;
    });
    document.getElementById('zxslNoMatch').style.display=any?'none':'block';
  }
  search.addEventListener('input',function(){
    if(!search.value.trim()){panes.forEach(function(p){p.style.display='';});}
    applySearch(search.value);
  });
  var form=document.getElementById('zxslSettingsForm');
  var dirty=false;
  function markDirty(){dirty=true;document.getElementById('zxslUnsaved').classList.add('show');}
  form.addEventListener('input',markDirty);
  form.addEventListener('change',markDirty);
  form.addEventListener('submit',function(){dirty=false;});
  window.addEventListener('beforeunload',function(e){if(dirty){e.preventDefault();e.returnValue='';}});
  window.addEventListener('hashchange',function(){show(location.hash.replace('#',''));});
  show(location.hash.replace('#',''));
})();
</script>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
<?php require DIR_WS_INCLUDES . 'application_bottom.php'; ?>
