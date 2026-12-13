'use strict';
(() => {
  const dialog = $('#share-dialog');
  if (!dialog || !dialog.showModal) return;
  const canvas = $('#share-canvas'),
    output = $('#share-text'),
    name = $('#share-name');
  const exact = $('#share-exact'),
    format = $('#share-format'),
    save = $('#save-card');
  const send = $('#send-card'),
    status = $('#share-feedback');
  let current = null,
    imageFile = null,
    revision = 0;
  const logo = new Image();
  logo.src = runtime.assetBase + 'mark.svg';
  const base = () => {
    const url = new URL(runtime.shareBase);
    url.searchParams.set('lang', runtime.lang);
    return url;
  };
  const cleanLabel = () => name.value.trim().replace(/[\u0000-\u001f\u202a-\u202e\u2066-\u2069]/g, '');
  function updateOutput() {
    const url = base();
    if (!current) {
      output.value = t('seo.title') + '\n' + url;
      return;
    }
    const label = cleanLabel();
    if (exact.checked) {
      const { lat, lon, timezone, events } = current.config;
      url.hash = new URLSearchParams({
        spot: lat.toFixed(7) + ',' + lon.toFixed(7),
        tz: timezone,
        date: current.day.date,
        phases: events.join(','),
        label,
      }).toString();
    }
    $('#share-warning').hidden = !exact.checked;
    output.value = [
      label || t('Lichtzeiten'),
      current.date + ' · ' + t('Ortszeit'),
      ...current.rows.map((row) => row[0] + ' ' + row[1]),
      String(url),
    ].join('\n');
    canvas.setAttribute('aria-label', output.value.split('\n').slice(0, -1).join(', '));
  }
  function draw() {
    const ctx = canvas.getContext('2d');
    const H = (canvas.height = +format.value);
    const inset = H === 1920 ? 205 : 0,
      bottom = H - inset;
    const family = runtime.lang === 'ja' ? '"Noto Sans JP",sans-serif' : 'Outfit,sans-serif';
    function line(str, x, y, size, weight, color, max, align = 'left', font = family) {
      ctx.textAlign = align;
      ctx.fillStyle = color;
      do {
        ctx.font = weight + ' ' + size + 'px ' + font;
        size -= 1;
      } while (ctx.measureText(str).width > max && size > 26);
      ctx.fillText(str, x, y, max);
    }
    const gradient = ctx.createLinearGradient(0, 0, 0, H);
    for (const [at, col] of [
      [0, '#1c3465'],
      [0.23, '#657bb3'],
      [0.48, '#ecab88'],
      [0.6, '#ffce87'],
      [1, '#243631'],
    ])
      gradient.addColorStop(at, col);
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, 1080, H);
    const top = inset + (bottom - inset) * 0.43;
    ctx.fillStyle = '#ffe5ad';
    ctx.beginPath();
    ctx.arc(846, top - 68, 100, 0, 2 * Math.PI);
    ctx.fill();
    for (let i = 0; i < 4; i++) {
      ctx.fillStyle = ['#a76956', '#744f50', '#384545', '#182b29'][i];
      ctx.beginPath();
      ctx.moveTo(0, H);
      for (let x = 0; x <= 1080; x += 3)
        ctx.lineTo(
          x,
          top -
            56 +
            i * 48 +
            38 * Math.sin(x / 135 + i * 2) +
            20 * Math.sin(x / 55 + i) +
            4 * Math.cos(x / 23),
        );
      ctx.lineTo(1080, H);
      ctx.closePath();
      ctx.fill();
    }
    line(cleanLabel() || t('Lichtzeiten'), 72, inset + 147, 99, 550, '#fff', 936);
    line(current.date, 76, inset + 226, 46, 450, '#fff', 905);
    ctx.fillStyle = '#f9f7ef';
    ctx.beginPath();
    if (ctx.roundRect) ctx.roundRect(52, top, 976, bottom - top - 144, 38);
    else ctx.rect(52, top, 976, bottom - top - 144);
    ctx.fill();
    line(t('Ortszeit'), 102, top + 69, 33, 500, '#4e584f', 854);
    const step = (bottom - top - 250) / current.rows.length;
    current.rows.forEach(([label, value, kind], i) => {
      const y = top + 94 + i * step;
      ctx.fillStyle = '#d9dad0';
      ctx.fillRect(102, y, 874, 2);
      ctx.fillStyle = kind === 'blue' ? '#5576b5' : kind === 'gold' ? '#da902c' : '#819187';
      ctx.beginPath();
      ctx.arc(114, y + step / 2, 10, 0, Math.PI * 2);
      ctx.fill();
      line(label, 144, y + step / 2 + 13, 39, 450, '#24322a', 486);
      line(value, 976, y + step / 2 + 14, 43, 550, '#182b29', 332, 'right', 'Outfit,sans-serif');
    });
    if (logo.naturalWidth) ctx.drawImage(logo, 68, bottom - 110, 76, 76);
    line(new URL(runtime.shareBase).host, 149, bottom - 57, 45, 550, '#fff', 800, 'left', 'Outfit,sans-serif');
  }
  async function render() {
    const id = ++revision;
    updateOutput();
    imageFile = null;
    save.disabled = true;
    send.hidden = true;
    status.textContent = t('Bild wird erstellt …');
    try {
      await Promise.allSettled([document.fonts.ready, logo.decode?.()]);
      if (id !== revision) return;
      draw();
      const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
      if (id !== revision) return;
      if (!blob) throw Error();
      imageFile = new File([blob], 'lighthours-' + current.day.date + '.png', { type: 'image/png' });
      save.disabled = false;
      send.hidden = !(navigator.share && navigator.canShare?.({ files: [imageFile] }));
      status.textContent = '';
    } catch {
      if (id === revision) status.textContent = t('Teilen nicht möglich. Bitte kopieren oder speichern.');
    }
  }
  function open(withTimes) {
    if (withTimes && (!focusedDay || $('#share-times').disabled)) return;
    current = null;
    exact.checked = false;
    name.value = '';
    status.textContent = '';
    $('#share-warning').hidden = true;
    $('#share-title').textContent = t(withTimes ? 'Lichtzeiten teilen' : 'LightHours weiterempfehlen');
    dialog.classList.toggle('only-link', !withTimes);
    $('#share-art').hidden = $('#share-settings').hidden = !withTimes;
    $('#send-text').hidden = !navigator.share;
    output.rows = withTimes ? 7 : 3;
    if (withTimes) {
      const config = settings(),
        day = focusedDay;
      // Only prefill labels for our public presets, never an address or custom pin.
      const preset = Object.values(cities).find((c) => c.lat === config.lat && c.lon === config.lon);
      name.value = preset?.name || '';
      const date = new Intl.DateTimeFormat(locale, {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        timeZone: 'UTC',
      }).format(new Date(day.date + 'T12:00:00Z'));
      const rows = day.phases.map((p) => [
        p.label,
        p.start_local + ' – ' + p.end_local,
        p.event.startsWith('golden') ? 'gold' : 'blue',
      ]);
      if (day.sunrise) rows.push([t('Sonnenaufgang'), day.sunrise, 'sun']);
      if (day.sunset) rows.push([t('Sonnenuntergang'), day.sunset, 'sun']);
      current = { day, config, date, rows };
    }
    dialog.showModal();
    dialog.scrollTop = 0;
    if (withTimes) render();
    else updateOutput();
  }
  $('#share-times').addEventListener('click', () => open(true));
  $('#recommend').addEventListener('click', () => open(false));
  dialog.addEventListener('close', () => {
    if (dialog.open) return;
    ++revision;
    current = null;
    imageFile = null;
    output.value = name.value = '';
    exact.checked = false;
    canvas.width = 1080;
  });
  name.addEventListener('input', render);
  format.addEventListener('change', render);
  exact.addEventListener('change', () => {
    status.textContent = '';
    updateOutput();
  });
  save.addEventListener('click', () => {
    if (!imageFile) return;
    const anchor = document.createElement('a');
    anchor.download = imageFile.name;
    anchor.href = URL.createObjectURL(imageFile);
    document.body.append(anchor);
    anchor.click();
    anchor.remove();
    setTimeout(() => URL.revokeObjectURL(anchor.href), 60000);
  });
  $('#copy-share').addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(output.value);
      status.textContent = t('Kopiert.');
    } catch {
      output.focus();
      output.select();
      status.textContent = t('Bitte markierten Text kopieren.');
    }
  });
  async function nativeShare(data) {
    try {
      await navigator.share(data);
    } catch (e) {
      if (e.name !== 'AbortError')
        status.textContent = t('Teilen nicht möglich. Bitte kopieren oder speichern.');
    }
  }
  send.addEventListener('click', () => {
    if (imageFile) nativeShare({ files: [imageFile] });
  });
  $('#send-text').addEventListener('click', () => nativeShare({ text: output.value }));
})();
