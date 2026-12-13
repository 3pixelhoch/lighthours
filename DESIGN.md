# How LightHours works

The root entry points are a compatibility boundary. Two PHP engines have the same namespace and run in separate requests. Keep existing installation paths stable.

| Request | Responsibility |
| --- | --- |
| `index.php` | Renders `lib/lh-next/index.php` with the selected language and local assets. |
| `api/lh-planning.php` | Computes phases and sunrise/sunset for the location's local dates. |
| `api/lh-geocode.php` | Proxies explicit place searches through the server and caches results. |
| `api/lh-deviation.php` | Estimates how much times can vary across the chosen radius. |
| `lh-calendar.php` | Builds the nine-language ICS feed using `lib/lh-next/engine/`. |
| `calendar.php`, `calendar.ics` | Preserve v1 subscriptions through `lib/` and `lang/`. The Google path fallback handles missing PATH_INFO. |
| `guide.php`, `sitemap.php` | Serve five bilingual guides and a sitemap with 19 entries. |

The browser reads `ui-runtime` and uses `planner-core.js` for date arithmetic, provider links and time windows. `app.js` connects the controls to the APIs. `share.js` creates PNGs locally. MapLibre and map tiles load on demand. The radius is a planning aid. Events use the centre point.

The visual system lives in [style.css](assets/lh-next/style.css). Outfit handles the main UI, Instrument Serif adds italic emphasis and Noto Sans JP covers Japanese. Keep the two time windows readable in light and dark mode. Provide text equivalents for times, including days with missing phases.

## Data boundaries

The location and options travel in the subscription URL. Encoded tokens are reversible. The server regenerates events on request, and the calendar client controls refresh timing. Do not log full URLs in diagnostics. Exact spot sharing is optional.

With statistics enabled, each UTC day contains shortened hashes of calendar parameters. The homepage reads the last 30 UTC dates without writing. Identical configurations can count as one. A download can count even without a subscription. A removed subscription ages out as requests stop.

See [API](docs/API.md), [hosting](UPLOAD.md) and [contributing](CONTRIBUTING.md).
