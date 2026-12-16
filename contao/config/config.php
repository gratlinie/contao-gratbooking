<?php

declare(strict_types=1);

$GLOBALS['BE_MOD']['content']['gb_bookings'] = ['tables' => ['tl_gb_booking']];
$GLOBALS['BE_MOD']['content']['gb_calendars'] = ['tables' => ['tl_gb_calendar', 'tl_gb_type', 'tl_gb_absence', 'tl_gb_question']];

$GLOBALS['TL_FFL']['gb_slot'] = Gratlinie\GratBookingBundle\Form\FormSlot::class;
