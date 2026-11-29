/* Umut Sarıarslan — site etkileşimleri */
(function () {
  'use strict';

  var body = document.body;
  var header = document.getElementById('siteHeader');

  /* ---------- Header ---------- */
  if (header && !header.classList.contains('solid')) {
    var onScroll = function () {
      header.classList.toggle('scrolled', (window.scrollY || 0) > 24);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* ---------- Site araması ---------- */
  var searchToggle = document.getElementById('siteSearchToggle');
  var mobileSearchToggle = document.getElementById('mobileSiteSearchToggle');
  var searchPanel = document.getElementById('siteSearchPanel');
  var searchInput = document.getElementById('siteSearchInput');
  var searchResults = document.getElementById('siteSearchResults');
  var searchClose = document.getElementById('siteSearchClose');
  var searchTimer = null;
  var searchEndpoint = searchPanel ? (searchPanel.getAttribute('data-search-endpoint') || 'search_api.php') : 'search_api.php';

  if (searchPanel && searchPanel.parentElement !== body) body.appendChild(searchPanel);

  function searchOpen() {
    if (!searchPanel) return;
    searchPanel.classList.add('open');
    searchPanel.setAttribute('aria-hidden', 'false');
    body.classList.add('search-open');
    if (searchToggle) searchToggle.setAttribute('aria-expanded', 'true');
    window.setTimeout(function () { if (searchInput) searchInput.focus(); }, 60);
  }

  function searchClosePanel() {
    if (!searchPanel) return;
    searchPanel.classList.remove('open');
    searchPanel.setAttribute('aria-hidden', 'true');
    body.classList.remove('search-open');
    if (searchToggle) searchToggle.setAttribute('aria-expanded', 'false');
  }

  function escHtml(v) {
    return String(v == null ? '' : v).replace(/[&<>'"]/g, function (c) {
      return ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', "'":'&#39;', '"':'&quot;' })[c];
    });
  }

  function renderSearchResults(data) {
    if (!searchResults) return;
    var rows = data && Array.isArray(data.results) ? data.results.slice(0, 12) : [];
    if (!data || !data.query) {
      searchResults.innerHTML = '<div class="site-search-empty">Aramaya başlamak için bir kelime yazın.</div>';
      return;
    }
    if (!rows.length) {
      searchResults.innerHTML = '<div class="site-search-empty"><strong>Sonuç bulunamadı.</strong>&nbsp;“' + escHtml(data.query) + '” için eşleşme yok.</div>';
      return;
    }
    searchResults.innerHTML = rows.map(function (r) {
      var title = escHtml(r.title || 'İçerik');
      var label = escHtml(r.label || 'İçerik');
      var excerpt = escHtml(String(r.excerpt || '').replace(/\s+/g, ' ').slice(0, 180));
      var url = escHtml(r.url || '#');
      var videoId = escHtml(r.video_id || '');
      var resultType = escHtml(r.type || '');
      return '<a class="site-search-result" href="' + url + '" data-result-type="' + resultType + '" data-video-id="' + videoId + '" data-focus-title="' + title + '">' +
        '<span class="site-search-result-label">' + label + '</span>' +
        '<strong>' + title + '</strong>' +
        (excerpt ? '<span>' + excerpt + '</span>' : '') +
        '<span class="site-search-result-arrow">↗</span>' +
      '</a>';
    }).join('');
  }

  function performSiteSearch() {
    if (!searchInput || !searchResults) return;
    var q = searchInput.value.trim();
    if (!q) { renderSearchResults({ query:'', results:[] }); return; }
    searchResults.innerHTML = '<div class="site-search-empty"><span class="search-loading-dot"></span>Aranıyor…</div>';
    var url = searchEndpoint + (searchEndpoint.indexOf('?') === -1 ? '?' : '&') + 'q=' + encodeURIComponent(q);
    fetch(url, {
      method:'GET',
      headers:{ 'Accept':'application/json', 'X-Requested-With':'XMLHttpRequest' },
      credentials:'same-origin',
      cache:'no-store'
    }).then(function (r) {
      if (!r.ok) throw new Error('HTTP ' + r.status);
      return r.text();
    }).then(function (text) {
      var data;
      try { data = JSON.parse(text); } catch (err) { throw new Error('Geçersiz JSON'); }
      if (!data || data.ok === false) throw new Error('Arama başarısız');
      if (!data.query) data.query = q;
      renderSearchResults(data);
    }).catch(function () {
      searchResults.innerHTML = '<div class="site-search-empty"><strong>Arama yapılamadı.</strong>&nbsp;Lütfen tekrar deneyin.</div>';
    });
  }

  function bindSearchToggle(el) {
    if (!el) return;
    el.addEventListener('click', function (e) {
      e.preventDefault();
      searchPanel && searchPanel.classList.contains('open') ? searchClosePanel() : searchOpen();
    });
  }
  bindSearchToggle(searchToggle);
  bindSearchToggle(mobileSearchToggle);
  if (searchClose) searchClose.addEventListener('click', searchClosePanel);

  if (searchInput) {
    searchInput.addEventListener('input', function () {
      window.clearTimeout(searchTimer);
      searchTimer = window.setTimeout(performSiteSearch, 120);
    });
    searchInput.addEventListener('compositionend', performSiteSearch);
    searchInput.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { e.preventDefault(); searchClosePanel(); return; }
      if (e.key === 'Enter') { e.preventDefault(); window.clearTimeout(searchTimer); performSiteSearch(); }
    });
  }

  function normalizeSearchText(value) {
    return String(value || '')
      .toLocaleLowerCase('tr-TR')
      .replace(/ı/g,'i').replace(/ş/g,'s').replace(/ğ/g,'g').replace(/ü/g,'u').replace(/ö/g,'o').replace(/ç/g,'c')
      .replace(/[^a-z0-9]+/g,' ')
      .trim();
  }

  function saveSearchFocus(href, title) {
    if (!href || !title) return;
    try {
      var u = new URL(href, window.location.href);
      sessionStorage.setItem('umutsariarslan_search_focus', JSON.stringify({
        path: u.pathname,
        title: title,
        ts: Date.now()
      }));
    } catch (ignore) {}
  }

  function handleSearchResultClick(e) {
    var result = e.target.closest('.site-search-result');
    if (!result) return;
    e.preventDefault();
    window.clearTimeout(searchTimer);
    var href = result.getAttribute('href') || '';
    var videoId = result.getAttribute('data-video-id') || '';
    var focusTitle = result.getAttribute('data-focus-title') || '';
    searchClosePanel();

    if (videoId) {
      openYoutubeModal(videoId, focusTitle || 'YouTube videosu');
      return;
    }
    saveSearchFocus(href, focusTitle);
    window.location.assign(href);
  }
  if (searchResults) {
    searchResults.addEventListener('pointerdown', function (e) {
      if (e.target.closest('.site-search-result')) window.clearTimeout(searchTimer);
    });
    searchResults.addEventListener('click', handleSearchResultClick);
  }
  document.addEventListener('click', function (e) {
    if (!searchPanel || !searchPanel.classList.contains('open')) return;
    if (e.target.closest('[data-site-search-close]')) { searchClosePanel(); return; }
    if (e.target.closest('.site-search-dialog')) return;
    if (searchToggle && searchToggle.contains(e.target)) return;
    if (mobileSearchToggle && mobileSearchToggle.contains(e.target)) return;
    searchClosePanel();
  });

  /* ---------- YouTube modal: sayfa bağımsız ---------- */
  var youtubeModal = null;
  var youtubeFrame = null;
  var youtubeExternal = null;
  var youtubeTitle = null;

  function ensureYoutubeModal() {
    if (youtubeModal) return;
    youtubeModal = document.getElementById('ytModal');
    if (youtubeModal) {
      youtubeFrame = document.getElementById('ytFrame');
      youtubeExternal = document.getElementById('ytModalExternal');
      youtubeTitle = document.getElementById('ytModalTitle');
      var existingClose = document.getElementById('ytModalClose');
      if (existingClose) existingClose.addEventListener('click', closeYoutubeModal);
      youtubeModal.addEventListener('click', function (e) {
        if (e.target === youtubeModal) closeYoutubeModal();
      });
      return;
    }
    youtubeModal = document.createElement('div');
    youtubeModal.className = 'yt-modal';
    youtubeModal.id = 'ytModal';
    youtubeModal.setAttribute('role','dialog');
    youtubeModal.setAttribute('aria-modal','true');
    youtubeModal.setAttribute('aria-hidden','true');
    youtubeModal.innerHTML =
      '<div class="yt-modal-inner">' +
        '<div class="yt-modal-topbar">' +
          '<div class="yt-modal-title" id="ytModalTitle">YouTube videosu</div>' +
          '<div class="yt-modal-actions">' +
            '<a id="ytModalExternal" href="#" target="_blank" rel="noopener noreferrer">YouTube\'da Aç ↗</a>' +
            '<button type="button" id="ytModalClose">Kapat</button>' +
          '</div>' +
        '</div>' +
        '<div class="yt-frame" id="ytFrame"></div>' +
      '</div>';
    document.body.appendChild(youtubeModal);
    youtubeFrame = document.getElementById('ytFrame');
    youtubeExternal = document.getElementById('ytModalExternal');
    youtubeTitle = document.getElementById('ytModalTitle');
    document.getElementById('ytModalClose').addEventListener('click', closeYoutubeModal);
    youtubeModal.addEventListener('click', function (e) {
      if (e.target === youtubeModal) closeYoutubeModal();
    });
  }

  function openYoutubeModal(videoId, title) {
    if (!videoId) return;
    ensureYoutubeModal();
    if (!youtubeModal || !youtubeFrame) return;
    var host = 'ht' + 'tps://www.' + 'youtube-nocookie' + '.com';
    var watch = 'ht' + 'tps://www.youtube.com/watch?v=' + encodeURIComponent(videoId);
    youtubeFrame.innerHTML = '<iframe src="' + host + '/embed/' + encodeURIComponent(videoId) + '?autoplay=1&rel=0" title="' + escHtml(title || 'YouTube videosu') + '" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>';
    if (youtubeTitle) youtubeTitle.textContent = title || 'YouTube videosu';
    if (youtubeExternal) youtubeExternal.href = watch;
    youtubeModal.classList.add('open');
    youtubeModal.setAttribute('aria-hidden','false');
    body.classList.add('nav-open');
  }

  function closeYoutubeModal() {
    if (!youtubeModal) return;
    youtubeModal.classList.remove('open');
    youtubeModal.setAttribute('aria-hidden','true');
    if (youtubeFrame) youtubeFrame.innerHTML = '';
    body.classList.remove('nav-open');
  }

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented) return;
    var trigger = e.target.closest('[data-video-id]');
    if (!trigger) return;
    if (trigger.classList.contains('site-search-result')) return;
    e.preventDefault();
    openYoutubeModal(trigger.getAttribute('data-video-id') || '', trigger.getAttribute('data-video-title') || 'YouTube videosu');
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeYoutubeModal(); closeLightbox(); } });

  var initialOpenVideo = new URLSearchParams(window.location.search).get('open_video');
  if (initialOpenVideo) window.setTimeout(function () { openYoutubeModal(initialOpenVideo, 'YouTube videosu'); }, 160);

  /* ---------- Ana sayfa YouTube: aşağı indikçe batch aç ---------- */
  var youtubeGrid = document.querySelector('[data-youtube-grid]');
  var youtubeCue = document.querySelector('[data-youtube-cue]');
  if (youtubeGrid) {
    var youtubeBatch = parseInt(youtubeGrid.getAttribute('data-youtube-batch') || '6', 10);
    if (!isFinite(youtubeBatch) || youtubeBatch < 1) youtubeBatch = 6;
    var youtubeLazyCards = Array.prototype.slice.call(youtubeGrid.querySelectorAll('.youtube-lazy-card[hidden]'));
    var youtubeLoaded = 0;
    var youtubeBusy = false;
    function revealYoutubeBatch() {
      if (youtubeBusy || youtubeLoaded >= youtubeLazyCards.length) return;
      youtubeBusy = true;
      if (youtubeCue) youtubeCue.classList.add('is-loading');
      window.setTimeout(function () {
        var next = youtubeLazyCards.slice(youtubeLoaded, youtubeLoaded + youtubeBatch);
        next.forEach(function (card, idx) {
          card.hidden = false;
          card.style.animationDelay = Math.min(idx * 70, 420) + 'ms';
          card.classList.add('youtube-lazy-in');
        });
        youtubeLoaded += next.length;
        if (youtubeLoaded >= youtubeLazyCards.length) {
          if (youtubeCue) {
            youtubeCue.style.opacity = '0';
            youtubeCue.style.transform = 'translateY(6px)';
            window.setTimeout(function () { if (youtubeCue) youtubeCue.remove(); }, 320);
          }
        } else if (youtubeCue) youtubeCue.classList.remove('is-loading');
        youtubeBusy = false;
      }, 140);
    }
    if (youtubeLazyCards.length && youtubeCue && 'IntersectionObserver' in window) {
      var youtubeMoreObserver = new IntersectionObserver(function (entries) {
        if (entries[0] && entries[0].isIntersecting) revealYoutubeBatch();
      }, { rootMargin: '0px 0px 280px 0px' });
      youtubeMoreObserver.observe(youtubeCue);
    } else if (youtubeLazyCards.length) {
      youtubeLazyCards.forEach(function (card) { card.hidden = false; card.classList.add('youtube-lazy-in'); });
      youtubeLoaded = youtubeLazyCards.length;
      if (youtubeCue) youtubeCue.remove();
    } else if (youtubeCue) youtubeCue.remove();
  }

  /* ---------- Genel slaytlar ---------- */
  document.querySelectorAll('[data-slider]').forEach(function(slider) {
    var track = slider.querySelector('[data-slider-track], .highlight-slider-track, .about-showcase-slider-track');
    if (!track) return;
    var slides = Array.from(track.querySelectorAll('[data-slider-slide], .highlight-slider-slide, .about-showcase-image-slide'));
    if (!slides.length) return;
    var autoplay = parseInt(slider.getAttribute('data-autoplay') || '5000', 10);
    if (!Number.isFinite(autoplay) || autoplay < 1000) autoplay = 5000;
    var current = 0, timer = null, raf = null, startedAt = 0, paused = false;
    var dots = Array.from(slider.querySelectorAll('[data-slider-dot]'));
    var progress = slider.querySelector('[data-slider-progress] span');
    function setProgress(v){ if(progress) progress.style.width=Math.max(0,Math.min(100,v))+'%'; }
    function stop(){ if(timer){clearTimeout(timer);timer=null;} if(raf){cancelAnimationFrame(raf);raf=null;} }
    function tick(now){
      if(paused || document.hidden) return;
      var p=Math.min(1,Math.max(0,(now-startedAt)/autoplay));
      setProgress(p*100);
      if(p>=1){ goTo(current+1,false); return; }
      raf=requestAnimationFrame(tick);
    }
    function schedule(){
      stop();
      if(paused || slides.length<2 || document.hidden){ setProgress(0); return; }
      startedAt=performance.now();
      setProgress(0);
      raf=requestAnimationFrame(tick);
    }
    function goTo(index, instant){
      current=(index+slides.length)%slides.length;
      track.style.transition=instant?'none':'';
      track.style.transform='translateX(-'+(current*100)+'%)';
      if(instant) requestAnimationFrame(function(){track.style.transition='';});
      dots.forEach(function(dot,i){dot.classList.toggle('is-active',i===current);});
      schedule();
    }
    function pause(){ if(paused) return; paused=true; if(raf){cancelAnimationFrame(raf);raf=null;} if(timer){clearTimeout(timer);timer=null;} }
    function resume(){ if(!paused) return; paused=false; schedule(); }
    var prev=slider.querySelector('[data-slider-prev], .highlight-slider-arrow.prev, .about-showcase-slider-arrow.prev');
    var next=slider.querySelector('[data-slider-next], .highlight-slider-arrow.next, .about-showcase-slider-arrow.next');
    if(prev) prev.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();goTo(current-1,false);});
    if(next) next.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();goTo(current+1,false);});
    dots.forEach(function(dot){dot.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();goTo(parseInt(dot.getAttribute('data-slider-dot')||'0',10),false);});});
    slider.addEventListener('mouseenter',pause); slider.addEventListener('mouseleave',resume);
    slider.addEventListener('focusin',pause); slider.addEventListener('focusout',function(e){if(!slider.contains(e.relatedTarget))resume();});
    var x0=null;
    slider.addEventListener('touchstart',function(e){pause(); if(e.touches[0])x0=e.touches[0].clientX;},{passive:true});
    slider.addEventListener('touchend',function(e){var dx=(x0!=null&&e.changedTouches[0])?e.changedTouches[0].clientX-x0:0;x0=null;if(Math.abs(dx)>45)goTo(current+(dx<0?1:-1),false);else resume();},{passive:true});
    document.addEventListener('visibilitychange',function(){if(document.hidden)pause();else resume();});
    goTo(0,true);
    paused=false; schedule();
  });

  /* ---------- Öne çıkan Hakkımda carousel ---------- */
  document.querySelectorAll('[data-about-showcase]').forEach(function(showcase){
    var track=showcase.querySelector('.about-featured-track');
    var slides=track?Array.from(track.querySelectorAll('[data-about-slide]')):[];
    if(!track||slides.length<1) return;
    var dots=Array.from(document.querySelectorAll('[data-about-dot]'));
    var current=0, timer=null, raf=null, startedAt=0, paused=false, autoplay=parseInt(showcase.getAttribute('data-autoplay')||'6500',10);
    if(!Number.isFinite(autoplay)||autoplay<1500) autoplay=6500;
    var progress=showcase.querySelector('[data-about-progress] span');
    var currentEl=document.querySelector('[data-about-current]');
    function setProgress(v){if(progress)progress.style.width=Math.max(0,Math.min(100,v))+'%';}
    function stop(){if(timer){clearTimeout(timer);timer=null;}if(raf){cancelAnimationFrame(raf);raf=null;}}
    function render(){track.style.transform='translateX(-'+(current*100)+'%)';slides.forEach(function(s,i){s.classList.toggle('is-active',i===current);});dots.forEach(function(d,i){d.classList.toggle('is-active',i===current);});if(currentEl)currentEl.textContent=String(current+1).padStart(2,'0');}
    function frame(now){if(paused||document.hidden)return;var p=Math.min(1,(now-startedAt)/autoplay);setProgress(p*100);if(p>=1){current=(current+1)%slides.length;render();schedule();return;}raf=requestAnimationFrame(frame);}
    function schedule(){stop();if(paused||slides.length<2||document.hidden){setProgress(0);return;}startedAt=performance.now();setProgress(0);raf=requestAnimationFrame(frame);}
    function go(i){current=(i+slides.length)%slides.length;render();schedule();}
    function pause(){paused=true;stop();}
    function resume(){paused=false;schedule();}
    var prev=showcase.parentElement.querySelector('[data-about-prev]'), next=showcase.parentElement.querySelector('[data-about-next]');
    if(prev)prev.addEventListener('click',function(){go(current-1);});
    if(next)next.addEventListener('click',function(){go(current+1);});
    dots.forEach(function(d){d.addEventListener('click',function(){go(parseInt(d.getAttribute('data-about-dot')||'0',10));});});
    showcase.parentElement.addEventListener('mouseenter',pause);showcase.parentElement.addEventListener('mouseleave',resume);showcase.parentElement.addEventListener('focusin',pause);showcase.parentElement.addEventListener('focusout',function(e){if(!showcase.parentElement.contains(e.relatedTarget))resume();});
    var x0=null;showcase.addEventListener('touchstart',function(e){pause();if(e.touches[0])x0=e.touches[0].clientX;},{passive:true});showcase.addEventListener('touchend',function(e){var dx=(x0!=null&&e.changedTouches[0])?e.changedTouches[0].clientX-x0:0;x0=null;if(Math.abs(dx)>45)go(current+(dx<0?1:-1));else resume();},{passive:true});
    document.addEventListener('visibilitychange',function(){if(document.hidden)pause();else resume();});
    render();paused=false;schedule();
  });

  /* ---------- Video carousel ---------- */
  document.querySelectorAll('[data-video-carousel]').forEach(function(carousel){
    var track=carousel.querySelector('.media-video-track');var slides=track?Array.from(track.querySelectorAll('.media-video-slide')):[];
    if(!track||slides.length<2){return;}
    var current=0,paused=false,raf=null,startedAt=0,autoplay=parseInt(carousel.getAttribute('data-autoplay')||'5000',10);if(!Number.isFinite(autoplay)||autoplay<1500)autoplay=5000;
    var dots=Array.from(carousel.querySelectorAll('[data-video-dot]')),progress=carousel.querySelector('[data-video-progress] span');
    function setProgress(v){if(progress)progress.style.width=Math.max(0,Math.min(100,v))+'%';}
    function stop(){if(raf){cancelAnimationFrame(raf);raf=null;}}
    function render(){track.style.transform='translateX(-'+(current*100)+'%)';slides.forEach(function(s,i){s.classList.toggle('is-active',i===current);});dots.forEach(function(d,i){d.classList.toggle('is-active',i===current);});}
    function frame(now){if(paused||document.hidden)return;var p=Math.min(1,(now-startedAt)/autoplay);setProgress(p*100);if(p>=1){current=(current+1)%slides.length;render();schedule();return;}raf=requestAnimationFrame(frame);}
    function schedule(){stop();if(paused||document.hidden){setProgress(0);return;}startedAt=performance.now();setProgress(0);raf=requestAnimationFrame(frame);}
    function go(i){current=(i+slides.length)%slides.length;render();schedule();}
    var prev=carousel.querySelector('[data-video-prev]'),next=carousel.querySelector('[data-video-next]');
    if(prev)prev.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();go(current-1);});
    if(next)next.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();go(current+1);});
    [prev,next].forEach(function(btn){if(btn)btn.addEventListener('keydown',function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();btn.click();}});});
    dots.forEach(function(d){d.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();go(parseInt(d.getAttribute('data-video-dot')||'0',10));});});
    carousel.addEventListener('mouseenter',function(){paused=true;stop();});carousel.addEventListener('mouseleave',function(){paused=false;schedule();});
    var x0=null;carousel.addEventListener('touchstart',function(e){paused=true;stop();if(e.touches[0])x0=e.touches[0].clientX;},{passive:true});carousel.addEventListener('touchend',function(e){var dx=(x0!=null&&e.changedTouches[0])?e.changedTouches[0].clientX-x0:0;x0=null;if(Math.abs(dx)>45)go(current+(dx<0?1:-1));else{paused=false;schedule();}},{passive:true});
    document.addEventListener('visibilitychange',function(){if(document.hidden){paused=true;stop();}else{paused=false;schedule();}});
    render();schedule();
  });

  // ========================= Lightbox =========================
(function() {
  var root=null, stage=null, image=null, closeBtn=null, prevBtn=null, nextBtn=null, countEl=null, zoomResetBtn=null;
  var group=[],index=0,zoom=1,panX=0,panY=0,dragging=false,dragMoved=false,suppressClick=false;
  var pointers=new Map(),startX=0,startY=0,startPanX=0,startPanY=0,pinchStartDist=0,pinchStartZoom=1,pinchStartMidX=0,pinchStartMidY=0,pinchStartPanX=0,pinchStartPanY=0,pinching=false;
  function ensure(){
    if(root)return;
    root=document.createElement('div');root.className='lightbox-overlay';
    root.innerHTML='<div class="lightbox-backdrop" data-lightbox-close></div><div class="lightbox-stage" role="dialog" aria-modal="true" aria-label="Görsel galerisi">'
      +'<button type="button" class="lightbox-zoom-reset" aria-label="Yakınlaştırmayı sıfırla" title="Yakınlaştırmayı sıfırla">'+svgIcon('search-minus')+'</button>'
      +'<button type="button" class="lightbox-close" aria-label="Kapat">'+svgIcon('x')+'</button>'
      +'<button type="button" class="lightbox-nav lightbox-prev" aria-label="Önceki görsel">'+svgIcon('chevron-left')+'</button>'
      +'<img class="lightbox-image" alt="" draggable="false">'
      +'<button type="button" class="lightbox-nav lightbox-next" aria-label="Sonraki görsel">'+svgIcon('chevron-right')+'</button>'
      +'<div class="lightbox-count" aria-live="polite"></div><span class="lightbox-hint">Tekerlek / çift dokunma: yakınlaştır · Sürükle: fotoğraf üzerinde gezin</span></div>';
    document.body.appendChild(root);stage=root.querySelector('.lightbox-stage');image=root.querySelector('.lightbox-image');
    closeBtn=root.querySelector('.lightbox-close');prevBtn=root.querySelector('.lightbox-prev');nextBtn=root.querySelector('.lightbox-next');countEl=root.querySelector('.lightbox-count');zoomResetBtn=root.querySelector('.lightbox-zoom-reset');
    image.draggable=false;image.setAttribute('draggable','false');
    closeBtn.addEventListener('click',close);zoomResetBtn.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();resetZoom();});
    prevBtn.addEventListener('click',function(e){e.preventDefault();show(index-1);});nextBtn.addEventListener('click',function(e){e.preventDefault();show(index+1);});
    root.querySelector('[data-lightbox-close]').addEventListener('click',close);
    image.addEventListener('dragstart',function(e){e.preventDefault();});
    image.addEventListener('wheel',function(e){
      e.preventDefault();var rect=image.getBoundingClientRect(),old=zoom;zoom=Math.max(1,Math.min(5,zoom+(e.deltaY<0?.22:-.22)));
      var factor=zoom/old,cx=e.clientX-(rect.left+rect.width/2),cy=e.clientY-(rect.top+rect.height/2);
      panX+=cx*(1-factor);panY+=cy*(1-factor);clampPan();applyTransform();
    },{passive:false});
    image.addEventListener('pointerdown',function(e){
      e.preventDefault();image.setPointerCapture(e.pointerId);pointers.set(e.pointerId,{clientX:e.clientX,clientY:e.clientY});
      if(pointers.size===1){dragging=zoom>1.01;dragMoved=false;startX=e.clientX;startY=e.clientY;startPanX=panX;startPanY=panY;}
      if(pointers.size===2){dragging=false;pinching=true;dragMoved=true;var pts=Array.from(pointers.values());pinchStartDist=pointDistance(pts[0],pts[1]);pinchStartZoom=zoom;pinchStartPanX=panX;pinchStartPanY=panY;pinchStartMidX=(pts[0].clientX+pts[1].clientX)/2;pinchStartMidY=(pts[0].clientY+pts[1].clientY)/2;}
    });
    image.addEventListener('pointermove',function(e){
      if(!pointers.has(e.pointerId))return;e.preventDefault();pointers.set(e.pointerId,{clientX:e.clientX,clientY:e.clientY});
      if(pointers.size===2){var pts=Array.from(pointers.values()),dist=pointDistance(pts[0],pts[1]),midX=(pts[0].clientX+pts[1].clientX)/2,midY=(pts[0].clientY+pts[1].clientY)/2;if(pinchStartDist>0){var stageRect=stage.getBoundingClientRect(),factor=Math.max(1,Math.min(5,pinchStartZoom*(dist/pinchStartDist)))/pinchStartZoom,cx=pinchStartMidX-(stageRect.left+stageRect.width/2),cy=pinchStartMidY-(stageRect.top+stageRect.height/2),nx=midX-(stageRect.left+stageRect.width/2),ny=midY-(stageRect.top+stageRect.height/2);zoom=Math.max(1,Math.min(5,pinchStartZoom*(dist/pinchStartDist)));panX=pinchStartPanX*factor+nx-factor*cx;panY=pinchStartPanY*factor+ny-factor*cy;dragMoved=true;clampPan();applyTransform();}return;}
      if(pointers.size===1){var dx=e.clientX-startX,dy=e.clientY-startY;if(Math.abs(dx)+Math.abs(dy)>4)dragMoved=true;if(dragging){panX=startPanX+dx;panY=startPanY+dy;clampPan();applyTransform();}}
    });
    function endPointer(e){
      var wasSingle=pointers.size===1,wasPinching=pinching,dx=e.clientX-startX,dy=e.clientY-startY;
      pointers.delete(e.pointerId);
      if(pointers.size===0){dragging=false;if(!wasPinching&&wasSingle&&zoom<=1.01&&group.length>1&&Math.abs(dx)>55&&Math.abs(dx)>Math.abs(dy)*1.15){show(index+(dx<0?1:-1));suppressClick=true;setTimeout(function(){suppressClick=false;},120);}else if(dragMoved){suppressClick=true;setTimeout(function(){suppressClick=false;},120);}pinching=false;dragMoved=false;applyTransform();}
    }
    image.addEventListener('pointerup',endPointer);image.addEventListener('pointercancel',endPointer);
    image.addEventListener('click',function(e){if(suppressClick||dragMoved){e.preventDefault();dragMoved=false;return;}e.preventDefault();zoom=zoom>1.01?1:2.15;panX=0;panY=0;clampPan();applyTransform();});
    image.addEventListener('dblclick',function(e){e.preventDefault();zoom=zoom>1.01?1:2.8;panX=0;panY=0;clampPan();applyTransform();});
  }
  function svgIcon(name){var paths={'x':'<path d="M6 6l12 12M18 6L6 18"/>','chevron-left':'<path d="M15 18l-6-6 6-6"/>','chevron-right':'<path d="M9 6l6 6-6 6"/>','search-minus':'<circle cx="11" cy="11" r="6"/><path d="M20 20l-4.2-4.2M8.5 11h5"/>'};return '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'+paths[name]+'</svg>';}
  function collect(trigger){var wrap=trigger.closest('[data-gallery]')||trigger.closest('[data-slider]');if(!wrap)return[trigger];var all=Array.from(wrap.querySelectorAll('[data-lightbox]'));return all.length?all:[trigger];}
  function applyTransform(){if(!image)return;image.style.transform='translate3d('+panX+'px,'+panY+'px,0) scale('+zoom+')';image.classList.toggle('is-zoomed',zoom>1.01);image.classList.toggle('is-dragging',dragging);}
  function resetZoom(){zoom=1;panX=0;panY=0;dragging=false;dragMoved=false;pinching=false;pointers.clear();applyTransform();}
  function clampPan(){if(!image||!stage||zoom<=1){panX=0;panY=0;return;}var maxX=Math.max(0,(image.clientWidth*zoom-stage.clientWidth)/2),maxY=Math.max(0,(image.clientHeight*zoom-stage.clientHeight)/2);panX=Math.max(-maxX,Math.min(maxX,panX));panY=Math.max(-maxY,Math.min(maxY,panY));}
  function pointDistance(a,b){return Math.hypot(a.clientX-b.clientX,a.clientY-b.clientY);}
  function show(i){if(!group.length)return;index=(i+group.length)%group.length;var trigger=group[index];var src=trigger.getAttribute('data-lightbox')||trigger.querySelector('img')?.getAttribute('src')||'';if(!src)return;var thumb=trigger.querySelector('img');resetZoom();image.src=src;image.alt=trigger.getAttribute('aria-label')||(thumb?thumb.alt:'');countEl.textContent=group.length>1?(index+1)+' / '+group.length:'';var multi=group.length>1;prevBtn.hidden=!multi;nextBtn.hidden=!multi;countEl.hidden=!multi;}
  function open(trigger){ensure();group=collect(trigger);index=Math.max(0,group.indexOf(trigger));show(index);root.classList.add('open');document.body.classList.add('lightbox-open');closeBtn.focus();}
  function close(){if(!root)return;root.classList.remove('open');document.body.classList.remove('lightbox-open');if(image){image.src='';resetZoom();}}
  document.addEventListener('click',function(e){if(root&&root.classList.contains('open')){var inside=e.target.closest('.lightbox-image,.lightbox-close,.lightbox-nav,.lightbox-count,.lightbox-zoom-reset,.lightbox-hint');if(!inside){close();return;}}var trigger=e.target.closest('[data-lightbox]');if(!trigger)return;e.preventDefault();e.stopPropagation();open(trigger);});
  document.addEventListener('dragstart',function(e){if(root&&root.classList.contains('open')&&e.target.closest('.lightbox-image'))e.preventDefault();});
  document.addEventListener('keydown',function(e){if((e.key==='Enter'||e.key===' ')&&e.target.closest('[data-lightbox]')){e.preventDefault();open(e.target.closest('[data-lightbox]'));return;}if(!root||!root.classList.contains('open'))return;if(e.key==='Escape')close();else if(e.key==='ArrowLeft'&&group.length>1)show(index-1);else if(e.key==='ArrowRight'&&group.length>1)show(index+1);else if(e.key==='+'||e.key==='='){zoom=Math.min(5,zoom+.25);clampPan();applyTransform();}else if(e.key==='-'){zoom=Math.max(1,zoom-.25);clampPan();applyTransform();}});
})();
  /* ---------- Hakkımda biyografi aç/kapat ---------- */
  document.querySelectorAll('[data-about-story-toggle]').forEach(function(btn){
    var card = btn.closest('.about-v1-biography');
    if (!card) return;
    var body = card.querySelector('.about-v1-biography-body');
    if (!body) return;
    btn.addEventListener('click', function(){
      var open = card.classList.toggle('is-expanded');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });

  /* ---------- Devamını Oku ---------- */
  function initCollapsibles() {
    document.querySelectorAll('[data-collapsible]').forEach(function (wrap) {
      var content = wrap.querySelector('.rich-collapsible-body');
      var button = wrap.querySelector('[data-collapsible-toggle]');
      if (!content || !button) return;
      if (wrap.classList.contains('is-open')) return;
      var needsToggle = content.scrollHeight > content.clientHeight + 12;
      button.hidden = !needsToggle;
      if (!needsToggle) wrap.classList.add('short-content');
    });
  }
  document.querySelectorAll('[data-collapsible-toggle]').forEach(function (button) {
    button.addEventListener('click', function () {
      var wrap = button.closest('[data-collapsible]');
      if (!wrap) return;
      var open = wrap.classList.toggle('is-open');
      button.innerHTML = open ? 'Küçült <span aria-hidden="true">↑</span>' : 'Devamını Oku <span aria-hidden="true">↓</span>';
    });
  });
  initCollapsibles();
  window.addEventListener('load', initCollapsibles, { once:true });
  var resizeTimer = null;
  window.addEventListener('resize', function () {
    window.clearTimeout(resizeTimer);
    resizeTimer = window.setTimeout(initCollapsibles, 160);
  }, { passive:true });

  /* ---------- Görünürlük animasyonları ---------- */
  var reveals = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && reveals.length) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('in');
          io.unobserve(entry.target);
        }
      });
    }, { rootMargin:'0px 0px -42px 0px' });
    reveals.forEach(function (el) { io.observe(el); });
  } else {
    reveals.forEach(function (el) { el.classList.add('in'); });
  }

  /* ---------- Arama sonucundan seçilen hedefi ortala ---------- */
  function applySearchFocus() {
    var stored = null;
    try { stored = JSON.parse(sessionStorage.getItem('umutsariarslan_search_focus') || 'null'); } catch (ignore) {}
    if (!stored || !stored.path || !stored.title) return;
    var currentPath = window.location.pathname.replace(/\/+$/, '') || '/';
    var storedPath = String(stored.path).replace(/\/+$/, '') || '/';
    if (currentPath !== storedPath) return;
    if (stored.ts && Date.now() - Number(stored.ts) > 15000) { try { sessionStorage.removeItem('umutsariarslan_search_focus'); } catch (ignore2) {} return; }

    var needle = normalizeSearchText(stored.title);
    var selectors = ['.work-title','.project-title','.event-body h3','.academic-title','.video-body h3','.highlight-card h3','.card-premium h2','.card-premium h3'];
    var nodes = [];
    selectors.forEach(function (selector) { document.querySelectorAll(selector).forEach(function (node) { nodes.push(node); }); });
    var title = null;
    nodes.some(function (node) {
      var text = normalizeSearchText(node.textContent || '');
      if (text === needle || text.indexOf(needle) !== -1) { title = node; return true; }
      return false;
    });
    if (!title) return;

    var target = title.closest('.card-premium') || title.closest('article') || title.parentElement;
    target.classList.add('in','search-focus-pulse');
    title.classList.add('search-focus-title');
    window.setTimeout(function () {
      var top = title.getBoundingClientRect().top + window.scrollY - (window.innerHeight * .5) + (title.offsetHeight * .5);
      window.scrollTo({ top: Math.max(0, top), behavior:'smooth' });
    }, 80);
    window.setTimeout(function () {
      target.classList.remove('search-focus-pulse');
      title.classList.remove('search-focus-title');
    }, 5600);
    try { sessionStorage.removeItem('umutsariarslan_search_focus'); } catch (ignore3) {}
  }
  window.setTimeout(applySearchFocus, 90);
  window.setTimeout(applySearchFocus, 450);
  window.addEventListener('load', applySearchFocus, { once:true });

  /* YouTube kapakları bozuksa kartın görünümünü koru. */
  document.querySelectorAll('img[data-youtube-thumb]').forEach(function (img) {
    img.addEventListener('error', function () { img.style.opacity = '.15'; }, { once:true });
  });
})();
