# LightHours 2.1.0 · Installation and upgrade

[Deutsch](#deutsch) · Update 13

If you use lighthours.app, there is nothing to install. These archives are for independent hosts. The ZIP contents start at the web root. GitHub's automatic source archives are for development.

| Starting point | File |
| --- | --- |
| Empty web root | `lighthours-2.1.0-install.zip` |
| Unmodified public v1.2.0, with local settings | `lighthours-2.1.0-upgrade-from-1.2.0.zip` |
| Unmodified public v2.0.0, with local settings | `lighthours-2.1.0-upgrade-from-2.0.0.zip` |
| Other releases or forks | Compare files in an isolated copy first. Check every replacement before uploading. |

From a full, clean Git clone including tags, run `python3 scripts/package.py`. In `dist/` verify the archives with `shasum -a 256 -c SHA256SUMS`. Extract only the selected ZIP locally.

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

## Upgrade from v2.0.0

Back up the site and test the v2.0.0 upgrade ZIP on a copy. Install the new assets, libraries and schema file first, then the PHP entry points and `lib/lh-next/index.php` last. Preserve the domain, URL paths, configuration, legal texts and cache. Keep a writable cache directory for place searches. Existing subscriptions need no migration.

## Optional services

Both features default to off. Set `LH_BASE_URL` to your HTTPS origin and review your privacy notice, access logs, retention and backups before enabling either service. Never commit private configuration or subscription links.

- **Editable subscriptions** require PDO MySQL and a local MySQL database. Import `lib/lh-next/subscriptions.sql` once in an empty database. Set `LH_SUBSCRIPTIONS_CONFIG` to the absolute path of a private PHP file outside the web root returning an array with keys `database`, `user` and `password`. Grant the application SELECT, INSERT, UPDATE and DELETE on `lh_subscriptions`. Keep the database when upgrading. If users enable editing through event notes, their calendar provider receives that link too.
- **Page views** require PHP cURL. Set `LH_ANALYTICS_ENDPOINT` to your own HTTPS Rybbit tracking endpoint ending in `/api/track` and `LH_ANALYTICS_SITE_ID` to its site ID. Verify a test view at `/gesamt`. Check the objection button on the privacy page. Previous local objections are transferred to a one-year opt-out cookie after the page loads. The server cannot see the old preference on the first request.

## Verification

- Open the planner and search for a test city. Check language selection, a seven-day preview, privacy and legal pages, sitemap.xml and robots.txt.
- Try `/calendar.php?lat=53&lon=9&months=1`, `/calendar.ics?lat=53&lon=9&months=1` and `/lh-calendar.php?lat=53&lon=9&months=1`. Expect text/calendar and VEVENT records. Test an encoded Google path on the real host with sample coordinates. Forward the complete path to PHP.
- Verify direct web access to private folders is blocked. Never post real subscriptions or server logs. Calendar clients decide when to refresh.
- Optional counting uses distinct calendar fingerprints fetched over 30 UTC dates, including file downloads. Both stats flags default to false on a new install. There is no cron job or immediate deletion signal.

## Deutsch

Für bestehende Abos auf lighthours.app ist kein Upload nötig. Die Pakete sind für eigene Server gedacht. In einem vollständigen, unveränderten Git-Klon mit Tags `python3 scripts/package.py` ausführen. Die drei ZIPs in `dist/` mit `shasum -a 256 -c SHA256SUMS` prüfen und nur das passende ZIP lokal entpacken.

### Neuinstallation

1. Das Installations-ZIP nur für ein leeres Webverzeichnis verwenden. Aktuell gepflegtes PHP ab 8.1, mbstring, cURL oder HTTPS-Streams, HTTPS-Domain und Apache mit .htaccess, mod_rewrite und PATH_INFO oder gleichwertiger Konfiguration bereitstellen. Direkte Zugriffe auf lib, legal, lang und cache sperren.
2. `lib/config.example.php` nach `lib/config.php` kopieren. Eigene HTTPS-Adresse ohne abschließenden Schrägstrich in `LH_BASE_URL` und echte Kontaktangaben in `LH_USER_AGENT` eintragen. Schreibbaren Cache anlegen, möglichst außerhalb des Webverzeichnisses. Mit Shell-Zugriff hilft `php check.php`.
3. Alle vier Vorlagen in `legal/` anpassen. Protokolle, Kartendienst, Ortssuche, optionale Statistik und Anbieterbedingungen prüfen. Bei eigener Marke auch die Vorschaubilder ändern. Vorbereitete Dateien inklusive versteckter .htaccess-Dateien hochladen.

### Upgrade von v2.0.0

Website sichern und das Paket `upgrade-from-2.0.0` zuerst auf einer Kopie testen. Assets und Bibliotheken einschließlich SQL-Datei zuerst übertragen, danach die PHP-Einstiegsdateien und zuletzt `lib/lh-next/index.php`. Domain, Pfade, Konfiguration, Rechtstexte und Cache beibehalten. Die Ortssuche benötigt ein beschreibbares Cache-Verzeichnis.

### Optionale Funktionen

Beide Funktionen sind anfangs ausgeschaltet. Vor dem Aktivieren `LH_BASE_URL` auf die eigene HTTPS-Adresse setzen und Datenschutzhinweise, Protokolle, Speicherfristen und Sicherungen prüfen.

- **Bearbeitbare Abos** benötigen PDO MySQL. `lib/lh-next/subscriptions.sql` einmal in eine leere lokale MySQL-Datenbank importieren. `LH_SUBSCRIPTIONS_CONFIG` enthält den absoluten Pfad zu einer privaten PHP-Datei außerhalb des Webverzeichnisses. Sie gibt ein Array mit `database`, `user` und `password` zurück. Die Zugangsdaten vertraulich behandeln. Wer den Bearbeitungslink in Terminnotizen einfügt, teilt ihn mit dem Kalenderanbieter.
- **Aufrufzählung** benötigt PHP cURL. Eigenen HTTPS-Endpunkt `LH_ANALYTICS_ENDPOINT` mit der Endung `/api/track` und die zugehörige `LH_ANALYTICS_SITE_ID` setzen. Testaufruf unter `/gesamt` sowie den Widerspruch auf der Datenschutzseite prüfen. Einen alten lokalen Widerspruch übernimmt der Browser nach dem Laden in ein Sperr-Cookie für ein Jahr. Beim ersten Abruf kann der Server die alte Einstellung noch nicht erkennen.

### Upgrade von v1.2.0

1. Nur für die öffentliche v1.2.0 mit eigenen Einstellungen das Upgrade-ZIP verwenden. Bei anderen Ständen zuerst einzeln vergleichen. Vollständige Sicherung außerhalb des Webverzeichnisses anlegen und das Upgrade an einer isolierten Kopie testen. Kein Git-Pull im Webverzeichnis, keine Synchronisation mit Löschfunktion.
2. Zuerst die neuen Ordner `lib/lh-next/` und `assets/lh-next/` sowie `api/lh-*.php`, `guide.php`, `lh-calendar.php` und `lh-datenschutz.php` ergänzen. Falls davon schon etwas existiert, vor dem Überschreiben abbrechen.
3. Nur `calendar.php`, `datenschutz.php`, `impressum.php`, `sitemap.php` und zuletzt `index.php` ersetzen. Bestehende Konfiguration, Domain, Pfade, Weiterleitungen, Rechtstexte, alten Rechenkern und Cache erhalten. Datenschutz prüfen und `Disallow: /lh-calendar.php` in den Robots-Regeln ergänzen. Die bisherige Versionskennung kann in den ICS-Metadaten stehen bleiben.
4. Ortssuche, sieben Tage, Sprachen, Rechtstexte, Sitemap und die drei Kalenderbeispiele unter [Verification](#verification) prüfen. Alte Google-Pfade mit Testkoordinaten ausprobieren. Der Server muss den ganzen Pfad an PHP durchreichen. Die optionale Statistik zählt unterschiedliche Kalenderabrufe über 30 UTC-Tage, auch Downloads. Sie braucht keinen Cronjob.
5. Bei Problemen bisherige Startseite, Rechtstext-Einstiege und Sitemap aus der Sicherung wiederherstellen. Beide Kalenderwege, die Google-Korrektur und alle benötigten Dateien für neue Abos erhalten. Laufende Statistiken und Cache unangetastet lassen.
