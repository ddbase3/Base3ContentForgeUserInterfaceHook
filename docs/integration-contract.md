# Integration Contract

Version: 0.1.4

The AJAX GUI renders `ContentForgeStepWidgetDisplay` with this `setData()` configuration:

```php
$display->setData([
	'default_project_title' => 'Generated file',
	'generator_type' => 'html_micro_module',
	'export_template' => '',
	'export_template_locked' => false,
	'export_target' => 'contentforgeiliasfileexporttarget',
	'export_target_config' => [
		'integration' => 'ilias_file_create',
		'parent_ref_id' => $parentRefId,
		'return_url' => $returnUrl,
		'object_type' => 'file'
	],
	'show_debug' => false
]);
```

The export target must be discoverable by the BASE3 class map as an implementation of:

```text
ContentForge\Api\IContentForgeExportTarget
```

Technical export target name:

```text
contentforgeiliasfileexporttarget
```
