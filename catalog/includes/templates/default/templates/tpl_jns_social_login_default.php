<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
/**
 * Legacy pre-rename template alias for main_page=jns_social_login;
 * renders the identical zenx_social_login template.
 */
require __DIR__ . '/tpl_zenx_social_login_default.php';
