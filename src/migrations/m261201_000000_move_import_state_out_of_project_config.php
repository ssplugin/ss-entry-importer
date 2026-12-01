<?php
/**
 * SS Entry Importer plugin for Craft CMS 4.x / 5.x
 *
 * The plugin will be used for an importing an entries from a CSV file.(Supported field type: Plain Text, Email, Radio Buttons, Dropdown, URL.)
 *
 * @link      http://www.systemseeders.com/
 * @copyright Copyright (c) 2019 SystemSeeders
 */

namespace ssplugin\ssentryimporter\migrations;

use Craft;
use craft\db\Migration;

/**
 * Up to 1.0.x the selected section/entry type and the whole uploaded CSV were
 * saved as plugin settings, i.e. in project config. Since 1.1.0 they're
 * per-user import state in storage/runtime, so the old settings are removed.
 *
 * Follows Craft's project config migration pattern: the change is only made
 * where the incoming project config is still on an older schema version, so
 * environments with allowAdminChanges = false just apply the YAML instead.
 */
class m261201_000000_move_import_state_out_of_project_config extends Migration
{
    private const SETTINGS_PATH = 'plugins.ss-entry-importer.settings';
    private const SCHEMA_VERSION_PATH = 'plugins.ss-entry-importer.schemaVersion';

    /**
     * @inheritdoc
     */
    public function safeUp(): bool
    {
        $projectConfig = Craft::$app->getProjectConfig();
        $schemaVersion = (string)$projectConfig->get(self::SCHEMA_VERSION_PATH, true);

        if ($schemaVersion !== '' && version_compare($schemaVersion, '1.1.0', '>=')) {
            return true;
        }

        if ($projectConfig->get(self::SETTINGS_PATH) !== null) {
            $projectConfig->remove(self::SETTINGS_PATH, 'Remove SS Entry Importer import data from project config');
        }

        return true;
    }

    /**
     * @inheritdoc
     */
    public function safeDown(): bool
    {
        // The removed values were an earlier session's upload, nothing worth restoring.
        return true;
    }
}