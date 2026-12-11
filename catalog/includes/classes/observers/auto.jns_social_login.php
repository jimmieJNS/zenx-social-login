<?php
class zcObserverJnsSocialLogin extends base
{
    public function __construct()
    {
        $this->attach($this, ['NOTIFY_FOOTER_END']);
    }
    public function updateNotifyFooterEnd(&$class, $eventID, $paramsArray)
    {
        $page = (string)($_GET['main_page'] ?? 'index');
        if ($page !== 'create_account') return;
        require_once dirname(__DIR__) . '/JnsSocialLoginManager.php';
        $linkMode = false;
        $html = JnsSocialLoginManager::buttonsHtml($linkMode);
        if ($html === '') return;
        $css = '.jns-social-login{max-width:640px;margin:1rem auto 1.5rem;text-align:center}'
            . '.jns-social-login-heading{font-weight:600;margin-bottom:.65rem}'
            . '.jns-social-login-buttons{display:flex;flex-wrap:wrap;gap:.65rem;justify-content:center}'
            . '.jns-social-btn{display:inline-flex;align-items:center;gap:.55rem;padding:.65rem 1rem;border-radius:.45rem;'
            . 'color:#fff!important;text-decoration:none;font-weight:600;min-width:132px;justify-content:center}'
            . '.jns-social-btn span{display:inline-flex;width:24px;height:24px;border-radius:50%;background:#fff;'
            . 'align-items:center;justify-content:center;font-weight:800}'
            . '.jns-social-facebook{background:#1877f2}.jns-social-facebook span{color:#1877f2}'
            . '.jns-social-google{background:#fff;color:#3c4043!important;border:1px solid #dadce0}'
            . '.jns-social-google span{color:#4285f4}.jns-social-paypal{background:#0070ba}'
            . '.jns-social-paypal span{color:#003087}'
            . '.jns-social-apple{background:#000}.jns-social-apple span{color:#000}'
            . '.jns-social-microsoft{background:#2f2f2f}.jns-social-microsoft span{color:#00a4ef}'
            . '.jns-social-amazon{background:#232f3e}.jns-social-amazon span{color:#ff9900}'
            . '.jns-social-x{background:#000}.jns-social-x span{color:#000}'
            . '.jns-social-linkedin{background:#0a66c2}.jns-social-linkedin span{color:#0a66c2;font-size:.72rem}'
            . '.jns-social-github{background:#24292f}.jns-social-github span{color:#24292f;font-size:.72rem}'
            . '.jns-social-yahoo{background:#6001d2}.jns-social-yahoo span{color:#6001d2}'
            . '.jns-social-discord{background:#5865f2}.jns-social-discord span{color:#5865f2}'
            . '.jns-social-spotify{background:#1db954}.jns-social-spotify span{color:#1db954}'
            . '.jns-social-twitch{background:#9146ff}.jns-social-twitch span{color:#9146ff}'
            . '.jns-social-login-divider{display:flex;align-items:center;gap:.75rem;margin-top:1rem;color:#6c757d}'
            . '.jns-social-login-divider:before,.jns-social-login-divider:after{content:"";height:1px;background:#dee2e6;flex:1}';
        echo '<style>' . $css . '</style><script>(function(){var h=' . json_encode($html) . ';'
            . 'var wrap=document.createElement("div");wrap.innerHTML=h;var node=wrap.firstChild;'
            . 'var target=document.querySelector("#createAcctDefault h1,h1");'
            . 'if(target&&target.parentNode){target.parentNode.insertBefore(node,target.nextSibling);}'
            . '})();</script>' . "\n";
    }
}
