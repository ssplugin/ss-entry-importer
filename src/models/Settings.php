<?php
/**
 * SS Entry Importer plugin for Craft CMS 4.x / 5.x
 *
 * The plugin will be used for an importing an entries from a CSV file.(Supported field type: Plain Text, Email, Radio Buttons, Dropdown, URL.)
 *
 * @link      http://www.systemseeders.com/
 * @copyright Copyright (c) 2019 SystemSeeders
 */

namespace ssplugin\ssentryimporter\models;

use craft\base\Model;

/**
 * SS Entry Importer settings.
 *
 * Intentionally empty since 1.1.0: the selected section/entry type and the
 * uploaded CSV are per-user import state (see services\ImportState), not
 * project config settings. Values left over in project config from 1.0.x are
 * ignored here and removed by the m261201_000000 migration.
 *
 * @author    SystemSeeders
 * @package   SsEntryImporter
 * @since     1.0.0
 */
class Settings extends Model
{
}