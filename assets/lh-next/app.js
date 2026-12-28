'use strict';
const runtime = JSON.parse(document.getElementById('ui-runtime').textContent),
  locale = runtime.locale;
function t(key, values = {}) {
  let value = runtime.messages[key] ?? key;
  for (const [name, text] of Object.entries(values)) value = value.replaceAll('{' + name + '}', String(text));
  return value;
}

const $ = (s) => document.querySelector(s),
  Core = window.LightHoursCore;
const cities = {
  bremen: { name: t('Bremen'), lat: 53.0793, lon: 8.8017, timezone: 'Europe/Berlin' },
  berlin: { name: t('Berlin'), lat: 52.52, lon: 13.405, timezone: 'Europe/Berlin' },
  lisbon: { name: t('Lissabon'), lat: 38.7223, lon: -9.1393, timezone: 'Europe/Lisbon' },
};
let locationChoice = { ...(runtime.initialLocation || cities.bremen) },
  timesRequest = 0,
  searchRequest = 0,
  searchController,
  timesTimer;
let map,
  marker,
  mapLoaded = false;
const isLocal = ['localhost', '127.0.0.1', '[::1]'].includes(location.hostname);
const dateInput = $('#date');
dateInput.value = Core.localDate(locationChoice.timezone);
let theme = 'auto';
try {
  theme = localStorage.getItem('lh-theme') || localStorage.getItem('lh-preview-theme') || 'auto';
} catch {}
if (!['auto', 'light', 'dark'].includes(theme)) theme = 'auto';
function applyTheme() {
  if (theme === 'auto') document.documentElement.removeAttribute('data-theme');
  else document.documentElement.dataset.theme = theme;
  const label = { auto: t('Auto'), light: t('Hell'), dark: t('Dunkel') }[theme];
  const mode = theme === 'auto' ? t('Automatisch') : label;
  const description = t('Farbmodus: {mode}', { mode });
  $('#theme').setAttribute('aria-label', theme === 'auto' ? label + ' · ' + description : description);
  $('#theme-label').textContent = label;
}
applyTheme();
$('#theme').addEventListener('click', () => {
  theme = { auto: 'light', light: 'dark', dark: 'auto' }[theme];
  try {
    localStorage.setItem('lh-theme', theme);
  } catch {}
  applyTheme();
});
const header = $('.header'),
  navigation = $('#main-navigation'),
  toggle = $('#menu-toggle');
const languageMenu = $('.language-switch'),
  themeButton = $('#theme');
const mobile = matchMedia('(max-width: 800px)');
function setMenu(open) {
  header.classList.toggle('menu-open', open);
  toggle.setAttribute('aria-expanded', String(open));
  toggle.setAttribute('aria-label', open ? t('Menü schließen') : t('Menü öffnen'));
}
function placeNavigation() {
  setMenu(false);
  if (mobile.matches) {
    header.append(navigation);
    navigation.append(themeButton);
  } else {
    header.insertBefore(navigation, $('.header-actions'));
    languageMenu.after(themeButton);
  }
}
placeNavigation();
mobile.addEventListener('change', placeNavigation);
toggle.addEventListener('click', (event) => {
  languageMenu.open = false;
  const opening = !header.classList.contains('menu-open');
  setMenu(opening);
  if (opening && event.detail === 0) navigation.querySelector('.mobile-planner').focus();
});
// WebKit can skip anchors when full keyboard access is disabled.
navigation.addEventListener('keydown', (event) => {
  if (!mobile.matches || event.key !== 'Tab' || event.altKey || event.ctrlKey || event.metaKey) return;
  const items = [...navigation.querySelectorAll('a[href],button:enabled')].filter(el => el.getClientRects().length);
  const i = items.indexOf(document.activeElement);
  if (i < 0) return;
  const next = event.shiftKey ? (i === 0 ? toggle : items[i - 1]) : items[i + 1];
  if (next) {
    event.preventDefault();
    next.focus();
  }
});
navigation.addEventListener('click', (event) => {
  const link = event.target.closest('a');
  if (!link) return;
  setMenu(false);
  if (link.hash) document.getElementById(link.hash.slice(1))?.focus({ preventScroll: true });
});
for (const event of ['click', 'focusin'])
  document.addEventListener(event, (e) => {
    if (!languageMenu.contains(e.target)) languageMenu.open = false;
    if (!navigation.contains(e.target) && !toggle.contains(e.target)) setMenu(false);
  });
document.addEventListener('keydown', (event) => {
  if (event.key !== 'Escape') return;
  if (languageMenu.open) {
    languageMenu.open = false;
    languageMenu.querySelector('summary').focus();
  }
  if (header.classList.contains('menu-open')) {
    setMenu(false);
    toggle.focus();
  }
});
function selectedEvents() {
  return [...document.querySelectorAll('.phase-options input:checked')].map((e) => e.value);
}
function selectedDays() {
  return $('#days').value === 'custom'
    ? [...document.querySelectorAll('#weekday-options input:checked')].map((e) => Number(e.value))
    : $('#days').value
      ? $('#days').value.split(',').map(Number)
      : [1, 2, 3, 4, 5, 6, 7];
}
function settings() {
  return {
    ...locationChoice,
    lang: $('#cal-lang').value,
    timezone: $('#timezone').value.trim(),
    events: selectedEvents(),
    days: selectedDays(),
    period: $('#period').value,
    end: $('#end-date').value,
    rolling: $('#rolling').checked,
    reminder: $('#reminder').value,
    prep: $('#prep').value,
  };
}
let subscription = null;
// During deployment a cached planner can still use the inline calendar controls.
const calendarDialog = $('#calendar-dialog');
const openCalendar = $('#open-calendar');
openCalendar?.addEventListener('click', () => {
  const title = subscription?.active() ? 'Abo verwalten' : 'Kalender abonnieren';
  $('#calendar-title').textContent = t(title);
  $('#calendar-summary').textContent = [
    locationChoice.name, ...[...document.querySelectorAll('.phase-options input:checked')].map(
      field => field.parentElement.textContent.trim()
    ),
  ].join(' · ');
  for (const id of ['copy-status', 'edit-copy-status', 'create-status', 'remember-status']) {
    if ($('#' + id)) $('#' + id).textContent = '';
  }
  $('#feed-url').hidden = true;
  if ($('#edit-url')) $('#edit-url').hidden = true;
  $('.subscription-help').open = false;
  calendarDialog.showModal();
  calendarDialog.scrollTop = 0;
});
calendarDialog?.addEventListener('click', event => {
  if (event.target !== calendarDialog) return;
  const r = calendarDialog.getBoundingClientRect();
  if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom)
    calendarDialog.close();
});
calendarDialog?.addEventListener('close', () => {
  if (!openCalendar.hidden && !openCalendar.disabled) openCalendar.focus({preventScroll:true});
});
function disableDownloads(hasError = false) {
  if (openCalendar) openCalendar.disabled = true;
  subscription?.suspend(hasError);
  const share = $('#share-times');
  if (share) share.disabled = true;
  for (const selector of ['#download', '#apple-subscribe', '#google-subscribe', '#outlook-subscribe']) {
    $(selector).removeAttribute('href');
    $(selector).setAttribute('aria-disabled', 'true');
  }
  $('#feed-url').value = '';
  $('#copy-feed').disabled = true;
  $('#copy-status').textContent = '';
}
function enableLink(selector, url) {
  $(selector).href = url;
  $(selector).removeAttribute('aria-disabled');
}
function updateLinks(params) {
  if (openCalendar) openCalendar.disabled = false;
  const original = Core.subscriptionLinks(new URL('./', location.href).href, params, locationChoice.name, {
    endpoint: runtime.calendarEndpoint,
    tokenMode: runtime.tokenMode,
  });
  const links = subscription?.links(params) || original;
  enableLink('#download', original.feed);
  $('#feed-url').value = links.feed;
  $('#copy-feed').disabled = false;
  const share = $('#share-times');
  if (share)
    share.disabled =
      !focusedDay || !daySelected(focusedDay.date, selectedDays()) || !focusedDay.phases.length;
  if (isLocal) {
    $('#subscription-note').textContent = t(
      'Zum Abonnieren muss die Website öffentlich erreichbar sein. Download und Kopieren sind hier bereits möglich.',
    );
  } else {
    enableLink('#apple-subscribe', links.apple);
    enableLink('#google-subscribe', links.google);
    enableLink('#outlook-subscribe', links.outlook);
    $('#subscription-note').textContent = t(
      'Wähle deine Kalender-App oder kopiere die Adresse. Bei Google und Outlook wird ein neues Fenster geöffnet.',
    );
  }
}
$('#copy-feed').addEventListener('click', async () => {
  try {
    await navigator.clipboard.writeText($('#feed-url').value);
    $('#copy-status').textContent = t('Kalenderadresse kopiert.');
  } catch {
    $('#feed-url').hidden = false;
    $('#feed-url').focus();
    $('#feed-url').select();
    $('#copy-status').textContent = t('Bitte die markierte Adresse mit Kopieren übernehmen.');
  }
});
function syncOptions() {
  const custom = $('#period').value === 'custom';
  $('#end-date-field').hidden = !custom;
  $('#end-date').required = custom;
  $('#rolling').disabled = custom;
  if (custom) $('#rolling').checked = false;
  $('#weekday-options').hidden = $('#days').value !== 'custom';
  const today = Core.localDate(validTimezone() ? $('#timezone').value.trim() : 'UTC');
  const tomorrow = new Date(today + 'T12:00:00Z');
  tomorrow.setUTCDate(tomorrow.getUTCDate() + 1);
  $('#end-date').min = tomorrow.toISOString().slice(0, 10);
  $('#end-date').max = Core.addMonths(today, 60);
  $('#rolling-hint').textContent = custom
    ? t('Der Kalender endet am gewählten Datum.')
    : $('#rolling').checked
      ? $('#period').value === '1'
        ? t('Der kommende Monat bleibt im Abo aktuell.')
        : t('Die kommenden {months} Monate bleiben im Abo aktuell.', { months: $('#period').value })
      : t('Festes Enddatum: {date}.', {
          date: new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeZone: 'UTC' }).format(
            new Date(Core.addMonths(today, Number($('#period').value)) + 'T12:00:00Z'),
          ),
        });
  $('#size-hint').hidden = !(Number($('#period').value) >= 36 && selectedEvents().length >= 3);
}
function validTimezone() {
  try {
    new Intl.DateTimeFormat('de', { timeZone: $('#timezone').value.trim() });
    return true;
  } catch {
    return false;
  }
}
function make(tag, text, className) {
  const e = document.createElement(tag);
  if (text !== undefined) e.textContent = text;
  if (className) e.className = className;
  return e;
}
function daySelected(date, days) {
  const day = new Date(date + 'T12:00:00Z').getUTCDay() || 7;
  return days.includes(day);
}
let focusedDay = null;
function renderFocusedTimelines() {
  if (!focusedDay || !validTimezone()) return;
  const day = focusedDay,
    now = Date.now(),
    timezone = $('#timezone').value.trim();
  const format = (at) =>
    new Intl.DateTimeFormat(locale, { timeZone: timezone, hour: '2-digit', minute: '2-digit' }).format(
      new Date(at),
    );
  const windows = Core.focusedTimelines(day, now),
    fragment = document.createDocumentFragment();
  const today = day.date === Core.localDate(timezone);
  if (today) {
    const active = windows.some((w) => w.nowPosition !== null);
    fragment.append(
      make(
        'p',
        t('Jetzt {time} Uhr am Aufnahmeort', { time: format(now) }) +
          (active
            ? ''
            : windows.length
              ? t(' · außerhalb der gezeigten Lichtfenster')
              : t(' · keine ausgewählte Lichtphase an diesem Tag')),
        'timeline-now-caption',
      ),
    );
  }
  for (const window of windows) {
    const wrapper = make('section', undefined, 'focus-window');
    wrapper.append(make('h4', window.period === 'morning' ? t('Morgens') : t('Abends')));
    const root = make('div', undefined, 'timeline');
    root.setAttribute('role', 'img');
    root.setAttribute(
      'aria-label',
      t('{period} am {date}, Ausschnitt {from} bis {to}.', {
        period: t(window.period === 'morning' ? 'Morgens' : 'Abends'),
        date: new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeZone: 'UTC' }).format(
          new Date(day.date + 'T12:00:00Z'),
        ),
        from: format(window.start),
        to: format(window.end),
      }) +
        ' ' +
        window.phases
          .map((p) => t('{label}: {from} bis {to}', { label: p.label, from: p.start_local, to: p.end_local }))
          .join('. ') +
        (window.nowPosition === null ? '' : ' ' + t('Jetzt {time} Uhr.', { time: format(now) })),
    );
    const track = make('div', undefined, 'timeline-track');
    const add = (className, left, width, title) => {
      const item = make('span', undefined, className);
      item.style.left = left + '%';
      if (width !== undefined) item.style.width = width + '%';
      if (title) item.title = title;
      track.append(item);
      return item;
    };
    if (window.daylight) add('timeline-daylight', window.daylight.left, window.daylight.width);
    for (const phase of window.phases)
      add(
        `timeline-phase ${phase.event.startsWith('golden') ? 'timeline-gold' : 'timeline-blue'}`,
        phase.left,
        phase.width,
        `${phase.label}: ${phase.start_local}–${phase.end_local}`,
      );
    for (const point of window.horizon)
      add('timeline-horizon', point.left, undefined, `${t(point.label)} ${point.time}`);
    if (window.nowPosition !== null) {
      const marker = add('timeline-now', window.nowPosition);
      const label = make('span', t('Jetzt'));
      label.className = window.nowPosition > 80 ? 'align-end' : window.nowPosition < 20 ? 'align-start' : '';
      marker.append(label);
    }
    const scale = make('div', undefined, 'timeline-scale');
    for (const tick of window.ticks) {
      const label = make('span', format(tick.at));
      label.style.left = tick.left + '%';
      scale.append(label);
    }
    root.append(track, scale);
    wrapper.append(root);
    fragment.append(wrapper);
  }
  if (windows.length)
    fragment.append(
      make(
        'p',
        t('Jeweils eine Stunde vor und nach den ausgewählten Lichtphasen; an Tagesgrenzen gekürzt.'),
        'timeline-caption',
      ),
    );
  $('#day-timeline').replaceChildren(fragment);
}
function refreshTodayLabels() {
  if (!validTimezone()) return;
  const today = Core.localDate($('#timezone').value.trim());
  document.querySelectorAll('.week-day').forEach((card) => {
    const current = card.dataset.date === today;
    card.classList.toggle('is-today', current);
    const time = card.querySelector('h4 time');
    if (current) time.setAttribute('aria-current', 'date');
    else time.removeAttribute('aria-current');
    let badge = card.querySelector('.today-label');
    if (current && !badge) {
      badge = make('span', t('Heute'), 'today-label');
      card.querySelector('h4').append(badge);
    } else if (!current && badge) badge.remove();
  });
}
setInterval(() => {
  if (!document.hidden) {
    renderFocusedTimelines();
    refreshTodayLabels();
  }
}, 60000);
document.addEventListener('visibilitychange', () => {
  if (!document.hidden) {
    renderFocusedTimelines();
    refreshTodayLabels();
  }
});
function renderDay(day, days) {
  $('#sun-times').replaceChildren(
    make('span', t('Sonnenaufgang') + ' ' + (day.sunrise || '—')),
    make('span', t('Sonnenuntergang') + ' ' + (day.sunset || '—')),
  );
  const fragment = document.createDocumentFragment();
  if (!daySelected(day.date, days)) {
    fragment.append(
      make('p', t('Für diesen Wochentag hast du keine Kalendertermine ausgewählt.'), 'empty-day'),
    );
  } else
    for (const phase of day.phases) {
      const row = make('div', undefined, 'time-row');
      const dot = make('span', undefined, `phase-dot ${phase.event.startsWith('golden') ? 'gold' : 'blue'}`);
      dot.setAttribute('aria-hidden', 'true');
      const description = make('div');
      description.append(
        make('strong', phase.label),
        make(
          'small',
          t(phase.duration_minutes === 1 ? '{minutes} Minute' : '{minutes} Minuten', {
            minutes: phase.duration_minutes,
          }),
        ),
      );
      const time = make('time', `${phase.start_local} – ${phase.end_local}`);
      time.dateTime = phase.start;
      row.append(dot, description, time);
      fragment.append(row);
    }
  $('#times').replaceChildren(fragment);
  focusedDay = day;
  renderFocusedTimelines();
  $('#times-status').textContent =
    daySelected(day.date, days) && !day.phases.length
      ? t('An diesem Tag gibt es hier keine der gewählten Lichtphasen (z. B. bei Polartag oder Polarnacht).')
      : '';
}
function renderWeek(days, selected) {
  const fragment = document.createDocumentFragment();
  for (const day of days) {
    const card = make('article', undefined, 'week-day');
    const weekday = new Date(day.date + 'T12:00:00Z').getUTCDay();
    if (weekday === 0 || weekday === 6) card.classList.add('weekend');
    const heading = make('h4');
    const dateLabel = make(
      'time',
      new Intl.DateTimeFormat(locale, {
        weekday: 'short',
        day: '2-digit',
        month: '2-digit',
        timeZone: 'UTC',
      }).format(new Date(day.date + 'T12:00:00Z')),
    );
    dateLabel.dateTime = day.date;
    heading.append(dateLabel);
    if (weekday === 0 || weekday === 6) heading.append(make('span', t('Wochenende'), 'weekend-label'));
    card.dataset.date = day.date;
    card.append(heading);
    const list = make('dl');
    list.append(
      make('dt', t('Sonnenaufgang')),
      make('dd', day.sunrise || '—'),
      make('dt', t('Sonnenuntergang')),
      make('dd', day.sunset || '—'),
    );
    card.append(list);
    if (!daySelected(day.date, selected)) {
      card.classList.add('day-excluded');
      card.append(make('p', t('Kein Kalendertag ausgewählt.'), 'week-note'));
    } else if (!day.phases.length) card.append(make('p', t('Keine gewählte Lichtphase.'), 'week-note'));
    else
      for (const phase of day.phases) {
        const entry = make(
          'div',
          undefined,
          `week-phase ${phase.event.startsWith('golden') ? 'week-gold' : 'week-blue'}`,
        );
        entry.append(
          make(
            'span',
            t(
              {
                golden_morning: t('Gold (Morgen)'),
                golden_evening: t('Gold (Abend)'),
                blue_morning: t('Blau (Morgen)'),
                blue_evening: t('Blau (Abend)'),
              }[phase.event],
            ),
          ),
          make('strong', `${phase.start_local}–${phase.end_local}`),
        );
        card.append(entry);
      }
    fragment.append(card);
  }
  $('#week-preview').replaceChildren(fragment);
  refreshTodayLabels();
}
// Keep one in-flight or successful forecast in memory. Calendar-only settings
// never change this key. A failed request is always eligible for a retry.
let forecast = null,
  renderedKey = null;
function clearForecast() {
  for (const id of ['times', 'sun-times', 'day-timeline', 'week-preview']) $('#' + id).replaceChildren();
  focusedDay = null;
  renderedKey = null;
}
function setBusy(value) {
  for (const el of [$('.light-preview'), $('#week-preview')]) el.setAttribute('aria-busy', String(value));
}
function loadForecast(key) {
  if (forecast?.key === key) return forecast.promise;
  forecast?.controller.abort();
  const controller = new AbortController();
  const promise = fetch(runtime.endpoints.planning + '?' + key, { signal: controller.signal }).then(
    async (response) => {
      if (!response.ok) throw new Error();
      const data = await response.json();
      if (!Array.isArray(data.days) || data.days.length !== 7) throw new Error();
      return data.days;
    },
  );
  forecast = { key, controller, promise };
  promise.catch(() => {
    if (forecast?.promise === promise) forecast = null;
  });
  return promise;
}
async function updateTimes() {
  clearTimeout(timesTimer);
  const request = ++timesRequest;
  syncOptions();
  if ($('#setup-error')) $('#setup-error').textContent = '';
  const config = settings();
  let params;
  try {
    params = Core.buildFeedParams(config);
    if (!Core.validDate(dateInput.value)) throw new Error(t('Bitte ein gültiges Vorschau-Datum wählen.'));
  } catch (error) {
    disableDownloads(true);
    clearForecast();
    setBusy(false);
    if ($('#setup-error')) $('#setup-error').textContent = t(error.message);
    $('#times-status').textContent = t(error.message);
    $('#week-preview').replaceChildren(make('p', t(error.message)));
    return;
  }
  const key = new URLSearchParams({
    lat: config.lat,
    lon: config.lon,
    tz: config.timezone,
    date: dateInput.value,
    events: config.events.join(','),
    lang: runtime.lang,
    days: 7,
  }).toString();
  const renderKey = key + '|' + config.days.join(',');
  if (renderedKey === renderKey) {
    updateLinks(params);
    setBusy(false);
    return;
  }
  disableDownloads();
  clearForecast();
  setBusy(true);
  $('#times-status').textContent = t('Lichtzeiten werden berechnet …');
  try {
    const days = await loadForecast(key);
    if (request !== timesRequest) return;
    renderDay(days[0], config.days);
    renderWeek(days, config.days);
    renderedKey = renderKey;
    updateLinks(params);
  } catch (error) {
    if (request !== timesRequest) return;
    forecast = null;
    disableDownloads(true);
    clearForecast();
    $('#times-status').textContent = t(
      'Die Lichtvorschau ist gerade nicht erreichbar. Bitte erneut versuchen.',
    );
    if ($('#setup-error')) $('#setup-error').textContent = $('#times-status').textContent;
    $('#week-preview').replaceChildren(
      make('p', t('Die Wochenvorschau konnte nicht geladen werden. Bitte erneut versuchen.')),
    );
  } finally {
    if (request === timesRequest) setBusy(false);
  }
}
function scheduleTimes(event) {
  disableDownloads();
  ++timesRequest;
  if (event.target !== $('#end-date')) clearForecast();
  clearTimeout(timesTimer);
  timesTimer = setTimeout(updateTimes, 300);
}
function chooseLocation(place, fromMap = false) {
  ++searchRequest;
  searchController?.abort();
  locationChoice = {
    name: place.short || place.name,
    lat: Number(place.lat),
    lon: Number(place.lon),
    timezone: place.timezone || $('#timezone').value,
  };
  if (!subscription?.active()) for (const link of document.querySelectorAll('.language-switch a')) {
    const url = new URL(link.href);
    for (const [key, value] of Object.entries({
      lat: locationChoice.lat,
      lon: locationChoice.lon,
      tz: locationChoice.timezone,
      name: locationChoice.name,
    }))
      url.searchParams.set(key, value);
    link.href = url.href;
  }
  $('#location-name').textContent = locationChoice.name;
  $('#coordinates').textContent =
    `${Math.abs(locationChoice.lat).toFixed(4)}° ${locationChoice.lat < 0 ? 'S' : 'N'} · ${Math.abs(locationChoice.lon).toFixed(4)}° ${locationChoice.lon < 0 ? 'W' : 'E'}`;
  $('#latitude').value = locationChoice.lat.toFixed(5);
  $('#longitude').value = locationChoice.lon.toFixed(5);
  $('#timezone').value = locationChoice.timezone;
  $('#results').replaceChildren();
  $('#search-status').textContent = '';
  $('#search-button').disabled = false;
  if (!fromMap && map) marker.setLngLat([locationChoice.lon, locationChoice.lat]);
  updateTimes();
  if ($('.optional-location').open) updateRadius(!fromMap);
  else {
    ++radiusRequest;
    clearTimeout(radiusTimer);
    radiusController?.abort();
    radiusKey = null;
  }
}
document.querySelectorAll('[data-city]').forEach((button) =>
  button.addEventListener('click', () => {
    chooseLocation(cities[button.dataset.city]);
    $('#place').value = cities[button.dataset.city].name;
  }),
);
$('#search-form').addEventListener('submit', async (event) => {
  event.preventDefault();
  const query = $('#place').value.trim();
  if (query.length < 2) return;
  searchController?.abort();
  searchController = new AbortController();
  const request = ++searchRequest;
  $('#search-button').disabled = true;
  $('#results').replaceChildren();
  $('#search-status').textContent = t('Orte werden gesucht …');
  try {
    const response = await fetch(
      `${runtime.endpoints.geocode}?${new URLSearchParams({ q: query, lang: runtime.lang })}`,
      { signal: searchController.signal },
    );
    const data = await response.json().catch(() => {
      throw new Error(t('Die Ortssuche hat keine gültige Antwort geliefert. Bitte erneut versuchen.'));
    });
    if (!response.ok)
      throw new Error(
        t('Die Ortssuche ist gerade nicht erreichbar. Du kannst Beispielorte oder Koordinaten verwenden.'),
      );
    if (request !== searchRequest) return;
    if (data.results.length === 1) {
      const place = data.results[0];
      chooseLocation(place);
      $('#place').value = locationChoice.name;
      $('#search-status').textContent = t('{place} wurde ausgewählt.', { place: locationChoice.name });
      return;
    }
    $('#search-status').textContent = data.results.length
      ? t('Bitte den passenden Ort auswählen.')
      : t('Keinen Ort gefunden. Versuche eine genauere Adresse.');
    for (const place of data.results) {
      const button = make('button', place.name);
      button.type = 'button';
      button.addEventListener('click', () => {
        chooseLocation(place);
        $('#location-name').focus();
      });
      $('#results').append(button);
    }
  } catch (error) {
    if (request === searchRequest && error.name !== 'AbortError')
      $('#search-status').textContent = t(error.message);
  } finally {
    if (request === searchRequest) $('#search-button').disabled = false;
  }
});
$('#coordinates-form').addEventListener('submit', (event) => {
  event.preventDefault();
  if (!event.currentTarget.reportValidity()) return;
  const lat = Number($('#latitude').value),
    lon = Number($('#longitude').value);
  chooseLocation({ lat, lon, name: t('Gewählter Fotospot'), timezone: $('#timezone').value });
  $('#map-status').textContent = t('Mittelpunkt übernommen. Bitte die Zeitzone für diesen Ort prüfen.');
});
document
  .querySelectorAll('.phase-options input, #weekday-options input')
  .forEach((el) => el.addEventListener('change', updateTimes));
for (const id of [
  'timezone',
  'date',
  'reminder',
  'days',
  'prep',
  'period',
  'rolling',
  'end-date',
  'cal-lang',
])
  $('#' + id).addEventListener('change', updateTimes);
$('#timezone').addEventListener('input', scheduleTimes);
$('#end-date').addEventListener('input', scheduleTimes);
dateInput.addEventListener('input', scheduleTimes);
let radiusKey = null;
let radiusRequest = 0,
  radiusController,
  radiusTimer;
function currentRadiusKey() {
  return JSON.stringify([locationChoice.lat, locationChoice.lon, locationChoice.name, radiusValue()]);
}
function radiusValue() {
  const r = Number($('#radius-value').value);
  return Number.isInteger(r) && r >= 1 && r <= 150 ? r : null;
}
function showRadiusSelection(value) {
  $('#radius').value = value;
  $('#radius-value').value = value;
  $('#radius').setAttribute('aria-valuetext', t('{radius} Kilometer', { radius: value }));
  $('#radius-value').removeAttribute('aria-invalid');
  document
    .querySelectorAll('[data-radius]')
    .forEach((button) =>
      button.setAttribute('aria-pressed', String(Number(button.dataset.radius) === value)),
    );
}
async function updateRadius(fit = true) {
  clearTimeout(radiusTimer);
  const request = ++radiusRequest;
  radiusController?.abort();
  const radius = radiusValue(),
    status = $('#radius-status');
  $('#radius-place').textContent = locationChoice.name;
  radiusKey = null;
  if (radius === null) {
    $('#radius-value').setAttribute('aria-invalid', 'true');
    status.textContent = t('Bitte einen ganzen Radius zwischen 1 und 150 km eingeben.');
    return;
  }
  showRadiusSelection(radius);
  drawCircle(fit);
  status.textContent = t('Die Zeitabweichung wird geschätzt …');
  radiusController = new AbortController();
  try {
    const response = await fetch(
      `${runtime.endpoints.deviation}?${new URLSearchParams({ lat: locationChoice.lat, radius })}`,
      { signal: radiusController.signal },
    );
    if (!response.ok) throw new Error();
    const data = await response.json();
    if (request !== radiusRequest) return;
    radiusKey = currentRadiusKey();
    const minutes = data.max_deviation_minutes;
    status.textContent = t('Bei {radius} km um {place}: grob ±{minutes} Minuten gegenüber dem Mittelpunkt.', {
      radius,
      place: locationChoice.name,
      minutes,
    });
  } catch (error) {
    if (request !== radiusRequest || error.name === 'AbortError') return;
    status.textContent = t(
      'Die Zeitabweichung ist gerade nicht verfügbar. Die Kalenderzeiten für den Mittelpunkt bleiben davon unabhängig.',
    );
  }
}
function scheduleRadius() {
  ++radiusRequest;
  radiusController?.abort();
  clearTimeout(radiusTimer);
  $('#radius-status').textContent = t('Die Zeitabweichung wird neu geschätzt …');
  drawCircle(false);
  radiusTimer = setTimeout(updateRadius, 180);
}
$('#radius').addEventListener('input', () => {
  showRadiusSelection(Number($('#radius').value));
  scheduleRadius();
});
$('#radius-value').addEventListener('input', scheduleRadius);
$('#radius-value').addEventListener('change', () => updateRadius());
document.querySelectorAll('[data-radius]').forEach((button) =>
  button.addEventListener('click', () => {
    showRadiusSelection(Number(button.dataset.radius));
    updateRadius();
  }),
);
function drawCircle(fit = false) {
  if (!mapLoaded || radiusValue() === null) return;
  const geo = Core.circle(locationChoice.lat, locationChoice.lon, radiusValue());
  const source = map.getSource('radius');
  if (source) source.setData(geo);
  else {
    map.addSource('radius', { type: 'geojson', data: geo });
    map.addLayer({
      id: 'radius-fill',
      type: 'fill',
      source: 'radius',
      paint: { 'fill-color': '#c97b2c', 'fill-opacity': 0.12 },
    });
    map.addLayer({
      id: 'radius-line',
      type: 'line',
      source: 'radius',
      paint: { 'line-color': '#9b631e', 'line-width': 2 },
    });
  }
  if (fit) {
    const bounds = new maplibregl.LngLatBounds();
    for (const point of geo.geometry.coordinates[0])
      bounds.extend([point[0], Math.max(-85, Math.min(85, point[1]))]);
    map.fitBounds(bounds, {
      padding: 35,
      maxZoom: 13,
      duration: matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 350,
    });
  }
}
let mapLibraryPromise;
function loadMapLibrary() {
  if (mapLibraryPromise) return mapLibraryPromise;
  const css = document.createElement('link');
  css.rel = 'stylesheet';
  css.href = runtime.assetBase + 'vendor/maplibre-gl.css';
  const script = document.createElement('script');
  script.src = runtime.assetBase + 'vendor/maplibre-gl.js';
  script.async = true;
  mapLibraryPromise = Promise.all([
    new Promise((resolve, reject) => {
      css.onload = resolve;
      css.onerror = reject;
      document.head.append(css);
    }),
    new Promise((resolve, reject) => {
      script.onload = resolve;
      script.onerror = reject;
      document.head.append(script);
    }),
  ]).catch((error) => {
    css.remove();
    script.remove();
    mapLibraryPromise = null;
    throw error;
  });
  return mapLibraryPromise;
}
$('.options').addEventListener('toggle', () => {
  if ($('.options').open && $('.optional-location').open && map) map.resize();
});
$('.optional-location').addEventListener('toggle', () => {
  if (!$('.optional-location').open) return;
  if (radiusKey !== currentRadiusKey()) updateRadius();
  if (map)
    requestAnimationFrame(() => {
      if (!map) return;
      map.resize();
      drawCircle(true);
    });
});
function unloadMap() {
  const previous = map;
  map = marker = null;
  mapLoaded = false;
  previous?.remove();
  $('#map').hidden = true;
  $('#map-instructions').hidden = true;
  $('#map-placeholder').hidden = false;
  if ($('#unload-map')) $('#unload-map').hidden = true;
  $('#map-status').textContent = '';
}
$('#unload-map')?.addEventListener('click', () => {
  unloadMap();
  $('#load-map').focus();
});
$('#load-map').addEventListener('click', async () => {
  if (map) return;
  $('#load-map').disabled = true;
  $('#map-status').textContent = t('Die Karte wird geladen …');
  try {
    await loadMapLibrary();
  } catch {
    $('#load-map').disabled = false;
    $('#map-status').textContent = t(
      'Die Karte konnte nicht geladen werden. Du kannst es erneut versuchen oder die Koordinatenfelder verwenden.',
    );
    return;
  }
  $('#load-map').disabled = false;
  try {
    $('#map').hidden = false;
    map = new maplibregl.Map({
      container: 'map',
      center: [locationChoice.lon, Math.max(-85, Math.min(85, locationChoice.lat))],
      zoom: 8,
      cooperativeGestures: true,
      locale: {
        'Map.Title': t('Karte'),
        'Marker.Title': t('Kartenmarkierung'),
        'NavigationControl.ZoomIn': t('Vergrößern'),
        'NavigationControl.ZoomOut': t('Verkleinern'),
        'CooperativeGesturesHandler.WindowsHelpText': t('Benutze Strg und das Mausrad zum Zoomen.'),
        'CooperativeGesturesHandler.MacHelpText': t('Benutze ⌘ und das Mausrad zum Zoomen.'),
        'CooperativeGesturesHandler.MobileHelpText': t('Benutze zwei Finger zum Verschieben.'),
      },
      attributionControl: { compact: false },
      style: {
        version: 8,
        sources: {
          osm: {
            type: 'raster',
            tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
            tileSize: 256,
            maxzoom: 19,
            attribution:
              '© <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
          },
        },
        layers: [{ id: 'osm', type: 'raster', source: 'osm' }],
      },
    });
    map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right');
    marker = new maplibregl.Marker({ draggable: true, color: '#a25f1e' })
      .setLngLat([locationChoice.lon, locationChoice.lat])
      .addTo(map);
    const move = (point) => {
      const lon = ((((point.lng + 180) % 360) + 360) % 360) - 180;
      marker.setLngLat([lon, point.lat]);
      chooseLocation(
        { lat: point.lat, lon, name: t('Gewählter Fotospot'), timezone: $('#timezone').value },
        true,
      );
      $('#map-status').textContent = t('Mittelpunkt verschoben. Bitte die Zeitzone für diesen Ort prüfen.');
    };
    marker.on('dragend', () => move(marker.getLngLat()));
    map.on('click', (event) => move(event.lngLat));
    const currentMap = map;
    map.on('load', () => {
      if (map !== currentMap) return;
      mapLoaded = true;
      drawCircle(true);
      $('#map-status').textContent = t('Karte geladen. Der Kreis zeigt deinen ausgewählten Umkreis.');
    });
    map.on('error', () => {
      if (map !== currentMap) return;
      $('#map-status').textContent = t(
        'Ein Teil der Karte konnte nicht geladen werden. Ortssuche und Koordinateneingabe bleiben nutzbar.',
      );
    });
    $('#map-placeholder').hidden = true;
    $('#map-instructions').hidden = false;
    if ($('#unload-map')) $('#unload-map').hidden = false;
    $('#unload-map')?.focus({preventScroll:true});
  } catch {
    unloadMap();
    $('#map-status').textContent = t('Die Karte konnte nicht gestartet werden. Nutze Ortssuche oder Koordinaten.');
  }
});
// A shared spot is opt-in. The fragment is read locally and never contains a feed URL.
function openSharedSpot() {
  if (!location.hash.startsWith('#spot=')) return false;
  const q = new URLSearchParams(location.hash.slice(1));
  const coords = q.get('spot').split(',');
  const tz = q.get('tz'),
    date = q.get('date');
  const events = (q.get('phases') || '').split(',');
  const fields = [...document.querySelectorAll('.phase-options input')];
  if (
    coords.length !== 2 ||
    coords.some((v) => !/^-?\d{1,3}(?:\.\d{1,10})?$/.test(v)) ||
    Math.abs(+coords[0]) > 90 ||
    Math.abs(+coords[1]) > 180 ||
    !tz ||
    !Core.validDate(date) ||
    !events.every((e) => fields.some((f) => f.value === e))
  )
    return false;
  try {
    Core.localDate(tz);
  } catch {
    return false;
  }
  fields.forEach((field) => {
    field.checked = events.includes(field.value);
  });
  dateInput.value = date;
  chooseLocation({
    lat: +coords[0],
    lon: +coords[1],
    timezone: tz,
    name: q.get('label')?.slice(0, 48) || t('Gewählter Fotospot'),
  });
  history.replaceState(null, '', location.pathname + location.search + '#light-preview');
  requestAnimationFrame(() => $('#light-preview').scrollIntoView());
  return true;
}
if (runtime.endpoints.manage) subscription = installSubscriptions();
window.addEventListener('hashchange', () => {
  if (/^#(edit|note)=/.test(location.hash) || (subscription?.active() && location.hash.startsWith('#spot='))) {
    location.reload();
  } else openSharedSpot();
});
if (/^#(edit|note)=/.test(location.hash) && subscription) subscription.open();
else if (!openSharedSpot()) chooseLocation(locationChoice);
