<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
$zco_notifier->notify('NOTIFY_HEADER_START_ZENX_SOCIAL_LOGIN');
require_once dirname(__DIR__, 4) . '/includes/classes/ZenxSocialLoginManager.php';
require DIR_WS_MODULES . zen_get_module_directory('require_languages.php');

$zenx_social_error = '';
$zenx_social_errors = [];
$zenx_social_profile = $_SESSION['zenx_social_pending_profile'] ?? $_SESSION['jns_social_pending_profile'] ?? null; // legacy session dual-read
$zenx_social_address_mode = false;
$zenx_social_address = [];
$action = (string)($_GET['action'] ?? '');

// After a social sign-in, customers without a complete address/phone finish
// that step right away instead of being dropped into the store without one.
$zenx_social_redirect_after_login = static function ($customerId, $profile = null) {
    if (ZenxSocialLoginManager::customerNeedsAddressCompletion($customerId)) {
        $_SESSION['zenx_social_address_pending'] = (int)$customerId;
        if (is_array($profile) && !empty($profile['address_prefill'])) {
            $_SESSION['zenx_social_address_prefill'] = $profile['address_prefill'];
        }
        zen_redirect(zen_href_link('zenx_social_login', 'action=address', 'SSL'));
    }
    unset($_SESSION['zenx_social_address_pending'], $_SESSION['zenx_social_address_prefill']);
    zenx_social_redirect_to_snapshot_or_account();
};

function zenx_social_redirect_to_snapshot_or_account()
{
    $snapshot = $_SESSION['navigation']->snapshot ?? null;
    if (is_array($snapshot) && !empty($snapshot['page'])
        && !in_array($snapshot['page'], [FILENAME_LOGIN, 'create_account', 'zenx_social_login', 'jns_social_login'], true)) {
        $params = '';
        if (!empty($snapshot['get']) && is_array($snapshot['get'])) {
            $get = $snapshot['get'];
            unset($get['main_page']);
            $params = http_build_query($get);
        }
        zen_redirect(zen_href_link($snapshot['page'], $params, 'SSL'));
    }
    zen_redirect(zen_href_link(FILENAME_ACCOUNT, '', 'SSL'));
}

try {
    if ($action === 'start') {
        $provider = strtolower((string)($_GET['provider'] ?? ''));
        if (!isset(ZenxSocialLoginManager::providers()[$provider])) throw new RuntimeException('Unknown provider.');
        zen_redirect(ZenxSocialLoginManager::authorizationUrl($provider));
    }
    if ($action === 'callback') {
        $provider = strtolower((string)($_GET['provider'] ?? ''));
        $callback = array_merge($_GET, $_POST);
        $oauth = $_SESSION['zenx_social_oauth'] ?? $_SESSION['jns_social_oauth'] ?? null; // legacy session dual-read
        unset($_SESSION['zenx_social_oauth'], $_SESSION['jns_social_oauth']);
        $state = (string)($callback['state'] ?? '');
        $appleNonce = $provider === 'apple' ? ZenxSocialLoginManager::appleStateNonce($state) : '';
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
        $profile = ZenxSocialLoginManager::exchangeAndProfile($provider, $code,
            (string)($oauth['verifier'] ?? ''), $callback, (string)($oauth['nonce'] ?? $appleNonce));
        $customerId = ZenxSocialLoginManager::resolveCustomer($profile);
        if ($customerId <= 0) {
            $_SESSION['zenx_social_pending_profile'] = $profile;
            zen_redirect(zen_href_link('zenx_social_login', 'action=complete', 'SSL'));
        }
        unset($_SESSION['zenx_social_pending_profile']);
        ZenxSocialLoginManager::loginCustomer($customerId);
        $zenx_social_redirect_after_login($customerId, $profile);
    }
    if ($action === 'complete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!is_array($zenx_social_profile)) throw new RuntimeException('Social sign-in session expired.');
        if (!hash_equals((string)($_SESSION['securityToken'] ?? ''), (string)($_POST['securityToken'] ?? ''))) {
            throw new RuntimeException('Security token mismatch.');
        }
        $zenx_social_profile['first_name'] = trim(strip_tags((string)($_POST['firstname'] ?? '')));
        $zenx_social_profile['last_name'] = trim(strip_tags((string)($_POST['lastname'] ?? '')));
        $enteredEmail = strtolower(trim((string)($_POST['email_address'] ?? '')));
        if ($enteredEmail !== ($zenx_social_profile['email'] ?? '')) {
            $zenx_social_profile['email_verified'] = false;
        }
        $zenx_social_profile['email'] = $enteredEmail;
        $customerId = ZenxSocialLoginManager::resolveCustomer($zenx_social_profile);
        if ($customerId <= 0) throw new RuntimeException('Please enter your first name, last name and a valid email.');
        $profile = $zenx_social_profile;
        unset($_SESSION['zenx_social_pending_profile']);
        ZenxSocialLoginManager::loginCustomer($customerId);
        $zenx_social_redirect_after_login($customerId, $profile);
    }
    if ($action === 'address') {
        if (!zen_is_logged_in() || zen_in_guest_checkout()) {
            zen_redirect(zen_href_link(FILENAME_LOGIN, '', 'SSL'));
        }
        $customerId = (int)$_SESSION['customer_id'];
        if (!ZenxSocialLoginManager::customerNeedsAddressCompletion($customerId)) {
            unset($_SESSION['zenx_social_address_pending'], $_SESSION['zenx_social_address_prefill']);
            zen_redirect(zen_href_link(FILENAME_ACCOUNT, '', 'SSL'));
        }
        $zenx_social_address_mode = true;
        $zenx_social_address = ZenxSocialLoginManager::customerAddressData($customerId) ?? [];
        // Prefill blank fields from the provider (e.g. Google People API)
        // when available; the customer confirms/edits before anything saves.
        $prefill = $_SESSION['zenx_social_address_prefill'] ?? $_SESSION['jns_social_address_prefill'] ?? []; // legacy dual-read
        if (is_array($prefill)) {
            foreach ($prefill as $key => $value) {
                if (empty($zenx_social_address[$key]) && $value !== '' && $value !== 0) {
                    $zenx_social_address[$key] = $value;
                }
            }
        }
        if (empty($zenx_social_address['country_id'])) {
            $zenx_social_address['country_id'] = (int)(ZenxSocialLoginManager::coreConfig('SHOW_CREATE_ACCOUNT_DEFAULT_COUNTRY')
                ?: ZenxSocialLoginManager::coreConfig('STORE_COUNTRY'));
        }
        $zenx_social_profile = [
            'first_name' => $zenx_social_address['first_name'] ?? '',
            'last_name' => $zenx_social_address['last_name'] ?? '',
            'email' => $zenx_social_address['email'] ?? '',
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals((string)($_SESSION['securityToken'] ?? ''), (string)($_POST['securityToken'] ?? ''))) {
                throw new RuntimeException('Security token mismatch.');
            }
            [$zenx_social_errors, $clean] = ZenxSocialLoginManager::validateAddress($_POST);
            $zenx_social_address = array_merge($zenx_social_address, $clean);
            $zenx_social_profile['first_name'] = $clean['first_name'];
            $zenx_social_profile['last_name'] = $clean['last_name'];
            if ($zenx_social_errors === []) {
                ZenxSocialLoginManager::saveCustomerAddress($customerId, $clean);
                unset($_SESSION['zenx_social_address_pending'], $_SESSION['zenx_social_address_prefill']);
                $messageStack->add_session('account', TEXT_SOCIAL_ADDRESS_SAVED, 'success');
                zenx_social_redirect_to_snapshot_or_account();
            }
            $zenx_social_error = TEXT_SOCIAL_ADDRESS_ERROR;
        }
    }
    if ($action !== 'complete' && $action !== 'address') {
        throw new RuntimeException('Social sign-in session expired.');
    }
    if ($action === 'complete' && !is_array($zenx_social_profile)) {
        throw new RuntimeException('Social sign-in session expired.');
    }
} catch (Throwable $e) {
    $zenx_social_error = $e->getMessage();
    error_log('zenX social login: ' . $zenx_social_error);
    if ($action !== 'complete' && $action !== 'address') {
        $messageStack->add_session('login', TEXT_SOCIAL_ERROR . ' ' . $zenx_social_error, 'error');
        zen_redirect(zen_href_link(FILENAME_LOGIN, '', 'SSL'));
    }
    if ($action === 'address') {
        $zenx_social_address_mode = true;
        if ($zenx_social_address === [] && zen_is_logged_in()) {
            $zenx_social_address = ZenxSocialLoginManager::customerAddressData((int)$_SESSION['customer_id']) ?? [];
            $zenx_social_profile = [
                'first_name' => $zenx_social_address['first_name'] ?? '',
                'last_name' => $zenx_social_address['last_name'] ?? '',
                'email' => $zenx_social_address['email'] ?? '',
            ];
        }
    }
}
$breadcrumb->add(NAVBAR_TITLE);
$zco_notifier->notify('NOTIFY_HEADER_END_ZENX_SOCIAL_LOGIN');
