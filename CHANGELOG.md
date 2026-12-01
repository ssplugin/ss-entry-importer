# SS Entry Importer Changelog

## 1.1.0 - 2026-12-01
### Added
- Craft CMS 5 support.
- The Import tab shows the uploaded file and its row count; the Field-Mapping tab preselects CSV columns whose name matches a field handle or name.

### Changed
- The selected section, entry type and uploaded CSV are now stored per user in `storage/runtime/ss-entry-importer/` instead of the plugin settings (project config). The plugin now works with `allowAdminChanges` disabled, and CSV data is no longer written to `config/project/`. Existing values are removed from project config by a migration, so the section and entry type need to be selected once again after updating.
- The plugin’s screens and actions now require a control panel request and access to the plugin. Actions that change data require POST.
- Import shows a single summary (“Imported X entries, Y failed”) and logs the reason for each failed row with its CSV line number.
- Entry types without a title field no longer require a title column.
- Single sections are no longer offered as import targets.

### Fixed
- Uploads failed on PHP 8 when any CSV row had a different number of columns than the header; such rows are now skipped and reported.
- Rows longer than 1000 characters were truncated.
- A UTF-8 BOM (added by Excel) prevented the first column from being mapped.

### Removed
- The unused front-end route and placeholder templates.

## 1.0.4 - 2022-06-01
### Added
- Craft cms 4 compatability.

## 1.0.3 - 2022-01-20
### Fixed
- Fixed psr-4 autoloading standard.

## 1.0.2 - 2020-03-05
### Fixed
- Fixed Composer 2 Compatibility.

## 1.0.1 - 2019-08-08
### Fixed
- small issue and bug fixed.

## 1.0.0 - 2019-08-02
### Added
- Initial release
