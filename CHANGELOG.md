# Changelog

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
