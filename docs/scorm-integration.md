# SCORM Integration

Version: 0.1.4

The UIHook plugin now supports the ILIAS SCORM learning-module creation dialog in addition to the file creation dialog.

## Detection

The hook detects the SCORM creation dialog when the routed request contains:

```text
cmdClass = ilObjSAHSLearningModuleGUI
new_type = sahs
```

The frontend JavaScript inserts the panel below the original SCORM upload form when it finds:

```text
input[type="file"][name="scormfile"]
new_type=sahs
```

## Widget configuration

For this integration, ContentForge is configured as a SCORM generator:

```php
$display->setData([
	'export_template' => 'scorm12',
	'export_template_locked' => true,
	'export_target' => 'contentforgeiliasscormexporttarget',
	'export_target_config' => [
		'integration' => 'ilias_scorm_create',
		'parent_ref_id' => $parentRefId,
		'object_type' => 'sahs',
		'scorm_sub_type' => 'scorm'
	]
]);
```

The export selector is hidden because the SCORM creation workflow must create a SCORM package.

## Normal upload remains available

The original ILIAS upload form is not modified. ContentForge is added as a collapsible second creation path.
