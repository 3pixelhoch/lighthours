const { chromium } = require('playwright'),
  fs = require('fs'),
  assert = require('node:assert/strict');
(async () => {
  const browser = await chromium.launch({ channel: 'chrome', chromiumSandbox: true }),
    base = 'http://127.0.0.1:18765/',
    z = fs.mkdtempSync(require('node:path').join(require('node:os').tmpdir(), 'lh-ui-')),
    errors = [],
    report = [];
  try {
    const ctx = await browser.newContext({ serviceWorkers: 'block', reducedMotion: 'reduce' });
    await ctx.route('**/*', (r) =>
      r.request().url().startsWith(base) && !r.request().url().includes('calendar.php')
        ? r.continue()
        : r.abort(),
    );
    const p = await ctx.newPage();
    p.setDefaultTimeout(12000);
    p.on('pageerror', (e) => errors.push(e.message));
    p.on('response', (x) => {
      if (x.status() >= 400) errors.push(x.status() + ' ' + x.url().split('?')[0]);
    });
    p.on('console', (m) => {
      if (m.type() === 'error') errors.push(m.text().slice(0, 90));
    });
    await p.addInitScript(() => {
      Object.defineProperty(navigator, 'clipboard', {
        value: { writeText: async (t) => (window.sample = t), readText: async () => window.sample },
      });
      navigator.share = async (o) => {
        window.shareCheck = o.files ? o.files[0].name : o.text;
      };
      navigator.canShare = () => true;
    });
    const open = async () => {
      await p.click('#share-times');
      try {
        await p.waitForSelector('#save-card:enabled');
      } catch (e) {
        await shot('failed');
        console.log(await p.innerText('#share-feedback'), p.url());
        throw e;
      }
    };
    const close = async () => {
      await p.keyboard.press('Escape');
      await p.waitForSelector('#share-dialog', { state: 'hidden' });
    };
    const size = async () =>
      p.evaluate(() => [
        document.documentElement.scrollWidth - innerWidth,
        document.querySelector('#share-dialog')?.scrollWidth -
          document.querySelector('#share-dialog')?.clientWidth || 0,
      ]);
    const shot = async (n) => p.screenshot({ path: z + '/' + n + '.png' });
    const card = async (h, lang) => {
      await p.selectOption('#share-format', String(h));
      await p.waitForSelector('#save-card:enabled');
      let pending = p.waitForEvent('download');
      await p.click('#save-card');
      let dl = await pending;
      let path = z + '/card-' + lang + '-' + h + '.png';
      await dl.saveAs(path);
      const buf = fs.readFileSync(path);
      assert.equal(buf.readUInt32BE(16), 1080);
      assert.equal(buf.readUInt32BE(20), +h);
    };
    const langs = 'de en es fr it pt pl nl ja'.split(' ');
    for (let lang of langs) {
      await p.emulateMedia({ colorScheme: ['ja', 'en', 'nl'].includes(lang) ? 'dark' : 'light' });
      for (let w of [375, 320, 768, 1440]) {
        await p.setViewportSize({ width: w, height: w < 400 ? 812 : 950 });
        await p.goto(base + '?lang=' + lang);
        await p.waitForSelector('#week-preview>:nth-child(7)');
        await p.evaluate(() => document.fonts.ready);
        if (lang === 'de' && w === 375) await shot('start');
        console.log(lang, w);
        await open();
        const dims = await size();
        let val = await p.inputValue('#share-text');
        assert(
          !/lat=|#spot=|calendar.php|53\.079/.test(val) &&
            val.startsWith(await p.innerText('#location-name')) &&
            val.includes(base + '?lang=' + lang),
        );
        if (lang === 'de' || lang === 'ja') await shot('dialog-' + lang + w);
        if (w === 375 && ['de', 'en', 'ja'].includes(lang)) {
          for (let h of [1080, 1350, 1920]) await card(h, lang);
        }
        report.push({ lang, w, dims });
        await close();
        await p.click('#recommend');
        assert.equal(
          (await p.inputValue('#share-text')).split('\n').at(-1),
          base + '?lang=' + lang,
        );
        assert(!(await p.inputValue('#share-text')).includes(await p.innerText('#location-name')));
        await close();
      }
      console.log(lang, 'OK');
    }
    await p.emulateMedia({ colorScheme: 'light' });
    await p.goto(base + '?lang=de&lat=54.12345&lon=8.98765&name=PrivateStreet&tz=Europe%2FBerlin');
    await p.waitForSelector('#week-preview>:nth-child(7)');
    await p.fill('#date', '2027-03-28');
    await p.press('#date', 'Tab');
    await p.waitForSelector('#share-times:enabled');
    await p.check('input[value=blue_morning]');
    await open();
    assert.equal(await p.inputValue('#share-name'), '');
    assert(!/PrivateStreet|54\.12345|8\.98765/.test(await p.inputValue('#share-text')));
    await p.fill('#share-name', 'Küste');
    await p.check('#share-exact');
    let full = await p.inputValue('#share-text');
    assert(
      full.includes('#spot=54.12345') &&
        !full.includes('PrivateStreet') &&
        !full.includes('calendar.php') &&
        !full.includes('reminder'),
    );
    await p.click('#copy-share');
    assert.equal(await p.evaluate(() => navigator.clipboard.readText()), full);
    await p.click('#send-text');
    assert.equal(await p.evaluate(() => window.shareCheck), full);
    await p.click('#send-card');
    assert.equal(await p.evaluate(() => window.shareCheck), 'lighthours-2027-03-28.png');
    await close();
    await open();
    assert(!(await p.isChecked('#share-exact')));
    await close();
    await p.goto(base + new URL(full.split('\n').at(-1)).search + new URL(full.split('\n').at(-1)).hash);
    await p.waitForFunction(
      () =>
        document.querySelector('#location-name').textContent === 'Küste' &&
        document.querySelector('#times').children.length === 4,
    );
    assert.equal(await p.inputValue('#date'), '2027-03-28');
    assert((await p.inputValue('#feed-url')).includes('54.12345'));
    await p.locator('.guides').scrollIntoViewIfNeeded();
    await shot('guides');
    await p.click('.options>summary');
    await p.fill('#timezone', 'Invalid');
    await p.waitForSelector('#share-times:disabled');
    assert(await p.isDisabled('#share-times'));
    for (let lang of ['de', 'en'])
      for (let topic of ['golden-hour', 'blue-hour', 'apple-calendar', 'google-calendar', 'outlook'])
        for (let w of [320, 1440]) {
          await p.setViewportSize({ width: w, height: 930 });
          await p.goto(base + 'guide.php?topic=' + topic + '&lang=' + lang);
          await p.evaluate(() => document.fonts.ready);
          const dims = await size();
          assert.equal(await p.locator('article section').count(), 3);
          assert.equal(await p.locator('.guide-photo time').count(), 1);
          report.push({ lang, topic, w, dims });
          if (lang === 'de' && topic === 'golden-hour') await shot('guide' + w);
        }
    assert.equal(report.length, 56);
    assert.deepEqual(
      report.filter((o) => o.dims.some((x) => x > 1)),
      [],
    );
    assert.deepEqual(errors, []);
    console.log('Done', report.length, z);
  } finally {
    fs.writeFileSync(z + '/browser.json', JSON.stringify({ report, errors }, null, 2));
    await browser.close();
    console.log(errors);
  }
})().catch((e) => {
  console.error(e);
  process.exitCode = 1;
});
