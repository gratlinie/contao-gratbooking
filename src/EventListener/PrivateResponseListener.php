<?php

declare(strict_types=1);

namespace Gratlinie\GratBookingBundle\EventListener;

use Gratlinie\GratBookingBundle\Form\SlotSelection;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * Seiten mit dem Formularfeld „Terminauswahl“ nie zwischenspeichern: Die freien Termine ändern sich laufend.
 */
#[AsEventListener]
class PrivateResponseListener
{
    public function __invoke(ResponseEvent $event): void
    {
        if ($event->isMainRequest() && $event->getRequest()->attributes->get(SlotSelection::REQUEST_ATTRIBUTE)) {
            $event->getResponse()->setPrivate();
            $event->getResponse()->headers->addCacheControlDirective('no-store');
        }
    }
}
