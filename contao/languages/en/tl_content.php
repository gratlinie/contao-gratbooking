<?php

declare(strict_types=1);

// Inhaltselement „Termin buchen“: Bezeichnungen wie beim Modul
include __DIR__.'/tl_module.php';

foreach (['gb_legend', 'gb_payment_legend', 'gbCalendar', 'gbTypes', 'gbPrivacy', 'gbConsent', 'gbJumpTo', 'gbPreselect', 'gbNoMessage', 'gbNoPhone', 'gbWithdrawalPage'] as $key) {
    $GLOBALS['TL_LANG']['tl_content'][$key] = $GLOBALS['TL_LANG']['tl_module'][$key];
}
