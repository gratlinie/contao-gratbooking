<?php

declare(strict_types=1);

// Inhaltselement „Termin buchen“: dieselben Felder wie das Modul
$GLOBALS['TL_DCA']['tl_content']['palettes']['gb_booking'] = '{type_legend},type,headline;{gb_legend},gbCalendar,gbTypes,gbPrivacy,gbJumpTo,gbPreselect,gbNoMessage,gbNoPhone;{template_legend:hide},customTpl;{protected_legend:hide},protected;{expert_legend:hide},guests,cssID;{invisible_legend:hide},invisible,start,stop';

if (class_exists(\Gratlinie\GratShopBundle\GratlinieGratShopBundle::class)) {
    $GLOBALS['TL_DCA']['tl_content']['palettes']['gb_booking'] = str_replace(';{template_legend', ';{gb_payment_legend:hide},gbConsent,gbWithdrawalPage;{template_legend', $GLOBALS['TL_DCA']['tl_content']['palettes']['gb_booking']);
}

\Contao\Controller::loadDataContainer('tl_module');

$GLOBALS['TL_DCA']['tl_content']['fields'] += array_intersect_key(
    $GLOBALS['TL_DCA']['tl_module']['fields'],
    array_flip(['gbCalendar', 'gbTypes', 'gbPrivacy', 'gbConsent', 'gbJumpTo', 'gbPreselect', 'gbNoMessage', 'gbNoPhone', 'gbWithdrawalPage']),
);
