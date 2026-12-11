<?php
/** Native universal social OAuth/OIDC. No OneAll or other intermediary. */

// zen_config() is provided by the One-Page Checkout plugin on stores that have
// it; on a stock store it does not exist. It only reads a defined configuration
// constant (or returns the default), so define the same tiny helper here when
// it is missing. The guard keeps this from colliding with OPC when present.
if (!function_exists('zen_config')) {
    function zen_config(string $key, mixed $default = null): mixed
    {
        return defined($key) ? constant($key) : $default;
    }
}
class JnsSocialLoginManager
{
    public static function setting($key, $default = '')
    {
        return defined($key) ? (string)constant($key) : (string)$default;
    }
    public static function enabled()
    {
        return self::setting('JNS_SOCIAL_ENABLED', '0') === '1';
    }
    public static function providers()
    {
        return [
            'facebook' => ['label' => 'Facebook', 'short' => 'f', 'class' => 'facebook'],
            'google' => ['label' => 'Google', 'short' => 'G', 'class' => 'google'],
            'apple' => ['label' => 'Apple', 'short' => 'A', 'class' => 'apple'],
            'microsoft' => ['label' => 'Microsoft', 'short' => 'M', 'class' => 'microsoft'],
            'amazon' => ['label' => 'Amazon', 'short' => 'a', 'class' => 'amazon'],
            'paypal' => ['label' => 'PayPal', 'short' => 'P', 'class' => 'paypal'],
            'x' => ['label' => 'X', 'short' => 'X', 'class' => 'x'],
            'linkedin' => ['label' => 'LinkedIn', 'short' => 'in', 'class' => 'linkedin'],
            'github' => ['label' => 'GitHub', 'short' => 'GH', 'class' => 'github'],
            'yahoo' => ['label' => 'Yahoo', 'short' => 'Y!', 'class' => 'yahoo'],
            'discord' => ['label' => 'Discord', 'short' => 'D', 'class' => 'discord'],
            'spotify' => ['label' => 'Spotify', 'short' => 'S', 'class' => 'spotify'],
            'twitch' => ['label' => 'Twitch', 'short' => 'T', 'class' => 'twitch'],
        ];
    }
    private static function credentialKeys($provider)
    {
        $p = strtoupper($provider);
        return ["JNS_SOCIAL_{$p}_CLIENT_ID", "JNS_SOCIAL_{$p}_CLIENT_SECRET"];
    }
    public static function providerEnabled($provider)
    {
        return self::enabled()
            && self::setting('JNS_SOCIAL_' . strtoupper($provider) . '_ENABLED', '0') === '1';
    }
    public static function providerConfigured($provider)
    {
        if (!self::providerEnabled($provider)) return false;
        [$idKey, $secretKey] = self::credentialKeys($provider);
        if (trim(self::setting($idKey)) === '') return false;
        if ($provider === 'apple') {
            return trim(self::setting('JNS_SOCIAL_APPLE_TEAM_ID')) !== ''
                && trim(self::setting('JNS_SOCIAL_APPLE_KEY_ID')) !== ''
                && trim(self::setting('JNS_SOCIAL_APPLE_PRIVATE_KEY')) !== '';
        }
        return trim(self::setting($secretKey)) !== '';
    }
    public static function configuredProviders()
    {
        return array_filter(array_keys(self::providers()), [self::class, 'providerConfigured']);
    }
    public static function callbackUrl($provider)
    {
        $base = rtrim((string)HTTP_SERVER, '/') . '/' . ltrim((string)DIR_WS_CATALOG, '/');
        return $base . 'index.php?main_page=jns_social_login&action=callback&provider=' . rawurlencode($provider);
    }
    public static function startUrl($provider)
    {
        return zen_href_link('jns_social_login', 'action=start&provider=' . rawurlencode($provider), 'SSL');
    }
    public static function buttonsHtml($linkMode = false)
    {
        $providers = self::configuredProviders();
        if ($providers === []) return '';
        $heading = $linkMode ? 'Connect a social account' : 'Continue with';
        $html = '<section class="jns-social-login" aria-label="' . htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') . '">'
            . '<div class="jns-social-login-heading">' . htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') . '</div>'
            . '<div class="jns-social-login-buttons">';
        foreach ($providers as $provider) {
            $meta = self::providers()[$provider];
            $html .= '<a class="jns-social-btn jns-social-' . $meta['class'] . '" href="'
                . htmlspecialchars(self::startUrl($provider), ENT_QUOTES, 'UTF-8') . '">'
                . '<span aria-hidden="true">' . htmlspecialchars($meta['short'], ENT_QUOTES, 'UTF-8') . '</span>'
                . htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8') . '</a>';
        }
        return $html . '</div><div class="jns-social-login-divider"><span>or</span></div></section>';
    }
    public static function authorizationUrl($provider)
    {
        if (!self::providerConfigured($provider)) throw new RuntimeException('Provider is not configured.');
        [$idKey] = self::credentialKeys($provider);
        $clientId = trim(self::setting($idKey));
        $state = bin2hex(random_bytes(32));
        $nonce = bin2hex(random_bytes(24));
        $verifier = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        if ($provider === 'apple') $state = self::appleSignedState($nonce);
        $_SESSION['jns_social_oauth'] = [
            'provider' => $provider, 'state' => $state, 'verifier' => $verifier,
            'nonce' => $nonce, 'created' => time(),
            'return_page' => (string)($_GET['return_page'] ?? ''),
        ];
        $redirect = self::callbackUrl($provider);
        $base = ['client_id' => $clientId, 'redirect_uri' => $redirect,
            'response_type' => 'code', 'state' => $state];
        $pkce = ['code_challenge' => $challenge, 'code_challenge_method' => 'S256'];
        switch ($provider) {
            case 'facebook':
                $params = $base + ['scope' => 'public_profile,email'];
                return 'https://www.facebook.com/' . self::facebookVersion() . '/dialog/oauth?' . http_build_query($params);
            case 'google':
                $params = $base + $pkce + ['scope' => 'openid email profile', 'nonce' => $nonce,
                    'access_type' => 'online', 'prompt' => 'select_account'];
                return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
            case 'apple':
                $params = $base + ['scope' => 'name email', 'response_mode' => 'form_post', 'nonce' => $nonce];
                return 'https://appleid.apple.com/auth/authorize?' . http_build_query($params);
            case 'microsoft':
                $params = $base + $pkce + ['scope' => 'openid profile email', 'nonce' => $nonce,
                    'response_mode' => 'query', 'prompt' => 'select_account'];
                return 'https://login.microsoftonline.com/' . self::microsoftTenant()
                    . '/oauth2/v2.0/authorize?' . http_build_query($params);
            case 'amazon':
                return 'https://www.amazon.com/ap/oa?' . http_build_query($base + ['scope' => 'profile']);
            case 'paypal':
                $host = self::paypalEnvironment() === 'live' ? 'www.paypal.com' : 'www.sandbox.paypal.com';
                $params = ['flowEntry' => 'static'] + $base + ['scope' => 'openid profile email'];
                return 'https://' . $host . '/connect?' . http_build_query($params);
            case 'x':
                $scope = 'tweet.read users.read'
                    . (self::setting('JNS_SOCIAL_X_REQUEST_EMAIL', '0') === '1' ? ' users.email' : '');
                return 'https://x.com/i/oauth2/authorize?' . http_build_query($base + $pkce + ['scope' => $scope]);
            case 'linkedin':
                return 'https://www.linkedin.com/oauth/v2/authorization?'
                    . http_build_query($base + ['scope' => 'openid profile email', 'nonce' => $nonce]);
            case 'github':
                return 'https://github.com/login/oauth/authorize?'
                    . http_build_query($base + $pkce + ['scope' => 'read:user user:email']);
            case 'yahoo':
                return 'https://api.login.yahoo.com/oauth2/request_auth?'
                    . http_build_query($base + ['scope' => 'openid profile email', 'nonce' => $nonce]);
            case 'discord':
                return 'https://discord.com/oauth2/authorize?'
                    . http_build_query($base + ['scope' => 'identify email', 'prompt' => 'consent']);
            case 'spotify':
                return 'https://accounts.spotify.com/authorize?'
                    . http_build_query($base + ['scope' => 'user-read-private user-read-email']);
            case 'twitch':
                return 'https://id.twitch.tv/oauth2/authorize?'
                    . http_build_query($base + ['scope' => 'user:read:email']);
        }
        throw new RuntimeException('Unknown provider.');
    }
    public static function microsoftTenant()
    {
        $tenant = trim(self::setting('JNS_SOCIAL_MICROSOFT_TENANT', 'common'));
        return preg_match('/^[A-Za-z0-9.-]+$/', $tenant) ? $tenant : 'common';
    }
    private static function appleStateKey()
    {
        return hash('sha256', trim(self::setting('JNS_SOCIAL_APPLE_CLIENT_ID')) . '|'
            . trim(self::setting('JNS_SOCIAL_APPLE_TEAM_ID')) . '|'
            . trim(self::setting('JNS_SOCIAL_APPLE_KEY_ID')) . '|'
            . trim(self::setting('JNS_SOCIAL_APPLE_PRIVATE_KEY')), true);
    }
    private static function appleSignedState($nonce)
    {
        $payload = $nonce . '.' . (time() + 600);
        return $payload . '.' . hash_hmac('sha256', $payload, self::appleStateKey());
    }
    public static function appleStateNonce($state)
    {
        $parts = explode('.', (string)$state);
        if (count($parts) !== 3 || (int)$parts[1] < time()) return '';
        $payload = $parts[0] . '.' . $parts[1];
        return hash_equals(hash_hmac('sha256', $payload, self::appleStateKey()), $parts[2])
            ? $parts[0] : '';
    }
    private static function facebookVersion()
    {
        $v = trim(self::setting('JNS_SOCIAL_FACEBOOK_GRAPH_VERSION', 'v23.0'));
        return preg_match('/^v\d+\.\d+$/', $v) ? $v : 'v23.0';
    }
    public static function paypalEnvironment()
    {
        return self::setting('JNS_SOCIAL_PAYPAL_ENVIRONMENT', 'sandbox') === 'live' ? 'live' : 'sandbox';
    }
    public static function exchangeAndProfile($provider, $code, $verifier, $callback = [], $nonce = '')
    {
        [$idKey, $secretKey] = self::credentialKeys($provider);
        $clientId = trim(self::setting($idKey));
        $secret = trim(self::setting($secretKey));
        $redirect = self::callbackUrl($provider);
        $basic = 'Authorization: Basic ' . base64_encode($clientId . ':' . $secret);
        $tokenForm = ['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => $redirect];

        switch ($provider) {
            case 'facebook':
                $version = self::facebookVersion();
                $token = self::httpJson('POST', 'https://graph.facebook.com/' . $version . '/oauth/access_token', [
                    'client_id' => $clientId, 'client_secret' => $secret,
                    'redirect_uri' => $redirect, 'code' => $code,
                ]);
                $access = self::accessToken($token, 'Facebook');
                $profile = self::httpJson('GET', 'https://graph.facebook.com/' . $version
                    . '/me?fields=id,first_name,last_name,name,email', [], ['Authorization: Bearer ' . $access]);
                return self::profile($provider, $profile['id'] ?? '', $profile['email'] ?? '',
                    $profile['first_name'] ?? '', $profile['last_name'] ?? '', $profile['name'] ?? '', false);
            case 'google':
                $token = self::httpJson('POST', 'https://oauth2.googleapis.com/token',
                    $tokenForm + ['client_id' => $clientId, 'client_secret' => $secret, 'code_verifier' => $verifier]);
                $profile = self::bearerProfile('https://openidconnect.googleapis.com/v1/userinfo', $token, 'Google');
                return self::oidcProfile($provider, $profile);
            case 'apple':
                $token = self::httpJson('POST', 'https://appleid.apple.com/auth/token', $tokenForm + [
                    'client_id' => $clientId, 'client_secret' => self::appleClientSecret($clientId),
                ]);
                if (empty($token['id_token'])) throw new RuntimeException('Apple token exchange failed.');
                $claims = self::verifyJwt((string)$token['id_token'], 'https://appleid.apple.com/auth/keys',
                    'https://appleid.apple.com', $clientId, $nonce);
                $first = ''; $last = ''; $name = '';
                $user = json_decode((string)($callback['user'] ?? ''), true);
                if (is_array($user) && is_array($user['name'] ?? null)) {
                    $first = (string)($user['name']['firstName'] ?? '');
                    $last = (string)($user['name']['lastName'] ?? '');
                    $name = trim($first . ' ' . $last);
                }
                return self::profile($provider, $claims['sub'] ?? '', $claims['email'] ?? '',
                    $first, $last, $name, self::truthy($claims['email_verified'] ?? false));
            case 'microsoft':
                $token = self::httpJson('POST', 'https://login.microsoftonline.com/' . self::microsoftTenant()
                    . '/oauth2/v2.0/token', $tokenForm + [
                        'client_id' => $clientId, 'client_secret' => $secret, 'code_verifier' => $verifier,
                        'scope' => 'openid profile email',
                    ]);
                $profile = self::bearerProfile('https://graph.microsoft.com/oidc/userinfo', $token, 'Microsoft');
                return self::oidcProfile($provider, $profile);
            case 'amazon':
                $token = self::httpJson('POST', 'https://api.amazon.com/auth/o2/token',
                    $tokenForm + ['client_id' => $clientId, 'client_secret' => $secret]);
                $profile = self::bearerProfile('https://api.amazon.com/user/profile', $token, 'Amazon');
                return self::profile($provider, $profile['user_id'] ?? '', $profile['email'] ?? '',
                    '', '', $profile['name'] ?? '', false);
            case 'paypal':
                $api = self::paypalEnvironment() === 'live' ? 'api-m.paypal.com' : 'api-m.sandbox.paypal.com';
                $token = self::httpJson('POST', 'https://' . $api . '/v1/oauth2/token', $tokenForm, [$basic]);
                $profile = self::bearerProfile('https://' . $api
                    . '/v1/identity/oauth2/userinfo?schema=openid', $token, 'PayPal');
                $verified = !empty($profile['email_verified']) || !empty($profile['verified_account']);
                return self::profile($provider, $profile['user_id'] ?? ($profile['sub'] ?? ''),
                    $profile['email'] ?? '', $profile['given_name'] ?? '', $profile['family_name'] ?? '',
                    $profile['name'] ?? '', $verified);
            case 'x':
                $token = self::httpJson('POST', 'https://api.x.com/2/oauth2/token',
                    $tokenForm + ['client_id' => $clientId, 'code_verifier' => $verifier], [$basic]);
                $access = self::accessToken($token, 'X');
                $fields = self::setting('JNS_SOCIAL_X_REQUEST_EMAIL', '0') === '1'
                    ? 'name,username,confirmed_email' : 'name,username';
                $result = self::httpJson('GET', 'https://api.x.com/2/users/me?user.fields=' . $fields,
                    [], ['Authorization: Bearer ' . $access]);
                $profile = is_array($result['data'] ?? null) ? $result['data'] : [];
                $email = (string)($profile['confirmed_email'] ?? '');
                return self::profile($provider, $profile['id'] ?? '', $email, '', '',
                    $profile['name'] ?? ($profile['username'] ?? ''), $email !== '');
            case 'linkedin':
                $token = self::httpJson('POST', 'https://www.linkedin.com/oauth/v2/accessToken',
                    $tokenForm + ['client_id' => $clientId, 'client_secret' => $secret]);
                $profile = self::bearerProfile('https://api.linkedin.com/v2/userinfo', $token, 'LinkedIn');
                return self::oidcProfile($provider, $profile);
            case 'github':
                $token = self::httpJson('POST', 'https://github.com/login/oauth/access_token',
                    $tokenForm + ['client_id' => $clientId, 'client_secret' => $secret, 'code_verifier' => $verifier]);
                $access = self::accessToken($token, 'GitHub');
                $headers = ['Authorization: Bearer ' . $access, 'Accept: application/vnd.github+json',
                    'X-GitHub-Api-Version: 2022-11-28', 'User-Agent: Universal-Social-Login'];
                $profile = self::httpJson('GET', 'https://api.github.com/user', [], $headers);
                $email = ''; $verified = false;
                try {
                    $emails = self::httpJson('GET', 'https://api.github.com/user/emails', [], $headers);
                    foreach ($emails as $row) {
                        if (!is_array($row)) continue;
                        if (!empty($row['primary']) && !empty($row['verified'])) {
                            $email = (string)($row['email'] ?? ''); $verified = true; break;
                        }
                        if ($email === '' && !empty($row['verified'])) {
                            $email = (string)($row['email'] ?? ''); $verified = true;
                        }
                    }
                } catch (Throwable $e) {
                    $email = (string)($profile['email'] ?? '');
                }
                if ($email === '') $email = (string)($profile['email'] ?? '');
                return self::profile($provider, $profile['id'] ?? '', $email, '', '',
                    $profile['name'] ?? ($profile['login'] ?? ''), $verified);
            case 'yahoo':
                $token = self::httpJson('POST', 'https://api.login.yahoo.com/oauth2/get_token', $tokenForm, [$basic]);
                $profile = self::bearerProfile('https://api.login.yahoo.com/openid/v1/userinfo', $token, 'Yahoo');
                return self::oidcProfile($provider, $profile);
            case 'discord':
                $token = self::httpJson('POST', 'https://discord.com/api/oauth2/token', $tokenForm, [$basic]);
                $profile = self::bearerProfile('https://discord.com/api/users/@me', $token, 'Discord');
                return self::profile($provider, $profile['id'] ?? '', $profile['email'] ?? '', '', '',
                    $profile['global_name'] ?? ($profile['username'] ?? ''), !empty($profile['verified']));
            case 'spotify':
                $token = self::httpJson('POST', 'https://accounts.spotify.com/api/token', $tokenForm, [$basic]);
                $profile = self::bearerProfile('https://api.spotify.com/v1/me', $token, 'Spotify');
                return self::profile($provider, $profile['id'] ?? '', $profile['email'] ?? '', '', '',
                    $profile['display_name'] ?? '', false);
            case 'twitch':
                $token = self::httpJson('POST', 'https://id.twitch.tv/oauth2/token',
                    $tokenForm + ['client_id' => $clientId, 'client_secret' => $secret]);
                $access = self::accessToken($token, 'Twitch');
                $result = self::httpJson('GET', 'https://api.twitch.tv/helix/users', [],
                    ['Authorization: Bearer ' . $access, 'Client-Id: ' . $clientId]);
                $profile = is_array($result['data'][0] ?? null) ? $result['data'][0] : [];
                return self::profile($provider, $profile['id'] ?? '', $profile['email'] ?? '', '', '',
                    $profile['display_name'] ?? ($profile['login'] ?? ''), false);
        }
        throw new RuntimeException('Unknown provider.');
    }
    private static function accessToken(array $token, $label)
    {
        $access = (string)($token['access_token'] ?? '');
        if ($access === '') throw new RuntimeException($label . ' token exchange failed.');
        return $access;
    }
    private static function bearerProfile($url, array $token, $label)
    {
        return self::httpJson('GET', $url, [],
            ['Authorization: Bearer ' . self::accessToken($token, $label)]);
    }
    private static function oidcProfile($provider, array $profile)
    {
        return self::profile($provider, $profile['sub'] ?? '', $profile['email'] ?? '',
            $profile['given_name'] ?? '', $profile['family_name'] ?? '', $profile['name'] ?? '',
            self::truthy($profile['email_verified'] ?? false));
    }
    private static function truthy($value)
    {
        return $value === true || $value === 1 || $value === '1' || $value === 'true';
    }
    private static function appleClientSecret($clientId)
    {
        $teamId = trim(self::setting('JNS_SOCIAL_APPLE_TEAM_ID'));
        $keyId = trim(self::setting('JNS_SOCIAL_APPLE_KEY_ID'));
        $privateKey = str_replace('\\n', "\n", trim(self::setting('JNS_SOCIAL_APPLE_PRIVATE_KEY')));
        if (strpos($privateKey, 'BEGIN PRIVATE KEY') === false) {
            $privateKey = "-----BEGIN PRIVATE KEY-----\n"
                . chunk_split(preg_replace('/\s+/', '', $privateKey), 64, "\n")
                . "-----END PRIVATE KEY-----\n";
        }
        $now = time();
        $header = self::base64Url(json_encode(['alg' => 'ES256', 'kid' => $keyId, 'typ' => 'JWT']));
        $payload = self::base64Url(json_encode([
            'iss' => $teamId, 'iat' => $now, 'exp' => $now + 3600,
            'aud' => 'https://appleid.apple.com', 'sub' => $clientId,
        ]));
        $input = $header . '.' . $payload;
        $key = openssl_pkey_get_private($privateKey);
        if ($key === false || !openssl_sign($input, $der, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Apple private key could not sign the client secret.');
        }
        return $input . '.' . self::base64Url(self::ecdsaDerToRaw($der, 32));
    }
    private static function ecdsaDerToRaw($der, $partLength)
    {
        $offset = 0;
        if ((ord($der[$offset++]) !== 0x30)) throw new RuntimeException('Invalid Apple signature.');
        $length = ord($der[$offset++]);
        if ($length & 0x80) $offset += $length & 0x7f;
        $parts = [];
        for ($i = 0; $i < 2; $i++) {
            if (ord($der[$offset++]) !== 0x02) throw new RuntimeException('Invalid Apple signature.');
            $len = ord($der[$offset++]);
            $value = ltrim(substr($der, $offset, $len), "\x00");
            $offset += $len;
            $parts[] = str_pad($value, $partLength, "\x00", STR_PAD_LEFT);
        }
        return implode('', $parts);
    }
    private static function base64Url($data)
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
    private static function base64UrlDecode($data)
    {
        $data = strtr((string)$data, '-_', '+/');
        $data .= str_repeat('=', (4 - strlen($data) % 4) % 4);
        return base64_decode($data, true);
    }
    private static function verifyJwt($jwt, $jwksUrl, $issuer, $audience, $nonce)
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) throw new RuntimeException('Invalid identity token.');
        $header = json_decode((string)self::base64UrlDecode($parts[0]), true);
        $claims = json_decode((string)self::base64UrlDecode($parts[1]), true);
        $signature = self::base64UrlDecode($parts[2]);
        if (!is_array($header) || !is_array($claims) || $signature === false
            || ($header['alg'] ?? '') !== 'RS256' || empty($header['kid'])) {
            throw new RuntimeException('Invalid identity token.');
        }
        $jwks = self::httpJson('GET', $jwksUrl);
        $jwk = null;
        foreach (($jwks['keys'] ?? []) as $candidate) {
            if (is_array($candidate) && ($candidate['kid'] ?? '') === $header['kid']) { $jwk = $candidate; break; }
        }
        if (!$jwk || empty($jwk['n']) || empty($jwk['e'])) throw new RuntimeException('Identity signing key not found.');
        $pem = self::rsaJwkToPem((string)$jwk['n'], (string)$jwk['e']);
        if (openssl_verify($parts[0] . '.' . $parts[1], $signature, $pem, OPENSSL_ALGO_SHA256) !== 1) {
            throw new RuntimeException('Identity token signature failed.');
        }
        if (($claims['iss'] ?? '') !== $issuer || ($claims['aud'] ?? '') !== $audience
            || (int)($claims['exp'] ?? 0) <= time() || empty($claims['sub'])
            || ($nonce !== '' && !hash_equals($nonce, (string)($claims['nonce'] ?? '')))) {
            throw new RuntimeException('Identity token claims failed.');
        }
        return $claims;
    }
    private static function rsaJwkToPem($n, $e)
    {
        $modulus = self::base64UrlDecode($n);
        $exponent = self::base64UrlDecode($e);
        if ($modulus === false || $exponent === false) throw new RuntimeException('Invalid identity signing key.');
        $rsa = self::asn1Sequence(self::asn1Integer($modulus) . self::asn1Integer($exponent));
        $algorithm = self::asn1Sequence("\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00");
        $spki = self::asn1Sequence($algorithm . self::asn1BitString($rsa));
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }
    private static function asn1Length($length)
    {
        if ($length < 128) return chr($length);
        $bytes = '';
        while ($length > 0) { $bytes = chr($length & 0xff) . $bytes; $length >>= 8; }
        return chr(0x80 | strlen($bytes)) . $bytes;
    }
    private static function asn1Sequence($data) { return "\x30" . self::asn1Length(strlen($data)) . $data; }
    private static function asn1Integer($data)
    {
        $data = ltrim($data, "\x00");
        if ($data === '' || (ord($data[0]) & 0x80)) $data = "\x00" . $data;
        return "\x02" . self::asn1Length(strlen($data)) . $data;
    }
    private static function asn1BitString($data)
    {
        $data = "\x00" . $data;
        return "\x03" . self::asn1Length(strlen($data)) . $data;
    }
    private static function profile($provider, $id, $email, $first, $last, $name, $verified)
    {
        $first = trim((string)$first); $last = trim((string)$last); $name = trim((string)$name);
        if (($first === '' || $last === '') && $name !== '') {
            $parts = preg_split('/\s+/', $name);
            if ($first === '') $first = (string)array_shift($parts);
            if ($last === '') $last = implode(' ', $parts);
        }
        return ['provider' => $provider, 'provider_user_id' => trim((string)$id),
            'email' => strtolower(trim((string)$email)), 'first_name' => $first,
            'last_name' => $last, 'email_verified' => (bool)$verified];
    }
    private static function httpJson($method, $url, $form = [], $headers = [])
    {
        if (!function_exists('curl_init')) throw new RuntimeException('cURL is unavailable.');
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_HTTPHEADER => array_merge(
                ['Accept: application/json'], $headers)]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($form));
            curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge(
                ['Accept: application/json', 'Content-Type: application/x-www-form-urlencoded'], $headers));
        }
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        $data = is_string($body) ? json_decode($body, true) : null;
        if ($body === false || $status < 200 || $status >= 300 || !is_array($data)) {
            throw new RuntimeException('OAuth provider request failed (' . $status . '). ' . $error);
        }
        return $data;
    }
    public static function resolveCustomer(array $profile)
    {
        global $db;
        if ($profile['provider_user_id'] === '') throw new RuntimeException('Provider did not return an account ID.');
        $r = $db->Execute("SELECT customers_id FROM " . TABLE_JNS_SOCIAL_LOGIN_IDENTITIES
            . " WHERE provider='" . zen_db_input($profile['provider']) . "' AND provider_user_id='"
            . zen_db_input($profile['provider_user_id']) . "' LIMIT 1");
        if (!$r->EOF) return (int)$r->fields['customers_id'];

        if (!empty($_SESSION['customer_id']) && zen_is_logged_in() && !zen_in_guest_checkout()) {
            $customerId = (int)$_SESSION['customer_id'];
            self::linkIdentity($customerId, $profile);
            return $customerId;
        }
        if ($profile['email'] === '' || !zen_validate_email($profile['email'])
            || $profile['first_name'] === '' || $profile['last_name'] === '') return 0;

        $r = $db->Execute("SELECT customers_id, customers_authorization FROM " . TABLE_CUSTOMERS
            . " WHERE customers_email_address='" . zen_db_input($profile['email']) . "' LIMIT 1");
        if (!$r->EOF) {
            if ((int)$r->fields['customers_authorization'] === 4) throw new RuntimeException('Account is banned.');
            $canLink = self::setting('JNS_SOCIAL_AUTO_LINK_VERIFIED_EMAIL', '1') === '1'
                && !empty($profile['email_verified']);
            if (!$canLink) {
                throw new RuntimeException('An account already uses that email. Sign in first, then connect this social account from My Account.');
            }
            $customerId = (int)$r->fields['customers_id'];
            self::linkIdentity($customerId, $profile);
            return $customerId;
        }
        if (self::setting('JNS_SOCIAL_ALLOW_CREATE_ACCOUNT', '1') !== '1') {
            throw new RuntimeException('No store account matches that social login.');
        }
        $customerId = self::createCustomer($profile);
        self::linkIdentity($customerId, $profile);
        return $customerId;
    }
    private static function linkIdentity($customerId, array $profile)
    {
        global $db;
        $db->Execute("INSERT INTO " . TABLE_JNS_SOCIAL_LOGIN_IDENTITIES
            . " (customers_id, provider, provider_user_id, email, date_created, last_login_date) VALUES ("
            . (int)$customerId . ",'" . zen_db_input($profile['provider']) . "','"
            . zen_db_input($profile['provider_user_id']) . "','" . zen_db_input($profile['email'])
            . "',NOW(),NOW()) ON DUPLICATE KEY UPDATE customers_id=VALUES(customers_id),"
            . " email=VALUES(email), last_login_date=NOW()");
    }
    private static function createCustomer(array $profile)
    {
        global $db;
        $password = bin2hex(random_bytes(24));
        $ip = zen_db_input((string)($_SERVER['REMOTE_ADDR'] ?? ''));
        $db->Execute("INSERT INTO " . TABLE_CUSTOMERS
            . " (customers_gender, customers_firstname, customers_lastname, customers_dob,"
            . " customers_email_address, customers_nick, customers_default_address_id, customers_telephone,"
            . " customers_password, customers_secret, customers_newsletter, customers_group_pricing,"
            . " customers_email_format, customers_authorization, activation_required, welcome_email_sent,"
            . " customers_referral, registration_ip, last_login_ip) VALUES ('','"
            . zen_db_input(substr($profile['first_name'], 0, 32)) . "','"
            . zen_db_input(substr($profile['last_name'], 0, 32))
            . "','0001-01-01 00:00:00','" . zen_db_input($profile['email']) . "','',0,'','"
            . zen_db_input(zen_encrypt_password($password)) . "','',0,0,'HTML',"
            . (int)zen_config('CUSTOMERS_APPROVAL_AUTHORIZATION') . ",0,0,'','" . $ip . "','" . $ip . "')");
        $customerId = (int)$db->Insert_ID();
        $countryId = (int)zen_config('STORE_COUNTRY');
        $db->Execute("INSERT INTO " . TABLE_ADDRESS_BOOK
            . " (customers_id, entry_gender, entry_company, entry_firstname, entry_lastname,"
            . " entry_street_address, entry_suburb, entry_postcode, entry_city, entry_state,"
            . " entry_country_id, entry_zone_id) VALUES (" . $customerId . ",'',NULL,'"
            . zen_db_input(substr($profile['first_name'], 0, 32)) . "','"
            . zen_db_input(substr($profile['last_name'], 0, 32)) . "','',NULL,'','','',"
            . $countryId . ",0)");
        $addressId = (int)$db->Insert_ID();
        $db->Execute("UPDATE " . TABLE_CUSTOMERS . " SET customers_default_address_id=" . $addressId
            . " WHERE customers_id=" . $customerId);
        $db->Execute("INSERT IGNORE INTO " . TABLE_CUSTOMERS_INFO
            . " (customers_info_id, customers_info_date_of_last_logon, customers_info_number_of_logons,"
            . " customers_info_date_account_created, customers_info_date_account_last_modified,"
            . " global_product_notifications) VALUES (" . $customerId . ",NOW(),0,NOW(),NOW(),0)");
        return $customerId;
    }
    public static function loginCustomer($customerId)
    {
        global $db, $zco_notifier;
        $r = $db->Execute("SELECT customers_authorization FROM " . TABLE_CUSTOMERS
            . " WHERE customers_id=" . (int)$customerId . " LIMIT 1");
        if ($r->EOF || (int)$r->fields['customers_authorization'] === 4) {
            throw new RuntimeException('Account cannot be signed in.');
        }
        $customer = new Customer();
        $customer->login((int)$customerId, true);
        if (defined('SESSION_RECREATE') && SESSION_RECREATE === 'True') zen_session_recreate();
        $db->Execute("UPDATE " . TABLE_JNS_SOCIAL_LOGIN_IDENTITIES
            . " SET last_login_date=NOW() WHERE customers_id=" . (int)$customerId);
        $db->Execute("UPDATE " . TABLE_CUSTOMERS . " SET last_login_ip='"
            . zen_db_input((string)($_SERVER['REMOTE_ADDR'] ?? '')) . "' WHERE customers_id=" . (int)$customerId);
        $zco_notifier->notify('NOTIFY_LOGIN_SUCCESS');
    }
}
