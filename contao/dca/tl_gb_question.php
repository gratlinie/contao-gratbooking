<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;

/*
 * Zusatzfrage im Buchungsformular, z. B. „Paket-Vorauswahl“ (Auswahlliste), „Arbeitsfeld“ (Mehrfachauswahl) oder ein
 * einzelnes Häkchen. Vorbelegung per URL-Parameter mit dem Feldnamen (?paket=kompakt, mehrere Werte mit Komma).
 * Die Antworten landen als Text an der Buchung, im Google-Eintrag und als ##booking_answers## in den Mails.
 */
$GLOBALS['TL_DCA']['tl_gb_question'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_gb_calendar',
        'enableVersioning' => true,
        'markAsCopy' => 'title',
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid' => 'index',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_PARENT,
            'fields' => ['sorting'],
            'headerFields' => ['title', 'googleCalendarId', 'timezone'],
            'panelLayout' => 'limit',
        ],
        'label' => [
            'fields' => ['title', 'name', 'type'],
            'format' => '%s <span class="label-info">[%s · %s]</span>',
        ],
        'operations' => [
            'edit',
            'copy',
            'cut',
            'delete',
            'toggle',
            'show',
        ],
    ],
    'palettes' => [
        '__selector__' => ['type'],
        'default' => '{title_legend},title,name,type,mandatory;{publish_legend},published',
        'select' => '{title_legend},title,name,type,mandatory,short;{options_legend},options;{publish_legend},published',
        'chips' => '{title_legend},title,name,type,mandatory,short;{options_legend},options;{publish_legend},published',
        'choice' => '{title_legend},title,name,type,mandatory,short;{options_legend},options;{publish_legend},published',
    ],
    'fields' => [
        'id' => [
            'sql' => 'int(10) unsigned NOT NULL auto_increment',
        ],
        'pid' => [
            'foreignKey' => 'tl_gb_calendar.title',
            'sql' => 'int(10) unsigned NOT NULL default 0',
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
        ],
        'sorting' => [
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        'tstamp' => [
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        'title' => [
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'maxlength' => 255, 'tl_class' => 'w50'],
            'sql' => "varchar(255) NOT NULL default ''",
        ],
        'name' => [
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'rgxp' => 'alnum', 'maxlength' => 32, 'tl_class' => 'w50'],
            'sql' => "varchar(32) NOT NULL default ''",
        ],
        'type' => [
            'inputType' => 'select',
            'options' => ['select', 'chips', 'choice', 'checkbox'],
            'reference' => &$GLOBALS['TL_LANG']['tl_gb_question']['types'],
            'eval' => ['submitOnChange' => true, 'tl_class' => 'w50'],
            'sql' => "varchar(16) NOT NULL default 'select'",
        ],
        'mandatory' => [
            'inputType' => 'checkbox',
            'eval' => ['tl_class' => 'w50 m12'],
            'sql' => ['type' => 'boolean', 'default' => false],
        ],
        'short' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 64, 'tl_class' => 'w50'],
            'sql' => "varchar(64) NOT NULL default ''",
        ],
        'options' => [
            'inputType' => 'optionWizard',
            'eval' => ['mandatory' => true, 'allowHtml' => false],
            'sql' => 'blob NULL',
        ],
        'published' => [
            'toggle' => true,
            'inputType' => 'checkbox',
            'eval' => ['doNotCopy' => true],
            'sql' => ['type' => 'boolean', 'default' => false],
        ],
    ],
];
