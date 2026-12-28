'use strict';

// Called by the planner once its controls, language and preview are ready.
function installSubscriptions() {
  const create = $('#create-sub'), save = $('#save-sub'), remove = $('#delete-sub'),
    choice = $('#editable-choice'), status = $('#sub-status'), controls = $('.planner-controls');
  let session = null, pendingKey = null, busy = false, current = null, blocked = false;
  const noteChoice = $('#include-note'), noteControl = $('#note-control');
  const remember = $('#remember-sub'), savedDialog = $('#saved-dialog');
  const noteEditor = location.hash.startsWith('#note=');
  let invalid = false;
  const fingerprint = (values) => {
    const data = new URLSearchParams(values);
    // A non-rolling duration is frozen to its original end date.
    if (data.has('end')) data.delete('months');
    data.sort();
    return data.toString();
  };
  const dirty = () => session && (!current || fingerprint(current) !== fingerprint(session.settings)
    || (!noteEditor && noteChoice.checked !== session.noteEnabled));
  function refresh() {
    create.disabled = busy || blocked || !current || !choice.checked;
    save.disabled = busy || blocked || !current || !dirty();
    save.hidden = !current || !dirty() || blocked;
    openCalendar.hidden = !save.hidden || blocked;
    openCalendar.disabled = busy || blocked || (!current && !(invalid && session));
    $('#open-calendar span').textContent = t(session ? 'Abo verwalten' : 'Kalender abonnieren');
    $('#edit-banner a span').textContent = t(save.hidden ? 'Abo verwalten' : 'Zum Speichern');
    // Even an expired subscription can still be managed and deleted.
    if (session) {
      $('#subscription-links').hidden = !current || noteEditor;
      $('#one-off').hidden = !current || noteEditor;
    }
    remove.disabled = busy || blocked;
    choice.disabled = busy;
    noteChoice.disabled = busy || blocked;
    $('#my-subscriptions').disabled = busy;
    controls.inert = busy;
    $('#calendar-setup').setAttribute('aria-busy', String(busy));
  }
  function displayChoice() {
    const optIn = !session && choice.checked;
    noteControl.hidden = !optIn && (!session || noteEditor);
    create.hidden = !optIn;
    $('#subscription-links').hidden = optIn;
    $('#one-off').hidden = optIn;
    $('#create-status').textContent = '';
    $('#copy-status').textContent = '';
    $('#feed-url').hidden = true;
    refresh();
  }
  choice.addEventListener('change', () => {
    if (!session && !choice.checked) noteChoice.checked = false;
    displayChoice();
  });
  noteChoice.addEventListener('change', () => {
    if (!session) return;
    status.textContent = dirty() ? t('Änderungen noch nicht gespeichert.') : '';
    refresh();
  });
  choice.checked = false;
  noteChoice.checked = false;
  remember.checked = false;
  displayChoice();
  $('#edit-banner a').addEventListener('click', event => {
    if (session && !openCalendar.hidden && !openCalendar.disabled) {
      event.preventDefault();
      openCalendar.click();
    }
  });
  const base = () => new URL('./?lang=' + runtime.lang, location.href);
  function editorURL(edit) {
    const url = base();
    url.hash = (edit.includes('.') ? 'note=' : 'edit=') + edit;
    return url.href;
  }
  const validKey = key => typeof key === 'string' && /^[a-f0-9]{64}(?:\.[a-f0-9]{64})?$/.test(key);
  const storagePrefix = 'lh-sub-v1:';
  const storageError = () => t('Der Browserspeicher ist nicht verfügbar. Kopiere deinen Link.');
  function stored(ref) {
    const raw = localStorage.getItem(storagePrefix + ref);
    if (!raw) return null;
    try {
      const data = JSON.parse(raw);
      if (validKey(data.key) && typeof data.name === 'string' && typeof data.events === 'string') return data;
    } catch {}
    return null;
  }
  function forget(ref) {
    try {
      localStorage.removeItem(storagePrefix + ref);
      if (session?.ref === ref) remember.checked = false;
      return true;
    } catch { return false; }
  }
  function hasAccess(entry) {
    return !!entry && (entry.key === session.edit || (noteEditor && !entry.key.includes('.')));
  }
  function syncRemembered(change = false) {
    const hint = $('#remember-status');
    hint.textContent = '';
    try {
      const existing = stored(session.ref);
      if (change && !remember.checked) {
        if (!forget(session.ref)) throw Error();
        return;
      }
      if (!session.noteEnabled && existing?.key.includes('.') && !change) {
        if (!forget(session.ref)) throw Error();
        return;
      }
      if (change || existing) {
        // Never upgrade or replace a saved credential without an explicit request.
        const key = existing && (!change || hasAccess(existing)) ? existing.key : session.edit;
        const {name,events} = session.settings;
        localStorage.setItem(storagePrefix + session.ref, JSON.stringify({key,name,events}));
        if (change) hint.textContent = t('In „Meine Abos“ gespeichert.');
      }
      remember.checked = change || hasAccess(existing);
    } catch {
      remember.checked = false;
      hint.textContent = storageError();
    }
  }
  remember.addEventListener('change', () => syncRemembered(true));
  function renderSaved() {
    const list = $('#saved-list'), info = $('#saved-info');
    list.replaceChildren();
    try {
      for (const id of Object.keys(localStorage)) {
        if (!id.startsWith(storagePrefix)) continue;
        const ref = id.slice(storagePrefix.length), entry = stored(ref);
        if (!/^[a-f0-9]{64}$/.test(ref) || !entry) continue;
        const row = document.createElement('li');
        const link = document.createElement('button'), discard = document.createElement('button');
        link.type = discard.type = 'button';
        link.textContent = entry.name || t('Gewählter Fotospot');
        const phases = [...document.querySelectorAll('.phase-options input')]
          .filter(field => entry.events.split(',').includes(field.value))
          .map(field => field.parentElement.textContent.trim());
        const summary = document.createElement('small');
        summary.textContent = phases.join(' · ');
        link.append(summary);
        link.addEventListener('click', () => {
          if (session?.edit === entry.key) {
            savedDialog.close();
            $('#edit-banner').focus();
            return;
          }
          if (dirty() && !confirm(t('Änderungen noch nicht gespeichert.')+' '+t('Abo wechseln?'))) return;
          location.assign(editorURL(entry.key));
        });
        discard.className = 'sub-text';
        discard.textContent = t('Aus Liste entfernen');
        discard.addEventListener('click', () => {
          if (!forget(ref)) { info.textContent = storageError(); return; }
          renderSaved();
          $('#saved-dialog .share-close').focus();
        });
        row.append(link,discard);
        list.append(row);
      }
      info.textContent = list.childElementCount
        ? t('Wähle ein Abo zum Bearbeiten. Entfernen löscht nur den Eintrag in diesem Browser.')
        : t('Noch kein Abo gemerkt. Wähle unter „Abo verwalten“ die Option „In diesem Browser merken“.');
    } catch { info.textContent = storageError(); }
  }
  function showSaved() {
    setMenu(false);
    renderSaved();
    savedDialog.showModal();
  }
  $('#my-subscriptions').addEventListener('click', showSaved);
  savedDialog.addEventListener('close', () => {
    if (mobile.matches) toggle.focus({preventScroll:true});
  });
  window.addEventListener('storage', event => {
    if (savedDialog.open) renderSaved();
    if (session && (!event.key || event.key === storagePrefix + session.ref)) {
      try { remember.checked = hasAccess(stored(session.ref)); } catch { remember.checked = false; }
    }
  });
  if (location.hash === '#my-subscriptions') {
    history.replaceState(null, '', base());
    showSaved();
  }
  function editorLinks() {
    for (const link of document.querySelectorAll('.language-switch a')) {
      const url = new URL(editorURL(session.edit));
      url.searchParams.set('lang', link.lang);
      link.href = url.href;
    }
  }
  function links(params) {
    invalid = false;
    current = Object.fromEntries(params);
    refresh();
    if (!session) return null;
    if (!blocked && !busy) {
      if (dirty()) status.textContent = t('Änderungen noch nicht gespeichert.');
      else if (status.textContent === t('Änderungen noch nicht gespeichert.')) status.textContent = '';
    }
    if (noteEditor) return null;
    const url = new URL(runtime.endpoints.feed, location.href);
    url.searchParams.set('id', session.read);
    const feed = url.href, apple = feed.replace(/^https?:/, 'webcal:');
    return {
      feed, apple,
      google: 'https://www.google.com/calendar/render?cid=' + apple,
      outlook: 'https://outlook.live.com/calendar/0/addfromweb?url=' + encodeURIComponent(feed)
        + '&name=' + encodeURIComponent('LightHours'),
    };
  }
  function suspend(hasError = false) {
    invalid = hasError;
    current = null;
    if (session && !busy && !blocked) status.textContent = t('Änderungen noch nicht gespeichert.');
    refresh();
  }
  function restore(s) {
    for (const field of document.querySelectorAll('.phase-options input'))
      field.checked = s.events.split(',').includes(field.value);
    const days = s.days || '';
    $('#days').value = ['', '6,7', '1,2,3,4,5'].includes(days) ? days : 'custom';
    for (const field of document.querySelectorAll('#weekday-options input'))
      field.checked = !days || days.split(',').includes(field.value);
    $('#period').value = s.end ? 'custom' : s.months;
    $('#end-date').value = s.end || '';
    $('#rolling').checked = s.rolling === '1';
    $('#cal-lang').value = s.lang;
    $('#reminder').value = s.reminder || '';
    $('#prep').value = s.prep || '';
    $('#place').value = s.name;
    dateInput.value = Core.localDate(s.tz);
    if (s.end && s.end <= dateInput.value) $('.options').open = true;
    chooseLocation({ name: s.name, lat: Number(s.lat), lon: Number(s.lon), timezone: s.tz });
  }
  async function send(action, edit, values) {
    const response = await fetch(runtime.endpoints.manage, {
      method: 'POST', credentials: 'omit', cache: 'no-store', referrerPolicy: 'no-referrer',
      redirect: 'error', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action, settings: values, revision: session?.revision,
        ...(noteEditor ? {note:edit} : {edit, includeNote:values ? noteChoice.checked : undefined}) }),
      signal: AbortSignal.timeout(20000),
    });
    if (!response.ok) throw response.status;
    return response.json();
  }
  function announce(key) {
    const target = calendarDialog.open ? $('#create-status') : status;
    target.textContent = t(key);
    target.focus({ preventScroll: true });
    target.scrollIntoView({ block: 'nearest' });
  }
  async function perform(action) {
    if (busy || (blocked && action !== 'load')) return;
    if (action === 'delete' && !confirm(t('Abo und Einstellungen endgültig löschen? Entferne das Abo danach auch in deiner Kalender-App.'))) return;
    let edit = session?.edit;
    busy = true;
    refresh();
    (calendarDialog.open ? $('#create-status') : status).textContent = t('Bitte warten …');
    try {
      if (action === 'create') {
        // Keep the request key in memory for retries, never in cookies or local storage.
        pendingKey ??= Array.from(crypto.getRandomValues(new Uint8Array(32)),
          b => b.toString(16).padStart(2, '0')).join('');
        edit = pendingKey;
      } else if (action === 'load') {
        edit = location.hash.slice(6);
        if (!validKey(edit) || noteEditor !== edit.includes('.')) throw 404;
      }
      const result = await send(action, edit, ['save', 'create'].includes(action) ? current : undefined);
      if (action === 'delete') {
        forget(session.ref);
        const url = base();
        url.hash = 'deleted';
        location.replace(url.href);
        if (location.hash === '#deleted') location.reload();
        return;
      }
      session = { edit, ...result };
      noteChoice.checked = session.noteEnabled;
      if (!noteEditor) $('#edit-banner').append(noteControl);
      if (noteEditor) {
        remove.hidden = true;
        $('#private-panel h3').textContent = t('Bearbeitungslink aus dem Termin');
        $('#edit-url').setAttribute('aria-label', t('Bearbeitungslink aus dem Termin'));
        $('#edit-note').textContent = t('Du kannst die Einstellungen ändern. Zum Löschen brauchst du den privaten Verwaltungslink.');
      }
      syncRemembered();
      pendingKey = null;
      $('#create-panel').hidden = true;
      for (const id of ['private-panel', 'sub-footer', 'edit-banner']) $('#' + id).hidden = false;
      displayChoice();
      $('#edit-url').value = editorURL(edit);
      history.replaceState(null, '', editorURL(edit));
      editorLinks();
      if (action === 'load') {
        restore(session.settings);
        status.textContent = '';
        $('#edit-banner').focus({ preventScroll: true });
        $('#edit-banner').scrollIntoView({ block: 'start' });
      } else {
        // A fixed duration stays anchored to the date used when the subscription was created.
        if (result.settings.end && $('#period').value !== 'custom') {
          $('#period').value = 'custom';
          $('#end-date').value = result.settings.end;
          syncOptions();
        }
        updateLinks(Core.buildFeedParams(settings()));
        if (action === 'create' && calendarDialog.open) {
          $('#calendar-title').textContent = t('Jetzt abonnieren');
          $('#private-panel h3').focus({preventScroll:true});
          calendarDialog.scrollTop = 0;
        } else {
          controls.inert = false;
          announce(action === 'create' ? 'Abo erstellt. Sichere deinen Bearbeitungslink und abonniere den Kalender.'
            : 'Gespeichert. Deine Kalender-App übernimmt die Änderungen beim nächsten Abruf.');
        }
      }
    } catch (error) {
      blocked = error === 409 || error === 404 || action === 'load';
      controls.inert = false;
      if (action === 'load') {
        $('#calendar-setup').append($('#sub-footer'));
        $('#create-panel').hidden = true;
        $('#sub-footer').hidden = false;
        remove.hidden = true;
        chooseLocation(locationChoice);
      }
      announce(({404:'Dieser Bearbeitungslink ist ungültig oder das Abo wurde gelöscht.',
        409:'Das Abo wurde inzwischen geändert. Öffne den Bearbeitungslink erneut.',
        422:'Bitte prüfe deine Kalendereinstellungen.',
        429:'Zu viele Anfragen. Bitte versuche es später erneut.'})[error]
        || 'Das Abo ist gerade nicht erreichbar. Bitte versuche es erneut.');
    } finally {
      busy = false;
      refresh();
    }
  }
  for (const link of [$('#sub-footer a'), $('#saved-dialog a')]) {
    link.addEventListener('click', event => {
      event.preventDefault();
      if (dirty() && !confirm(t('Änderungen noch nicht gespeichert.')+' '+t('Abo wechseln?'))) return;
      location.replace(event.currentTarget.href);
      if (location.hash === '#planner') location.reload();
    });
  }
  create.addEventListener('click', () => perform('create'));
  save.addEventListener('click', () => perform('save'));
  remove.addEventListener('click', () => perform('delete'));
  $('#copy-edit').addEventListener('click', async () => {
    const input = $('#edit-url');
    try {
      await navigator.clipboard.writeText(input.value);
      $('#edit-copy-status').textContent = t('Bearbeitungslink kopiert.');
    } catch {
      input.hidden = false;
      input.focus();
      input.select();
      $('#edit-copy-status').textContent = t('Bitte die markierte Adresse mit Kopieren übernehmen.');
    }
  });
  // Keep the editor address valid on reload while navigating between the form and preview.
  document.addEventListener('click', event => {
    const anchor = event.target.closest('a[href^="#"]');
    if (!session || !anchor || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey) return;
    event.preventDefault();
    const target = document.getElementById(anchor.hash.slice(1)) || document.body;
    target.focus({ preventScroll: true });
    target.scrollIntoView({ block: 'start' });
  });
  if (location.hash === '#deleted') {
    history.replaceState(null, '', base());
    requestAnimationFrame(() => announce('Abo gelöscht. Entferne es auch aus deiner Kalender-App.'));
  }
  return { links, suspend, active: () => !!session, open: () => perform('load') };
}
