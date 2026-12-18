# Changelog

## 0.7.0 (2026-12-18)

`contao:migrate` ausführen (neues Feld an der Terminart, leer = wie bisher).

- Neu: **Feste Tage** an der Terminart. Eine Zeile je Tag mit Datum und Zeitfenstern, z. B. `05.01.2027 17:30-19:30`;
  ohne Zeitfenster gelten die Wochenzeiten des Tages. Ist das Feld gefüllt, sind nur diese Tage buchbar, Wochentage und
  Horizont gelten dann nicht; Vorlauf, Puffer, Termintage, Höchstzahl pro Tag, Abwesenheiten und Google-Belegung
  schon. Vergangene Tage fallen von selbst weg. Ungültige Zeilen werden beim Speichern abgewiesen
- Die Liste der Terminarten zeigt bei festen Tagen die Daten statt der Wochentage

## 0.6.0 (2026-12-17)

`contao:migrate` ausführen (neue Felder an Terminart, Buchung, Formularfeld, Modul und Inhaltselement, Standard aus).

- Neu: **Google Meet** als Alternative zu Zoom. Terminart → Ort → *Google Meet anlegen* erzeugt bei jeder Buchung einen
  eigenen Meet-Link im Google-Eintrag; er steht in Bestätigung, Erinnerung, Kalenderdatei und auf der
  Verwalten-Seite. Zoom und Orte ohne Videolink bleiben unverändert
- Neu: Kalender lässt sich mit einem **Google-Konto** verbinden (OAuth-Client statt Dienstkonto, Knopf *Mit Google
  verbinden*). Für Google Meet nötig, Freigaben entfallen. Kalender mit Dienstkonto laufen weiter wie bisher
- Neu: Token `##meeting_url##` (Link zum Meeting, egal ob Zoom oder Google Meet)
- Neu: Formularfeld **Terminauswahl** für den Formulargenerator. Der Kalender steht im eigenen Formular, auf Wunsch mit
  der Auswahl „Termin buchen“ oder „nur Anfrage“ davor; gebucht wird beim Absenden. Das Modul *Termin buchen* bleibt
  unverändert
- Neu: In „Termin gebucht“ stehen mit dem Feld *Terminauswahl* alle Formularfelder als `##form_feldname##` bereit, z. B.
  für eine Tabelle mit eigenen Bezeichnungen
- Neu: Tokens `##booking_answers_html##` und `##booking_message_html##` für gestaltete Mails (maskiert, mit
  Zeilenumbrüchen)
- Name und Telefon enthalten in den Mails keine spitzen Klammern mehr, damit niemand HTML einschleusen kann
- *Absagen* hat in der Buchungsliste ein eigenes Icon statt des Papierkorbs
- Neu: **Termin buchen als Inhaltselement** mit denselben Einstellungen wie das Modul. Eine Buchungsseite lässt sich so
  samt Bestätigungsseite kopieren, im Element nur Terminart und Bestätigungsseite neu wählen
- Neu: Option **Ohne Feld „Telefon“** (Modul und Element); die E-Mail-Adresse steht dann in voller Breite
- Mit eigener Bestätigungsseite hängt nach dem Buchen keine Sprungmarke (`#gb-…`) mehr an der Adresse; die Seite
  lädt oben

## 0.5.0 (2026-12-14)

`contao:migrate` ausführen (neues Feld an der Terminart).

- Terminart: neues Feld **Termintage** – bietet nur die nächsten n Tage mit freien Zeiten an (innerhalb des
  Horizonts). Abwesenheiten und ausgebuchte Tage zählen nicht mit, der nächste freie Tag rückt nach. Gilt auch beim
  Absenden und Verschieben. Standard 0 = wie bisher alle Tage im Horizont
- Auswahl-Buttons der Zusatzfragen: Hover-Optik nur noch bei Geräten mit Maus; auf dem Handy blieb sie nach dem
  Abwählen stehen und sah aus wie ausgewählt

## 0.4.1 (2026-12-11)

- Ist der Kopf des Buchungsmoduls ausgeblendet (`--gb-head-display: none`), fällt jetzt auch sein Abstand weg; vorher
  blieb über dem Kalender ein Leerraum stehen

## 0.4.0 (2026-12-11)

`contao:migrate` ausführen (neue Felder an Modul, Kalender, Zusatzfrage und Buchung; alle mit neutralem Standard).

- Neu: Modul *Termin buchen* mit **Nächsten freien Termin vorauswählen** (Tag und erste Uhrzeit sind beim Aufruf
  gewählt, beim Tageswechsel die erste Uhrzeit des Tags) und **Ohne Feld „Nachricht“**
- Neu: Zusatzfrage-Art **Eine Antwort (Buttons, abwählbar)** – wie die Chips, aber nur eine Antwort, ein zweiter Klick
  hebt sie auf. Feld **Kurzform** an der Frage für die neue **Vorauswahl** („Beziehung, Paket Intensiv“) auf der
  Bestätigungsseite und im Token `##booking_selection##`
- Neu: **Hinweis zur Zeitzone** am Kalender (z. B. „deutsche Zeit“) nach Datum und Uhrzeit, Token `##timezone_note##`
- Neu: Tokens `##booking_weekday##`, `##booking_day##` (TT.MM.JJJJ) und `##booking_from##` (HH:MM) für Betreffzeilen
- Neu: Button **Termin in Kalender eintragen** auf der Bestätigung (Kalenderdatei über `/_gratbooking/ics/<token>`)
- Eingaben im Formular (auch Auswahl-Buttons) bleiben beim Wechsel von Tag oder Uhrzeit erhalten
- Pflichtfelder: ruhiger Hinweis am Feld beim Absenden statt der Browser-Meldung; Text vor dem Absende-Button über
  `$GLOBALS['TL_LANG']['MSC']['gb_book_hint']` (Standard leer)
- **Sichtbare Änderung:** Zusatzfragen stehen in der rechten Spalte unter den Uhrzeiten (das Formular umschließt dazu die
  Terminauswahl); Monatstitel und Tagestitel beginnen auf einer Höhe, Kalender und Uhrzeiten ebenso (CSS-Subgrid ab 40rem).
- **Sichtbare Änderung:** Bestätigung neu aufgebaut (Dachzeile „Dein Termin“, Datum als Überschrift, Uhrzeit, Terminart,
  Vorauswahl, Text, Kalender-Button). Der Zoom-Link steht nicht mehr auf der Seite, nur noch in der Mail. Liste der
  Antworten entfällt dort (steht weiter in Mail und Backend).
- CSS-Variablen für Tage, Uhrzeiten, Auswahl-Buttons, Rahmen des Kalenders, Bestätigung und Button
  (`--gb-day-*`, `--gb-control-*`, `--gb-chip-selected-*`, `--gb-picker-*`, `--gb-done-*`, `--gb-button-*`,
  `--gb-head-display`, `--gb-mark-display` zum Ausblenden der Sternchen); Uhrzeiten und Buttons mindestens 2,75rem hoch
- CSS und JS mit Versionskennung (`?v=`), damit Browser nach Updates nicht die alte Datei aus dem Cache nehmen
- Backend: Schaltfläche **Löschen** in der Buchungsliste ergänzt (war beschrieben, fehlte aber); löscht ohne Mail und
  entfernt Google-Eintrag und Zoom-Meeting

## 0.3.0 (2026-12-08)

`contao:migrate` ausführen (neue Tabelle `tl_gb_question`, neue Felder an Buchung und Modul).

- Neu: **Zusatzfragen** je Kalender (Auswahlliste, Chips, Häkchen; Pflicht optional) mit Vorbelegung per
  URL-Parameter (z. B. `?paket=kompakt`), die beim Blättern im Kalender erhalten bleibt. Antworten an der Buchung
  (Backend), im Google-Eintrag, in der Bestätigung und im Token `##booking_answers##`
- Neu: Modul *Termin buchen* mit **Seite nach dem Buchen** auf eine eigene Bestätigungsseite
  (`?gebucht=<token>`, auch nach der Zahlung); auf dieser Seite zeigt das Modul ohne gültige Buchung nichts an

## 0.2.2 (2026-11-13)

- Suchmaschinen: Links im Terminkalender (Monat, Tag, Uhrzeit, Terminart) mit `rel="nofollow"`, Seiten mit
  Kalender-Parametern (`?monat=`, `?tag=`, `?zeit=`, `?termin=` …) mit `noindex,follow`. Bisher crawlten Tools wie
  Seobility Hunderte Kalender-URLs.

## 0.2.1 (2026-11-13)

- „Löschen“ einer Buchung im Backend entfernt jetzt auch Google-Eintrag und Zoom-Meeting (ohne Mail an den Kunden).
  Bisher blieben beide stehen. Wiederherstellen legt sie nicht neu an.

## 0.2.0 (2026-11-13)

- **Bezahlte Termine mit GratShop** (optional): Terminart mit Preis aus einem GratShop-Produkt (Direktkauf), Termin
  wird während der Zahlung bei Stripe reserviert und nach der Zahlung bestätigt (Zoom, Google, Mail mit
  `##booking_amount##`); Abbruch gibt ihn frei. Zustimmung zum vorzeitigen Beginn mit Link zur Widerrufsbelehrung
  (Modul). Nur sofortige Zahlarten (keine SEPA-Lastschrift). Bezahlte Termine lassen sich online nur verschieben. Cron räumt abgelaufene Reservierungen auf.
  Braucht GratShop ab 0.5.2; ohne GratShop ändert sich nichts. `contao:migrate` ausführen (neue Felder an Buchung, Terminart und Modul).

## 0.1.1 (2026-11-12)

- Beschreibung und Stichwörter: Termine aus dem Google Kalender buchen, mit automatisch erzeugtem Zoom-Meeting

## 0.1.0 (2026-11-12)

- Erste Version: Kalender mit Google (Dienstkonto, Free/Busy über mehrere Kalender) und Zoom (Server-to-Server-App),
  Terminarten mit Wochenzeiten, Puffer, Vorlauf, Horizont und Tageslimit; Module *Termin buchen* und *Buchung
  verwalten* (verschieben, absagen); Backend-Liste der Buchungen mit „Absagen“; Benachrichtigungen *gebucht*,
  *verschoben*, *abgesagt*, *Erinnerung* mit Kalenderdatei; Erinnerungs-Cron
- Abwesenheiten je Kalender (Urlaub): keine Termine an diesen Tagen
- Terminauswahl blättert ohne Neuladen der Seite (`gratbooking.js`)
- Puffer gebuchter Termine bleibt frei; „Kalender für Buchungen“ erst nach dem Schlüssel; Zoom-Scope zum Verschieben
