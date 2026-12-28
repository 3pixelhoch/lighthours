'use strict';
// Run with a local preview. Only synthetic calendar data, no external traffic.
const { chromium, webkit } = require('playwright');
const assert = require('node:assert/strict');
const path = require('node:path');
const output = require('node:fs').mkdtempSync(path.join(require('node:os').tmpdir(), 'lh-time-'));
const before = process.argv.includes('--before');
const origin = 'http://127.0.0.1:18765';
(async () => {
  for (const engine of [webkit, chromium]) {
    const browser = await engine.launch(engine === chromium ? {channel:'chrome', chromiumSandbox:true} : {});
    try {
      const page = await browser.newPage({
        viewport:{width:440, height:956}, isMobile:true, deviceScaleFactor:3, hasTouch:true,
        reducedMotion:'reduce', locale:'de-DE', timezoneId:'Europe/Berlin', serviceWorkers:'block',
      });
      const errors = [];
      page.on('pageerror', e => errors.push(e.message));
      await page.route('**/*', route => {
        const u = new URL(route.request().url());
        return u.origin === origin && !u.pathname.includes('calendar.php') ? route.continue() : route.abort();
      });
      await page.clock.setFixedTime(new Date('2026-12-14T08:59:00+01:00'));
      const day = page.locator('#day-timeline');
      let checked = 0;
      for (const lang of before ? ['de'] : 'de en es fr it pt pl nl ja'.split(' ')) {
        await page.goto(origin + '/?lang=' + lang);
        await page.waitForSelector('#week-preview>:nth-child(7)');
        await page.evaluate(() => document.fonts.ready);
        assert.equal(await page.innerText('#location-name'), require('../lib/lh-next/ui-catalog.json')[lang].Bremen);
        for (const width of before ? [440] : [440,320,375,390,430,800,1024,1440]) {
          const dark = [375,430,1024].includes(width);
          await page.setViewportSize({width,height:956});
          await page.emulateMedia({colorScheme:dark?'dark':'light'});
          await day.scrollIntoViewIfNeeded();
          await page.evaluate(()=>document.fonts.ready);
          const scales = await page.locator('.timeline-scale').evaluateAll(nodes => nodes.map(scale => {
            const box = scale.getBoundingClientRect();
            const ticks = [...scale.children].map(node => {
              const r = node.getBoundingClientRect();
              const text = document.createRange();
              text.selectNodeContents(node);
              return {time:node.textContent, lines:text.getClientRects().length,
                left:r.left-box.left, right:box.right-r.right, bottom:box.bottom-r.bottom};
            });
            return {width:box.width,ticks};
          }));
          if (lang === 'de' && [440,375].includes(width)) {
            const file = [engine.name(),width,before?'vorher':'nachher'].join('-');
            console.log(file, JSON.stringify(scales));
            await day.screenshot({path:path.join(output,file+'.png'),scale:'css'});
          }
          assert.equal(scales.length,2);
          for (const {ticks,width:total} of scales) {
            assert.equal(ticks.length,3);
            if (before) continue;
            for (const [i,t] of ticks.entries()) {
              const label = JSON.stringify({lang,width,t});
              assert.equal(t.lines,1,label);
              assert(t.left>=-1 && t.right>=-1 && t.bottom>=-1,label);
              if (i) assert(total-ticks[i-1].right < t.left,label);
            }
            assert(Math.abs(ticks[0].left)<1 && Math.abs(ticks[2].right)<1);
            assert(Math.abs(ticks[1].left-ticks[1].right)<1);
          }
          checked++;
        }
      }
      assert.deepEqual(errors,[]);
      console.log(engine.name(),browser.version(),checked,'layouts');
    } finally { await browser.close(); }
  }
})().catch(err=>{console.error(err);process.exitCode=1;});
