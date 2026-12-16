<?php

declare(strict_types=1);

namespace Gratlinie\GratBookingBundle\Form;

use Contao\Input;
use Contao\System;
use Contao\Widget;

/**
 * Formularfeld „Terminauswahl“: Kalender mit freien Zeiten im Formulargenerator, auf Wunsch mit der Auswahl
 * „Termin buchen“ oder „nur Anfrage“ davor. Den Termin bucht BookSlotListener beim Absenden des Formulars.
 *
 * @property int    $gbType
 * @property string $gbBookLabel
 * @property string $gbBookText
 * @property string $gbSkipLabel
 * @property string $gbSkipText
 */
class FormSlot extends Widget
{
    protected $blnSubmitInput = true;

    protected $strTemplate = 'form_gb_slot';

    protected $strPrefix = 'widget widget-gb-slot';

    private bool $submitted = false;

    private bool $booking = false;

    public function validate(): void
    {
        $this->submitted = true;
        $this->booking = $this->mandatory || 'book' === Input::post($this->strName.'_mode');
        $this->varValue = '';

        if (!$this->booking) {
            return;
        }

        $data = $this->selection()->load((int) $this->gbType);
        $start = (int) Input::post($this->strName);
        $error = $data ? $this->selection()->error($data['type'], $data['calendar'], $start) : 'gb_failed';

        if (null !== $error) {
            $this->addError($GLOBALS['TL_LANG']['MSC'][$error]);
        }

        // Auch eine vergebene Zeit merken, damit der Kalender beim selben Tag bleibt
        $this->varValue = $start > 0 ? (string) $start : '';
    }

    public function parse($arrAttributes = null): string
    {
        $data = $this->selection()->load((int) $this->gbType);

        // Im Backend nur die Terminart nennen, nicht bei Google nachfragen
        if ($this->isBackend()) {
            return '<p>'.htmlspecialchars($data['type']['title'] ?? '–').'</p>';
        }

        if (null === $data) {
            return '';
        }

        // Contao färbt Felder mit Fehler samt Inhalt rot; hier soll nur die Meldung auffallen, nicht der ganze Kalender
        $this->strClass = trim(str_replace('error', '', (string) $this->strClass));

        $type = $data['type'];
        $anchor = 'gb-slot-'.$this->id;

        $this->slot = [
            'anchor' => $anchor,
            'id' => strtolower((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $this->strName)),
            'choice' => !$this->mandatory,
            'booking' => $this->submitted ? $this->booking : $this->mandatory || $this->selection()->isPicking(),
            'book_label' => $this->gbBookLabel ?: $type['title'],
            'book_text' => $this->gbBookText ?: $type['description'],
            'skip_label' => $this->gbSkipLabel ?: $GLOBALS['TL_LANG']['MSC']['gb_slot_skip'],
            'skip_text' => $this->gbSkipText,
            'place' => !empty($type['meet']) ? 'meet' : ($type['zoom'] ? 'zoom' : ''),
            'picker' => $this->selection()->picker($type, $data['calendar'], $anchor, $this->submitted ? (int) $this->varValue : null),
        ];

        return parent::parse($arrAttributes);
    }

    /**
     * Das Feld gibt Contao selbst über die Vorlage aus.
     */
    public function generate(): string
    {
        return '';
    }

    private function selection(): SlotSelection
    {
        return System::getContainer()->get(SlotSelection::class);
    }

    private function isBackend(): bool
    {
        $request = System::getContainer()->get('request_stack')->getCurrentRequest();

        return $request && System::getContainer()->get('contao.routing.scope_matcher')->isBackendRequest($request);
    }
}
