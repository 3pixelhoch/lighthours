'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(require.resolve('../assets/lh-next/privacy.js'), 'utf8');

function load({ legacy = false, controls = true, blocked = false } = {}) {
  const values = new Map(legacy ? [['disable-rybbit', '1']] : []);
  const writes = [];
  let cookie = '';
  const button = {
    hidden: true, textContent: 'Object to page view counting',
    addEventListener(event, fn) { assert.equal(event, 'click'); this.click = fn; },
  };
  const status = {};
  vm.runInNewContext(source, {
    document: {
      documentElement: { lang: 'en' },
      querySelector: id => controls ? (id === '#privacy-choice' ? button : status) : null,
      get cookie() { return cookie; },
      set cookie(value) {
        writes.push(value);
        if (!blocked) cookie = value.split(';')[0];
      },
    },
    localStorage: {
      getItem: key => values.get(key),
      setItem: (key, value) => values.set(key, value),
      removeItem: key => values.delete(key),
    },
    window: { addEventListener() {} },
  });
  return { button, status, writes, values };
}
const page = load();
assert.equal(page.button.hidden, false);
assert.equal(page.writes.length, 0);
page.button.click();
const objection = '__Host-lh-optout=1; Path=/; Max-Age=31536000; Secure; SameSite=Lax';
assert.deepEqual(page.writes, [objection]);
assert.equal(page.values.get('disable-rybbit'), '1');
assert.equal(page.button.textContent, 'Withdraw objection');
page.button.click();
assert.match(page.writes[1], /^__Host-lh-optout=; Path=\/; Max-Age=0;/);
assert.equal(page.values.size, 0);
assert.deepEqual(load({ legacy: true, controls: false }).writes, [objection]);
const blocked = load({ blocked: true });
blocked.button.click();
assert.match(blocked.status.textContent, /Could not save/);
console.log('Opt-out, withdrawal, prior objections and blocked cookies passed.');
