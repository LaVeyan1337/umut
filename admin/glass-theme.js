(function () {
  'use strict';
  var KEY = 'cp-admin-theme';
  var root = document.documentElement;
  var fallback = 'dark';
  function valid(value) { return value === 'light' ? 'light' : 'dark'; }
  function read() {
    try { var saved = localStorage.getItem(KEY); return saved ? valid(saved) : fallback; }
    catch (e) { return valid(root.getAttribute('data-cp-theme') || fallback); }
  }
  function syncButtons(theme) {
    var next = theme === 'dark' ? 'light' : 'dark';
    var label = next === 'light' ? 'Gündüz modu' : 'Gece modu';
    document.querySelectorAll('[data-cp-theme-toggle]').forEach(function (button) {
      button.setAttribute('aria-label', label + 'na geç');
      button.setAttribute('title', label + 'na geç');
      button.setAttribute('aria-pressed', theme === 'light' ? 'true' : 'false');
      var text = button.querySelector('.cp-theme-label');
      if (text) text.textContent = label;
    });
  }
  function apply(value, persist) {
    var theme = valid(value);
    root.setAttribute('data-cp-theme', theme);
    root.style.colorScheme = theme;
    fallback = theme;
    syncButtons(theme);
    if (persist) { try { localStorage.setItem(KEY, theme); } catch (e) {} }
  }
  apply(read(), false);
  document.addEventListener('click', function (event) {
    var button = event.target && event.target.closest ? event.target.closest('[data-cp-theme-toggle]') : null;
    if (!button) return;
    event.preventDefault();
    apply(root.getAttribute('data-cp-theme') === 'dark' ? 'light' : 'dark', true);
  });
  window.addEventListener('storage', function (event) {
    if (event.key === KEY && event.newValue) apply(event.newValue, false);
  });
  window.addEventListener('pageshow', function () { apply(read(), false); });
})();


/* Small CMS previews open in a glass viewer instead of navigating away. */
(function () {
  'use strict';
  var overlay=null, image=null, zoom=1, x=0, y=0, pointers=new Map(), start=null, moved=false, suppressClick=false;
  function ensure(){
    if(overlay)return;
    overlay=document.createElement('div');overlay.className='cp-image-viewer';overlay.hidden=true;
    overlay.innerHTML='<div class="cp-image-viewer-backdrop" data-viewer-close></div><div class="cp-image-viewer-stage" role="dialog" aria-modal="true" aria-label="Görsel önizleme"><button type="button" class="cp-image-viewer-close" data-viewer-close aria-label="Kapat">×</button><button type="button" class="cp-image-viewer-reset" aria-label="Yakınlaştırmayı sıfırla">↺</button><img class="cp-image-viewer-image" alt="" draggable="false"><span class="cp-image-viewer-hint">Tekerlek: yakınlaştır · Sürükle: gezin</span></div>';
    document.body.appendChild(overlay);image=overlay.querySelector('img');
    image.draggable=false;image.setAttribute('draggable','false');
    overlay.querySelectorAll('[data-viewer-close]').forEach(function(b){b.addEventListener('click',close);});
    overlay.querySelector('.cp-image-viewer-reset').addEventListener('click',reset);
    image.addEventListener('dragstart',function(e){e.preventDefault();});
    image.addEventListener('wheel',function(e){e.preventDefault();var rect=image.getBoundingClientRect(),old=zoom;zoom=Math.max(1,Math.min(5,zoom+(e.deltaY<0?.22:-.22)));var k=zoom/old;var cx=e.clientX-(rect.left+rect.width/2),cy=e.clientY-(rect.top+rect.height/2);x+=cx*(1-k);y+=cy*(1-k);clamp();paint();},{passive:false});
    image.addEventListener('pointerdown',function(e){e.preventDefault();moved=false;image.setPointerCapture(e.pointerId);pointers.set(e.pointerId,{x:e.clientX,y:e.clientY});if(pointers.size===1)start={x:e.clientX,y:e.clientY,px:x,py:y};});
    image.addEventListener('pointermove',function(e){if(!pointers.has(e.pointerId))return;e.preventDefault();pointers.set(e.pointerId,{x:e.clientX,y:e.clientY});if(pointers.size===1&&start&&zoom>1){var dx=e.clientX-start.x,dy=e.clientY-start.y;if(Math.abs(dx)+Math.abs(dy)>3)moved=true;x=start.px+dx;y=start.py+dy;clamp();paint();}});
    function finish(e){pointers.delete(e.pointerId);if(pointers.size===0){start=null;if(moved){suppressClick=true;setTimeout(function(){suppressClick=false;},80);}}}
    image.addEventListener('pointerup',finish);image.addEventListener('pointercancel',finish);
    image.addEventListener('click',function(e){if(suppressClick){e.preventDefault();return;}zoom=zoom>1.01?1:2;x=0;y=0;paint();});
    document.addEventListener('keydown',function(e){if(overlay.hidden)return;if(e.key==='Escape')close();if(e.key==='+'||e.key==='='){zoom=Math.min(5,zoom+.25);paint();}if(e.key==='-'){zoom=Math.max(1,zoom-.25);if(zoom===1)x=y=0;clamp();paint();}});
  }
  function paint(){if(image){image.style.transform='translate3d('+x+'px,'+y+'px,0) scale('+zoom+')';image.classList.toggle('is-zoomed',zoom>1.01);}}
  function clamp(){if(!image||zoom<=1){x=0;y=0;return;}var stage=overlay.querySelector('.cp-image-viewer-stage');var maxX=Math.max(0,(image.clientWidth*zoom-stage.clientWidth)/2);var maxY=Math.max(0,(image.clientHeight*zoom-stage.clientHeight)/2);x=Math.max(-maxX,Math.min(maxX,x));y=Math.max(-maxY,Math.min(maxY,y));}
  function reset(){zoom=1;x=0;y=0;paint();}
  function open(src,alt){ensure();reset();image.src=src;image.alt=alt||'Görsel önizleme';overlay.hidden=false;document.body.classList.add('cp-image-viewer-open');}
  function close(){if(!overlay)return;overlay.hidden=true;document.body.classList.remove('cp-image-viewer-open');image.src='';pointers.clear();reset();}
  document.addEventListener('click',function(e){var target=e.target.closest('img[data-admin-image-viewer],img[data-upload-preview],img.cp-thumb');if(!target)return;e.preventDefault();e.stopPropagation();open(target.currentSrc||target.src,target.alt);});
})();

/* Pointer-tracked optical highlight for glass surfaces; touch input is unaffected. */
(function () {
  'use strict';
  document.addEventListener('pointermove', function (event) {
    if (event.pointerType === 'touch') return;
    var surface = event.target && event.target.closest
      ? event.target.closest('#cpApp .cp-card, #cpApp .cp-stat, #cpApp .cp-page-item, #cpApp .cp-note')
      : null;
    if (!surface) return;
    var rect = surface.getBoundingClientRect();
    if (!rect.width || !rect.height) return;
    surface.style.setProperty('--cp-pointer-x', ((event.clientX - rect.left) / rect.width * 100).toFixed(1) + '%');
    surface.style.setProperty('--cp-pointer-y', ((event.clientY - rect.top) / rect.height * 100).toFixed(1) + '%');
  }, { passive: true });
})();
