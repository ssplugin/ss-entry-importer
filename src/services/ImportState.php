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
use craft\helpers\FileHelper;
use craft\helpers\Json;

/**
 * Import state for the current control panel user: the chosen section, entry
 * type and status, and the uploaded CSV (header + rows).
 *
 * Stored as JSON in storage/runtime/ss-entry-importer/, one file per user,
 * so nothing is written to project config.
 *
 * @author    SystemSeeders
 * @package   SsEntryImporter
 * @since     1.1.0
 */
class ImportState extends Component
{
    /**
     * Default state.
     */
    private const DEFAULTS = [
        'section' => null,
        'entryType' => null,
        'entryStatus' => true,
        'fileName' => null,
        'header' => [],
        'rows' => [],
    ];

    /**
     * @var array|null Per-request cache.
     */
    private ?array $_state = null;

    /**
     * Returns the full state for the current user.
     */
    public function get(): array
    {
        if ($this->_state !== null) {
            return $this->_state;
        }

        $state = [];
        $path = $this->_path();

        if ($path && is_file($path)) {
            try {
                $state = Json::decode((string)file_get_contents($path)) ?: [];
            } catch (\Throwable $e) {
                Craft::warning('Could not read import state: ' . $e->getMessage(), __METHOD__);
            }
        }

        return $this->_state = array_merge(self::DEFAULTS, array_intersect_key($state, self::DEFAULTS));
    }

    /**
     * Merges the given values into the state and saves it.
     */
    public function set(array $values): void
    {
        $path = $this->_path();

        if (!$path) {
            return;
        }

        $state = array_merge($this->get(), array_intersect_key($values, self::DEFAULTS));

        FileHelper::writeToFile($path, Json::encode($state), ['lock' => true]);
        $this->_state = $state;
    }

    /**
     * Forgets the uploaded CSV but keeps the section/entry type choice.
     */
    public function clearFile(): void
    {
        $this->set(['fileName' => null, 'header' => [], 'rows' => []]);
    }

    public function getSectionId(): ?int
    {
        $id = $this->get()['section'];

        return $id ? (int)$id : null;
    }

    public function getEntryTypeId(): ?int
    {
        $id = $this->get()['entryType'];

        return $id ? (int)$id : null;
    }

    public function getEntryStatus(): bool
    {
        return (bool)$this->get()['entryStatus'];
    }

    /**
     * @return string[]
     */
    public function getHeader(): array
    {
        return $this->get()['header'];
    }

    /**
     * @return array[] Rows keyed by header column.
     */
    public function getRows(): array
    {
        return $this->get()['rows'];
    }

    private function _path(): ?string
    {
        $userId = Craft::$app->getUser()->getId();

        if (!$userId) {
            return null;
        }

        return Craft::$app->getPath()->getRuntimePath()
            . DIRECTORY_SEPARATOR . 'ss-entry-importer'
            . DIRECTORY_SEPARATOR . 'import-' . (int)$userId . '.json';
    }
}