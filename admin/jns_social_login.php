<?php
/** Tools > Social Login. Native OAuth; secrets are replace-only and never rendered. */
require 'includes/application_top.php';
global $db, $messageStack;

function jns_social_e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function jns_social_current($key, $default = '') { return defined($key) ? (string)constant($key) : (string)$default; }
function jns_social_save($key, $value) {
    global $db;
    $db->Execute("INSERT INTO " . TABLE_CONFIGURATION
        . " (configuration_title, configuration_key, configuration_value, configuration_description,"
        . " configuration_group_id, sort_order, date_added) VALUES ('" . zen_db_input($key) . "','"
        . zen_db_input($key) . "','" . zen_db_input($value) . "','Managed in Tools > Social Login.',(SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP . " WHERE configuration_group_title = 'zenX Social Login' LIMIT 1),10,NOW())"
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
        zen_redirect(zen_href_link(FILENAME_JNS_SOCIAL_LOGIN));
    }
    jns_social_save('JNS_SOCIAL_ENABLED', !empty($_POST['enabled']) ? '1' : '0');
    jns_social_save('JNS_SOCIAL_ALLOW_CREATE_ACCOUNT', !empty($_POST['allow_create']) ? '1' : '0');
    jns_social_save('JNS_SOCIAL_AUTO_LINK_VERIFIED_EMAIL', !empty($_POST['auto_link']) ? '1' : '0');
    foreach ($providers as $provider => $meta) {
        $p = strtoupper($provider);
        jns_social_save("JNS_SOCIAL_{$p}_ENABLED", !empty($_POST[$provider . '_enabled']) ? '1' : '0');
        if (!empty($_POST[$provider . '_clear'])) {
            jns_social_save("JNS_SOCIAL_{$p}_CLIENT_ID", '');
            jns_social_save("JNS_SOCIAL_{$p}_CLIENT_SECRET", '');
            if ($provider === 'apple') {
                jns_social_save('JNS_SOCIAL_APPLE_TEAM_ID', '');
                jns_social_save('JNS_SOCIAL_APPLE_KEY_ID', '');
                jns_social_save('JNS_SOCIAL_APPLE_PRIVATE_KEY', '');
            }
        } else {
            $id = trim((string)($_POST[$provider . '_client_id'] ?? ''));
            $secret = trim((string)($_POST[$provider . '_client_secret'] ?? ''));
            if ($id !== '') jns_social_save("JNS_SOCIAL_{$p}_CLIENT_ID", $id);
            if ($secret !== '') jns_social_save("JNS_SOCIAL_{$p}_CLIENT_SECRET", $secret);
        }
    }
    foreach (['apple_team_id' => 'JNS_SOCIAL_APPLE_TEAM_ID',
              'apple_key_id' => 'JNS_SOCIAL_APPLE_KEY_ID',
              'apple_private_key' => 'JNS_SOCIAL_APPLE_PRIVATE_KEY'] as $field => $key) {
        $value = trim((string)($_POST[$field] ?? ''));
        if ($value !== '' && empty($_POST['apple_clear'])) jns_social_save($key, $value);
    }
    $tenant = trim((string)($_POST['microsoft_tenant'] ?? 'common'));
    jns_social_save('JNS_SOCIAL_MICROSOFT_TENANT',
        preg_match('/^[A-Za-z0-9.-]+$/', $tenant) ? $tenant : 'common');
    jns_social_save('JNS_SOCIAL_X_REQUEST_EMAIL', !empty($_POST['x_request_email']) ? '1' : '0');
    $version = trim((string)($_POST['facebook_graph_version'] ?? 'v23.0'));
    if (preg_match('/^v\d+\.\d+$/', $version)) jns_social_save('JNS_SOCIAL_FACEBOOK_GRAPH_VERSION', $version);
    jns_social_save('JNS_SOCIAL_PAYPAL_ENVIRONMENT',
        ($_POST['paypal_environment'] ?? 'sandbox') === 'live' ? 'live' : 'sandbox');
    $db->Execute("DELETE FROM " . TABLE_DB_CACHE);
    $messageStack->add_session('Social Login settings saved. Secrets remain masked.', 'success');
    zen_redirect(zen_href_link(FILENAME_JNS_SOCIAL_LOGIN));
}
$callbackBase = rtrim((string)HTTP_SERVER, '/') . '/' . ltrim((string)DIR_WS_CATALOG, '/')
    . 'index.php?main_page=jns_social_login&action=callback&provider=';
?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<meta charset="<?php echo CHARSET; ?>">
<title>Social Login</title>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<div class="container-fluid">
<h1>Social Login</h1>
<p>Native universal OAuth/OIDC — no OneAll or other intermediary. Buttons appear on Login,
Create Account and My Account only for enabled providers with credentials saved, so a store
can turn on only the providers it has registered. IDs, secrets and keys are replace-only
here: saved values are never shown.</p>
<form method="post" action="<?php echo zen_href_link(FILENAME_JNS_SOCIAL_LOGIN); ?>">
<input type="hidden" name="securityToken" value="<?php echo jns_social_e($_SESSION['securityToken'] ?? ''); ?>">
<div class="form-group">
<label><input type="checkbox" name="enabled" value="1"<?php echo jns_social_current('JNS_SOCIAL_ENABLED') === '1' ? ' checked' : ''; ?>>
 Enable social login</label><br>
<label><input type="checkbox" name="allow_create" value="1"<?php echo jns_social_current('JNS_SOCIAL_ALLOW_CREATE_ACCOUNT', '1') === '1' ? ' checked' : ''; ?>>
 Create a store account for a new social customer</label><br>
<label><input type="checkbox" name="auto_link" value="1"<?php echo jns_social_current('JNS_SOCIAL_AUTO_LINK_VERIFIED_EMAIL', '1') === '1' ? ' checked' : ''; ?>>
 Link to an existing store account when the provider verifies the same email</label>
</div>
<?php foreach ($providers as $provider => $meta) {
    [$label, $idLabel, $secretLabel, $help] = $meta;
    $p = strtoupper($provider);
    $hasId = trim(jns_social_current("JNS_SOCIAL_{$p}_CLIENT_ID")) !== '';
    $hasSecret = trim(jns_social_current("JNS_SOCIAL_{$p}_CLIENT_SECRET")) !== '';
    $configured = $hasId && ($provider === 'apple'
        ? trim(jns_social_current('JNS_SOCIAL_APPLE_TEAM_ID')) !== ''
            && trim(jns_social_current('JNS_SOCIAL_APPLE_KEY_ID')) !== ''
            && trim(jns_social_current('JNS_SOCIAL_APPLE_PRIVATE_KEY')) !== ''
        : $hasSecret);
?>
<fieldset style="border:1px solid #ddd;padding:16px;margin:16px 0">
<legend><?php echo jns_social_e($label); ?> — <?php echo $configured ? 'credentials saved' : 'credentials needed'; ?></legend>
<label><input type="checkbox" name="<?php echo $provider; ?>_enabled" value="1"<?php echo jns_social_current("JNS_SOCIAL_{$p}_ENABLED", '1') === '1' ? ' checked' : ''; ?>>
 Enable <?php echo jns_social_e($label); ?></label>
<div class="form-group">
<label>Redirect / callback URI to register with <?php echo jns_social_e($label); ?></label>
<input type="text" class="form-control" readonly value="<?php echo jns_social_e($callbackBase . $provider); ?>">
</div>
<div class="form-group">
<label for="<?php echo $provider; ?>_client_id"><?php echo jns_social_e($idLabel); ?>
<?php echo $hasId ? '(saved — leave blank to keep)' : ''; ?></label>
<input type="password" class="form-control" id="<?php echo $provider; ?>_client_id"
 name="<?php echo $provider; ?>_client_id" value="" autocomplete="new-password"
 placeholder="<?php echo $hasId ? 'Saved. Enter a new value only to replace it.' : 'Enter client ID'; ?>">
</div>
<?php if ($secretLabel !== '') { ?>
<div class="form-group">
<label for="<?php echo $provider; ?>_client_secret"><?php echo jns_social_e($secretLabel); ?>
<?php echo $hasSecret ? '(saved — leave blank to keep)' : ''; ?></label>
<input type="password" class="form-control" id="<?php echo $provider; ?>_client_secret"
 name="<?php echo $provider; ?>_client_secret" value="" autocomplete="new-password"
 placeholder="<?php echo $hasSecret ? 'Saved. Enter a new value only to replace it.' : 'Enter client secret'; ?>">
</div>
<?php } ?>
<p class="help-block"><?php echo jns_social_e($help); ?></p>
<label><input type="checkbox" name="<?php echo $provider; ?>_clear" value="1">
 Clear saved <?php echo jns_social_e($label); ?> credentials</label>
<?php if ($provider === 'apple') {
    $hasTeam = trim(jns_social_current('JNS_SOCIAL_APPLE_TEAM_ID')) !== '';
    $hasKey = trim(jns_social_current('JNS_SOCIAL_APPLE_KEY_ID')) !== '';
    $hasPrivate = trim(jns_social_current('JNS_SOCIAL_APPLE_PRIVATE_KEY')) !== '';
?>
<div class="form-group"><label for="apple_team_id">Apple Team ID <?php echo $hasTeam ? '(saved — leave blank to keep)' : ''; ?></label>
<input type="password" class="form-control" id="apple_team_id" name="apple_team_id" value="" autocomplete="new-password"></div>
<div class="form-group"><label for="apple_key_id">Apple Key ID <?php echo $hasKey ? '(saved — leave blank to keep)' : ''; ?></label>
<input type="password" class="form-control" id="apple_key_id" name="apple_key_id" value="" autocomplete="new-password"></div>
<div class="form-group"><label for="apple_private_key">Apple .p8 Private Key <?php echo $hasPrivate ? '(saved — leave blank to keep)' : ''; ?></label>
<textarea class="form-control" id="apple_private_key" name="apple_private_key" rows="4" autocomplete="off"
 placeholder="Paste the full .p8 PEM contents only when setting or replacing it."></textarea></div>
<?php } if ($provider === 'microsoft') { ?>
<div class="form-group" style="margin-top:12px"><label for="microsoft_tenant">Microsoft tenant</label>
<input type="text" class="form-control" id="microsoft_tenant" name="microsoft_tenant"
 value="<?php echo jns_social_e(jns_social_current('JNS_SOCIAL_MICROSOFT_TENANT', 'common')); ?>" style="max-width:320px">
<p class="help-block">common = personal + work/school, consumers = personal only, organizations = work/school only, or a tenant ID/domain.</p></div>
<?php } if ($provider === 'x') { ?>
<label style="display:block;margin-top:12px"><input type="checkbox" name="x_request_email" value="1"<?php echo jns_social_current('JNS_SOCIAL_X_REQUEST_EMAIL') === '1' ? ' checked' : ''; ?>>
 Request confirmed email from X (enable “Request email from users” in the X app first)</label>
<?php } if ($provider === 'facebook') { ?>
<div class="form-group" style="margin-top:12px">
<label for="facebook_graph_version">Facebook Graph API version</label>
<input type="text" class="form-control" id="facebook_graph_version" name="facebook_graph_version"
 value="<?php echo jns_social_e(jns_social_current('JNS_SOCIAL_FACEBOOK_GRAPH_VERSION', 'v23.0')); ?>" style="max-width:180px">
</div>
<?php } if ($provider === 'paypal') { $env = jns_social_current('JNS_SOCIAL_PAYPAL_ENVIRONMENT', 'sandbox'); ?>
<div class="form-group" style="margin-top:12px">
<label for="paypal_environment">PayPal environment</label>
<select class="form-control" id="paypal_environment" name="paypal_environment" style="max-width:220px">
<option value="sandbox"<?php echo $env !== 'live' ? ' selected' : ''; ?>>Sandbox</option>
<option value="live"<?php echo $env === 'live' ? ' selected' : ''; ?>>Live</option>
</select>
</div>
<?php } ?>
</fieldset>
<?php } ?>
<button type="submit" class="btn btn-primary">Save Social Login Settings</button>
</form>
<p style="margin-top:16px">Register each exact callback URI with that provider. Some providers
require app review, a paid developer account, or quota approval before public use; their buttons
stay hidden until credentials are saved here. Reddit is omitted because its OAuth profile does
not provide an email address for store accounts.</p>
</div>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
<?php require DIR_WS_INCLUDES . 'application_bottom.php'; ?>
