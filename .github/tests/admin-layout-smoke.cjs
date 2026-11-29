const { chromium } = require('playwright');
(async()=>{
 const browser=await chromium.launch({headless:true,args:['--no-sandbox']});
 const page=await browser.newPage();
 const errors=[]; page.on('pageerror',e=>errors.push(e.message));
 for(const width of [1440,1280,1180,1024,981,980,900,720,390,320]){
  await page.setViewportSize({width,height:900});
  await page.goto('file://'+process.cwd()+'/.github/tests/admin-layout-fixture.html');
  await page.waitForTimeout(80);
  const state=await page.evaluate(()=>{const q=s=>document.querySelector(s),r=e=>{const x=e.getBoundingClientRect();return {x:x.x,left:x.left,right:x.right,width:x.width}};return {vw:innerWidth,doc:document.documentElement.scrollWidth,body:document.body.scrollWidth,sidebar:r(q('.cp-sidebar')),main:r(q('.cp-main')),content:r(q('.cp-content')),adminMain:r(q('.admin-main')),adminPadding:getComputedStyle(q('.admin-main')).paddingLeft,itemBg:getComputedStyle(q('.item-block')).backgroundColor,itemBorders:['Top','Right','Bottom','Left'].map(x=>getComputedStyle(q('.item-block'))['border'+x+'Width']),overflow:[...document.querySelectorAll('#cpApp *')].map(e=>({tag:e.tagName,cls:typeof e.className==='string'?e.className:'',right:e.getBoundingClientRect().right})).filter(x=>x.right>innerWidth+1).slice(0,8)}}});
  if(state.doc>width+1||state.body>width+1||state.overflow.length) throw new Error('Horizontal overflow at '+width+': '+JSON.stringify(state));
  if(width>980 && Math.abs(state.main.left-state.sidebar.width)>2) throw new Error('Desktop rail alignment failed at '+width+': '+JSON.stringify(state));
  if(width<=980){await page.locator('#cpMenuToggle').click();const open=await page.locator('.cp-sidebar').evaluate(e=>getComputedStyle(e).transform);if(open==='matrix(1, 0, 0, 1, 0, 0)'){}else{const tx=await page.locator('.cp-sidebar').evaluate(e=>e.getBoundingClientRect().left);if(Math.abs(tx)>2)throw new Error('Mobile drawer failed at '+width+' left='+tx)}}
  console.log('PASS viewport '+width+'px');
 }
 if(errors.length)throw new Error('Browser errors: '+errors.join('; '));
 await browser.close();
})().catch(e=>{console.error(e);process.exit(1)});
