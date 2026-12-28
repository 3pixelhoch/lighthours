'use strict';
// Dedicated ephemeral preview. No third-party network calls, real clipboard or user data.
const { chromium, firefox, webkit } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs'), path = require('node:path');
const { spawn } = require('node:child_process');
const tmp = fs.mkdtempSync(path.join(require('node:os').tmpdir(), 'lh-edit-'));
const firefoxPath = process.env.LH_TEST_FIREFOX;
const base = 'http://127.0.0.1:18786/';
const server = spawn('php', ['-S','127.0.0.1:18786','-t','.'],{
  cwd: path.join(__dirname, '..'), env:{...process.env, LH_SUBSCRIPTIONS_SQLITE:path.join(tmp, 'test.sqlite')}, stdio:'ignore',
});
const visible = (p,id) => p.locator(id).waitFor({state:'visible'});
async function test(engine) {
  const b = await engine.launch(engine===chromium ? {channel:'chrome', chromiumSandbox:true} : engine===firefox && firefoxPath ? {executablePath:firefoxPath} : {});
  try {
    const ctx = await b.newContext({locale:'de-DE', reducedMotion:'reduce', serviceWorkers:'block'});
    const errors = [], sent = [];
    await ctx.route('**/*',route=>{
      const url = route.request().url();
      sent.push(url);
      return url.startsWith(base) ? route.continue() : route.abort();
    });
    await ctx.addInitScript(()=>Object.defineProperty(navigator,'clipboard',{value:{writeText:async s=>window.clip=s}}));
    const page = async () => {
      const p=await ctx.newPage();
      p.setDefaultTimeout(7500);
      p.on('pageerror', e=>errors.push(e.name));
      return p;
    };
    const p = await page();
    const shot = async (target,name) => {
      if (engine !== chromium) return;
      const masks = ['#feed-url','#edit-url'].map(id=>p.locator(id));
      await p.locator(target).screenshot({path:path.join(tmp,name+'.png'), mask:masks,maskColor:'#dedfd6'});
    };
    const checkWidth = async (width, colorScheme) => {
      await p.setViewportSize({width,height:970});
      await p.emulateMedia({colorScheme});
      await p.evaluate(()=>document.fonts.ready);
      assert(await p.evaluate(()=>document.documentElement.scrollWidth <= innerWidth+1 &&
        [...document.querySelectorAll('#calendar-setup, #calendar-setup .button, .manage-link, .edit-banner, #calendar-dialog, .planner-grid, .planner-controls, .light-preview, .preview-actions')]
          .every(e=>e.scrollWidth<=e.clientWidth+1)), 'layout overflow at '+width);
      assert(await p.locator('#search-button').evaluate(button=>{
        const range=document.createRange();
        range.selectNodeContents(button);
        return range.getClientRects().length===1;
      }), 'search button wraps at '+width);
      assert(await p.locator('.timeline-scale').evaluateAll(scales=>scales.every(scale=>{
        const box=scale.getBoundingClientRect();
        let last=box.left-1;
        return scale.children.length===3 && [...scale.children].every(tick=>{
          const range=document.createRange();
          range.selectNodeContents(tick);
          const r=tick.getBoundingClientRect();
          const fits=range.getClientRects().length===1 && r.left>=last && r.right<=box.right+1 && r.bottom<=box.bottom+1;
          last=r.right;
          return fits;
        });
      })), 'timeline scale at '+width+' '+(await p.locator('html').getAttribute('lang')));
    };
    await p.goto(base+'?lang=de#planner');
    await visible(p,'#open-calendar:enabled');
    assert(await p.isVisible('#reminder'));
    assert(await p.isHidden('#period') && await p.isHidden('#load-map'));
    assert((await p.locator('.focus-window').count())===2);
    for(const [w,mode] of [[1440,'light'],[882,'dark'],[390,'light'],[320,'dark']]){
      await checkWidth(w,mode);
      await shot('.planner-grid','planner-'+w);
      if (w>800) await shot('.header','nav-'+w);
    }
    await checkWidth(1440,'light');
    await p.focus('#open-calendar');
    await p.keyboard.press('Enter');
    await visible(p,'#calendar-dialog');
    await shot('#calendar-dialog','create');
    assert(await p.isVisible('#copy-feed') && await p.isHidden('#create-sub'));
    assert(await p.isVisible('#download') && !(await p.isChecked('#editable-choice')));
    await p.click('#copy-feed');
    assert(await p.evaluate(()=>window.clip===document.querySelector('#feed-url').value));
    await p.check('#editable-choice');
    assert(await p.isHidden('#copy-feed') && await p.isVisible('#create-sub'));
    await p.uncheck('#editable-choice');
    assert.equal(await p.innerText('#copy-status'),'');
    await p.keyboard.press('Escape');
    await p.waitForFunction(()=>document.activeElement?.id==='open-calendar');
    await p.click('.options>summary');
    assert(await p.isVisible('#period') && await p.isVisible('#prep'));
    await p.click('.optional-location>summary');
    assert(await p.isVisible('#load-map') && await p.isVisible('#radius'));
    await shot('.planner-controls','advanced');
    await p.click('.optional-location>summary');
    await p.click('.options>summary');
    assert((await p.inputValue('#feed-url')).includes('lh-calendar.php?lat='));
    assert(!sent.some(x=>x.includes('subscriptions.php')));
    await p.check('input[value=blue_morning]');
    await p.click('#open-calendar');
    await p.check('#editable-choice');
    assert(!await p.isChecked('#include-note'));
    await p.check('#include-note');
    await p.uncheck('#editable-choice');
    await p.check('#editable-choice');
    assert(!await p.isChecked('#include-note'));
    await p.check('#include-note');
    await shot('#calendar-dialog','choice');
    assert(!sent.some(x=>x.includes('subscriptions.php')));
    await visible(p,'#create-sub:enabled');
    await p.focus('#create-sub');
    await p.keyboard.press('Enter');
    await visible(p,'#private-panel');
    const edit = await p.inputValue('#edit-url'), feed = await p.inputValue('#feed-url');
    assert(edit.includes('#edit=') && feed.includes('api/lh-feed.php?id='));
    assert(!feed.includes(edit.split('#edit=')[1]));
    assert(!edit.includes('lat='));
    assert(await p.evaluate(()=>{
      const links=subscription.links(Core.buildFeedParams(settings()));
      const feed=document.querySelector('#feed-url').value;
      const webcal=feed.replace(/^https?:/,'webcal:');
      return links.apple===webcal && new URL(links.google).searchParams.get('cid')===webcal
        && new URL(links.outlook).searchParams.get('url')===feed;
    }));
    assert(await p.isDisabled('#save-sub'));
    await p.click('#copy-edit');
    assert((await p.evaluate(()=>window.clip))===edit);
    await p.click('#copy-feed');
    assert((await p.evaluate(()=>window.clip))===feed);
    assert(!(await p.isChecked('#remember-sub')));
    await p.check('#remember-sub');
    assert((await p.innerText('#remember-status')).includes('gespeichert'));
    await shot('#calendar-dialog','created');
    for (const w of [320,375,430,768,1024,1440]) {
      await checkWidth(w, w===375 ? 'dark' : 'light');
      if(w===375) await shot('#calendar-dialog','mobile');
    }
    await p.keyboard.press('Escape');
    const before = await (await ctx.request.get(feed)).text();
    assert(before.includes('SUMMARY:🌌 Blaue Stunde'));
    const noteLink=before.replace(/\r\n /g,'').match(/http:\/\/127\.0\.0\.1:\d+\/\?lang=de#note=[a-f0-9]{64}\.[a-f0-9]{64}/)?.[0];
    assert(noteLink && !before.includes('#edit='));
    await shot('#edit-banner','editor');
    await p.click('#my-subscriptions');
    await visible(p,'#saved-list li');
    await shot('#saved-dialog','saved');
    await p.keyboard.press('Escape');
    const q = await page();
    await q.goto(base+'?lang=de');
    await q.click('#my-subscriptions');
    await q.click('#saved-list button:first-child');
    await visible(q,'#edit-banner');
    await visible(q,'#open-calendar:enabled');
    assert((await q.inputValue('#feed-url'))===feed);
    await q.uncheck('input[value=blue_morning]');
    await q.uncheck('input[value=blue_evening]');
    await visible(q,'#save-sub:enabled');
    assert((await (await ctx.request.get(feed)).text()).includes('SUMMARY:🌌 Blaue Stunde'));
    await q.click('#save-sub');
    await q.waitForFunction(()=>document.querySelector('#sub-status').textContent.startsWith('Gespeichert'));
    assert((await q.inputValue('#feed-url'))===feed);
    const after=await (await ctx.request.get(feed)).text();
    assert(!after.includes('SUMMARY:🌌 Blaue Stunde') && after.includes('SUMMARY:🌄 Goldene Stunde'));
    const viaEvent=await page();
    await viaEvent.goto(noteLink);
    await visible(viaEvent,'#open-calendar:enabled');
    assert(await viaEvent.isVisible('#edit-banner') && await viaEvent.isHidden('#note-control'));
    await viaEvent.click('#open-calendar');
    assert(await viaEvent.isHidden('#delete-sub') && await viaEvent.isHidden('#copy-feed'));
    assert((await viaEvent.inputValue('#edit-url'))===noteLink);
    await viaEvent.keyboard.press('Escape');
    await viaEvent.click('#recommend');
    assert(!(await viaEvent.inputValue('#share-text')).includes('#note='));
    await viaEvent.keyboard.press('Escape');
    await viaEvent.selectOption('#reminder','15');
    await viaEvent.click('#save-sub');
    await viaEvent.waitForFunction(()=>document.querySelector('#sub-status').textContent.startsWith('Gespeichert'));
    assert((await (await ctx.request.get(feed)).text()).includes('TRIGGER:-PT15M'));
    assert(!sent.some(url=>url.includes(noteLink.split('#note=')[1])));
    await p.uncheck('input[value=golden_evening]');
    await p.click('#save-sub');
    await p.waitForFunction(()=>document.querySelector('#sub-status').textContent.includes('inzwischen'));
    await p.reload();
    await visible(p,'#edit-banner');
    await visible(p,'#open-calendar:enabled');
    assert(!(await p.isChecked('input[value=blue_evening]')));
    await p.click('[data-city=lisbon]');
    await p.locator('.options>summary').click();
    for (const [id,val] of Object.entries({days:'custom',period:'3',prep:'120',reminder:'15','cal-lang':'ja'}))
      await p.selectOption('#'+id,val);
    await p.uncheck('#weekday-options input[value="1"]');
    await p.click('#save-sub');
    await p.waitForFunction(()=>document.querySelector('#sub-status').textContent.startsWith('Gespeichert'));
    await p.reload();
    await visible(p,'#open-calendar:enabled');
    for (const [id,val] of Object.entries({days:'custom',period:'3',prep:'120',reminder:'15','cal-lang':'ja',timezone:'Europe/Lisbon'}))
      assert.equal(await p.inputValue('#'+id),val);
    assert(!(await p.isChecked('#weekday-options input[value="1"]')));
    assert((await p.inputValue('#feed-url'))===feed);
    await p.locator('.options>summary').click();
    await p.uncheck('#rolling');
    await p.click('#save-sub');
    await p.waitForFunction(()=>document.querySelector('#sub-status').textContent.startsWith('Gespeichert'));
    const end = await p.inputValue('#end-date');
    assert(end && (await p.inputValue('#period'))==='custom');
    await p.reload();
    await visible(p,'#open-calendar:enabled');
    assert.equal(await p.inputValue('#end-date'),end);
    assert(await p.isDisabled('#save-sub'));
    await p.click('#recommend');
    assert(!(await p.inputValue('#share-text')).includes('#edit='));
    await p.keyboard.press('Escape');
    assert(!sent.some(url=>url.includes(edit.split('#edit=')[1])));
    const other=await page();
    await other.goto(edit);
    await visible(other,'#edit-banner');
    await other.locator('#copy-feed:enabled').waitFor({state:'attached'});
    await other.uncheck('input[value=golden_morning]');
    await other.uncheck('input[value=golden_evening]');
    await other.waitForFunction(()=>document.querySelector('#setup-error').textContent.length>0);
    await other.click('#open-calendar');
    assert(await other.isVisible('#delete-sub') && await other.isHidden('#copy-feed'));
    other.once('dialog', d=>d.accept());
    await other.click('#sub-footer a');
    await visible(other,'#open-calendar:enabled');
    assert(!other.url().includes('edit='));
    await other.setViewportSize({width:375,height:820});
    await other.click('#menu-toggle');
    await other.click('#my-subscriptions');
    await visible(other,'#saved-list li');
    await other.click('#saved-list .sub-text');
    assert(await other.isHidden('#saved-list li'));
    assert((await ctx.request.get(feed)).status()===200);
    await p.uncheck('#include-note');
    await p.click('#save-sub');
    await p.waitForFunction(()=>document.querySelector('#sub-status').textContent.startsWith('Gespeichert'));
    assert(!(await (await ctx.request.get(feed)).text()).replace(/\r\n /g,'').includes('#note='));
    await viaEvent.reload();
    await viaEvent.waitForFunction(()=>document.querySelector('#sub-status').textContent.includes('ungültig'));
    await p.click('#open-calendar');
    await p.check('#remember-sub');
    p.once('dialog', d=>d.accept());
    await p.click('#delete-sub');
    await p.waitForFunction(()=>document.querySelector('#sub-status').textContent.startsWith('Abo gelöscht'));
    await p.click('#my-subscriptions');
    assert(await p.isHidden('#saved-list li'));
    await p.keyboard.press('Escape');
    assert.equal((await ctx.request.get(feed)).status(),404);
    await p.goto(edit);
    await p.waitForFunction(()=>document.querySelector('#sub-status').textContent.includes('ungültig'));
    assert(await p.isHidden('#save-sub'));
    const unavailable=await page();
    await unavailable.addInitScript(()=>Object.defineProperty(window,'localStorage',{get(){throw Error('disabled')}}));
    await unavailable.goto(base+'?lang=de');
    await visible(unavailable,'#open-calendar:enabled');
    await unavailable.click('#my-subscriptions');
    assert((await unavailable.innerText('#saved-info')).includes('nicht verfügbar'));
    await unavailable.keyboard.press('Escape');
    await unavailable.click('#open-calendar');
    await unavailable.check('#editable-choice');
    assert(!await unavailable.isChecked('#include-note'));
    await unavailable.click('#create-sub');
    await visible(unavailable,'#private-panel');
    const privateFeed=await unavailable.inputValue('#feed-url');
    assert(!(await (await ctx.request.get(privateFeed)).text()).replace(/\r\n /g,'').includes('#note='));
    await unavailable.click('#remember-sub');
    assert((await unavailable.innerText('#remember-status')).includes('nicht verfügbar'));
    assert(!await unavailable.isChecked('#remember-sub'));
    await unavailable.keyboard.press('Escape');
    await unavailable.check('#include-note');
    await unavailable.click('#save-sub');
    await unavailable.waitForFunction(()=>document.querySelector('#sub-status').textContent.startsWith('Gespeichert'));
    assert((await (await ctx.request.get(privateFeed)).text()).replace(/\r\n /g,'').includes('#note='));
    await unavailable.click('#open-calendar');
    unavailable.once('dialog', d=>d.accept());
    await unavailable.click('#delete-sub');
    await unavailable.waitForFunction(()=>document.querySelector('#sub-status').textContent.startsWith('Abo gelöscht'));
    for (const lang of ['en','pl','ja','nl','pt','it','fr','es']) {
      await p.goto(base+'?lang='+lang);
      await visible(p,'#open-calendar:enabled');
      await checkWidth(320,'light');
      await p.click('#open-calendar');
      await checkWidth(320,'light');
      await p.check('#editable-choice');
      assert(!await p.isChecked('#include-note'));
      await checkWidth(320,'light');
      assert(!(await p.innerText('#calendar-dialog')).includes('Kalender später bearbeiten'));
      assert(!(await p.innerText('#calendar-dialog')).includes('in den Terminnotizen'));
      assert(!(await p.textContent('#my-subscriptions')).includes('Meine Abos'));
      assert(!(await p.innerText('.options>summary')).includes('Erweiterte Einstellungen'));
      assert(!(await p.innerText('#create-sub')).includes('Bearbeitbares'));
    }
    assert.deepEqual(errors,[]);
    console.log(engine.name(),'passed: creation, two links, reload, edit, stale tab, language and alarm settings, sharing, deletion, layout and locales');
  } finally { await b.close(); }
}
(async()=>{
  console.log('Masked test images:',tmp);
  for (let i=0;i<60;i++) {
    if(server.exitCode!==null) throw Error('Preview did not start');
    try { if((await fetch(base)).ok) break; } catch {}
    await new Promise(r=>setTimeout(r,60));
  }
  for(const engine of [chromium,firefox,webkit]) {
    if(engine!==chromium && !fs.existsSync(engine===firefox && firefoxPath ? firefoxPath : engine.executablePath())) continue;
    await test(engine);
  }
})().catch(err=>{
  console.error(String(err.stack).replace(/[a-f0-9]{64}/g,'[redacted]'));
  process.exitCode=1;
}).finally(()=>server.kill());
