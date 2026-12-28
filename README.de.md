# LightHours · Goldene und Blaue Stunde im Kalender

[**Planer öffnen**](https://lighthours.app/?lang=de#planner) · [English](README.md) · [Selbst betreiben](UPLOAD.md#deutsch) · [Versionen](https://github.com/3pixelhoch/lighthours/releases) · [Mitmachen](CONTRIBUTING.md)

Wann musst du los, um das letzte warme Licht zu erwischen? Wähle einmal deinen Aufnahmeort und abonniere die passenden Lichtzeiten. LightHours trägt sie in **Apple Kalender, Google Kalender, Outlook** und andere Kalender mit iCalendar-Abo ein. Kostenlos und ohne LightHours-Konto.

[![LightHours im hellen Modus mit Landschaftsfoto und beispielhaftem Kalendertermin](docs/images/desktop-de.jpg)](https://lighthours.app/?lang=de)

## Plane dein nächstes Shooting

1. **Ort wählen.** Suche einen Ort oder lade bei Bedarf die Karte. Prüfe die Zeitzone. Der Umkreis bis 150 km zeigt, wie stark die Zeiten rund um deinen Standort abweichen können.
2. **Licht auswählen.** Vergleiche Morgen und Abend für sieben Tage. Wähle Wochentage und Erinnerungen aus. Für die Goldene Stunde kannst du zusätzlich Zeit für den Aufbau einplanen.
3. **Abonnieren.** Wenn der Zeitraum mitwandert, erhältst du bei jeder Aktualisierung neue Termine. Eine einmalig importierte ICS-Datei bleibt eine Momentaufnahme.

**Ort oder Erinnerung später ändern?** Wähle beim Erstellen ein bearbeitbares Abo. Bewahre den privaten Bearbeitungslink sicher auf. Dein Kalender übernimmt die Änderungen beim nächsten Abruf. Bestehende klassische Abos funktionieren unverändert.

[Bremen ausprobieren](https://lighthours.app/?lang=de&lat=53.0793&lon=8.8017&name=Bremen&tz=Europe%2FBerlin#planner) · [Apple Kalender](https://lighthours.app/guide.php?topic=apple-calendar&lang=de) · [Google Kalender](https://lighthours.app/guide.php?topic=google-calendar&lang=de) · [Outlook](https://lighthours.app/guide.php?topic=outlook&lang=de)

![Planer im Dunkelmodus mit den Lichtzeiten morgens und abends für Bremen](docs/images/planner-de.jpg)

## Lichtzeiten teilen

Schicke deinem Team die Uhrzeiten als Quadrat, Hochformat oder Story. Die genauen Koordinaten teilst du nur auf Wunsch. Behalte den Abo-Link für dich, denn er enthält Ort und Kalendereinstellungen.

<p align="center">
  <img src="docs/images/mobile-de.jpg" width="25%" alt="Mobile Tagesvorschau für Bremen im Dunkelmodus">
  &nbsp;&nbsp;
  <img src="docs/images/share-de.png" width="52%" alt="Exportierte Lichtkarte für Bremen mit Goldener und Blauer Stunde sowie Sonnenaufgang und Sonnenuntergang">
</p>

Planer und Termine gibt es auf Deutsch, Englisch, Französisch, Spanisch, Italienisch, Portugiesisch, Polnisch, Niederländisch und Japanisch. Die Oberfläche folgt der Spracheinstellung des Browsers. Fehlt eine passende Sprache, erscheint sie auf Englisch. Für die Termine kannst du eine eigene Sprache wählen.

## So entstehen die Zeiten

PHP berechnet den Sonnenstand lokal. Die [Goldene Stunde](https://lighthours.app/guide.php?topic=golden-hour&lang=de) liegt zwischen −4° und +6°, die [Blaue Stunde](https://lighthours.app/guide.php?topic=blue-hour&lang=de) zwischen −6° und −4°. Im hohen Norden und Süden können Phasen ausfallen. Wolken, Berge und Gebäude beeinflussen das Licht vor Ort.

## Selbst betreiben

Für den Planer und klassische Abos genügt PHP ab 8.1 mit mbstring. Bearbeitbare Abos benötigen zusätzlich MySQL und PDO. Starte die lokale Vorschau im frisch geklonten Projekt.

```sh
cp -n lib/config.example.php lib/config.php
mkdir -p cache
php -S 127.0.0.1:8080
```

Öffne den [lokalen Planer](http://127.0.0.1:8080/?lang=de#planner). Die Ortssuche benötigt deine Kontaktdaten in `LH_USER_AGENT`. Für deinen Server gilt die [Anleitung für Installation und Upgrade](UPLOAD.md#deutsch). **Für v1.2.0 und v2.0.0 gibt es jeweils ein eigenes Upgrade-Paket.** Konfiguration, Cache und Abo-Adressen bleiben erhalten.

[API](docs/API.md) · [Aufbau](DESIGN.md) · [Änderungen](CHANGELOG.de.md) · [Tests und Übersetzungen](CONTRIBUTING.md)

## Mitmachen

[Melde einen Fehler oder eine bessere Übersetzung](https://github.com/3pixelhoch/lighthours/issues/new/choose) oder [spendiere mir einen Kaffee](https://www.buymeacoffee.com/3pixelhoch).

Von [Lennart Schuchaert](https://lennart.photo/) und Mitwirkenden. [MIT-Lizenz für den Code](LICENSE) · [Marke, Foto und weitere Quellen](NOTICE.md)
