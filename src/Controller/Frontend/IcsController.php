<?php

declare(strict_types=1);

namespace Gratlinie\GratBookingBundle\Controller\Frontend;

use Doctrine\DBAL\Connection;
use Gratlinie\GratBookingBundle\Booking\Ics;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Kalenderdatei einer Buchung zum Herunterladen (Button „Termin in Kalender eintragen“ auf der Bestätigungsseite).
 * Der Token ist das Geheimnis der Buchung, wie beim Link zum Verwalten.
 */
#[AsController]
#[Route('/_gratbooking/ics/{token}', name: 'gratbooking_ics', requirements: ['token' => '[a-f0-9]{48}'], methods: ['GET'])]
class IcsController
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function __invoke(Request $request, string $token): Response
    {
        $booking = $this->db->fetchAssociative("SELECT * FROM tl_gb_booking WHERE token = ? AND status = 'confirmed'", [$token]);
        $type = $booking ? $this->db->fetchAssociative('SELECT * FROM tl_gb_type WHERE id = ?', [$booking['type']]) : false;
        $calendar = $booking ? $this->db->fetchAssociative('SELECT * FROM tl_gb_calendar WHERE id = ?', [$booking['calendar']]) : false;

        if (!$booking || !$type || !$calendar) {
            throw new NotFoundHttpException();
        }

        $response = new Response(Ics::create($booking, $type, $calendar, $request->getHost(), false));
        $response->headers->set('Content-Type', 'text/calendar; charset=utf-8');
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, 'termin.ics'));
        $response->headers->set('X-Robots-Tag', 'noindex');
        $response->setPrivate();

        return $response;
    }
}
