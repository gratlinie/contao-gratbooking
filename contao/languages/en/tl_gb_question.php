<?php

declare(strict_types=1);

$L = &$GLOBALS['TL_LANG']['tl_gb_question'];
$L['title_legend'] = 'Question';
$L['options_legend'] = 'Answers';
$L['publish_legend'] = 'Publishing';
$L['title'] = ['Question', 'Label in the form, e.g. “Package (non-binding)”. For a checkbox, the text next to it.'];
$L['name'] = ['Field name', 'Letters and digits only, e.g. “package”. Also the URL parameter to preselect: ?package=compact, several values comma-separated, for a checkbox ?name=1.'];
$L['type'] = ['Type', ''];
$L['types'] = ['select' => 'Drop-down', 'chips' => 'Multiple choice (buttons)', 'choice' => 'Single choice (buttons, can be deselected)', 'checkbox' => 'Single checkbox'];
$L['short'] = ['Short label', 'Precedes the answer in the selection on the confirmation page, e.g. “Package” → “Package Intensive”. Empty: answer only.'];
$L['mandatory'] = ['Mandatory', ''];
$L['options'] = ['Answers', 'Value = key for the URL parameter, label = text in the form and the email. “Default” preselects the answer.'];
$L['published'] = ['Publish', 'Show the question in the form.'];
$L['new'] = ['New question', 'Create a new question'];
$L['edit'] = ['Edit', 'Edit question ID %s'];
