<?php

declare(strict_types=1);

$GLOBALS['TL_LANG']['tl_module']['gb_legend'] = 'Appointment booking';
$GLOBALS['TL_LANG']['tl_module']['gbCalendar'] = ['Calendar', 'Calendar with Google and Zoom connection (back end → Appointment types).'];
$GLOBALS['TL_LANG']['tl_module']['gbTypes'] = ['Appointment types', 'Offer only these; empty = all published types of the calendar. With a single one the module starts directly in the calendar.'];
$GLOBALS['TL_LANG']['tl_module']['gb_payment_legend'] = 'Paid appointments';
$GLOBALS['TL_LANG']['tl_module']['gbConsent'] = ['Consent text (withdrawal)', 'Only for paid appointment types: mandatory checkbox to start before the end of the withdrawal period (service). HTML and insert tags allowed. Empty: default text.'];
$GLOBALS['TL_LANG']['tl_module']['gbWithdrawalPage'] = ['Cancellation policy page', 'Linked after the consent.'];
$GLOBALS['TL_LANG']['tl_module']['gbPrivacy'] = ['Consent text', 'Text next to the mandatory checkbox, HTML and insert tags allowed, e.g. a link {{link::9}}. Empty: default text mentioning Google Calendar and Zoom.'];
$GLOBALS['TL_LANG']['tl_module']['gbJumpTo'] = ['Page after booking', 'Redirect here after booking (a page with “Book an appointment” as module or content element that shows the confirmation – select that same page there). Empty: confirmation in place.'];
$GLOBALS['TL_LANG']['tl_module']['gbPreselect'] = ['Preselect the next free slot', 'Day and time are already selected on load (on a day change the first time of that day), the form follows right below.'];
$GLOBALS['TL_LANG']['tl_module']['gbNoMessage'] = ['Without “message” field', 'Do not show the optional text field.'];
$GLOBALS['TL_LANG']['tl_module']['gbNoPhone'] = ['Without “phone” field', 'Do not show the optional phone field; the email address then spans the full width.'];
