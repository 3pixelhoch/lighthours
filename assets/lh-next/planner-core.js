(function(root,factory){if(typeof module==='object'&&module.exports)module.exports=factory();else root.LightHoursCore=factory();})(typeof window!=='undefined'?window:this,function(){
'use strict';
const events=['blue_morning','golden_morning','golden_evening','blue_evening'];
function localDate(zone,now=new Date()){
 const parts=new Intl.DateTimeFormat('en-CA',{timeZone:zone,year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(now);
 return ['year','month','day'].map(type=>parts.find(p=>p.type===type).value).join('-');
}
function addMonths(date,months){
 const [y,m,d]=date.split('-').map(Number);const result=new Date(Date.UTC(y,m-1+months,1));
 result.setUTCDate(Math.min(d,new Date(Date.UTC(result.getUTCFullYear(),result.getUTCMonth()+1,0)).getUTCDate()));
 return result.toISOString().slice(0,10);
}
function validDate(date){return /^\d{4}-\d{2}-\d{2}$/.test(date)&&!Number.isNaN(Date.parse(date))&&new Date(date+'T12:00:00Z').toISOString().slice(0,10)===date;}
function buildFeedParams(s,now=new Date()){
 if(!Number.isFinite(s.lat)||!Number.isFinite(s.lon)||Math.abs(s.lat)>90||Math.abs(s.lon)>180)throw new Error('Bitte gültige Koordinaten wählen.');
 try{new Intl.DateTimeFormat('de',{timeZone:s.timezone});}catch{throw new Error('Bitte eine gültige Zeitzone eingeben, z. B. Europe/Berlin.');}
 if(!s.events.length||s.events.some(e=>!events.includes(e)))throw new Error('Wähle mindestens eine Lichtphase aus.');
 if(!s.days.length||s.days.some(d=>!Number.isInteger(d)||d<1||d>7))throw new Error('Wähle mindestens einen Wochentag aus.');
 if(!['de','en','fr','es','it','pt','pl','nl','ja'].includes(s.lang||'de'))throw new Error('Bitte eine verfügbare Kalendersprache wählen.');
 const today=localDate(s.timezone,now);
 const p=new URLSearchParams({lat:s.lat.toFixed(5),lon:s.lon.toFixed(5),tz:s.timezone,lang:s.lang||'de',name:s.name.slice(0,120),events:s.events.join(',')});
 if(s.period==='custom'){
  if(!validDate(s.end)||s.end<=today||s.end>addMonths(today,60))throw new Error('Wähle ein Enddatum nach heute und innerhalb der nächsten fünf Jahre.');
  p.set('end',s.end);
 }else{
  const months=Number(s.period);if(!Number.isInteger(months)||months<1||months>60)throw new Error('Bitte einen gültigen Zeitraum wählen.');
  p.set('months',String(months));if(s.rolling)p.set('rolling','1');else p.set('end',addMonths(today,months));
 }
 for(const k of ['reminder','prep'])if(s[k]){const value=Number(s[k]);if(!Number.isInteger(value)||value<1||value>1440)throw new Error('Bitte eine gültige Erinnerungszeit wählen.');p.set(k,String(value));}
 if(s.days.length<7)p.set('days',[...s.days].sort((a,b)=>a-b).join(','));
 return p;
}
function base64url(text){const bytes=new TextEncoder().encode(text);let raw='';for(const b of bytes)raw+=String.fromCharCode(b);return btoa(raw).replace(/\+/g,'-').replace(/\//g,'_').replace(/=+$/,'');}
function subscriptionLinks(base,params,name,options={}){
 const url=new URL(options.endpoint||'calendar.php',base);url.search=params.toString();
 const feed=url.href;const webcal=feed.replace(/^https?:/, 'webcal:');
 const tokenUrl=new URL(options.tokenMode==='query'?(options.endpoint||'calendar.php'):(options.endpoint||'calendar.php')+'/'+base64url(params.toString())+'/lighthours.ics',base);if(options.tokenMode==='query')tokenUrl.searchParams.set('feed',base64url(params.toString()));const tokenFeed=tokenUrl.href.replace(/^https?:/,'webcal:');
 return {feed,apple:webcal,google:'https://www.google.com/calendar/render?cid='+tokenFeed,outlook:'https://outlook.live.com/calendar/0/addfromweb?url='+encodeURIComponent(feed)+'&name='+encodeURIComponent(name)};
}
function circle(lat,lon,km){
 const distance=km/6371.0088,phi=lat*Math.PI/180,lambda=lon*Math.PI/180;const coords=[];
 for(let i=0;i<=96;i++){const bearing=i/96*2*Math.PI;const p=Math.asin(Math.max(-1,Math.min(1,Math.sin(phi)*Math.cos(distance)+Math.cos(phi)*Math.sin(distance)*Math.cos(bearing))));const l=lambda+Math.atan2(Math.sin(bearing)*Math.sin(distance)*Math.cos(phi),Math.cos(distance)-Math.sin(phi)*Math.sin(p));coords.push([l*180/Math.PI,p*180/Math.PI]);}
 return {type:'Feature',properties:{},geometry:{type:'Polygon',coordinates:[coords]}};
}
function timelineData(day){
 const start=Date.parse(day.day_start),end=Date.parse(day.day_end),length=end-start;
 if(!Number.isFinite(length)||length<=0)throw new Error('Ungültige Tagesgrenzen.');
 const position=value=>Math.max(0,Math.min(100,(Date.parse(value)-start)/length*100));
 const segment=(a,b)=>{const left=position(a),right=position(b);return Number.isFinite(left)&&Number.isFinite(right)&&right>left?{left,width:right-left}:null;};
 const phases=day.phases.map(phase=>{const geometry=segment(phase.start,phase.end);return geometry?{...phase,...geometry}:null;}).filter(Boolean);
 let daylight=null;
 if(day.sunrise_at||day.sunset_at)daylight=segment(day.sunrise_at||day.day_start,day.sunset_at||day.day_end);
 else if(day.sun_visible_at_noon)daylight={left:0,width:100};
 const ticks=day.ticks.map(t=>({...t,left:position(t.at)})).filter(t=>Number.isFinite(t.left));
 const horizon=[['Sonnenaufgang',day.sunrise_at,day.sunrise],['Sonnenuntergang',day.sunset_at,day.sunset]].filter(t=>t[1]&&Date.parse(t[1])>=start&&Date.parse(t[1])<=end).map(([label,at,time])=>({label,time,left:position(at)}));
 return {phases,daylight,ticks,horizon,hours:length/3600000};
}
function focusedTimelines(day,now=Date.now()){
 const dayStart=Date.parse(day.day_start),dayEnd=Date.parse(day.day_end);
 if(!Number.isFinite(dayStart)||!Number.isFinite(dayEnd)||dayEnd<=dayStart)throw new Error('Ungültige Tagesgrenzen.');
 return ['morning','evening'].flatMap(period=>{
  const phases=day.phases.filter(p=>p.event.endsWith('_'+period)&&Number.isFinite(Date.parse(p.start))&&Number.isFinite(Date.parse(p.end)));
  if(!phases.length)return [];
  const start=Math.max(dayStart,Math.min(...phases.map(p=>Date.parse(p.start)))-3600000);
  const end=Math.min(dayEnd,Math.max(...phases.map(p=>Date.parse(p.end)))+3600000);
  if(end<=start)return [];
  const ticks=[0,.5,1].map(fraction=>({at:new Date(start+(end-start)*fraction).toISOString(),left:fraction*100}));
  const data=timelineData({...day,phases,day_start:new Date(start).toISOString(),day_end:new Date(end).toISOString(),ticks});
  return [{...data,period,start,end,nowPosition:now>=dayStart&&now<dayEnd&&now>=start&&now<=end?(now-start)/(end-start)*100:null}];
 });
}
return {localDate,addMonths,validDate,buildFeedParams,subscriptionLinks,circle,timelineData,focusedTimelines};
});
