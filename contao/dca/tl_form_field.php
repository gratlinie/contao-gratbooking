<?php

declare(strict_types=1);

$GLOBALS['TL_DCA']['tl_form_field']['palettes']['gb_slot'] = '{type_legend},type,name,label;{gb_legend},gbType,mandatory;{gb_choice_legend},gbBookLabel,gbBookText,gbSkipLabel,gbSkipText;{expert_legend:hide},class;{template_legend:hide},customTpl;{invisible_legend:hide},invisible';

$GLOBALS['TL_DCA']['tl_form_field']['fields'] += [
    'gbType' => [
        'inputType' => 'select',
        'options_callback' => static fn (): array => Contao\System::getContainer()->get('database_connection')->fetchAllKeyValue("SELECT t.id, CONCAT(c.title, ': ', t.title) FROM tl_gb_type t JOIN tl_gb_calendar c ON c.id = t.pid WHERE t.shopProduct = 0 ORDER BY c.title, t.sorting"),
        'eval' => ['mandatory' => true, 'includeBlankOption' => true, 'tl_class' => 'w50'],
        'sql' => 'int(10) unsigned NOT NULL default 0',
    ],
    'gbBookLabel' => [
        'inputType' => 'text',
        'eval' => ['maxlength' => 255, 'tl_class' => 'w50'],
        'sql' => "varchar(255) NOT NULL default ''",
    ],
    'gbBookText' => [
        'inputType' => 'text',
        'eval' => ['maxlength' => 255, 'tl_class' => 'w50'],
        'sql' => "varchar(255) NOT NULL default ''",
    ],
    'gbSkipLabel' => [
        'inputType' => 'text',
        'eval' => ['maxlength' => 255, 'tl_class' => 'w50'],
        'sql' => "varchar(255) NOT NULL default ''",
    ],
    'gbSkipText' => [
        'inputType' => 'text',
        'eval' => ['maxlength' => 255, 'tl_class' => 'w50'],
        'sql' => "varchar(255) NOT NULL default ''",
    ],
];
