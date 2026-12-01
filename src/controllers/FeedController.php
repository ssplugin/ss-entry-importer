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

use Craft;
use craft\helpers\UrlHelper;
use craft\models\Section;
use craft\web\Controller;
use craft\web\UploadedFile;
use ssplugin\ssentryimporter\SsEntryImporter;
use yii\base\UserException;
use yii\web\Response;

/**
 * Feed controller: section selection, CSV upload, entry type lookup and import.
 *
 * Every action requires a control panel request by a user with access to the plugin.
 *
 * @author    SystemSeeders
 * @package   SsEntryImporter
 * @since     1.0.0
 */
class FeedController extends Controller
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
     * Saves the section, entry type and entry status for the current user.
     */
    public function actionAddsection(): Response
    {
        $this->requirePostRequest();

        $plugin = SsEntryImporter::getInstance();
        $session = Craft::$app->getSession();

        $sectionId = (int)$this->request->getBodyParam('section');
        $entryTypeId = (int)$this->request->getBodyParam('entry_type');
        $entryStatus = $this->request->getBodyParam('entry_status') !== 'false';

        $section = $plugin->getSectionById($sectionId);

        if (!$section || $section->type === Section::TYPE_SINGLE) {
            $session->setError('Please select a section.');
            return $this->redirect(UrlHelper::cpUrl('ss-entry-importer/settings'));
        }

        $entryTypeIds = array_map(fn($entryType) => (int)$entryType->id, $section->getEntryTypes());

        if (!in_array($entryTypeId, $entryTypeIds, true)) {
            $session->setError('Please select an entry type of the selected section.');
            return $this->redirect(UrlHelper::cpUrl('ss-entry-importer/settings'));
        }

        $plugin->importState->set([
            'section' => $sectionId,
            'entryType' => $entryTypeId,
            'entryStatus' => $entryStatus,
        ]);

        return $this->redirect(UrlHelper::cpUrl('ss-entry-importer'));
    }

    /**
     * Parses the uploaded CSV and keeps it for the field mapping step.
     */
    public function actionUpload(): Response
    {
        $this->requirePostRequest();

        $plugin = SsEntryImporter::getInstance();
        $session = Craft::$app->getSession();
        $importUrl = UrlHelper::cpUrl('ss-entry-importer');

        if (!$plugin->importState->getSectionId() || !$plugin->importState->getEntryTypeId()) {
            $session->setError('please add section and entry type.');
            return $this->redirect(UrlHelper::cpUrl('ss-entry-importer/settings'));
        }

        $file = UploadedFile::getInstanceByName('file');

        if (!$file || strtolower($file->getExtension()) !== 'csv') {
            $session->setError('please choose a CSV file..');
            return $this->redirect($importUrl);
        }

        $handle = fopen($file->tempName, 'r');

        if ($handle === false) {
            $session->setError('Could not read the uploaded file.');
            return $this->redirect($importUrl);
        }

        $header = null;
        $rows = [];
        $skipped = 0;

        while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            // Blank line.
            if ($row === [null]) {
                continue;
            }

            if ($header === null) {
                // Strip the UTF-8 BOM that Excel adds, otherwise the first column never maps.
                $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$row[0]);
                $header = array_map(fn($column) => trim((string)$column), $row);
                continue;
            }

            // array_combine() throws on PHP 8 when the column counts differ.
            if (count($row) !== count($header)) {
                $skipped++;
                continue;
            }

            $rows[] = array_combine($header, $row);
        }

        fclose($handle);

        if (empty($header) || empty($rows)) {
            $session->setError('The CSV file has no data rows.');
            return $this->redirect($importUrl);
        }

        $plugin->importState->set([
            'fileName' => $file->name,
            'header' => $header,
            'rows' => $rows,
        ]);

        $message = 'File uploaded: ' . count($rows) . ' rows.';
        if ($skipped) {
            $message .= ' ' . $skipped . ' rows were skipped because their number of columns doesn’t match the header.';
        }
        $session->setNotice($message);

        return $this->redirect(UrlHelper::cpUrl('ss-entry-importer/elementmap'));
    }

    /**
     * Creates entries from the uploaded CSV using the submitted field mapping.
     *
     * Body params: `title` (CSV column for the title), `setting[fieldHandle]` (CSV column per field).
     */
    public function actionImport(): Response
    {
        $this->requirePostRequest();

        $session = Craft::$app->getSession();
        $mapUrl = UrlHelper::cpUrl('ss-entry-importer/elementmap');

        try {
            $result = SsEntryImporter::getInstance()->ssEntryImporterService->import(
                (string)$this->request->getBodyParam('title', ''),
                (array)$this->request->getBodyParam('setting', [])
            );
        } catch (UserException $e) {
            $session->setError($e->getMessage());
            return $this->redirect($mapUrl);
        }

        if ($result['failed'] === 0) {
            $session->setNotice('Imported ' . $result['saved'] . ' entries.');
        } else {
            $session->setError('Imported ' . $result['saved'] . ' entries, ' . $result['failed'] . ' failed. See the logs for details.');
        }

        return $this->redirect($mapUrl);
    }

    /**
     * Entry types of a section, for the Settings tab dropdown.
     *
     * Query param: `sectionId`.
     */
    public function actionEntryTypes(): Response
    {
        $this->requireAcceptsJson();

        $sectionId = (int)$this->request->getQueryParam('sectionId');
        $section = SsEntryImporter::getInstance()->getSectionById($sectionId);

        $entryTypes = [];

        if ($section && $section->type !== Section::TYPE_SINGLE) {
            foreach ($section->getEntryTypes() as $entryType) {
                $entryTypes[] = [
                    'id' => (int)$entryType->id,
                    'name' => $entryType->name,
                    'handle' => $entryType->handle,
                ];
            }
        }

        return $this->asJson(['entryTypes' => $entryTypes]);
    }
}
