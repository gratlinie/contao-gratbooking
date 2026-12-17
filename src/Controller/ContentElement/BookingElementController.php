<?php

declare(strict_types=1);

namespace Gratlinie\GratBookingBundle\Controller\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Gratlinie\GratBookingBundle\Controller\FrontendModule\BookingController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Termin buchen als Inhaltselement: gleiche Einstellungen wie das Modul, aber direkt im Artikel. Eine Seite lässt sich
 * so samt Buchung kopieren – im Element nur Terminart und Bestätigungsseite neu wählen.
 */
#[AsContentElement('gb_booking', category: 'gratbooking')]
class BookingElementController extends AbstractContentElementController
{
    public function __construct(private readonly BookingController $booking)
    {
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        return $this->booking->renderBooking($template, $model, $request, 'c'.$model->id);
    }
}
