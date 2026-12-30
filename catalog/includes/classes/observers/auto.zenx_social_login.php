<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
class zcObserverZenxSocialLogin extends base
{
    public function __construct()
    {
        $this->attach($this, ['NOTIFY_FOOTER_END']);
    }
    public function updateNotifyFooterEnd(&$class, $eventID, $paramsArray)
    {
        $page = (string)($_GET['main_page'] ?? 'index');
        if ($page !== 'create_account' && $page !== 'login') return;
        require_once dirname(__DIR__) . '/ZenxSocialLoginManager.php';
        $linkMode = false;
        $html = ZenxSocialLoginManager::buttonsHtml($linkMode);
        if ($html === '') return;
        $css = '.zenx-social-login{max-width:640px;margin:1rem auto 1.5rem;text-align:center}'
            . '.zenx-social-login-heading{font-weight:600;margin-bottom:.65rem}'
            . '.zenx-social-login-buttons{display:flex;flex-wrap:wrap;gap:.65rem;justify-content:center}'
            . '.zenx-social-btn{display:inline-flex;align-items:center;gap:.55rem;padding:.65rem 1rem;border-radius:.45rem;'
            . 'color:#fff!important;text-decoration:none;font-weight:600;min-width:132px;justify-content:center}'
            . '.zenx-social-btn span{display:inline-flex;width:24px;height:24px;border-radius:50%;background:#fff;'
            . 'align-items:center;justify-content:center;font-weight:800}'
            . '.zenx-social-facebook{background:#1877f2}.zenx-social-facebook span{color:#1877f2}'
            . '.zenx-social-google{background:#fff;color:#3c4043!important;border:1px solid #dadce0}'
            . '.zenx-social-google span{color:#4285f4}.zenx-social-paypal{background:#0070ba}'
            . '.zenx-social-paypal span{color:#003087}'
            . '.zenx-social-apple{background:#000}.zenx-social-apple span{color:#000}'
            . '.zenx-social-microsoft{background:#2f2f2f}.zenx-social-microsoft span{color:#00a4ef}'
            . '.zenx-social-amazon{background:#232f3e}.zenx-social-amazon span{color:#ff9900}'
            . '.zenx-social-x{background:#000}.zenx-social-x span{color:#000}'
            . '.zenx-social-linkedin{background:#0a66c2}.zenx-social-linkedin span{color:#0a66c2;font-size:.72rem}'
            . '.zenx-social-github{background:#24292f}.zenx-social-github span{color:#24292f;font-size:.72rem}'
            . '.zenx-social-yahoo{background:#6001d2}.zenx-social-yahoo span{color:#6001d2}'
            . '.zenx-social-discord{background:#5865f2}.zenx-social-discord span{color:#5865f2}'
            . '.zenx-social-spotify{background:#1db954}.zenx-social-spotify span{color:#1db954}'
            . '.zenx-social-twitch{background:#9146ff}.zenx-social-twitch span{color:#9146ff}'
            . '.zenx-social-login-divider{display:flex;align-items:center;gap:.75rem;margin-top:1rem;color:#6c757d}'
            . '.zenx-social-login-divider:before,.zenx-social-login-divider:after{content:"";height:1px;background:#dee2e6;flex:1}';
        echo '<style>' . $css . '</style><script>(function(){var h=' . json_encode($html) . ';'
            . 'var wrap=document.createElement("div");wrap.innerHTML=h;var node=wrap.firstChild;'
            . 'var target=document.querySelector("#loginDefault h1,#createAcctDefault h1,h1");'
            . 'if(target&&target.parentNode){target.parentNode.insertBefore(node,target.nextSibling);}'
            . '})();</script>' . "\n";
    }
}
