'use strict';
const {chromium,webkit} = require('playwright');
const assert = require('node:assert/strict');
const path = require('node:path');
const origin = 'http://127.0.0.1:18765/';
const output = process.env.LH_AUDIT_SHOTS;
(async()=>{
  for (const engine of [webkit,chromium]) {
    const browser = await engine.launch(engine===chromium ? {channel:'chrome',chromiumSandbox:true} : {});
    try {
      const p=await browser.newPage({locale:'de-DE',reducedMotion:'reduce'});
      await p.route('**/*',r=>r.request().url().startsWith(origin)?r.continue():r.abort());
      let count=0;
      for(const lang of ['de','en','fr','it','pt','es','ja','nl','pl']) {
        await p.setViewportSize({width:390,height:860});
        await p.goto(origin+'?lang='+lang);
        assert(await p.locator('#search-privacy a[href="https://www.openstreetmap.org/copyright"]').isVisible());
        await p.click('.options>summary');
        await p.click('.optional-location>summary');
        await p.click('.coordinate-options>summary');
        await p.evaluate(async()=>{
          await document.fonts.ready;
          const elements=[...document.querySelectorAll('body *:not(svg *)')].map(e=>[e,parseFloat(getComputedStyle(e).fontSize)]);
          for(const [el,h] of elements)el.style.setProperty('font-size',h*2+'px','important');
          for(const [id,value] of [['latitude','-53.07930'],['longitude','-179.80170'],['radius-value','150']])document.getElementById(id).value=value;
        });
        for(const width of [440,320,375,390,440,768,1440]) {
          await p.setViewportSize({width,height:860});
          const metrics=await p.evaluate(()=>['latitude','longitude','radius-value'].map(id=>{
            const e=document.getElementById(id),r=e.getBoundingClientRect();
            return [id,e.value,e.clientWidth,e.scrollWidth,r.left,r.right,document.documentElement.scrollWidth];
          }));
          if(output && lang==='de'&&[320,390].includes(width)){
            await p.locator('#latitude').evaluate(el=>window.scrollBy({top:el.getBoundingClientRect().top-105,behavior:'instant'}));
            await p.screenshot({path:path.join(output,engine.name()+'-'+width+'.png')});
          }
          for(const [id,val,w,s,l,r,doc] of metrics) {
            assert(s<=w+1 && l>=0 && r<=width+1 && doc<=width+1 && val, JSON.stringify([engine.name(),lang,width,id,val,w,s,l,r,doc]));
          }
          count++;
        }
      }
      console.log(engine.name(),count,'large type layouts');
    } finally {await browser.close()}
  }
})().catch(err=>{console.error(err);process.exitCode=1});
