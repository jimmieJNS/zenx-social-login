<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
// Legacy callback page alias: same defines as the zenx page.
return require __DIR__ . '/lang.zenx_social_login.php';
