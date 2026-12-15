<?php
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    public static function settingDefs()
    {
        $defs = [
            'JNS_SOCIAL_ENABLED' => ['Social Login Enabled', '1'],
            'JNS_SOCIAL_ALLOW_CREATE_ACCOUNT' => ['Social Login Create Account', '1'],
            'JNS_SOCIAL_AUTO_LINK_VERIFIED_EMAIL' => ['Social Login Auto-Link Verified Email', '1'],
        ];
        $providers = [
            'FACEBOOK' => 'Facebook', 'GOOGLE' => 'Google', 'APPLE' => 'Apple',
            'MICROSOFT' => 'Microsoft', 'AMAZON' => 'Amazon', 'PAYPAL' => 'PayPal',
            'X' => 'X', 'LINKEDIN' => 'LinkedIn', 'GITHUB' => 'GitHub',
            'YAHOO' => 'Yahoo', 'DISCORD' => 'Discord', 'SPOTIFY' => 'Spotify',
            'TWITCH' => 'Twitch',
        ];
        foreach ($providers as $key => $label) {
            $defs["JNS_SOCIAL_{$key}_ENABLED"] = ["{$label} Login Enabled", '1'];
            $defs["JNS_SOCIAL_{$key}_CLIENT_ID"] = ["{$label} Client ID", ''];
            $defs["JNS_SOCIAL_{$key}_CLIENT_SECRET"] = ["{$label} Client Secret", ''];
        }
        $defs += [
            'JNS_SOCIAL_FACEBOOK_GRAPH_VERSION' => ['Facebook Graph Version', 'v23.0'],
            'JNS_SOCIAL_PAYPAL_ENVIRONMENT' => ['PayPal Environment', 'sandbox'],
            'JNS_SOCIAL_APPLE_TEAM_ID' => ['Apple Team ID', ''],
            'JNS_SOCIAL_APPLE_KEY_ID' => ['Apple Key ID', ''],
            'JNS_SOCIAL_APPLE_PRIVATE_KEY' => ['Apple Private Key', ''],
            'JNS_SOCIAL_MICROSOFT_TENANT' => ['Microsoft Tenant', 'common'],
            'JNS_SOCIAL_X_REQUEST_EMAIL' => ['X Request Email', '0'],
        ];
        return $defs;
    }
    protected function executeInstall()
    {
        global $db;
        // Resolve the configuration group by title so a preferred id already
        // used by another plugin on a vanilla store is never hijacked.
        $groupId = 0;
        $check = $db->Execute("SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP
            . " WHERE configuration_group_title = 'zenX Social Login' LIMIT 1");
        if (!$check->EOF) {
            $groupId = (int)$check->fields['configuration_group_id'];
        } else {
            $idCheck = $db->Execute("SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP
                . " WHERE configuration_group_id = 903 LIMIT 1");
            if ($idCheck->EOF) {
                $db->Execute("INSERT INTO " . TABLE_CONFIGURATION_GROUP
                    . " (configuration_group_id, configuration_group_title, configuration_group_description, sort_order, visible)"
                    . " VALUES (903, 'zenX Social Login', 'Native social login settings (Tools > Social Login)', 903, 0)");
                $groupId = 903;
            } else {
                $db->Execute("INSERT INTO " . TABLE_CONFIGURATION_GROUP
                    . " (configuration_group_title, configuration_group_description, sort_order, visible)"
                    . " VALUES ('zenX Social Login', 'Native social login settings (Tools > Social Login)', 903, 0)");
                $groupId = (int)$db->Insert_ID();
            }
        }
        $db->Execute("UPDATE " . TABLE_CONFIGURATION_GROUP . " SET visible = 0 WHERE configuration_group_id = " . $groupId);
        $sort = 10;
        foreach (self::settingDefs() as $key => [$title, $default]) {
            $this->addConfigurationKey($key, [
                'configuration_title' => $title,
                'configuration_value' => $default,
                'configuration_description' => 'Managed masked in Tools > Social Login.',
                'configuration_group_id' => $groupId,
                'sort_order' => $sort++,
            ]);
        }
        $db->Execute("CREATE TABLE IF NOT EXISTS " . DB_PREFIX . "jns_social_login_identities ("
            . "identity_id int(11) unsigned NOT NULL AUTO_INCREMENT,"
            . "customers_id int(11) NOT NULL,"
            . "provider varchar(32) NOT NULL,"
            . "provider_user_id varchar(191) NOT NULL,"
            . "email varchar(96) NOT NULL DEFAULT '',"
            . "date_created datetime NOT NULL,"
            . "last_login_date datetime DEFAULT NULL,"
            . "PRIMARY KEY (identity_id),"
            . "UNIQUE KEY uq_provider_user (provider, provider_user_id),"
            . "KEY idx_customer (customers_id)"
            . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        zen_deregister_admin_pages(['toolsJnsSocialLogin']);
        zen_register_admin_page('toolsJnsSocialLogin', 'BOX_TOOLS_JNS_SOCIAL_LOGIN',
            'FILENAME_JNS_SOCIAL_LOGIN', '', 'tools', 'Y', 19);
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES . " (profile_id, page_key) VALUES (1, 'toolsJnsSocialLogin')");
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES . " (profile_id, page_key)"
            . " SELECT DISTINCT profile_id, 'toolsJnsSocialLogin' FROM " . TABLE_ADMIN_PAGES_TO_PROFILES
            . " WHERE page_key = 'toolsJnsTemplateSettings'");
        parent::executeInstall();
    }
    protected function executeUninstall()
    {
        zen_deregister_admin_pages(['toolsJnsSocialLogin']);
        $this->deleteConfigurationKeys(array_keys(self::settingDefs()));
        parent::executeUninstall();
    }
}
