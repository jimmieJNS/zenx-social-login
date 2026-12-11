<?php
$zco_notifier->notify('NOTIFY_HEADER_START_JNS_SOCIAL_LOGIN');
require_once dirname(__DIR__, 4) . '/includes/classes/JnsSocialLoginManager.php';
require DIR_WS_MODULES . zen_get_module_directory('require_languages.php');

$jns_social_error = '';
$jns_social_profile = $_SESSION['jns_social_pending_profile'] ?? null;
$action = (string)($_GET['action'] ?? '');

try {
    if ($action === 'start') {
        $provider = strtolower((string)($_GET['provider'] ?? ''));
        if (!isset(JnsSocialLoginManager::providers()[$provider])) throw new RuntimeException('Unknown provider.');
        zen_redirect(JnsSocialLoginManager::authorizationUrl($provider));
    }
    if ($action === 'callback') {
        $provider = strtolower((string)($_GET['provider'] ?? ''));
        $callback = array_merge($_GET, $_POST);
        $oauth = $_SESSION['jns_social_oauth'] ?? null;
        unset($_SESSION['jns_social_oauth']);
        $state = (string)($callback['state'] ?? '');
        $appleNonce = $provider === 'apple' ? JnsSocialLoginManager::appleStateNonce($state) : '';
        if (!is_array($oauth) || ($oauth['provider'] ?? '') !== $provider
            || time() - (int)($oauth['created'] ?? 0) > 600
            || !hash_equals((string)($oauth['state'] ?? ''), $state)) {
            // Apple uses form_post; a cross-site POST may not carry the session cookie.
            // Its state is HMAC-signed and carries the nonce, so it can stand alone.
            if ($appleNonce === '') {
                throw new RuntimeException('Social sign-in session expired or state mismatch.');
            }
            $oauth = ['provider' => $provider, 'verifier' => '', 'nonce' => $appleNonce];
        }
        if (!empty($callback['error'])) throw new RuntimeException('Social sign-in was cancelled or denied.');
        $code = (string)($callback['code'] ?? '');
        if ($code === '') throw new RuntimeException('Provider did not return an authorization code.');
        $profile = JnsSocialLoginManager::exchangeAndProfile($provider, $code,
            (string)($oauth['verifier'] ?? ''), $callback, (string)($oauth['nonce'] ?? $appleNonce));
        $customerId = JnsSocialLoginManager::resolveCustomer($profile);
        if ($customerId <= 0) {
            $_SESSION['jns_social_pending_profile'] = $profile;
            zen_redirect(zen_href_link('jns_social_login', 'action=complete', 'SSL'));
        }
        unset($_SESSION['jns_social_pending_profile']);
        JnsSocialLoginManager::loginCustomer($customerId);
        zen_redirect(zen_href_link(FILENAME_ACCOUNT, '', 'SSL'));
    }
    if ($action === 'complete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!is_array($jns_social_profile)) throw new RuntimeException('Social sign-in session expired.');
        if (!hash_equals((string)($_SESSION['securityToken'] ?? ''), (string)($_POST['securityToken'] ?? ''))) {
            throw new RuntimeException('Security token mismatch.');
        }
        $jns_social_profile['first_name'] = trim(strip_tags((string)($_POST['firstname'] ?? '')));
        $jns_social_profile['last_name'] = trim(strip_tags((string)($_POST['lastname'] ?? '')));
        $enteredEmail = strtolower(trim((string)($_POST['email_address'] ?? '')));
        if ($enteredEmail !== ($jns_social_profile['email'] ?? '')) {
            $jns_social_profile['email_verified'] = false;
        }
        $jns_social_profile['email'] = $enteredEmail;
        $customerId = JnsSocialLoginManager::resolveCustomer($jns_social_profile);
        if ($customerId <= 0) throw new RuntimeException('Please enter your first name, last name and a valid email.');
        unset($_SESSION['jns_social_pending_profile']);
        JnsSocialLoginManager::loginCustomer($customerId);
        zen_redirect(zen_href_link(FILENAME_ACCOUNT, '', 'SSL'));
    }
    if ($action !== 'complete' || !is_array($jns_social_profile)) {
        throw new RuntimeException('Social sign-in session expired.');
    }
} catch (Throwable $e) {
    $jns_social_error = $e->getMessage();
    error_log('JNS social login: ' . $jns_social_error);
    if ($action !== 'complete') {
        $messageStack->add_session('login', TEXT_SOCIAL_ERROR . ' ' . $jns_social_error, 'error');
        zen_redirect(zen_href_link(FILENAME_LOGIN, '', 'SSL'));
    }
}
$breadcrumb->add(NAVBAR_TITLE);
$zco_notifier->notify('NOTIFY_HEADER_END_JNS_SOCIAL_LOGIN');
