# Base3ContentForgeUserInterfaceHook

Version: 0.1.4

Base3ContentForgeUserInterfaceHook embeds BASE3 ContentForge into the standard ILIAS 10 file creation workflow. It keeps the original file upload form unchanged and adds a collapsible "Generate with BASE3 ContentForge" panel.

## Installation path

```text
<ILIAS>/public/Customizing/global/plugins/Services/UIComponent/UserInterfaceHook/Base3ContentForgeUserInterfaceHook
```

## Companion BASE3 targets

This UIHook is only the ILIAS UI integration. Generated artifacts are placed by BASE3 export targets:

```text
components/Base3/Base3IliasLab/src/ContentForge/ContentForgeIliasFileExportTarget.php
components/Base3/Base3IliasLab/src/ContentForge/ContentForgeIliasScormExportTarget.php
```

## Requirements

- ILIAS 10
- BASE3 ILIAS integration
- ContentForge plugin
- Base3IliasLab plugin
- Base3IliasAdapter UIHook bootstrap dependency

## Behaviour

- The normal ILIAS upload remains untouched.
- ContentForge is loaded lazily only after the user opens the generator panel.
- In the file workflow, export type is not restricted.
- Generated PDF exports become ILIAS file objects as `.pdf`.
- Multi-file/package exports become ILIAS file objects as `.zip`.

## Patch 0.1.1

- Removed obsolete dependency loading from the plugin init path.
- `dependencies.php` is intentionally empty, matching the existing BASE3 UIHook plugin pattern.
- This avoids calls to removed/unsupported ILIAS 10 plugin admin methods during early ILIAS initialization.


## Patch 0.1.2

- Split the ILIAS file export processor adapter into its own file.
- `ContentForgeIliasFileExportTarget.php` now contains only `ContentForgeIliasFileExportTarget`.
- `ContentForgeIliasReturningFileProcessor.php` contains the helper class, matching BASE3 classmap/autoload expectations.
- The UIHook configuration still targets `contentforgeiliasfileexporttarget` for direct ILIAS file creation.


## Patch 0.1.3

- Added automatic return to the normal ILIAS page view after successful ContentForge file creation.
- The UIHook JavaScript observes ContentForge AJAX responses for an explicit ILIAS redirect marker.
- The file export target returns the parent container return URL as the delivered URL and keeps the generated file object URL in metadata.
- This avoids leaving users on the generator result screen after the ILIAS file object has already been created.


## SCORM integration

The plugin also detects the ILIAS SCORM learning-module creation dialog and injects the same collapsible ContentForge panel. In this context the export template is fixed to `scorm12`, the export selector is hidden and the export target is `contentforgeiliasscormexporttarget`.

See `docs/scorm-integration.md`.


## Patch 0.1.4

- Added detection for the ILIAS SCORM learning-module creation dialog.
- Added lazy ContentForge panel injection for SCORM creation.
- Added fixed `scorm12` export configuration for SCORM creation.
- Added `contentforgeiliasscormexporttarget` as the configured export target for SCORM creation.
