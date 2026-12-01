<?php
/**
 * SS Entry Importer plugin for Craft CMS 4.x / 5.x
 *
 * The plugin will be used for an importing an entries from a CSV file.(Supported field type: Plain Text, Email, Radio Buttons, Dropdown, URL.)
 *
 * @link      http://www.systemseeders.com/
 * @copyright Copyright (c) 2019 SystemSeeders
 */

namespace ssplugin\ssentryimporter\controllers;

use craft\web\Controller;
use ssplugin\ssentryimporter\SsEntryImporter;
use yii\web\Response;

/**
 * Tab controller: the plugin's three control panel screens.
 *
 * Templates read their data from `craft.ssEntryImporter` (see SsEntryImporterVariable).
 *
 * @author    SystemSeeders
 * @package   SsEntryImporter
 * @since     1.0.0
 */
class TabController extends Controller
{
    /**
     * @inheritdoc
     */
    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        $this->requireCpRequest();
        $this->requirePermission(SsEntryImporter::PERMISSION);

        return true;
    }

    /**
     * ss-entry-importer
     */
    public function actionImport(): Response
    {
        return $this->renderTemplate('ss-entry-importer/tabs/import');
    }

    /**
     * ss-entry-importer/settings
     */
    public function actionSettings(): Response
    {
        return $this->renderTemplate('ss-entry-importer/tabs/settings');
    }

    /**
     * ss-entry-importer/elementmap
     */
    public function actionElementmap(): Response
    {
        return $this->renderTemplate('ss-entry-importer/tabs/elementmap');
    }
}