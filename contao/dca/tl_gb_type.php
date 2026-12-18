<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;

/*
 * Terminart eines Kalenders, z. B. „Kostenloses Erstgespräch, 30 Minuten“: Dauer, Raster der Anfangszeiten,
 * Puffer, Vorlauf, Horizont und die buchbaren Zeiten je Wochentag. Belegte Zeiten aus Google werden abgezogen.
 */
$GLOBALS['TL_DCA']['tl_gb_type'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_gb_calendar',
        'enableVersioning' => true,
        'markAsCopy' => 'title',
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid' => 'index',
                'alias' => 'index',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_PARENT,
            'fields' => ['sorting'],
            'headerFields' => ['title', 'googleCalendarId', 'timezone'],
            'panelLayout' => 'search,limit',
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
        'default' => '{title_legend},title,alias,description;{time_legend},duration,slotStep,bufferBefore,bufferAfter,leadTime,horizon,maxDays,maxPerDay;{hours_legend},hoursMo,hoursTu,hoursWe,hoursTh,hoursFr,hoursSa,hoursSu,fixedDays;{meeting_legend},zoom,meet,location;{publish_legend},published',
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
            'search' => true,
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'maxlength' => 128, 'tl_class' => 'w50'],
            'sql' => "varchar(128) NOT NULL default ''",
        ],
        'alias' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'alias', 'unique' => true, 'maxlength' => 64, 'tl_class' => 'w50'],
            'sql' => "varchar(64) NOT NULL default ''",
        ],
        'description' => [
            'inputType' => 'textarea',
            'eval' => ['rows' => 3, 'tl_class' => 'clr'],
            'sql' => 'text NULL',
        ],
        'duration' => [
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'rgxp' => 'natural', 'minval' => 5, 'maxlength' => 4, 'tl_class' => 'w50'],
            'sql' => 'smallint(5) unsigned NOT NULL default 30',
        ],
        'slotStep' => [
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'rgxp' => 'natural', 'minval' => 5, 'maxlength' => 4, 'tl_class' => 'w50'],
            'sql' => 'smallint(5) unsigned NOT NULL default 30',
        ],
        'bufferBefore' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'maxlength' => 4, 'tl_class' => 'w50'],
            'sql' => 'smallint(5) unsigned NOT NULL default 0',
        ],
        'bufferAfter' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'maxlength' => 4, 'tl_class' => 'w50'],
            'sql' => 'smallint(5) unsigned NOT NULL default 15',
        ],
        'leadTime' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'maxlength' => 4, 'tl_class' => 'w50'],
            'sql' => 'smallint(5) unsigned NOT NULL default 24',
        ],
        'horizon' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'minval' => 1, 'maxlength' => 4, 'tl_class' => 'w50'],
            'sql' => 'smallint(5) unsigned NOT NULL default 56',
        ],
        'maxDays' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'maxlength' => 3, 'tl_class' => 'w50'],
            'sql' => 'smallint(5) unsigned NOT NULL default 0',
        ],
        'maxPerDay' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'maxlength' => 3, 'tl_class' => 'w50'],
            'sql' => 'smallint(5) unsigned NOT NULL default 0',
        ],
        'hoursMo' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 128, 'tl_class' => 'w50', 'placeholder' => '– nicht buchbar –'],
            'sql' => "varchar(128) NOT NULL default ''",
        ],
        'hoursTu' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 128, 'tl_class' => 'w50', 'placeholder' => '– nicht buchbar –'],
            'sql' => "varchar(128) NOT NULL default ''",
        ],
        'hoursWe' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 128, 'tl_class' => 'w50', 'placeholder' => '– nicht buchbar –'],
            'sql' => "varchar(128) NOT NULL default ''",
        ],
        'hoursTh' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 128, 'tl_class' => 'w50', 'placeholder' => '– nicht buchbar –'],
            'sql' => "varchar(128) NOT NULL default ''",
        ],
        'hoursFr' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 128, 'tl_class' => 'w50', 'placeholder' => '– nicht buchbar –'],
            'sql' => "varchar(128) NOT NULL default ''",
        ],
        'hoursSa' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 128, 'tl_class' => 'w50', 'placeholder' => '– nicht buchbar –'],
            'sql' => "varchar(128) NOT NULL default ''",
        ],
        'hoursSu' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 128, 'tl_class' => 'w50', 'placeholder' => '– nicht buchbar –'],
            'sql' => "varchar(128) NOT NULL default ''",
        ],
        'fixedDays' => [
            'inputType' => 'textarea',
            'eval' => ['rows' => 4, 'tl_class' => 'clr', 'placeholder' => '05.01.2027 17:30-19:30'],
            'sql' => 'text NULL',
        ],
        'zoom' => [
            'inputType' => 'checkbox',
            'eval' => ['tl_class' => 'w50 m12'],
            'sql' => ['type' => 'boolean', 'default' => true],
        ],
        'meet' => [
            'inputType' => 'checkbox',
            'eval' => ['tl_class' => 'w50 m12'],
            'sql' => ['type' => 'boolean', 'default' => false],
        ],
        'location' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 255, 'tl_class' => 'w50 clr'],
            'sql' => "varchar(255) NOT NULL default ''",
        ],
        'published' => [
            'toggle' => true,
            'inputType' => 'checkbox',
            'eval' => ['doNotCopy' => true],
            'sql' => ['type' => 'boolean', 'default' => false],
        ],
        // Preis über ein Produkt aus GratShop (Direktkauf); Feld nur mit GratShop sichtbar, siehe unten
        'shopProduct' => [
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
    ],
];

if (class_exists(\Gratlinie\GratShopBundle\GratlinieGratShopBundle::class)) {
    $GLOBALS['TL_DCA']['tl_gb_type']['palettes']['default'] = str_replace(';{publish_legend}', ';{payment_legend},shopProduct;{publish_legend}', $GLOBALS['TL_DCA']['tl_gb_type']['palettes']['default']);
    $GLOBALS['TL_DCA']['tl_gb_type']['fields']['shopProduct'] += [
        'inputType' => 'select',
        'options_callback' => static fn (): array => Contao\System::getContainer()->get('database_connection')->fetchAllKeyValue("SELECT id, CONCAT(title, ' – ', FORMAT(priceNet, 2, 'de_DE'), ' € netto') FROM tl_gs_product WHERE type = 'checkout' ORDER BY title"),
        'eval' => ['includeBlankOption' => true, 'blankOptionLabel' => &$GLOBALS['TL_LANG']['tl_gb_type']['free'], 'chosen' => true, 'tl_class' => 'w50'],
    ];
}
