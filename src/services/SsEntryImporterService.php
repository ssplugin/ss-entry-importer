<?php
/**
 * SS Entry Importer plugin for Craft CMS 4.x / 5.x
 *
 * The plugin will be used for an importing an entries from a CSV file.(Supported field type: Plain Text, Email, Radio Buttons, Dropdown, URL.)
 *
 * @link      http://www.systemseeders.com/
 * @copyright Copyright (c) 2019 SystemSeeders
 */

namespace ssplugin\ssentryimporter\services;

use Craft;
use craft\base\Component;
use craft\elements\Entry;
use craft\helpers\App;
use craft\models\EntryType;
use craft\models\Section;
use ssplugin\ssentryimporter\SsEntryImporter;
use Throwable;
use yii\base\UserException;

/**
 * Creates entries from the current user's uploaded CSV.
 *
 * @author    SystemSeeders
 * @package   SsEntryImporter
 * @since     1.0.0
 */
class SsEntryImporterService extends Component
{
    /**
     * Value the mapping dropdowns use for "- Select -".
     */
    private const NONE = ['', 'NULL'];

    /**
     * Imports every uploaded CSV row as a new entry.
     *
     * @param string $titleColumn CSV column for the entry title.
     * @param array<string, string> $mapping Field handle => CSV column.
     * @return array{saved: int, failed: int}
     * @throws UserException if the import can't start (nothing selected/uploaded/mapped).
     */
    public function import(string $titleColumn, array $mapping): array
    {
        $plugin = SsEntryImporter::getInstance();
        $state = $plugin->importState;

        $section = $plugin->getSectionById($state->getSectionId());
        $entryType = $section ? $this->_findEntryType($section, $state->getEntryTypeId()) : null;

        if (!$section || !$entryType) {
            throw new UserException('Please select enrty type.');
        }

        $rows = $state->getRows();
        $header = $state->getHeader();

        if (empty($rows)) {
            throw new UserException('Please upload a CSV file first.');
        }

        $titleColumn = in_array($titleColumn, self::NONE, true) ? '' : $titleColumn;

        if ($titleColumn !== '' && !in_array($titleColumn, $header, true)) {
            throw new UserException('The selected title column is not in the uploaded CSV.');
        }

        if ($titleColumn === '' && $entryType->hasTitleField) {
            throw new UserException('Please select title field mapping option.');
        }

        $fieldMapping = $this->_fieldMapping($entryType, $mapping, $header);

        if ($titleColumn === '' && empty($fieldMapping)) {
            throw new UserException('Please select atleast one field mapping option.');
        }

        App::maxPowerCaptain();

        $authorId = Craft::$app->getUser()->getId();
        $enabled = $state->getEntryStatus();
        $elements = Craft::$app->getElements();
        $saved = 0;
        $failed = 0;

        foreach ($rows as $index => $row) {
            // CSV line number, counting the header row.
            $line = $index + 2;

            try {
                $entry = new Entry();
                $entry->sectionId = (int)$section->id;
                $entry->typeId = (int)$entryType->id;
                $entry->setAuthorId($authorId);
                $entry->enabled = $enabled;

                if ($titleColumn !== '') {
                    $entry->title = (string)($row[$titleColumn] ?? '');
                }

                $values = [];
                foreach ($fieldMapping as $handle => $column) {
                    $values[$handle] = $row[$column] ?? null;
                }
                $entry->setFieldValues($values);

                if ($elements->saveElement($entry)) {
                    $saved++;
                    continue;
                }

                $failed++;
                Craft::warning(
                    'CSV line ' . $line . ' was not imported: ' . implode(' ', $entry->getErrorSummary(true)),
                    'ss-entry-importer'
                );
            } catch (Throwable $e) {
                $failed++;
                Craft::error('CSV line ' . $line . ' was not imported: ' . $e->getMessage(), 'ss-entry-importer');
            }
        }

        Craft::info(
            'Imported ' . $saved . ' entries into ' . $section->handle . ' (' . $failed . ' failed).',
            'ss-entry-importer'
        );

        return ['saved' => $saved, 'failed' => $failed];
    }

    // Private Methods
    // =========================================================================

    private function _findEntryType(Section $section, ?int $entryTypeId): ?EntryType
    {
        foreach ($section->getEntryTypes() as $entryType) {
            if ((int)$entryType->id === $entryTypeId) {
                return $entryType;
            }
        }

        return null;
    }

    /**
     * Keeps only mappings to fields in the entry type's layout and to columns in the CSV.
     *
     * @return array<string, string> Field handle => CSV column.
     */
    private function _fieldMapping(EntryType $entryType, array $mapping, array $header): array
    {
        $handles = array_map(fn($field) => $field->handle, $entryType->getFieldLayout()->getCustomFields());
        $result = [];

        foreach ($mapping as $handle => $column) {
            $column = (string)$column;

            if (in_array($column, self::NONE, true)) {
                continue;
            }

            if (in_array($handle, $handles, true) && in_array($column, $header, true)) {
                $result[$handle] = $column;
            }
        }

        return $result;
    }
}