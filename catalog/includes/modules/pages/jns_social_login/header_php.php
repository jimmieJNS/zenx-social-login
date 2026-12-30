<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
/**
 * Legacy pre-rename catalog page alias.
 *
 * Provider-registered OAuth redirect URIs point at
 * main_page=jns_social_login; this alias runs the identical
 * zenx_social_login handler so those registrations keep working.
 * New registrations may use main_page=zenx_social_login instead.
 */
require dirname(__DIR__) . '/zenx_social_login/header_php.php';
