<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
define('FILENAME_ZENX_SOCIAL_LOGIN', 'zenx_social_login');
define('TABLE_ZENX_SOCIAL_LOGIN_IDENTITIES', DB_PREFIX . 'zenx_social_login_identities');
