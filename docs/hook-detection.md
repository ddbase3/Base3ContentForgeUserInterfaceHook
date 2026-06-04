# Hook Detection

Version: 0.1.4

The hook intentionally does not patch the ILIAS file upload form. It appends a separate block.

This avoids interfering with:

- ILIAS UI component form handling
- chunked upload handling
- ResourceStorage upload handler metadata
- normal file upload validation

The JavaScript layer performs a second DOM check before inserting the panel. If the expected file field is not present, it does nothing.


## SCORM creation

The hook detects the SCORM creation dialog through `cmdClass=ilObjSAHSLearningModuleGUI` and `new_type=sahs`. The JavaScript verifies the rendered form by looking for the `scormfile` upload input and the matching form action.
