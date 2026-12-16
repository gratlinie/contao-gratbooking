<?php

declare(strict_types=1);

namespace Gratlinie\GratBookingBundle\Notification;

use Terminal42\NotificationCenterBundle\Token\Definition\AnythingTokenDefinition;

class BookedNotificationType extends AbstractBookingNotificationType
{
    public const NAME = 'gratbooking_booked';

    public function getName(): string
    {
        return self::NAME;
    }

    /**
     * Mit dem Formularfeld „Terminauswahl“ stehen zusätzlich alle Felder des Formulars bereit.
     */
    public function getTokenDefinitions(): array
    {
        return [...parent::getTokenDefinitions(), $this->factory->create(AnythingTokenDefinition::class, 'form_*', 'form.form_*')];
    }
}
