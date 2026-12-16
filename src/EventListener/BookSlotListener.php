<?php

declare(strict_types=1);

namespace Gratlinie\GratBookingBundle\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\Form;
use Contao\FormFieldModel;
use Contao\FormModel;
use Contao\StringUtil;
use Contao\Validator;
use Gratlinie\GratBookingBundle\ApiException;
use Gratlinie\GratBookingBundle\Booking\BookingService;
use Gratlinie\GratBookingBundle\Booking\SlotTakenException;
use Gratlinie\GratBookingBundle\Form\SlotSelection;
use Gratlinie\GratBookingBundle\Notification\Notifier;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

/**
 * Bucht den im Formularfeld „Terminauswahl“ gewählten Termin, sobald das ganze Formular gültig ist. Läuft nach allen
 * anderen Prüfungen. Die übrigen Angaben stehen als Antworten in der Buchung, im Google-Eintrag und in den Mails;
 * dafür entfällt die Benachrichtigung des Formulars. Ohne gewählten Termin bleibt das Formular, wie es ist.
 */
#[AsHook('prepareFormData', priority: -100)]
class BookSlotListener
{
    /**
     * Feldnamen der Kontaktdaten (Groß-/Kleinschreibung egal).
     */
    private const CONTACT = [
        'firstname' => ['firstname', 'vorname'],
        'lastname' => ['lastname', 'nachname'],
        'name' => ['name'],
        'email' => ['email', 'e-mail', 'mail'],
        'phone' => ['phone', 'telefon', 'tel'],
    ];

    public function __construct(
        private readonly SlotSelection $selection,
        private readonly BookingService $bookings,
        private readonly Environment $twig,
        private readonly UrlGeneratorInterface $router,
        private readonly LoggerInterface $contaoErrorLogger,
    ) {
    }

    /**
     * @param array<string, mixed>          $submitted
     * @param array<string, string>         $labels
     * @param array<string, FormFieldModel> $fields
     */
    public function __invoke(array &$submitted, array $labels, array $fields, Form $form): void
    {
        $slot = array_values(array_filter($fields, static fn (FormFieldModel $field): bool => 'gb_slot' === $field->type))[0] ?? null;

        if (null === $slot || $form->hasErrors() || !($start = (int) ($submitted[$slot->name] ?? 0))) {
            return;
        }

        $messages = $GLOBALS['TL_LANG']['MSC'];
        $data = $this->selection->load((int) $slot->gbType);
        $contact = $this->contact($submitted, $labels, $fields, $slot->name);

        if (!Validator::isEmail($contact['email'])) {
            $form->addError($messages['gb_email']);

            return;
        }

        try {
            $booking = $this->bookings->book($data['type'], $data['calendar'], $start, $contact, $this->tokens($submitted, $fields, $slot->name));
        } catch (SlotTakenException) {
            $form->addError($messages['gb_slot_taken']);

            return;
        } catch (ApiException $exception) {
            $this->contaoErrorLogger->error('GratBooking: Buchung fehlgeschlagen – '.$exception->getMessage());
            $form->addError($messages['gb_failed']);

            return;
        }

        $when = Notifier::format((int) $booking['start'], (int) $booking['end'], $data['calendar']['timezone']);
        $submitted[$slot->name] = $when['date'].', '.$when['time'];
        $form->nc_notification = 0;

        $this->confirm($form, $booking, $data['type'], $data['calendar'], $when);
    }

    /**
     * Statt der Bestätigung des Formulars den gebuchten Termin zeigen (wie im Modul „Termin buchen“).
     */
    private function confirm(Form $form, array $booking, array $type, array $calendar, array $when): void
    {
        $html = $this->twig->render('@Contao/component/_gb_done.html.twig', [
            'booking' => $booking,
            'booking_type' => $type,
            'when' => $when,
            'amount' => null,
            'tz_note' => (string) ($calendar['tzNote'] ?? ''),
            'ics_url' => $this->router->generate('gratbooking_ics', ['token' => $booking['token']]),
        ]);

        // Contao ersetzt in der Bestätigung Insert-Tags und Tokens; Eingaben dürfen keine einschleusen
        $model = FormModel::findById($form->id);
        $model->preventSaving(false);
        $model->confirmation = '<div class="gb">'.str_replace(['{', '}', '##'], ['&#123;', '&#125;', '&#35;&#35;'], $html).'</div>';
    }

    /**
     * Kontaktdaten nach Feldnamen zuordnen, alle anderen ausgefüllten Felder werden „Frage: Antwort“ je Zeile.
     *
     * @return array{firstname: string, lastname: string, email: string, phone: string, message: string, answers: string}
     */
    private function contact(array $submitted, array $labels, array $fields, string $slot): array
    {
        $contact = ['firstname' => '', 'lastname' => '', 'name' => '', 'email' => '', 'phone' => ''];
        $answers = [];

        foreach ($submitted as $name => $value) {
            if ($name === $slot || !$value || '' === ($text = $this->text($value, $fields[$name] ?? null))) {
                continue;
            }

            foreach (self::CONTACT as $key => $names) {
                if ('' === $contact[$key] && \in_array(strtolower((string) $name), $names, true)) {
                    $contact[$key] = $text;
                    continue 2;
                }
            }

            $label = trim(strip_tags(StringUtil::decodeEntities($labels[$name] ?? ucfirst((string) $name))), ': ');
            $answers[] = $label.(str_ends_with($label, '?') ? ' ' : ': ').$text;
        }

        // Ein einzelnes Namensfeld aufteilen: das letzte Wort ist der Nachname
        if ('' === $contact['lastname'] && '' !== $contact['name']) {
            $words = preg_split('/\s+/', $contact['name']);
            $contact['lastname'] = array_pop($words);
            $contact['firstname'] = $contact['firstname'] ?: implode(' ', $words);
        }

        return [
            'firstname' => mb_substr($contact['firstname'], 0, 128),
            'lastname' => mb_substr($contact['lastname'], 0, 128),
            'email' => $contact['email'],
            'phone' => mb_substr($contact['phone'], 0, 64),
            'message' => '',
            'answers' => implode("\n", $answers),
        ];
    }

    /**
     * Alle Felder als ##form_feldname##, bei Auswahlfeldern mit der Bezeichnung; maskiert wie im Formulargenerator.
     *
     * @return array<string, string>
     */
    private function tokens(array $submitted, array $fields, string $slot): array
    {
        $tokens = [];

        foreach ($submitted as $name => $value) {
            if ($name !== $slot) {
                $text = $value ? $this->text($value, $fields[$name] ?? null) : '';
                $tokens['form_'.$name] = strtr($text, ['<' => '&lt;', '>' => '&gt;', '"' => '&quot;', "'" => '&#039;']);
            }
        }

        return $tokens;
    }

    /**
     * Wert als Text; bei Auswahlfeldern die sichtbare Bezeichnung statt des Werts.
     */
    private function text(mixed $value, FormFieldModel|null $field): string
    {
        $options = array_column(array_filter(StringUtil::deserialize($field?->options, true), 'is_array'), 'label', 'value');
        $values = array_map(static fn ($v): string => (string) ($options[$v] ?? $v), array_filter((array) StringUtil::deserialize($value), 'is_scalar'));

        return trim(StringUtil::decodeEntities(implode(', ', $values)));
    }
}
