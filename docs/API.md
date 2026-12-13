# HTTP examples

Use synthetic locations for tests. The following requests are relative to the installation root.

```http
GET /api/lh-planning.php?lat=53.0793&lon=8.8017&tz=Europe%2FBerlin&days=7&lang=en
GET /api/lh-geocode.php?q=Bremen&lang=de&country=DE
GET /api/lh-deviation.php?lat=53.0793&radius=50
GET /lh-calendar.php?lat=53.0793&lon=8.8017&tz=Europe%2FBerlin&months=2&rolling=1&days=6,7&events=golden_evening&reminder=30&prep=120&lang=en
```

Planning returns JSON with local dates, phases, ISO timestamps and sun times. Optional `date` uses YYYY-MM-DD. Here `days` is the number of dates, limited to 31. The geocoder requires a configured contact. The deviation endpoint accepts a radius of 1–150 km.

## Calendar parameters

A successful calendar response has media type `text/calendar`. The client can subscribe or import a snapshot.

| Parameter | Meaning |
| --- | --- |
| lat, lon | Required decimal coordinates |
| name, tz | Place label and IANA zone, e.g. Europe/Berlin |
| lang | de, en, es, fr, it, pt, pl, nl, ja |
| events | Comma-separated golden_morning, golden_evening, blue_morning, blue_evening |
| days | Comma-separated weekdays, Monday 1 through Sunday 7 |
| months, rolling | 1–60 months by default. Use rolling=1 for a moving horizon. |
| end | Fixed end date YYYY-MM-DD with rolling off |
| reminder, prep | Reminder minutes and additional preparation minutes for golden hour |

A base64url encoding of the query string without the leading question mark can be supplied as `/lh-calendar.php?feed=TOKEN`. Treat the token as private. Preserve legacy `/calendar.php?…`, `/calendar.ics?…` and `/calendar.php/TOKEN/lighthours.ics` for existing clients. The original engine supports de, en, es, fr, it and pt. The original JSON endpoints remain available.

Open `/?lang=en&lat=53.0793&lon=8.8017&tz=Europe%2FBerlin&name=Bremen#planner` to prefill a public location.
