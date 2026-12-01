<?php
/**
 * SS Entry Importer plugin for Craft CMS 4.x / 5.x
 *
 * The plugin will be used for an importing an entries from a CSV file.(Supported field type: Plain Text, Email, Radio Buttons, Dropdown, URL.)
 *
 * @link      http://www.systemseeders.com/
 * @copyright Copyright (c) 2019 SystemSeeders
 */

namespace ssplugin\ssentryimporter\variables;

use craft\base\FieldInterface;
use craft\models\EntryType;
use craft\models\Section;
use ssplugin\ssentryimporter\SsEntryImporter;

/**
 * Template variable: `craft.ssEntryImporter`
 *
 * Used by the plugin's control panel templates so they work on Craft 4 and 5
 * (Craft 5 removed `craft.app.sections`).
 *
 * @author    SystemSeeders
 * @package   SsEntryImporter
 * @since     1.0.0
 */
class SsEntryImporterVariable
{
    /**
     * Sections entries can be imported into (Singles hold a single entry, so they're excluded).
     *
     * @return Section[]
     */
    public function getSections(): array
    {
        return array_values(array_filter(
            SsEntryImporter::getInstance()->getAllSections(),
            fn(Section $section) => $section->type !== Section::TYPE_SINGLE
        ));
    }

    /**
     * @return EntryType[]
     */
    public function getEntryTypes(?int $sectionId): array
    {
        $section = SsEntryImporter::getInstance()->getSectionById($sectionId);

        return $section ? $section->getEntryTypes() : [];
    }

    /**
     * Section selected by the current user.
     */
    public function getSection(): ?Section
    {
        $plugin = SsEntryImporter::getInstance();

        return $plugin->getSectionById($plugin->importState->getSectionId());
    }

    /**
     * Entry type selected by the current user (must belong to the selected section).
     */
    public function getEntryType(): ?EntryType
    {
        $entryTypeId = SsEntryImporter::getInstance()->importState->getEntryTypeId();

        foreach ($this->getEntryTypes(SsEntryImporter::getInstance()->importState->getSectionId()) as $entryType) {
            if ((int)$entryType->id === $entryTypeId) {
                return $entryType;
            }
        }

        return null;
    }

    /**
     * Custom fields of the selected entry type, for the field mapping screen.
     *
     * @return FieldInterface[]
     */
    public function getCustomFields(): array
    {
        return $this->getEntryType()?->getFieldLayout()->getCustomFields() ?? [];
    }

    /**
     * Current user's import state, without the CSV rows.
     *
     * @return array{section: ?int, entryType: ?int, entryStatus: bool, fileName: ?string, header: string[], rowCount: int}
     */
    public function getState(): array
    {
        $state = SsEntryImporter::getInstance()->importState;

        return [
            'section' => $state->getSectionId(),
            'entryType' => $state->getEntryTypeId(),
            'entryStatus' => $state->getEntryStatus(),
            'fileName' => $state->get()['fileName'],
            'header' => $state->getHeader(),
            'rowCount' => count($state->getRows()),
        ];
    }
}
