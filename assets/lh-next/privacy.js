'use strict';
// Local privacy control only. The server sees a single fixed value on future requests.
(() => {
  const button = document.querySelector('#privacy-choice');
  const status = document.querySelector('#privacy-status');
  const key = 'disable-rybbit';
  const cookie = '__Host-lh-optout';
  const text = (de, en) => document.documentElement.lang === 'de' ? de : en;
  const object = button?.textContent;
  const hasCookie = () => document.cookie.split(';').some(s => s.trim() === cookie + '=1');
  function setCookie(block) {
    document.cookie = cookie + '=' + (block ? '1' : '') +
      '; Path=/; Max-Age=' + (block ? 31536000 : 0) + '; Secure; SameSite=Lax';
    return hasCookie() === block;
  }
  function stored() {
    try { return !!localStorage.getItem(key); } catch { return false; }
  }
  function show(change = false) {
    if (!button && !stored()) return;
    let blocked = stored(), saved = false;
    try {
      saved = hasCookie();
      blocked = blocked || saved;
      if (change) {
        const requested = !blocked;
        if (!setCookie(requested)) throw new Error();
        try {
          if (requested) localStorage.setItem(key, '1');
          else localStorage.removeItem(key);
        } catch { /* The cookie still works independently of local storage. */ }
        if (!requested && stored()) throw new Error();
        blocked = requested;
      } else if (blocked && !saved) {
        // Migrate old local objections, also when the first landing page is a guide.
        if (!setCookie(true)) throw new Error();
      }
      if (!button) return;
      button.textContent = blocked ? text('Widerspruch aufheben', 'Withdraw objection') : object;
      button.hidden = false;
      status.textContent = blocked
        ? text('Widerspruch in diesem Browser gespeichert.', 'Objection saved in this browser.')
        : change ? text('Widerspruch aufgehoben. Deine Browsersignale gelten weiterhin.', 'Objection removed. Browser privacy signals still apply.') : '';
    } catch {
      if (!button) return;
      button.hidden = false;
      button.textContent = blocked ? text('Widerspruch aufheben', 'Withdraw objection') : object;
      status.textContent = text('Die Einstellung konnte nicht gespeichert werden. Erlaube das Sperr-Cookie oder aktiviere Do Not Track oder Global Privacy Control.',
        'Could not save your preference. Allow the opt-out cookie or enable Do Not Track or Global Privacy Control.');
    }
  }
  button?.addEventListener('click', () => show(true));
  window.addEventListener('storage', e => { if (!e.key || e.key === key) show(); });
  window.addEventListener('pageshow', () => show());
  show();
})();
