<?php

declare(strict_types=1);

namespace Gratlinie\GratBookingBundle\Form;

use Contao\CoreBundle\Routing\ResponseContext\HtmlHeadBag\HtmlHeadBag;
use Contao\CoreBundle\Routing\ResponseContext\ResponseContextAccessor;
use Doctrine\DBAL\Connection;
use Gratlinie\GratBookingBundle\ApiException;
use Gratlinie\GratBookingBundle\Booking\Availability;
use Gratlinie\GratBookingBundle\Booking\Picker;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Daten für das Formularfeld „Terminauswahl“ (FormSlot). Öffentlich, weil Contao Formularfelder ohne Container anlegt.
 */
#[Autoconfigure(public: true)]
class SlotSelection
{
    /**
     * Merkt sich an der Anfrage, dass freie Termine auf der Seite stehen (siehe PrivateResponseListener).
     */
    public const REQUEST_ATTRIBUTE = '_gratbooking_private';

    public function __construct(
        private readonly Connection $db,
        private readonly Picker $picker,
        private readonly Availability $availability,
        private readonly RequestStack $requestStack,
        private readonly ResponseContextAccessor $responseContextAccessor,
        private readonly LoggerInterface $contaoErrorLogger,
    ) {
    }

    /**
     * Veröffentlichte, kostenlose Terminart mit ihrem Kalender; bezahlte Terminarten brauchen das Modul „Termin buchen“.
     *
     * @return array{type: array<string, mixed>, calendar: array<string, mixed>}|null
     */
    public function load(int $id): array|null
    {
        $type = $this->db->fetchAssociative('SELECT * FROM tl_gb_type WHERE id = ? AND published = 1 AND shopProduct = 0', [$id]);
        $calendar = $type ? $this->db->fetchAssociative('SELECT * FROM tl_gb_calendar WHERE id = ? AND published = 1', [$type['pid']]) : false;

        return $calendar ? ['type' => $type, 'calendar' => $calendar] : null;
    }

    /**
     * Hat der Besucher im Kalender geblättert oder eine Zeit gewählt (Links ohne JavaScript)?
     */
    public function isPicking(): bool
    {
        return [] !== array_intersect(['monat', 'tag', 'zeit'], $this->requestStack->getMainRequest()?->query->keys() ?? []);
    }

    /**
     * Kalender und Uhrzeiten; null, wenn Google gerade nicht erreichbar ist.
     *
     * @param int|null $start abgeschickte Uhrzeit, null = Auswahl aus der Adresse
     */
    public function picker(array $type, array $calendar, string $anchor, int|null $start): array|null
    {
        $request = $this->requestStack->getMainRequest();

        if (null === $request) {
            return null;
        }

        $request->attributes->set(self::REQUEST_ATTRIBUTE, true);

        if ($this->isPicking() && ($context = $this->responseContextAccessor->getResponseContext())?->has(HtmlHeadBag::class)) {
            $context->get(HtmlHeadBag::class)->setMetaRobots('noindex,follow');
        }

        if ($start) {
            $day = (new \DateTimeImmutable('@'.$start))->setTimezone(new \DateTimeZone($calendar['timezone']))->format('Y-m-d');
            $request = $request->duplicate(['monat' => substr($day, 0, 7), 'tag' => $day, 'zeit' => (string) $start]);
        }

        try {
            return $this->picker->build($type, $calendar, $request, [], $anchor);
        } catch (ApiException $exception) {
            $this->contaoErrorLogger->error('GratBooking: freie Termine nicht abrufbar – '.$exception->getMessage());

            return null;
        }
    }

    /**
     * Prüft eine abgeschickte Uhrzeit direkt bei Google; liefert den Schlüssel der Fehlermeldung oder null.
     */
    public function error(array $type, array $calendar, int $start): string|null
    {
        if ($start <= time()) {
            return 'gb_pick_time';
        }

        try {
            return $this->availability->isFree($type, $calendar, $start) ? null : 'gb_slot_taken';
        } catch (ApiException $exception) {
            $this->contaoErrorLogger->error('GratBooking: Termin nicht prüfbar – '.$exception->getMessage());

            return 'gb_failed';
        }
    }
}
