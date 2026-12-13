<?php
declare(strict_types=1);

// Each topic has a short link, page title, introduction and three practical steps.
return [
    'golden-hour' => [
        'de' => [
            'Goldene Stunde', 'Wann ist die Goldene Stunde?',
            'Für warmes Seitenlicht zählt vor allem der Moment, in dem die Sonne noch über dem Horizont steht. So findest du das passende Zeitfenster für dein Porträt.',
            'Warum dauert sie nicht immer 60 Minuten?' => 'LightHours berechnet die Zeit, in der die Sonne zwischen −4° und +6° hoch steht. Am Morgen steigt sie durch diesen Bereich, abends sinkt sie hindurch. Je flacher ihre Bahn, desto länger dauert die Phase. An manchen Orten erreicht die Sonne an einzelnen Tagen eine der Grenzen gar nicht.',
            'Plane vom Sonnenuntergang zurück' => 'Du möchtest ein Paar im Gegenlicht fotografieren? Suche zuerst den Sonnenuntergang in der Tagesvorschau. Ziehe davon die Dauer des Shootings und den Weg zum Motiv ab. Liegt eine Häuserzeile im Westen, plane zusätzliche Zeit ein. Nach Sonnenuntergang kann der Himmel noch warm leuchten.',
            'Lass dir Zeit zum Aufbau' => 'Wähle „Goldener Abend“ und öffne die Einstellungen für Erinnerungen. Die zusätzliche Vorbereitungszeit gilt nur für die Goldene Stunde. Prüfe in deiner Kalender-App, welche Hinweise aus dem Abo sie tatsächlich anzeigt.',
        ],
        'en' => [
            'Golden hour', 'When is golden hour?',
            'For warm side light, the key question is how long the sun will stay above the horizon. Here’s how to time a portrait session.',
            'Why does its length change?' => 'LightHours uses solar elevations between −4° and +6°. The sun rises through this band in the morning and passes back through it in the evening. A shallower path takes longer. At high latitudes the sun may never reach one of these angles on a given day.',
            'Work back from sunset' => 'For an evening portrait, check sunset in the daily preview. Subtract the time you need to shoot and walk to your spot. Allow extra time if buildings block the western sky. The sky can still glow after the sun has set, even when direct light is gone.',
            'Leave time to set up' => 'Choose the evening golden hour and open the reminder settings. The extra preparation alert applies only to golden hour. Check which alerts your calendar app displays for subscriptions.',
        ],
    ],
    'blue-hour' => [
        'de' => [
            'Blaue Stunde', 'Wann beginnt die Blaue Stunde?',
            'Zwischen dem ersten Stadtlicht und dem dunklen Himmel liegen oft nur wenige Minuten. So planst du eine Aufnahme mit Zeichnung im Himmel und in den Fenstern.',
            'Vor dem Aufgang, nach dem Untergang' => 'Bei LightHours beginnt die abendliche Blaue Stunde, wenn die Sonne 4° unter dem Horizont steht. Sie endet bei 6° darunter. Am Morgen gilt die umgekehrte Reihenfolge. Zum Sonnenuntergang selbst ist es für dieses Zeitfenster noch zu früh.',
            'Finde den richtigen Kontrast' => 'Wähle „Blauer Abend“ und vergleiche die sieben Tage. Richte deine Kamera bereits vor Beginn aus. Fotografiere alle paar Minuten dasselbe Motiv. Vergleiche die Aufnahme, in der die Fenster schon leuchten, mit der letzten, in der der Himmel noch Farbe hat.',
            'Wenn kein Zeitfenster erscheint' => 'Prüfe zuerst die ausgewählten Lichtphasen und Wochentage. In hohen Breiten kann die Sonne im Sommer zu wenig unter den Horizont sinken. Wechsle das Datum im Planer, um die nächste geeignete Nacht zu finden.',
        ],
        'en' => [
            'Blue hour', 'When does blue hour start?',
            'City lights and a deep blue sky may balance for just a few minutes. Plan a shoot that keeps detail in both the sky and the windows.',
            'Before sunrise or after sunset' => 'LightHours starts evening blue hour when the sun is 4° below the horizon and ends it at 6° below. In the morning it passes through those angles in reverse. At sunset itself, evening blue hour is still ahead.',
            'Watch the contrast change' => 'Select evening blue hour and compare the seven days. Frame your shot before the window begins. Take the same picture every few minutes. Compare the first frame with glowing windows against the last one with colour in the sky.',
            'If no times appear' => 'Check the selected phases and weekdays. At high latitudes the sun may stay too close to the horizon in summer. Try another date in the planner to find a suitable night.',
        ],
    ],
    'apple-calendar' => [
        'de' => [
            'Apple Kalender', 'Lichtzeiten in Apple Kalender abonnieren',
            'Auf dem iPhone oder Mac kannst du Goldene und Blaue Stunde als eigenen Kalender anzeigen und bei Bedarf ausblenden.',
            'Den Kalender vorbereiten' => 'Lege Ort und Lichtphasen im Planer fest. Wenn du nur am Wochenende fotografierst, wähle unter „Wochentage“ das Wochenende. Lass den Zeitraum bei jedem Abruf weiterschieben, wenn du fortlaufend neue Termine möchtest.',
            'Auf dem iPhone hinzufügen' => 'Tippe im Planer auf „Apple Kalender“ und bestätige das Abo. Falls sich die App nicht öffnet, kopiere die Kalenderadresse. Öffne in der Kalender-App die Kalenderliste und wähle „Kalender hinzufügen“, dann „Kalenderabonnement hinzufügen“. Füge die Adresse ein und bestätige.',
            'Auf dem Mac und danach' => 'Wähle in Kalender unter „Ablage“ das neue Kalenderabonnement und füge die kopierte Adresse ein. Blende den Kalender zur Kontrolle ein und prüfe einen Tag aus der Vorschau. Ein einmaliger Dateiimport aktualisiert sich nicht.',
        ],
        'en' => [
            'Apple Calendar', 'Subscribe to light times in Apple Calendar',
            'Keep golden and blue hour in a separate calendar on iPhone or Mac. You can hide it on days when you don’t need it.',
            'Prepare your calendar' => 'Select your location and phases in the planner. For weekend shoots, choose weekends under weekdays. Keep the date range rolling if you want new events as time goes by.',
            'Add it on iPhone' => 'Tap Apple Calendar in the planner and confirm the subscription. If the app does not open, copy the calendar address. Open the Calendars list, choose Add Calendar, then Add Subscription Calendar. Paste the address and confirm.',
            'On Mac and afterwards' => 'In Calendar, choose File and New Calendar Subscription, then paste the address. Make the calendar visible and compare a day with the preview. A one-time file import will not refresh.',
        ],
    ],
    'google-calendar' => [
        'de' => [
            'Google Kalender', 'Goldene Stunde in Google Kalender abonnieren',
            'Richte das Abo am Computer ein. Danach kannst du die Lichtzeiten im selben Google-Konto auch auf dem Smartphone einblenden.',
            'Die passende Adresse wählen' => 'Wähle im Planer einen Ort und die Lichtphasen. Klicke auf „Google Kalender“. Falls das Fenster nicht aufgeht, kopiere unter Schritt 3 die Kalenderadresse. Sie enthält deinen Fotospot. Verwende dafür weder die Adresse der Startseite noch einen geteilten Vorschau-Link.',
            'Im Browser abonnieren' => 'Öffne Google Kalender am Computer. Klicke neben „Weitere Kalender“ auf das Plus und wähle „Per URL“. Füge die Kalenderadresse ein und bestätige mit „Kalender hinzufügen“. Bei einem verwalteten Konto können Beschränkungen gelten.',
            'Auf dem Handy prüfen' => 'Öffne die App im selben Konto. Prüfe in der Kalenderliste, ob der neue Kalender eingeblendet ist. Google bestimmt die Abrufzeiten. Warte vor einem zweiten Einrichtungsversuch auf die Aktualisierung, damit du keine doppelten Termine anlegst.',
        ],
        'en' => [
            'Google Calendar', 'Subscribe to golden hour in Google Calendar',
            'Set up the subscription in a desktop browser. Then show your light times on your phone using the same Google account.',
            'Choose the right address' => 'Pick a location and phases in the planner. Select Google Calendar. If the window does not open, copy the calendar address in step 3. It includes your spot. A shared preview or the homepage address will not work as a subscription.',
            'Subscribe in a browser' => 'Open Google Calendar on your computer. Click the plus next to Other calendars and choose From URL. Paste the calendar address and choose Add calendar. Managed accounts may restrict external calendars.',
            'Check your phone' => 'Open the app with the same account. Make sure the calendar is visible in the list. Google sets the refresh schedule. Allow time for an update before adding it again to avoid duplicate events.',
        ],
    ],
    'outlook' => [
        'de' => [
            'Outlook', 'Lichtzeiten in Outlook abonnieren',
            'Mit einem Internetkalender in Outlook bleiben die Lichtzeiten getrennt von deinen eigenen Terminen. Entscheidend ist die Wahl zwischen Abo und Dateiimport.',
            'Einmalig oder fortlaufend?' => 'Für eine einzelne Reise kannst du eine ICS-Datei importieren. Für regelmäßig neue Termine wählst du einen mitlaufenden Zeitraum und abonnierst die Adresse aus Schritt 3. Nach dem Import bleibt eine Datei auf ihrem ursprünglichen Stand.',
            'Outlook im Web öffnen' => 'Klicke im Planer auf „Outlook“ oder kopiere die Kalenderadresse. Öffne die Kalenderansicht in Outlook im Web, wähle „Kalender hinzufügen“ und dann „Aus dem Web abonnieren“. Füge die Adresse ein, vergib einen Namen und bestätige.',
            'Fehlende Termine prüfen' => 'Blende den neuen Kalender ein und vergleiche einen ausgewählten Wochentag mit der Vorschau. Die Vorschau zeigt Ortszeit, Outlook kann die Zeiten umrechnen. Bei Firmenkonten kann die Organisation externe Kalender einschränken.',
        ],
        'en' => [
            'Outlook', 'Subscribe to light times in Outlook',
            'An internet calendar keeps light times separate from your appointments. Choose between a subscription and a one-time import.',
            'One trip or ongoing updates?' => 'For one trip you can import an ICS file. For new events over time, choose a rolling date range and subscribe to the address in step 3. An imported file stays as it was when you downloaded it.',
            'Open Outlook on the web' => 'Select Outlook in the planner or copy the calendar address. In the calendar view in Outlook on the web, choose Add calendar and Subscribe from web. Paste the address, give the calendar a name and confirm.',
            'Check missing events' => 'Show the new calendar and compare a selected weekday with the preview. LightHours shows local time at the spot. Outlook may convert it to your time zone. Work accounts may restrict external subscriptions.',
        ],
    ],
];
