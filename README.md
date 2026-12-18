<img src="logo.svg" width="96" height="96" alt="">

# GratBooking

**Termine aus dem Google Kalender buchen – mit automatisch erzeugtem Zoom-Meeting oder Google Meet.** Für Contao 5.7, PHP ≥ 8.3.

Deine Kunden sehen auf der Website nur die Zeiten, die in deinem Google Kalender frei sind, und buchen direkt. Bei
jeder Buchung legt GratBooking ein Zoom-Meeting an, trägt den Termin samt Zoom-Link in deinen Google Kalender ein und
schickt die Bestätigung mit Zoom-Link und Kalenderdatei. Verschieben oder absagen per Link – Zoom und Google ziehen
mit. Ideal für Coachings, Beratungen und Erstgespräche per Video. Im Stil von [GratFrame](https://www.gratframe.de),
läuft aber auch ohne (Variablen `--gb-*`, Fallback auf `--gf-*`).

## Funktionen

- **Kalender** (Backend → Inhalte → Terminarten): Verbindung zu Google (Dienstkonto) und Zoom (Server-to-Server-App),
  Gastgeber, Fristen für Absagen und Erinnerung, Seite zum Verwalten. Zugangsdaten nur dort, ohne Versionierung; der
  Google-Schlüssel wird nach dem Speichern nicht mehr angezeigt. Beim Speichern werden beide Verbindungen geprüft.
- **Terminarten** je Kalender: Dauer, Raster der Anfangszeiten, Puffer davor/danach, Vorlauf, Horizont, Termintage (nur
  die nächsten n Tage mit freien Zeiten), Höchstzahl pro Tag, buchbare Zeiten je Wochentag („09:00-12:00, 14:00-18:00“), Zoom ja/nein oder ein Ort.
  Alternativ **feste Tage** (eine Zeile je Tag, „05.01.2027 17:30-19:30“): dann sind nur diese Tage buchbar, z. B. für
  eine Terminseite zu einem Seminar; Wochentage und Horizont gelten dann nicht.
- **Abwesenheiten** je Kalender (Urlaub, Fortbildung …): Von–Bis per Datumsauswahl, an diesen Tagen bietet keine
  Terminart Termine an; bestehende Buchungen bleiben.
- **Freie Termine** = Wochenzeiten minus Abwesenheiten minus belegte Zeiten aller angegebenen Google-Kalender
  (Free/Busy, Details bleiben privat) minus eigene Buchungen samt Puffer. Achtung: Ganztägige Termine legt Google
  standardmäßig als „Verfügbar“ an – die blockieren nur, wenn sie auf „Beschäftigt“ stehen.
- **Buchen** (Modul *Termin buchen*): Terminart → Monat → Uhrzeit → Kontaktdaten. Vor dem Speichern wird der Termin
  frisch gegen Google geprüft und der Kalender gesperrt (keine Doppelbuchung). Dann Zoom-Meeting, Eintrag im
  Google Kalender (mit Kontaktdaten und Zoom-Link), Mails. Scheitert ein Schritt, wird zurückgerollt.
- **Termin im eigenen Formular** (Formulargenerator, Feld *Terminauswahl*): siehe [unten](#termin-im-eigenen-formular).
- **Zusatzfragen** je Kalender (Backend → Kalender → Zusatzfragen): Auswahlliste, Buttons mit mehreren Antworten,
  Buttons mit einer Antwort (zweiter Klick hebt sie auf) oder Häkchen, optional Pflicht; erscheinen im Formular vor der
  Nachricht. Mit *Kurzform* erscheint die Antwort in der Vorauswahl der Bestätigung („Paket Intensiv“,
  `##booking_selection##`). Vorbelegung per URL-Parameter mit dem Feldnamen
  (`/termin?paket=kompakt&thema=beziehung`, mehrere Werte mit Komma), sonst die als Standard markierten Antworten; die
  Parameter bleiben beim Blättern im Kalender erhalten. Die Antworten stehen an der Buchung, im Google-Eintrag und im
  Token `##booking_answers##`.
- **Termin buchen als Inhaltselement**: dieselben Einstellungen wie das Modul, aber direkt im Artikel. So lässt sich eine
  Buchungsseite samt Bestätigungsseite kopieren (z. B. Seiten nur per Link für einzelne Terminarten); im kopierten
  Element nur Terminart und *Seite nach dem Buchen* neu wählen.
- **Vorauswahl** (Modul/Element): nächsten freien Termin vorauswählen, Feld „Nachricht“ oder „Telefon“ weglassen (ohne
  Telefon steht die E-Mail-Adresse in voller Breite). Am Kalender ein Hinweis zur
  Zeitzone („deutsche Zeit“), der hinter Datum und Uhrzeit steht.
- **Bestätigungsseite** (Modul, Feld *Seite nach dem Buchen*): Nach dem Buchen geht es auf diese Seite
  (`?gebucht=<token>`, ohne Sprungmarke); dort *Termin buchen* (Modul oder Element mit derselben *Seite nach dem
  Buchen*) einbinden, das die Bestätigung zeigt. Ohne gültige Buchung gibt
  das Modul auf seiner Bestätigungsseite nichts aus. Ohne Seite bleibt die Bestätigung an derselben Stelle. Die Bestätigung
  hat einen Button „Termin in Kalender eintragen“ (Kalenderdatei über `/_gratbooking/ics/<token>`).
- **Verwalten** (Modul *Buchung verwalten*, Link aus der Mail): verschieben (Zoom und Google werden angepasst) oder
  absagen (beides wird gelöscht), bis zur Frist des Kalenders. Im Backend: Liste der Buchungen mit „Absagen“ (Mail an
  den Kunden); „Löschen“ entfernt Google-Eintrag und Zoom-Meeting ohne Mail.
- **Mails** (Notification Center, Typen *Termin gebucht*, *verschoben*, *abgesagt*, *Erinnerung*): Tokens zu Termin,
  Kontakt, Zoom und Verwaltungs-Link; Kalenderdatei als Anhang (`##booking_ics##` in „Anhänge über Tokens“, gleiche UID
  bei Änderungen, `METHOD:CANCEL` bei Absage).
- **Aussehen** über CSS-Variablen an `.gb`, z. B. `--gb-accent`, `--gb-day-radius`, `--gb-day-free-bg`,
  `--gb-control-border`, `--gb-chip-selected-bg`, `--gb-picker-border`, `--gb-button-bg`; `--gb-mark-display: none`
  blendet die Sternchen an Pflichtfeldern aus. Liste aller Variablen oben in `public/css/gratbooking.css`.
- **Blättern ohne Neuladen**: `gratbooking.js` lädt beim Klick auf Monat, Tag, Uhrzeit, Verschieben oder Absagen nur den
  Buchungsbereich nach und führt die Adresse mit (Zurück/Neuladen funktionieren). Ohne JavaScript sind es normale
  Links, das Formular ist ein normales Formular. Antworten werden nie zwischengespeichert.

## Google einrichten (je Kunde)

1. In der [Google Cloud Console](https://console.cloud.google.com/) ein Projekt wählen oder anlegen, die
   **Google Calendar API** aktivieren.
2. *IAM & Verwaltung → Dienstkonten → Dienstkonto erstellen* (keine Rollen nötig), dann beim Dienstkonto
   *Schlüssel → Schlüssel hinzufügen → JSON*. Die heruntergeladene Datei öffnen und ihren Inhalt in Contao in
   **Schlüssel des Dienstkontos** einfügen, speichern – darunter steht die **Adresse des Dienstkontos**.
3. In Google Kalender beim Kalender für Buchungen *Einstellungen und Freigabe → Für bestimmte Personen freigeben*:
   die Adresse des Dienstkontos mit **„Änderungen an Terminen vornehmen“** eintragen. Weitere Kalender, die nur
   blockieren sollen, mit mindestens **„Nur Verfügbarkeit (frei/belegt)“** freigeben.
4. **Kalender-ID** eintragen (meist die Gmail-Adresse; sonst *Kalender integrieren → Kalender-ID*), speichern. Die
   Meldung „Google Kalender lesbar“ bestätigt die Freigabe.

### Google-Konto verbinden (für Google Meet)

Ein Dienstkonto ohne Google Workspace kann keine Meet-Links anlegen. Dafür verbindet man das eigene Google-Konto:

1. In der [Google Cloud Console](https://console.cloud.google.com/) am besten ein **eigenes Projekt** anlegen und die
   **Google Calendar API** aktivieren.
2. *Google Auth Platform* einrichten. Nutzt nur das eigene Konto die App, genügt der persönliche Modus; sonst Zielgruppe
   *Extern* und Veröffentlichungsstatus **In Produktion**. Im Status *Test* läuft die Verbindung nach 7 Tagen ab.
3. *Clients → Client erstellen → Webanwendung*. Als **autorisierte Weiterleitungs-URI**
   `https://<domain>/contao/gratbooking/google` eintragen (steht nach Schritt 4 auch im Kalender). Google verlangt https
   und eine öffentliche Domain; lokal geht nur `http://localhost:<port>/contao/gratbooking/google`.
4. JSON-Datei des Clients herunterladen, Inhalt im Kalender unter **Google-Schlüssel** einfügen, speichern und auf
   **Mit Google verbinden** klicken. Alle Berechtigungen anhaken. Kalender-ID und Konto trägt GratBooking ein.
5. An der Terminart *Zoom-Meeting anlegen* aus- und **Google Meet anlegen** einschalten.

GratBooking bekommt nur Zugriff auf Termine in eigenen Kalendern und auf frei/belegt. Trennen: im Google-Konto unter
*Sicherheit → Drittanbieter-Zugriff*. Läuft die Verbindung ab oder wird sie getrennt, meldet das Buchungsmodul, dass die
Buchung nicht erreichbar ist; der Grund steht im System-Log.

Ein Dienstkonto ohne Google Workspace verschickt keine Google-Einladungen an Gäste – nicht nötig, die Bestätigung mit
Kalenderdatei kommt aus dem Notification Center.

## Zoom einrichten

1. Im [Zoom App Marketplace](https://marketplace.zoom.us/) *Develop → Build App → Server-to-Server OAuth App*.
2. Scopes `meeting:write:meeting:admin` (anlegen), `meeting:update:meeting:admin` (verschieben) und
   `meeting:delete:meeting:admin` (absagen) hinzufügen – ältere Apps: `meeting:write:admin` –, „Event Subscriptions“
   aus lassen, App aktivieren.
3. **Account-ID, Client-ID, Client-Secret** in den Kalender eintragen, speichern („Zoom-Anmeldung erfolgreich“).

Im kostenlosen Basic-Konto enden Meetings mit mehreren Teilnehmern nach 40 Minuten.

## Termin im eigenen Formular

Das Feld *Terminauswahl* (Inhalte → Formulare) bringt den Kalender in ein normales Contao-Formular, z. B. in ein
Anfrageformular.

- **Terminart** wählen; bezahlte Terminarten gehen nur im Modul *Termin buchen*. Ein Feld je Formular.
- Ist das Feld **kein Pflichtfeld**, stehen davor zwei Karten: mit Termin (Kalender klappt auf) oder ohne (voreingestellt).
  Titel und Texte der Karten sind am Feld einstellbar. Ist es **Pflichtfeld**, steht der Kalender immer da. Der
  Absende-Knopf heißt mit Termin „Termin verbindlich buchen“, sonst wie im Formular eingestellt.
- **Kontaktdaten** erkennt GratBooking am Feldnamen: `email` (nötig), `name` oder `vorname`/`nachname` bzw.
  `firstname`/`lastname`, `phone` oder `telefon`. Alle anderen ausgefüllten Felder stehen als „Frage: Antwort“ an der
  Buchung, im Google-Eintrag und in `##booking_answers##` (für HTML-Mails `##booking_answers_html##`).
- **Beim Absenden** wird der Termin frisch geprüft und gebucht. Ist er inzwischen vergeben, bleiben alle Eingaben stehen.
- **Mails:** Mit Termin gehen nur die Benachrichtigungen „Termin gebucht“ raus, die Benachrichtigung des Formulars
  entfällt; statt der Bestätigung des Formulars erscheint der gebuchte Termin. Eine am Formular eingestellte
  Weiterleitungsseite, der Versand per E-Mail und das Speichern in einer Tabelle laufen in beiden Fällen.
- **Angaben in der Mail gliedern:** In „Termin gebucht“ gibt es jedes Formularfeld als `##form_feldname##` (bei
  Auswahlfeldern die Bezeichnung), passend zu `{if form_feldname!=""}…{endif}`. In Verschoben, Abgesagt und Erinnerung
  stehen nur die Buchungsdaten und `##booking_answers##`.
- **Direkt auswählen:** Links auf `#feldname` (mit Termin) und `#feldname-ohne` springen zur Karte und wählen sie aus,
  beim Feldnamen `Termin` also `#termin` und `#termin-ohne`.
- Seiten mit dem Feld werden nicht zwischengespeichert.

## Cronjob

Erinnerungen verschickt der Contao-Cron (alle 15 Minuten). Zuverlässig mit einem Cronjob beim Hoster auf
`vendor/bin/contao-console contao:cron` oder `https://<domain>/_contao/cron`.

## Test ohne Google und Zoom

`GRATBOOKING_GOOGLE_URL` und `GRATBOOKING_ZOOM_URL` ersetzen die Basis-URLs der APIs (Mock-Server); die Anmeldung bei
Google läuft über `token_uri` aus dem JSON-Schlüssel.

## Bezahlte Termine (optional, mit GratShop)

Ist **GratShop** (`gratlinie/contao-gratshop`, Stripe Checkout) installiert, bekommt jede Terminart das Feld
**Preis (GratShop-Produkt)**: ein Produkt vom Typ *Direktkauf* mit Nettopreis. Ohne GratShop bleibt alles kostenlos,
GratBooking braucht es nicht.

- **Buchen:** Das Modul zeigt den Bruttopreis (Steuersatz aus `gratlinie_grat_shop.vat_rate`), fragt zusätzlich die
  Zustimmung zum Beginn vor Ablauf der Widerrufsfrist ab (Dienstleistung, § 356 Abs. 4 BGB; Text und Seite der
  Widerrufsbelehrung im Modul) und leitet zu Stripe weiter. Der Termin ist so lange **reserviert** (Status *wartet auf
  Zahlung*, 32 Minuten), die Checkout-Session endet eine Minute früher.
- **Nach der Zahlung** (Rückkehr von Stripe oder Webhook, je Session nur einmal): Zoom-Meeting, Google-Eintrag,
  Bestätigung mit `##booking_amount##`. Wer abbricht, landet wieder im Kalender mit vorausgewähltem Termin; die
  Reservierung wird frei und die Stripe-Session geschlossen. Abgelaufene Reservierungen blockieren nichts, der
  stündliche Cron setzt sie auf *abgesagt*.
- **Verwalten:** Bezahlte Termine lassen sich online nur **verschieben**. Absagen und erstatten regelt der Gastgeber
  (Backend „Absagen“ löscht Zoom und Google, die Erstattung läuft im Stripe-Dashboard).
- **Zahlarten** stellt man im Stripe-Dashboard ein (Checkout nutzt die dort aktiven). **PayPal**: *Einstellungen →
  Zahlungsmethoden → PayPal* aktivieren und das PayPal-Geschäftskonto verbinden; bei der Auszahlung lässt sich wählen,
  ob das Geld im Stripe-Guthaben oder auf dem PayPal-Konto landet. Zahlarten, die erst Tage später bestätigt
  werden (SEPA-Lastschrift, Überweisung u. Ä.), blendet GratBooking im Checkout aus – die Reservierung wäre dann
  längst abgelaufen.
- Einrichtung von Stripe (Schlüssel in `.env.local`, Webhook `/_gratshop/stripe/webhook`): siehe GratShop. Kunden
  werden als Mitglieder angelegt, die Bestellung steht in GratShop.
