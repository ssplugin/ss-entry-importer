<?php
/**
 * SS Entry Importer plugin for Craft CMS 4.x / 5.x
 *
 * The plugin will be used for an importing an entries from a CSV file.(Supported field type: Plain Text, Email, Radio Buttons, Dropdown, URL.)
 *
 * @link      http://www.systemseeders.com/
 * @copyright Copyright (c) 2019 SystemSeeders
 */

namespace ssplugin\ssentryimporter;

use Craft;
use craft\base\Model;
use craft\base\Plugin;
use craft\events\RegisterUrlRulesEvent;
use craft\helpers\UrlHelper;
use craft\models\Section;
use craft\web\twig\variables\CraftVariable;
use craft\web\UrlManager;
use ssplugin\ssentryimporter\models\Settings;
use ssplugin\ssentryimporter\services\ImportState;
use ssplugin\ssentryimporter\services\SsEntryImporterService;
use ssplugin\ssentryimporter\variables\SsEntryImporterVariable;
use yii\base\Event;

/**
 * SS Entry Importer – import entries from a CSV file.
 *
 * @author    SystemSeeders
 * @package   SsEntryImporter
 * @since     1.0.0
 *
 * @property-read SsEntryImporterService $ssEntryImporterService
 * @property-read ImportState $importState
 */
class SsEntryImporter extends Plugin
{
    /**
     * Permission Craft grants for the plugin's control panel section.
     */
    public const PERMISSION = 'accessPlugin-ss-entry-importer';

    /**
     * @var SsEntryImporter|null
     */
    public static $plugin;

    public string $schemaVersion = '1.1.0';

    public bool $hasCpSettings = true;

    public bool $hasCpSection = true;

    public function init(): void
    {
        parent::init();
        self::$plugin = $this;

        $this->setComponents([
            'ssEntryImporterService' => SsEntryImporterService::class,
            'importState' => ImportState::class,
        ]);

        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_CP_URL_RULES,
            function(RegisterUrlRulesEvent $event) {
                $event->rules['ss-entry-importer'] = 'ss-entry-importer/tab/import';
                $event->rules['ss-entry-importer/settings'] = 'ss-entry-importer/tab/settings';
                $event->rules['ss-entry-importer/elementmap'] = 'ss-entry-importer/tab/elementmap';
            }
        );

        Event::on(
            CraftVariable::class,
            CraftVariable::EVENT_INIT,
            function(Event $event) {
                /** @var CraftVariable $variable */
                $variable = $event->sender;
                $variable->set('ssEntryImporter', SsEntryImporterVariable::class);
            }
        );
    }

    public function getCpNavItem(): ?array
    {
        $item = parent::getCpNavItem();
        $item['label'] = 'SS Entry Importer';
        $item['url'] = 'ss-entry-importer/settings';

        return $item;
    }

    /**
     * The "Settings" link in Settings → Plugins opens the plugin's own screen.
     */
    public function getSettingsResponse(): mixed
    {
        return Craft::$app->getController()->redirect(UrlHelper::cpUrl('ss-entry-importer/settings'));
    }

    // Sections (Craft 4: Sections service, Craft 5: Entries service)
    // =========================================================================

    /**
     * @return Section[]
     */
    public function getAllSections(): array
    {
        $entries = Craft::$app->getEntries();

        if (method_exists($entries, 'getAllSections')) {
            return $entries->getAllSections();
        }

        return Craft::$app->getSections()->getAllSections();
    }

    public function getSectionById(?int $id): ?Section
    {
        if (!$id) {
            return null;
        }

        $entries = Craft::$app->getEntries();

        if (method_exists($entries, 'getSectionById')) {
            return $entries->getSectionById($id);
        }

        return Craft::$app->getSections()->getSectionById($id);
    }

    // Protected Methods
    // =========================================================================

    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }
}
