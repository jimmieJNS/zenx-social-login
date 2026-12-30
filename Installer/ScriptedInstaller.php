<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{

    /** ScriptedInstallHelpers (addConfigurationKey/deleteConfigurationKeys/
     *  addConfigurationGroup) arrived in Zen Cart 2.0.1; on 2.0.0 do the
     *  same work directly. addConfigurationGroup also changed signature:
     *  2.0.1 takes (string $title, array $properties), 2.1+ takes
     *  (array $properties). */
    private function zenxAddConfigurationKey(string $key, array $properties): void
    {
        if (method_exists($this, 'addConfigurationKey')) {
            $this->addConfigurationKey($key, $properties);
            return;
        }
        global $db;
        $exists = $db->Execute("SELECT configuration_id FROM " . TABLE_CONFIGURATION
            . " WHERE configuration_key = '" . $db->prepare_input($key) . "' LIMIT 1");
        if (!$exists->EOF) return;
        $data = ['configuration_key' => $key, 'date_added' => 'now()'];
        foreach (['configuration_title', 'configuration_value', 'configuration_description',
                  'configuration_group_id', 'sort_order', 'use_function', 'set_function',
                  'val_function'] as $field) {
            if (isset($properties[$field])) $data[$field] = $properties[$field];
        }
        zen_db_perform(TABLE_CONFIGURATION, $data);
    }

    private function zenxDeleteConfigurationKeys(array $keys): void
    {
        if (method_exists($this, 'deleteConfigurationKeys')) {
            $this->deleteConfigurationKeys($keys);
            return;
        }
        if (empty($keys)) return;
        global $db;
        $list = implode("','", array_map(static fn ($v) => $db->prepare_input((string)$v), $keys));
        $db->Execute("DELETE FROM " . TABLE_CONFIGURATION
            . " WHERE configuration_key IN ('" . $list . "')");
    }
    public static function settingDefs()
    {
        $defs = [
            'ZENX_SOCIAL_ENABLED' => ['Social Login Enabled', '1'],
            'ZENX_SOCIAL_ALLOW_CREATE_ACCOUNT' => ['Social Login Create Account', '1'],
            'ZENX_SOCIAL_AUTO_LINK_VERIFIED_EMAIL' => ['Social Login Auto-Link Verified Email', '1'],
        ];
        $providers = [
            'FACEBOOK' => 'Facebook', 'GOOGLE' => 'Google', 'APPLE' => 'Apple',
            'MICROSOFT' => 'Microsoft', 'AMAZON' => 'Amazon', 'PAYPAL' => 'PayPal',
            'X' => 'X', 'LINKEDIN' => 'LinkedIn', 'GITHUB' => 'GitHub',
            'YAHOO' => 'Yahoo', 'DISCORD' => 'Discord', 'SPOTIFY' => 'Spotify',
            'TWITCH' => 'Twitch',
        ];
        foreach ($providers as $key => $label) {
            $defs["ZENX_SOCIAL_{$key}_ENABLED"] = ["{$label} Login Enabled", '1'];
            $defs["ZENX_SOCIAL_{$key}_CLIENT_ID"] = ["{$label} Client ID", ''];
            $defs["ZENX_SOCIAL_{$key}_CLIENT_SECRET"] = ["{$label} Client Secret", ''];
        }
        $defs += [
            'ZENX_SOCIAL_FACEBOOK_GRAPH_VERSION' => ['Facebook Graph Version', 'v23.0'],
            'ZENX_SOCIAL_PAYPAL_ENVIRONMENT' => ['PayPal Environment', 'sandbox'],
            'ZENX_SOCIAL_APPLE_TEAM_ID' => ['Apple Team ID', ''],
            'ZENX_SOCIAL_APPLE_KEY_ID' => ['Apple Key ID', ''],
            'ZENX_SOCIAL_APPLE_PRIVATE_KEY' => ['Apple Private Key', ''],
            'ZENX_SOCIAL_MICROSOFT_TENANT' => ['Microsoft Tenant', 'common'],
            'ZENX_SOCIAL_X_REQUEST_EMAIL' => ['X Request Email', '0'],
        ];
        return $defs;
    }

    /** Rename legacy (pre-zenx_) tables to zenx_ names, preserving data.
     *  Runs on install/upgrade before schema creation. If both legacy and
     *  zenx_ tables exist, nothing is renamed or dropped. */
    private function zenxRenameLegacyTables(): void
    {
        global $db;
        $prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';
        $map = ['jns_social_login_identities' => 'zenx_social_login_identities'];
        $exists = function (string $t) use ($db): bool {
            $r = $db->Execute("SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='" . zen_db_input($t) . "'");
            return (int)$r->fields['c'] > 0;
        };
        foreach ($map as $legacy => $new) {
            foreach (array_unique([$prefix . $legacy, $legacy]) as $from) {
                $to = $prefix . $new;
                if ($from !== $to && $exists($from) && !$exists($to) && !$exists($new)) {
                    $db->Execute("RENAME TABLE `" . $from . "` TO `" . $to . "`");
                    break;
                }
            }
        }
    }


    /**
     * Rename migration: releases before this version shipped under the
     * legacy plugin folder/identity named in $legacy below; this release
     * ships as ZenxSocialLogin with zenx_* names throughout. Configuration keys,
     * tables, settings, data and tokens are preserved (dual-read where
     * a stored key still carries the legacy prefix). This removes the
     * legacy plugin registration (plugin_control + versions), moves
     * admin-profile access to the new page key(s), deregisters the
     * legacy admin page(s), and rewrites any stored set_function
     * strings that named legacy helpers. The legacy strings in this
     * one method exist solely to find and migrate them. After
     * installing this version the old plugin folder can be deleted.
     */
    private function migrateRenamedPlugin(): void
    {
        global $db;
        $legacy = ['unique_key' => 'JnsSocialLogin', 'page_keys' => ['toolsJnsSocialLogin' => 'toolsZenxSocialLogin'], 'set_function' => []];
        $prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';
        $tableExists = function (string $t) use ($db): bool {
            $r = $db->Execute("SELECT COUNT(*) AS c FROM information_schema.TABLES"
                . " WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='" . $db->prepare_input($t) . "'");
            return (int)$r->fields['c'] > 0;
        };
        foreach (['plugin_control', 'plugin_control_versions'] as $suffix) {
            $table = $prefix . $suffix;
            if ($tableExists($table)) {
                $db->Execute("DELETE FROM " . $table
                    . " WHERE unique_key = '" . $db->prepare_input($legacy['unique_key']) . "'");
            }
        }
        $profilesTable = defined('TABLE_ADMIN_PAGES_TO_PROFILES')
            ? TABLE_ADMIN_PAGES_TO_PROFILES : $prefix . 'admin_pages_to_profiles';
        foreach ($legacy['page_keys'] as $oldKey => $newKey) {
            if ($tableExists($profilesTable)) {
                if ($newKey !== '') {
                    $db->Execute("INSERT IGNORE INTO " . $profilesTable . " (profile_id, page_key)"
                        . " SELECT profile_id, '" . $db->prepare_input($newKey) . "' FROM " . $profilesTable
                        . " WHERE page_key = '" . $db->prepare_input($oldKey) . "'");
                }
                $db->Execute("DELETE FROM " . $profilesTable
                    . " WHERE page_key = '" . $db->prepare_input($oldKey) . "'");
            }
            if (function_exists('zen_deregister_admin_pages')) {
                zen_deregister_admin_pages([$oldKey]);
            }
        }
        if (!empty($legacy['set_function'])) {
            $configTable = defined('TABLE_CONFIGURATION')
                ? TABLE_CONFIGURATION : $prefix . 'configuration';
            $rows = $db->Execute("SELECT configuration_id, set_function FROM " . $configTable
                . " WHERE set_function LIKE '%jns%'");
            while (!$rows->EOF) {
                $sf = str_replace(array_keys($legacy['set_function']),
                    array_values($legacy['set_function']),
                    (string)$rows->fields['set_function']);
                if ($sf !== (string)$rows->fields['set_function']) {
                    $db->Execute("UPDATE " . $configTable . " SET set_function = '"
                        . $db->prepare_input($sf) . "' WHERE configuration_id = "
                        . (int)$rows->fields['configuration_id']);
                }
                $rows->MoveNext();
            }
        }
    }

    /** True when a pre-rename legacy JNS_ configuration row exists, so
     *  the installer must not insert a ZENX_ default that would shadow
     *  the merchant's preserved value (dual-read handles the rest). */
    private function zenxLegacyConfigExists(string $key): bool
    {
        global $db;
        if (strpos($key, 'ZENX_') !== 0) return false;
        $legacy = 'JNS_' . substr($key, 5);
        $configTable = defined('TABLE_CONFIGURATION')
            ? TABLE_CONFIGURATION
            : (defined('DB_PREFIX') ? (string)DB_PREFIX : '') . 'configuration';
        $r = $db->Execute("SELECT configuration_id FROM " . $configTable
            . " WHERE configuration_key = '" . $db->prepare_input($legacy) . "' LIMIT 1");
        return !$r->EOF;
    }

    protected function executeInstall()
    {
        $this->migrateRenamedPlugin();
        $this->zenxRenameLegacyTables();
        global $db;
        $check = $db->Execute("SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP
            . " WHERE configuration_group_id = 903");
        if ($check->EOF) {
            $db->Execute("INSERT INTO " . TABLE_CONFIGURATION_GROUP
                . " (configuration_group_id, configuration_group_title, configuration_group_description, sort_order, visible)"
                . " VALUES (903, 'zenX Social Login', 'Native social login settings (Tools > Social Login)', 903, 0)");
        } else {
            $db->Execute("UPDATE " . TABLE_CONFIGURATION_GROUP . " SET visible = 0 WHERE configuration_group_id = 903");
        }
        $sort = 10;
        foreach (self::settingDefs() as $key => [$title, $default]) {
            if ($this->zenxLegacyConfigExists($key)) { $sort++; continue; }
            $this->zenxAddConfigurationKey($key, [
                'configuration_title' => $title,
                'configuration_value' => $default,
                'configuration_description' => 'Managed masked in Tools > Social Login.',
                'configuration_group_id' => 903,
                'sort_order' => $sort++,
            ]);
        }
        $db->Execute("CREATE TABLE IF NOT EXISTS " . DB_PREFIX . "zenx_social_login_identities ("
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
        zen_deregister_admin_pages(['toolsZenxSocialLogin']);
        zen_register_admin_page('toolsZenxSocialLogin', 'BOX_TOOLS_ZENX_SOCIAL_LOGIN',
            'FILENAME_ZENX_SOCIAL_LOGIN', '', 'configuration', 'Y', 913);
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES . " (profile_id, page_key)"
            . " SELECT DISTINCT profile_id, 'toolsZenxSocialLogin' FROM " . TABLE_ADMIN_PAGES_TO_PROFILES
            . " WHERE page_key IN ('toolsZenxTemplateSettings', 'toolsJnsTemplateSettings')");
        parent::executeInstall();
    }
    protected function executeUpgrade($oldVersion = null)
    {
        // Idempotent full install: rename migration, schema,
        // missing settings only, admin page registration.
        // Existing settings/data/tokens are preserved.
        $this->executeInstall();
        parent::executeUpgrade($oldVersion);
    }
    /** Remove this plugin's Configuration section once its keys are
     *  gone. Only deletes the group row when no configuration rows
     *  remain in it, so a shared group (e.g. the common "zenX"
     *  group) survives while another plugin still uses it. */
    private function zenxDeleteEmptyConfigurationGroup(string $title): void
    {
        global $db;
        $prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';
        $groupTable = defined('TABLE_CONFIGURATION_GROUP')
            ? TABLE_CONFIGURATION_GROUP : $prefix . 'configuration_group';
        $configTable = defined('TABLE_CONFIGURATION')
            ? TABLE_CONFIGURATION : $prefix . 'configuration';
        $db->Execute("DELETE FROM " . $groupTable
            . " WHERE configuration_group_title = '"
            . $db->prepare_input($title) . "'"
            . " AND NOT EXISTS (SELECT 1 FROM " . $configTable
            . " WHERE " . $configTable . ".configuration_group_id = "
            . $groupTable . ".configuration_group_id)");
    }

    /** Hide this plugin's Configuration section on uninstall while
     *  keeping its setting values for a reinstall (documented in
     *  README/INSTRUCTIONS, with purge SQL there). */
    private function zenxHideConfigurationGroup(string $title): void
    {
        global $db;
        $prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';
        $groupTable = defined('TABLE_CONFIGURATION_GROUP')
            ? TABLE_CONFIGURATION_GROUP : $prefix . 'configuration_group';
        $db->Execute("UPDATE " . $groupTable . " SET visible = 0"
            . " WHERE configuration_group_title = '"
            . $db->prepare_input($title) . "'");
    }



    protected function executeUninstall()
    {
        zen_deregister_admin_pages(['toolsZenxSocialLogin']);
        $zenxKeys = array_keys(self::settingDefs());
        $this->zenxDeleteConfigurationKeys(array_merge($zenxKeys,
            array_map(static fn($k) => 'JNS_' . substr((string)$k, 5), $zenxKeys)));
        $this->zenxDeleteEmptyConfigurationGroup('zenX Social Login');
        parent::executeUninstall();
    }
}
