# Contributing to LightHours

English and German are welcome. [Report a problem, suggest a feature or improve a translation](https://github.com/3pixelhoch/lighthours/issues/new/choose). Use sample coordinates. Never paste subscription URLs, tokens, server logs, credentials or private addresses into an issue or screenshot.

## Local checks

Use a fresh, full clone with the v1.2.0 history and v2.0.0 tag. Work on a branch. PHP with mbstring, cURL and PDO SQLite, Node.js and Python 3 are sufficient for the main checks. Copy the example configuration locally. Keep production caches and settings out of your development tree.

```sh
cp -n lib/config.example.php lib/config.php
php tests/run.php
php tests/activity.php
node tests/planner-core.test.cjs
for status in 200 302 404 503; do php tests/pageview.test.php "$status"; done
node tests/privacy.test.cjs
python3 tests/search-limits.test.py
python3 tests/subscriptions.test.py
python3 tests/release.py
```

The package builder reads the **Git index** using the paths in `scripts/runtime.txt`. Stage only the intended changes before package testing. Check the staged diff for secrets. The release test builds all three archives, installs them in temporary directories, compares synthetic v1.2.0 and v2.0.0 feeds and checks new paths, locales, images and guides. It uses a PHP router to model rewrites. Test real rewrite rules separately.

For the optional browser checks, install Playwright, its Firefox and WebKit browsers and Google Chrome locally. Run `php -S 127.0.0.1:18765` in one terminal and `node tests/share.browser.cjs` in another with the sample config. Also run `node tests/timeline.browser.cjs` and `node tests/update13.browser.cjs` against that server. Run `node tests/subscriptions.browser.cjs` for a separate temporary SQLite fixture on port 18786. Browser requests stay on loopback. Review the temporary screenshots and console report.

## Translation workflow

1. Edit the appropriate language in [ui-catalog.json](lib/lh-next/ui-catalog.json). Keep source keys, punctuation used as placeholders and variables intact.
2. Calendar wording lives separately under [lib/lh-next/lang](lib/lh-next/lang). Check event names, preparation alarms, sunrise, sunset and the description. Keep placeholders such as `{name}` and `{event}`. Leave the legacy catalogues unchanged unless fixing a legacy issue.
3. For a new locale, register its native name and locale in [site.php](lib/lh-next/site.php), review provider help links in the template, fonts, date formatting, the social JPEG and sitemap. Guides have their own English and German copies.
4. Test language switching, long labels, dark mode and a narrow phone. Compare a sample ICS and a shared PNG. Mention any text that still needs a native review.

## Pull requests

Explain the user-visible change, list the checks run and include a screenshot for UI changes. Preserve existing feed addresses, event identifiers, time zones and reminders. Include only project files. Leave `lib/config.php`, local data, operator-specific legal texts and deployment credentials out of Git.

## Auf Deutsch

Fehler, Ideen und Übersetzungen kannst du auf Deutsch einreichen. Beschreibe den Ablauf mit einer Beispielstadt und nenne Gerät und Kalender-App. Abo-Links und genaue private Standorte gehören nicht in öffentliche Meldungen. Für Übersetzungen bitte Oberfläche und Kalendertexte getrennt prüfen. Teste die Änderung auch mobil, im Dunkelmodus und mit einer Beispieldatei.
