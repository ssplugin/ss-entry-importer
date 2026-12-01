# SS Entry Importer plugin for Craft CMS 4.x and 5.x

The plugin will be used for an importing an entries from a CSV file.(Supported field type: Plain Text, Email, Radio Buttons, Dropdown, URL.)

## Requirements

- Craft CMS 4.0+ or 5.0+
- PHP 8.0.2+ (Craft 5 requires PHP 8.2+)

## Installation

To install the plugin, follow these instructions.

1. Open your terminal and go to your Craft project:

        cd /path/to/project

2. Then tell Composer to load the plugin:

        composer require ssplugin/ss-entry-importer

3. In the Control Panel, go to Settings → Plugins and click the “Install” button for SS Entry Importer.

## Upgrading to 1.1.0

1. Run `php craft up`, then commit the changes in `config/project/` and deploy them as usual.
2. Open **SS Entry Importer → Settings** and select the section and entry type again (they are no longer stored in project config).

## SS Entry Importer Overview

-This plugin is useful for create new entries using CSV file. You should import only supported field type like Plain text, Email, Radio Buttons, Dropdown and URL-

## Configuring SS Entry Importer
<ul>
<li>1. Settings: Once the plugin is installed, you will be able to select section and entry type in first tab on plugin settings.</li>
<li>2. Import CSV: If section and entry-type are added then you will be able to import CSV file. CSV file formate:
        <img src="http://datadazzle.com/ssplugin/exa-csv.png" alt="csv-example">
</li>
<li>3. Field-mapping: Final step, in this section to map the fields and click on import button.</li>
</ul>

## Notes

- **Permissions:** users need access to the SS Entry Importer section of the control panel (admins always have it). Each user has their own selected section, entry type and uploaded file, stored in `storage/runtime/ss-entry-importer/`.
- **CSV format:** comma-separated, first row = column names. Files saved from Excel (UTF-8 with BOM) are supported. Rows whose number of columns doesn’t match the first row are skipped and reported after upload.
- **Each import creates new entries.** Running the same import twice creates duplicates.
- **Size:** the import runs in the browser request. Keep files to a few thousand rows to stay within your server’s request timeout.
- **Failed rows** are logged with their CSV line number and reason (category `ss-entry-importer`, in `storage/logs/`).

**BENEFITS:**
<ul>
    <li> Simple setup and install.</li>
    <li> Automatic entries import.</li>    
    <li> Support is speedy, effective and powerful.</li>
</ul>


Brought to you by [SystemSeeders](http://www.systemseeders.com/)