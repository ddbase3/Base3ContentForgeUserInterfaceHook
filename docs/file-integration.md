# File Integration

Version: 0.1.4

The hook targets the standard ILIAS file creation workflow:

```text
Repository page -> Add new object -> File -> Upload files
```

The existing upload form is preserved. The plugin appends a separate panel after the upload form inside the same ILIAS panel body.

## Detection

Server-side detection checks:

```text
cmdClass = ilObjFileGUI
new_type = file
```

Client-side detection checks:

```text
[data-il-ui-component="file-field-input"]
form action contains cmdClass=ilObjFileGUI
form action contains new_type=file
```

## Export type

The file integration does not lock the export template. The user may choose any export offered by ContentForge.

Examples:

- PDF document -> ILIAS File object containing a PDF
- HTML package -> ILIAS File object containing a ZIP
- SCORM 1.2 package -> ILIAS File object containing a ZIP

A later SCORM-object integration should lock `export_template` to `scorm12` and use a SCORM-specific export target.
