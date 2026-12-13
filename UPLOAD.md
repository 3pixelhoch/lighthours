# LightHours 2.0.0 · Installation and upgrade

[Deutsch](#deutsch) · [Download packages and SHA256SUMS](https://github.com/3pixelhoch/lighthours/releases/tag/v2.0.0)

If you use lighthours.app, there is nothing to install. These archives are for independent hosts. The ZIP contents start at the web root. GitHub's automatic source archives are for development.

| Starting point | File |
| --- | --- |
| Empty web root | `lighthours-2.0.0-install.zip` |
| Unmodified public v1.2.0, with local settings | `lighthours-2.0.0-upgrade-from-1.2.0.zip` |
| Other releases or forks | Compare files in an isolated copy first. Do not apply either ZIP directly. |

Download both ZIPs and the checksum list to the same folder and run `shasum -a 256 -c SHA256SUMS`. Extract only the selected ZIP locally.

## New installation

1. Use a supported PHP release (minimum 8.1), mbstring, cURL or HTTPS streams, and an HTTPS domain. Use Apache with .htaccess, mod_rewrite and PATH_INFO support or configure equivalent routing. Serve the app from the domain root. Deny direct access to lib, legal, lang and cache. Keep configuration and backups private.
2. Copy `lib/config.example.php` to `lib/config.php`. Set `LH_BASE_URL` to the canonical HTTPS origin without a trailing slash and set `LH_USER_AGENT` to identify your own site with a working contact. Create a writable `cache/` or point `LH_CACHE_DIR` to a private writable directory. Run `php check.php` locally on the host if CLI access is available.
3. Replace all four templates in `legal/`. Review server logs, map tiles, search, optional statistics and local rules before launch. The bundled social images show the original project branding. Adapt them for a fork. Review the [Nominatim](https://operations.osmfoundation.org/policies/nominatim/) and [tile](https://operations.osmfoundation.org/policies/tiles/) policies and arrange appropriate request limits or a suitable provider.
4. Upload the prepared contents including hidden .htaccess files to the empty root. Keep the PHP development server local. Verify the checks below.

## Upgrade from v1.2.0

1. Back up files, settings, legal texts and cache outside the web root. Rehearse on an isolated copy with synthetic data. Keep the same host, path, rewrite rules and PHP handler. Avoid a checkout or pull into the live directory, since the tracked configuration moved to an example.
2. Confirm `lib/lh-next/`, `assets/lh-next/`, `api/lh-*.php`, `guide.php`, `lh-calendar.php` and `lh-datenschutz.php` are unused. Upload these additions first. Stop on any collision. Never use a mirror with deletion.
3. Replace only `calendar.php`, `datenschutz.php`, `impressum.php`, `sitemap.php` and finally `index.php`. Keep `lib/config.php`, the old engine, languages, cache, legal files and .htaccess in place. Review your privacy text for sharing, map use and the counter. Manually add `Disallow: /lh-calendar.php` to your robots rules. The preserved LH_VERSION may still identify 1.2.0 in ICS metadata.
4. Check a sample subscription before and after the switch. If needed, restore the previous homepage, legal entry points and sitemap from backup. Keep both feed paths, the compatibility fix and supporting files available for anyone who already subscribed. Never restore an old cache over new activity.

## Verification

- Open the planner and search for a test city. Check language selection, a seven-day preview, privacy and legal pages, sitemap.xml and robots.txt.
- Try `/calendar.php?lat=53&lon=9&months=1`, `/calendar.ics?lat=53&lon=9&months=1` and `/lh-calendar.php?lat=53&lon=9&months=1`. Expect text/calendar and VEVENT records. Test an encoded Google path on the real host with sample coordinates. Forward the complete path to PHP.
- Verify direct web access to private folders is blocked. Never post real subscriptions or server logs. Calendar clients decide when to refresh.
- Optional counting uses distinct calendar fingerprints fetched over 30 UTC dates, including file downloads. Both stats flags default to false on a new install. There is no cron job or immediate deletion signal.

## Deutsch

Für bestehende Abos auf lighthours.app ist kein Upload nötig. Die Pakete sind für eigene Server gedacht. Beide ZIPs und SHA256SUMS in denselben Ordner laden, mit `shasum -a 256 -c SHA256SUMS` prüfen und nur das passende ZIP lokal entpacken.

### Neuinstallation

1. Das Installations-ZIP nur für ein leeres Webverzeichnis verwenden. Aktuell gepflegtes PHP ab 8.1, mbstring, cURL oder HTTPS-Streams, HTTPS-Domain und Apache mit .htaccess, mod_rewrite und PATH_INFO oder gleichwertiger Konfiguration bereitstellen. Direkte Zugriffe auf lib, legal, lang und cache sperren.
2. `lib/config.example.php` nach `lib/config.php` kopieren. Eigene HTTPS-Adresse ohne abschließenden Schrägstrich in `LH_BASE_URL` und echte Kontaktangaben in `LH_USER_AGENT` eintragen. Schreibbaren Cache anlegen, möglichst außerhalb des Webverzeichnisses. Mit Shell-Zugriff hilft `php check.php`.
3. Alle vier Vorlagen in `legal/` anpassen. Protokolle, Kartendienst, Ortssuche, optionale Statistik und Anbieterbedingungen prüfen. Bei eigener Marke auch die Vorschaubilder ändern. Vorbereitete Dateien inklusive versteckter .htaccess-Dateien hochladen.

### Upgrade von v1.2.0

1. Nur für die öffentliche v1.2.0 mit eigenen Einstellungen das Upgrade-ZIP verwenden. Bei anderen Ständen zuerst einzeln vergleichen. Vollständige Sicherung außerhalb des Webverzeichnisses anlegen und das Upgrade an einer isolierten Kopie testen. Kein Git-Pull im Webverzeichnis, keine Synchronisation mit Löschfunktion.
2. Zuerst die neuen Ordner `lib/lh-next/` und `assets/lh-next/` sowie `api/lh-*.php`, `guide.php`, `lh-calendar.php` und `lh-datenschutz.php` ergänzen. Falls davon schon etwas existiert, vor dem Überschreiben abbrechen.
3. Nur `calendar.php`, `datenschutz.php`, `impressum.php`, `sitemap.php` und zuletzt `index.php` ersetzen. Bestehende Konfiguration, Domain, Pfade, Weiterleitungen, Rechtstexte, alten Rechenkern und Cache erhalten. Datenschutz prüfen und `Disallow: /lh-calendar.php` in den Robots-Regeln ergänzen. Die bisherige Versionskennung kann in den ICS-Metadaten stehen bleiben.
4. Ortssuche, sieben Tage, Sprachen, Rechtstexte, Sitemap und die drei Kalenderbeispiele unter [Verification](#verification) prüfen. Alte Google-Pfade mit Testkoordinaten ausprobieren. Der Server muss den ganzen Pfad an PHP durchreichen. Die optionale Statistik zählt unterschiedliche Kalenderabrufe über 30 UTC-Tage, auch Downloads. Sie braucht keinen Cronjob.
5. Bei Problemen bisherige Startseite, Rechtstext-Einstiege und Sitemap aus der Sicherung wiederherstellen. Beide Kalenderwege, die Google-Korrektur und alle benötigten Dateien für neue Abos erhalten. Laufende Statistiken und Cache unangetastet lassen.
