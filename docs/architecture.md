# Architecture

Version: 0.1.4

The integration is split into two parts.

## UIHook plugin

```text
Base3ContentForgeUserInterfaceHook
```

Responsibilities:

- detect the ILIAS file creation screen
- add a collapsible ContentForge option below the normal upload form
- load the ContentForge widget through ILIAS' plugin router
- pass repository context to ContentForge through `setData()`

## BASE3 export target

```text
Base3IliasLab\ContentForge\ContentForgeIliasFileExportTarget
```

Responsibilities:

- receive `ContentForgeExportResult`
- convert it to one file for ILIAS
- store the file through ILIAS ResourceStorage
- create a native `ilObjFile` in the selected parent container

The UIHook does not create ILIAS objects. It only embeds the UI. Object creation belongs to the export target.
