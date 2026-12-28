# LightHours · Golden & blue hour in your calendar

[**Open the planner**](https://lighthours.app/?lang=en#planner) · [Deutsch](README.de.md) · [Self-host](UPLOAD.md) · [Releases](https://github.com/3pixelhoch/lighthours/releases) · [Contribute](CONTRIBUTING.md)

When should you leave for a sunset shoot? Choose your location once and subscribe to the light you want. LightHours puts golden and blue hour in **Apple Calendar, Google Calendar, Outlook** or any calendar that supports iCalendar subscriptions. Free, with no LightHours account required.

[![LightHours in light mode with a landscape photograph and a sample calendar entry](docs/images/desktop-en.jpg)](https://lighthours.app/?lang=en)

## Plan your next shoot

1. **Pick a spot.** Search for a place or load the optional map. Check the local time zone. A radius of up to 150 km shows how much the timing can vary around the centre.
2. **Choose the light.** Compare morning and evening across seven days. Pick weekdays, set a reminder and allow extra time to set up for golden hour.
3. **Subscribe.** Keep the rolling window on to get future dates when your calendar refreshes. An imported ICS file is a snapshot.

**Want to change the location or reminder later?** Choose an editable subscription when creating your calendar. Keep the private edit link safe. Your calendar picks up changes on its next refresh. Existing classic subscriptions continue to work unchanged.

[Try Bremen](https://lighthours.app/?lang=en&lat=53.0793&lon=8.8017&name=Bremen&tz=Europe%2FBerlin#planner) · [Apple Calendar](https://lighthours.app/guide.php?topic=apple-calendar&lang=en) · [Google Calendar](https://lighthours.app/guide.php?topic=google-calendar&lang=en) · [Outlook](https://lighthours.app/guide.php?topic=outlook&lang=en)

![Dark planner showing the morning and evening windows for Bremen in local time](docs/images/planner-en.jpg)

## Share the plan

Send the crew a time card in square, portrait or story format. Exact coordinates are opt-in. Keep your subscription URL private because it contains your location and calendar settings.

<p align="center">
  <img src="docs/images/mobile-en.jpg" width="25%" alt="Mobile preview for Bremen in dark mode">
  &nbsp;&nbsp;
  <img src="docs/images/share-en.png" width="52%" alt="Exported portrait card with golden hour, blue hour, sunrise and sunset for Bremen">
</p>

The planner and calendar entries cover English, German, French, Spanish, Italian, Portuguese, Polish, Dutch and Japanese. The interface follows browser language preferences and falls back to English. You can choose a different language for the events.

## How it works

The PHP engine calculates solar elevation locally. [Golden hour](https://lighthours.app/guide.php?topic=golden-hour&lang=en) spans −4° to +6° and [blue hour](https://lighthours.app/guide.php?topic=blue-hour&lang=en) spans −6° to −4°. Some phases never occur at high latitudes. Clouds, terrain and buildings can change the light you see.

## Run it yourself

The planner and classic subscriptions run on PHP 8.1+ with mbstring. Editable subscriptions also require MySQL and PDO. From a fresh clone, run locally with a sample location.

```sh
cp -n lib/config.example.php lib/config.php
mkdir -p cache
php -S 127.0.0.1:8080
```

Open [the local planner](http://127.0.0.1:8080/?lang=en#planner). Place search needs your own contact in `LH_USER_AGENT`. For public hosting use the [installation and upgrade guide](UPLOAD.md). **Upgrading v1.2.0 or v2.0.0?** Use the dedicated upgrade ZIP and keep your configuration, cache and subscription URLs.

[API](docs/API.md) · [Architecture](DESIGN.md) · [Changes](CHANGELOG.md) · [Tests and translations](CONTRIBUTING.md)

## Help improve LightHours

[Report an issue or suggest a translation](https://github.com/3pixelhoch/lighthours/issues/new/choose) or [buy me a coffee](https://www.buymeacoffee.com/3pixelhoch).

Built by [Lennart Schuchaert](https://lennart.photo/) and contributors. [MIT code licence](LICENSE) · [Brand, photo and third-party credits](NOTICE.md)
