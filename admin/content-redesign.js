
(function(){
  'use strict';
  function makeWorkspaceTools(){
    var first=document.querySelector('.admin-body .admin-panel.active');
    if(!first || first.querySelector('.content-workspace-tools')) return;
    var tools=document.createElement('div');
    tools.className='content-workspace-tools';
    tools.innerHTML='<div class="tools-copy"><strong>İçerik çalışma alanı</strong><small>Alanları gerektiğinde açın; görsel ve belge bölümleri ayrı tutulur.</small></div><div class="workspace-actions"><button type="button" data-collapse-all>Tümünü kapat</button><button type="button" data-expand-all>Tümünü aç</button></div>';
    first.insertBefore(tools,first.firstElementChild);
  }
  function enhanceCard(card){
    if(!card || card.dataset.editorEnhanced==='1') return;
    card.dataset.editorEnhanced='1';
    var head=card.querySelector(':scope > .managed-card-header');
    if(!head) return;
    var btn=document.createElement('button');
    btn.type='button';
    btn.className='managed-collapse';
    btn.setAttribute('aria-label','Kaydı daralt');
    btn.textContent='⌃';
    btn.addEventListener('click',function(){
      var collapsed=card.classList.toggle('is-collapsed');
      btn.textContent=collapsed?'⌄':'⌃';
      btn.setAttribute('aria-label',collapsed?'Kaydı aç':'Kaydı daralt');
    });
    head.insertBefore(btn,head.querySelector('.managed-delete')||null);
  }
  function enhanceAssets(root){
    (root||document).querySelectorAll('.form-row[data-upload]').forEach(function(row){
      if(row.dataset.assetEnhanced==='1') return;
      row.dataset.assetEnhanced='1';
      row.classList.remove('form-row');
      row.classList.add('asset-field','single');
      var label=row.querySelector('.fld-label');
      var input=row.querySelector('[data-upload-target]');
      var controls=row.querySelector('.upload-controls');
      var preview=row.querySelector('[data-upload-preview]');
      var head=document.createElement('div'); head.className='asset-field-head';
      var kind=document.createElement('span'); kind.className='asset-kind'; kind.textContent='Görsel';
      if(label) head.appendChild(label);
      head.appendChild(kind);
      var body=document.createElement('div'); body.className='asset-field-body';
      var previewBox=document.createElement('div'); previewBox.className='asset-preview';
      if(preview && preview.src){
        previewBox.appendChild(preview);
      }else{
        previewBox.innerHTML='<span class="asset-preview-empty">Önizleme</span>';
      }
      var stack=document.createElement('div'); stack.className='asset-input-stack';
      if(input) stack.appendChild(input);
      var uploadLabel=controls&&controls.querySelector('.upload-btn');
      if(uploadLabel){
        uploadLabel.classList.remove('btn','btn-outline','btn-sm','upload-btn');
        uploadLabel.classList.add('asset-upload');
        stack.appendChild(uploadLabel);
      }
      var status=controls&&controls.querySelector('[data-upload-status]');
      if(status){status.classList.remove('upload-status');status.classList.add('asset-status');stack.appendChild(status);}
      body.appendChild(previewBox);body.appendChild(stack);
      row.innerHTML='';
      row.appendChild(head);row.appendChild(body);
    });
    (root||document).querySelectorAll('.form-row[data-append]').forEach(function(row){
      if(row.dataset.assetEnhanced==='1') return;
      row.dataset.assetEnhanced='1';
      row.classList.remove('form-row');row.classList.add('asset-field','multi');
      var label=row.querySelector('.fld-label'),target=row.querySelector('[data-append-target]'),controls=row.querySelector('.upload-controls');
      var head=document.createElement('div');head.className='asset-field-head';
      var kind=document.createElement('span');kind.className='asset-kind';kind.textContent='Görseller';
      if(label)head.appendChild(label);head.appendChild(kind);
      var body=document.createElement('div');body.className='asset-field-body';
      if(target)body.appendChild(target);
      var uploadRow=document.createElement('div');uploadRow.className='asset-upload-row';
      var uploadLabel=controls&&controls.querySelector('.upload-btn');
      if(uploadLabel){uploadLabel.classList.remove('btn','btn-outline','btn-sm','upload-btn');uploadLabel.classList.add('asset-upload');uploadRow.appendChild(uploadLabel);}
      var status=controls&&controls.querySelector('[data-append-status]');
      if(status){status.classList.remove('upload-status');status.classList.add('asset-status');uploadRow.appendChild(status);}
      body.appendChild(uploadRow);row.innerHTML='';row.appendChild(head);row.appendChild(body);
    });
    (root||document).querySelectorAll('.form-row[data-docs]').forEach(function(row){
      if(row.dataset.assetEnhanced==='1') return;
      row.dataset.assetEnhanced='1';
      row.classList.remove('form-row');row.classList.add('resource-field');
      var label=row.querySelector('.fld-label'),list=row.querySelector('[data-docs-list]'),controls=row.querySelector('.upload-controls');
      var head=document.createElement('div');head.className='asset-field-head';
      var kind=document.createElement('span');kind.className='asset-kind';kind.textContent='Belgeler';
      if(label)head.appendChild(label);head.appendChild(kind);
      var uploadRow=document.createElement('div');uploadRow.className='asset-upload-row';
      var uploadLabel=controls&&controls.querySelector('.upload-btn');
      if(uploadLabel){uploadLabel.classList.remove('btn','btn-outline','btn-sm','upload-btn');uploadLabel.classList.add('asset-upload');uploadRow.appendChild(uploadLabel);}
      var status=controls&&controls.querySelector('[data-docs-status]');
      if(status){status.classList.remove('upload-status');status.classList.add('asset-status');uploadRow.appendChild(status);}
      row.innerHTML='';row.appendChild(head);
      if(list)row.appendChild(list);
      row.appendChild(uploadRow);
    });
  }
  function enhanceResources(root){
    (root||document).querySelectorAll('.form-row').forEach(function(row){
      if(row.dataset.resourceEnhanced==='1'||row.matches('[data-upload],[data-append],[data-docs]'))return;
      var ta=row.querySelector('textarea[name*="_videos"],textarea[name*="_locations"],textarea[name*="_links"]');
      if(!ta)return;
      row.dataset.resourceEnhanced='1';row.classList.add('resource-field');
    });
  }
  function scan(){
    document.querySelectorAll('.admin-body .managed-item').forEach(enhanceCard);
    enhanceAssets(document);enhanceResources(document);
    makeWorkspaceTools();
  }
  scan();
  var observer=new MutationObserver(function(ms){
    ms.forEach(function(m){m.addedNodes.forEach(function(n){if(n.nodeType===1)scan();});});
  });
  observer.observe(document.body,{childList:true,subtree:true});
  document.addEventListener('click',function(e){
    var b=e.target.closest('[data-collapse-all]');
    if(b){
      document.querySelectorAll('.admin-body .admin-panel.active .managed-item').forEach(function(card){
        card.classList.add('is-collapsed');
        var c=card.querySelector('.managed-collapse');if(c)c.textContent='⌄';
      });
    }
    var x=e.target.closest('[data-expand-all]');
    if(x){
      document.querySelectorAll('.admin-body .admin-panel.active .managed-item').forEach(function(card){
        card.classList.remove('is-collapsed');
        var c=card.querySelector('.managed-collapse');if(c)c.textContent='⌃';
      });
    }
  });
})();
