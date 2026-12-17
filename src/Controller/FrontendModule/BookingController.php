<?php

declare(strict_types=1);

namespace Gratlinie\GratBookingBundle\Controller\FrontendModule;

use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Exception\RedirectResponseException;
use Contao\CoreBundle\Routing\ResponseContext\HtmlHeadBag\HtmlHeadBag;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\Model;
use Contao\ModuleModel;
use Contao\PageModel;
use Contao\StringUtil;
use Contao\Validator;
use Gratlinie\GratBookingBundle\ApiException;
use Gratlinie\GratBookingBundle\Booking\SlotTakenException;
use Gratlinie\GratBookingBundle\Notification\Notifier;
use Gratlinie\GratBookingBundle\Payment\BookingPayment;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Termin buchen: Terminart wählen (bei mehreren), Tag und Uhrzeit im Kalender, Kontaktdaten, buchen. Danach
 * steht die Bestätigung an derselben Stelle (?gebucht=<token>).
 *
 * Bezahlte Terminart (GratShop): der Termin wird reserviert, die Zahlung läuft bei Stripe; zurück kommt der Kunde
 * auf ?gebucht=<token> (bestätigt nach der Zahlung) oder ?abgebrochen=<token> (Reservierung wird freigegeben).
 */
#[AsFrontendModule('gb_booking', category: 'gratbooking')]
class BookingController extends AbstractBookingController
{
    private LoggerInterface|null $logger = null;

    private BookingPayment|null $payment = null;

    #[\Symfony\Contracts\Service\Attribute\Required]
    public function setLogger(LoggerInterface $contaoErrorLogger): void
    {
        $this->logger = $contaoErrorLogger;
    }

    /**
     * Nur mit GratShop vorhanden, sonst bleibt es bei kostenlosen Terminen.
     */
    #[\Symfony\Contracts\Service\Attribute\Required]
    public function setPayment(BookingPayment|null $payment = null): void
    {
        $this->payment = $payment;
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        return $this->renderBooking($template, $model, $request, (string) $model->id);
    }

    /**
     * Gemeinsam für das Modul und das Inhaltselement „Termin buchen“ ($key unterscheidet Anker und Formular-ID).
     */
    public function renderBooking(FragmentTemplate $template, Model $model, Request $request, string $key): Response
    {
        $calendar = $this->calendar((int) $model->gbCalendar);
        $anchor = 'gb-'.$key;
        $template->set('anchor', $anchor);

        // Kalenderansichten (?monat=, ?tag=, ?zeit= …) nicht indexieren, nur die Seite selbst
        if (array_intersect(['monat', 'tag', 'zeit', 'termin', 'gebucht', 'abgebrochen'], $request->query->keys())) {
            $context = $this->container->get('contao.routing.response_context_accessor')->getResponseContext();

            if ($context?->has(HtmlHeadBag::class)) {
                $context->get(HtmlHeadBag::class)->setMetaRobots('noindex,follow');
            }
        }

        if (null === $calendar) {
            return new Response();
        }

        $selection = array_map('intval', StringUtil::deserialize($model->gbTypes, true));
        $types = array_values(array_filter(
            $this->db->fetchAllAssociative('SELECT * FROM tl_gb_type WHERE pid = ? AND published = 1 ORDER BY sorting', [$calendar['id']]),
            static fn (array $type): bool => [] === $selection || \in_array((int) $type['id'], $selection, true),
        ));

        $notice = null;
        $values = ['firstname' => '', 'lastname' => '', 'email' => '', 'phone' => '', 'message' => ''];

        // Zahlung abgebrochen: Reservierung freigeben, Termin und Angaben bleiben ausgewählt
        if ($token = (string) $request->query->get('abgebrochen')) {
            $booking = $this->db->fetchAssociative('SELECT * FROM tl_gb_booking WHERE token = ?', [$token]);

            if ($booking && 'pending' === $booking['status']) {
                $open = true;

                try {
                    $open = $this->payment?->abort($booking) ?? true;
                } catch (\Throwable $exception) {
                    $this->logger?->error('GratBooking: Stripe-Session von Buchung ID '.$booking['id'].' nicht geschlossen – '.$exception->getMessage());
                }

                if ($open) {
                    $this->bookings->release($booking);
                    $notice = 'aborted';
                    $values = array_intersect_key($booking, $values) + $values;
                    $this->select($request, (int) $booking['start'], $calendar);
                } else {
                    // Doch bezahlt (z. B. Zurück nach dem Zahlen): weiter zur Bestätigung
                    $request->query->set('gebucht', $token);
                }
            }
        }

        // Bestätigung nach dem Buchen bzw. nach der Rückkehr von der Zahlung
        if ($token = (string) $request->query->get('gebucht')) {
            $booking = $this->db->fetchAssociative('SELECT * FROM tl_gb_booking WHERE token = ?', [$token]);

            if ($booking && 'pending' === $booking['status'] && null !== $this->payment) {
                try {
                    $this->payment->complete($booking);
                } catch (\Throwable $exception) {
                    $this->logger?->error('GratBooking: Zahlung von Buchung ID '.$booking['id'].' nicht abgeschlossen – '.$exception->getMessage());
                }

                $booking = $this->db->fetchAssociative('SELECT * FROM tl_gb_booking WHERE token = ?', [$token]);
            }

            if ($booking && 'cancelled' !== $booking['status']) {
                $type = $this->type((int) $booking['type']);
                $template->set('step', 'confirmed' === $booking['status'] ? 'done' : 'waiting');
                $template->set('booking', $booking);
                $template->set('booking_type', $type);
                $template->set('when', Notifier::format((int) $booking['start'], (int) $booking['end'], $calendar['timezone']));
                $template->set('amount', (float) $booking['amount'] > 0 ? BookingPayment::money((float) $booking['amount']) : null);
                $template->set('reload_url', $request->getRequestUri());
                $template->set('tz_note', (string) ($calendar['tzNote'] ?? ''));
                $template->set('ics_url', $this->generateUrl('gratbooking_ics', ['token' => $booking['token']]));

                return $this->respond($template);
            }
        }

        // Auf der eigenen Bestätigungsseite ohne gültige Buchung keinen Kalender zeigen
        if ($model->gbJumpTo && (int) $model->gbJumpTo === (int) $this->getPageModel()?->id) {
            return new Response();
        }

        $alias = (string) $request->query->get('termin');
        $type = 1 === \count($types) ? $types[0] : (array_values(array_filter($types, static fn (array $t): bool => $t['alias'] === $alias || (string) $t['id'] === $alias))[0] ?? null);
        $base = $request->getBaseUrl().$request->getPathInfo();

        $template->set('gb_types', array_map(static fn (array $t): array => $t + ['url' => $base.'?termin='.rawurlencode($t['alias'] ?: (string) $t['id']).'#'.$anchor], $types));
        $template->set('gb_type', $type);
        $template->set('change_url', \count($types) > 1 ? $base.'#'.$anchor : null);

        if (null === $type) {
            $template->set('step', 'types');

            return $this->respond($template);
        }

        $keep = \count($types) > 1 ? ['termin' => $type['alias'] ?: (string) $type['id']] : [];
        $product = $this->payment?->product($type);
        $errors = [];
        $formId = 'gb_booking_'.$key;
        $questions = $this->questions((int) $calendar['id']);
        $answers = $this->preselect($questions, $request);

        // Vorbelegung beim Blättern im Kalender mitnehmen
        foreach ($questions as $q) {
            if ('' !== ($value = (string) $request->query->get($q['name']))) {
                $keep[$q['name']] = $value;
            }
        }

        if ($request->isMethod('POST') && $formId === $request->request->get('FORM_SUBMIT')) {
            foreach ($values as $field => $_) {
                $values[$field] = trim(StringUtil::decodeEntities((string) $request->request->get($field)));
            }

            $start = (int) $request->request->get('zeit');
            $this->select($request, $start, $calendar);
            $answers = $this->posted($questions, $request);
            $errors = $this->validate($values, $request, null !== $product) + $this->validateAnswers($questions, $answers);

            if ([] === $errors) {
                $values['answers'] = $this->answerText($questions, $answers);
                $values['selection'] = $this->selectionText($questions, $answers);

                // Bestätigung auf eigener Seite (Modul „Termin buchen“ dort zeigt sie an) oder an derselben Stelle
                $jumpTo = $model->gbJumpTo ? PageModel::findPublishedById((int) $model->gbJumpTo) : null;
                $doneUrl = static fn (string $token, string $url): string => null !== $jumpTo
                    ? $url.'?'.http_build_query(['gebucht' => $token])
                    : $url.'?'.http_build_query($keep + ['gebucht' => $token]).'#'.$anchor;
                $doneBase = null !== $jumpTo ? $this->generateContentUrl($jumpTo, [], UrlGeneratorInterface::ABSOLUTE_URL) : $request->getSchemeAndHttpHost().$base;

                try {
                    if (null !== $product) {
                        throw new RedirectResponseException($this->checkout($type, $calendar, $product, $start, $values, $request->getSchemeAndHttpHost().$base, $keep, $anchor, $doneUrl('{TOKEN}', $doneBase)), 303);
                    }

                    $booking = $this->bookings->book($type, $calendar, $start, $values);

                    throw new RedirectResponseException($doneUrl($booking['token'], $doneBase), 303);
                } catch (SlotTakenException) {
                    $errors['zeit'] = $GLOBALS['TL_LANG']['MSC']['gb_slot_taken'];
                    $request->query->remove('zeit');
                } catch (ApiException $exception) {
                    $this->logger?->error('GratBooking: Buchung fehlgeschlagen – '.$exception->getMessage());
                    $errors['form'] = $GLOBALS['TL_LANG']['MSC']['gb_failed'];
                }
            }
        }

        try {
            $picker = $this->picker->build($type, $calendar, $request, $keep, $anchor, null, (bool) $model->gbPreselect);
        } catch (ApiException $exception) {
            $this->logger?->error('GratBooking: freie Termine nicht abrufbar – '.$exception->getMessage());
            $template->set('step', 'unavailable');

            return $this->respond($template);
        }

        $template->set('step', 'pick');
        $template->set('preselect', (bool) $model->gbPreselect);
        $template->set('no_message', (bool) $model->gbNoMessage);
        $template->set('no_phone', (bool) $model->gbNoPhone);
        // Mit eigener Bestätigungsseite ohne Sprungmarke absenden – der Browser hängt sie sonst an die Weiterleitung an
        $template->set('form_action', $model->gbJumpTo ? $request->getRequestUri() : '#'.$anchor);
        $template->set('picker', $picker);
        $template->set('form_id', $formId);
        $template->set('values', $values);
        $template->set('questions', $this->questionView($questions, $answers));
        $template->set('errors', $errors);
        $template->set('notice', $notice);
        $template->set('privacy', $this->privacyLabel($model, $type));
        $template->set('price', null !== $product ? $this->payment->grossPrice($product) : null);
        $template->set('consent', null !== $product ? $this->consentLabel($model) : null);
        $template->set('reserve_minutes', intdiv(BookingPayment::RESERVATION, 60) - 2);

        return $this->respond($template);
    }

    /**
     * Termin reservieren und die Zahlung starten; liefert die Adresse der Stripe-Zahlungsseite.
     *
     * @throws SlotTakenException
     * @throws ApiException       wenn Stripe die Zahlung nicht anlegt
     */
    private function checkout(array $type, array $calendar, array $product, int $start, array $values, string $url, array $keep, string $anchor, string $doneUrl): string
    {
        $booking = $this->bookings->reserve($type, $calendar, $start, $values, time() + BookingPayment::RESERVATION);
        $when = Notifier::format((int) $booking['start'], (int) $booking['end'], $calendar['timezone']);

        try {
            $checkout = $this->payment->start(
                $booking,
                $type,
                $product,
                $when['date'].', '.$when['time'],
                str_replace(rawurlencode('{TOKEN}'), $booking['token'], $doneUrl),
                $url.'?'.http_build_query($keep + ['abgebrochen' => $booking['token']]).'#'.$anchor,
            );
        } catch (\Throwable $exception) {
            $this->bookings->release($booking);

            throw new ApiException('Stripe: '.$exception->getMessage(), 0, $exception);
        }

        $this->bookings->setCheckout($booking, $checkout['id']);

        return $checkout['url'];
    }

    /**
     * Tag, Monat und Uhrzeit im Kalender vorauswählen.
     */
    private function select(Request $request, int $start, array $calendar): void
    {
        $request->query->set('zeit', (string) $start);
        $request->query->set('tag', (new \DateTimeImmutable('@'.$start))->setTimezone(new \DateTimeZone($calendar['timezone']))->format('Y-m-d'));
        $request->query->set('monat', substr((string) $request->query->get('tag'), 0, 7));
    }

    /**
     * @return array<string, string>
     */
    private function validate(array $values, Request $request, bool $paid): array
    {
        $msg = $GLOBALS['TL_LANG']['MSC'];
        $errors = [];

        foreach (['firstname', 'lastname', 'email'] as $field) {
            if ('' === $values[$field]) {
                $errors[$field] = $msg['gb_required'];
            }
        }

        if ('' !== $values['email'] && !Validator::isEmail($values['email'])) {
            $errors['email'] = $msg['gb_email'];
        }

        if (!$request->request->get('privacy')) {
            $errors['privacy'] = $msg['gb_privacy_required'];
        }

        if ($paid && !$request->request->get('consent')) {
            $errors['consent'] = $msg['gb_consent_required'];
        }

        // Falle für Bots: verstecktes Feld muss leer bleiben
        if ('' !== (string) $request->request->get('website')) {
            $errors['form'] = $msg['gb_failed'];
        }

        if ((int) $request->request->get('zeit') <= time()) {
            $errors['zeit'] = $msg['gb_pick_time'];
        }

        return $errors;
    }

    /**
     * Veröffentlichte Zusatzfragen des Kalenders.
     *
     * @return list<array{name: string, title: string, type: string, mandatory: bool, options: list<array{value: string, label: string, default: bool}>}>
     */
    private function questions(int $calendar): array
    {
        $rows = $this->db->fetchAllAssociative('SELECT * FROM tl_gb_question WHERE pid = ? AND published = 1 ORDER BY sorting', [$calendar]);

        return array_map(static fn (array $row): array => [
            'name' => (string) $row['name'],
            'title' => (string) $row['title'],
            'type' => (string) $row['type'],
            'mandatory' => (bool) $row['mandatory'],
            'short' => (string) ($row['short'] ?? ''),
            'options' => 'checkbox' === $row['type'] ? [] : array_values(array_map(
                static fn (array $o): array => ['value' => (string) ($o['value'] ?? ''), 'label' => (string) ($o['label'] ?? ''), 'default' => (bool) ($o['default'] ?? false)],
                array_filter(StringUtil::deserialize($row['options'], true), static fn ($o): bool => \is_array($o) && '' !== ($o['label'] ?? '') && !($o['group'] ?? false)),
            )),
        ], $rows);
    }

    /**
     * Vorbelegung: URL-Parameter mit dem Feldnamen (mehrere Werte mit Komma), sonst die Standard-Antworten.
     *
     * @return array<string, list<string>>
     */
    private function preselect(array $questions, Request $request): array
    {
        $answers = [];

        foreach ($questions as $q) {
            $param = $request->query->has($q['name']) ? array_filter(array_map('trim', explode(',', (string) $request->query->get($q['name'])))) : null;

            if ('checkbox' === $q['type']) {
                $answers[$q['name']] = $param ? ['1'] : [];
                continue;
            }

            $values = array_column($q['options'], 'value');
            $picked = null !== $param ? array_values(array_intersect($values, $param)) : [];

            if ([] === $picked) {
                $picked = array_column(array_filter($q['options'], static fn (array $o): bool => $o['default']), 'value');
            }

            $answers[$q['name']] = \in_array($q['type'], ['select', 'choice'], true) ? \array_slice($picked, 0, 1) : $picked;
        }

        return $answers;
    }

    /**
     * @return array<string, list<string>>
     */
    private function posted(array $questions, Request $request): array
    {
        $answers = [];

        foreach ($questions as $q) {
            $raw = $request->request->all()['gbq_'.$q['name']] ?? [];
            $raw = array_map('strval', \is_array($raw) ? $raw : [$raw]);

            $picked = array_values(array_intersect(array_column($q['options'], 'value'), $raw));
            $answers[$q['name']] = match ($q['type']) {
                'checkbox' => \in_array('1', $raw, true) ? ['1'] : [],
                'select', 'choice' => \array_slice($picked, 0, 1),
                default => $picked,
            };
        }

        return $answers;
    }

    /**
     * @return array<string, string>
     */
    private function validateAnswers(array $questions, array $answers): array
    {
        $errors = [];

        foreach ($questions as $q) {
            if ($q['mandatory'] && [] === ($answers[$q['name']] ?? [])) {
                $errors['gbq_'.$q['name']] = $GLOBALS['TL_LANG']['MSC']['gb_required'];
            }
        }

        return $errors;
    }

    /**
     * Antworten als Text für Buchung, Google-Eintrag und Mails: „Frage: Antwort“ je Zeile.
     */
    private function answerText(array $questions, array $answers): string
    {
        $lines = [];

        foreach ($questions as $q) {
            $picked = $answers[$q['name']] ?? [];

            if ([] === $picked) {
                continue;
            }

            if ('checkbox' === $q['type']) {
                $lines[] = $q['title'];
                continue;
            }

            $labels = array_column(array_filter($q['options'], static fn (array $o): bool => \in_array($o['value'], $picked, true)), 'label');
            $lines[] = rtrim($q['title'], ': ').': '.implode(', ', $labels);
        }

        return implode("\n", $lines);
    }

    /**
     * Kurzfassung für die Bestätigungsseite: die gewählten Antworten, mit der Kurzform der Frage davor
     * („Beziehung, Paket Intensiv“). Häkchen nur, wenn eine Kurzform gesetzt ist.
     */
    private function selectionText(array $questions, array $answers): string
    {
        $parts = [];

        foreach ($questions as $q) {
            $picked = $answers[$q['name']] ?? [];

            if ([] === $picked) {
                continue;
            }

            if ('checkbox' === $q['type']) {
                if ('' !== $q['short']) {
                    $parts[] = $q['short'];
                }

                continue;
            }

            foreach ($q['options'] as $o) {
                if (\in_array($o['value'], $picked, true)) {
                    $parts[] = trim($q['short'].' '.$o['label']);
                }
            }
        }

        return implode(', ', $parts);
    }

    private function questionView(array $questions, array $answers): array
    {
        return array_map(static fn (array $q): array => array_replace($q, [
            'field' => 'gbq_'.$q['name'],
            'checked' => \in_array('1', $answers[$q['name']] ?? [], true),
            'options' => array_map(static fn (array $o): array => $o + ['selected' => \in_array($o['value'], $answers[$q['name']] ?? [], true)], $q['options']),
        ]), $questions);
    }

    private function privacyLabel(Model $model, array $type): string
    {
        $text = trim((string) $model->gbPrivacy);

        return '' !== $text ? $text : $GLOBALS['TL_LANG']['MSC'][!empty($type['meet']) ? 'gb_privacy_default_meet' : 'gb_privacy_default'];
    }

    /**
     * Zustimmung zum Beginn vor Ablauf der Widerrufsfrist (Dienstleistung, § 356 Abs. 4 BGB), mit Link zur
     * Widerrufsbelehrung, wenn eine Seite gewählt ist.
     */
    private function consentLabel(Model $model): string
    {
        $text = trim((string) $model->gbConsent) ?: $GLOBALS['TL_LANG']['MSC']['gb_consent_default'];

        if ($model->gbWithdrawalPage) {
            $text .= ' '.\sprintf($GLOBALS['TL_LANG']['MSC']['gb_withdrawal_link'], '{{link_url::'.(int) $model->gbWithdrawalPage.'}}');
        }

        return $text;
    }
}
