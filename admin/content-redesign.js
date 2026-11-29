(function () {
  'use strict';

  const root = document.querySelector('.admin-body');
  if (!root || root.dataset.v10Ready === '1') return;
  root.dataset.v10Ready = '1';

  function first(root, selectors) {
    for (const selector of selectors) {
      const found = root.querySelector(selector);
      if (found) return found;
    }
    return null;
  }

  function addCollapseControl(card) {
    if (card.dataset.editorEnhanced === '1') return;
    const head = card.querySelector(':scope > .managed-card-header');
    if (!head) return;

    card.dataset.editorEnhanced = '1';
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'managed-collapse';
    button.textContent = '−';
    button.setAttribute('aria-label', 'Kaydı daralt');
    button.setAttribute('aria-expanded', 'true');
    button.addEventListener('click', function () {
      const collapsed = card.classList.toggle('is-collapsed');
      button.textContent = collapsed ? '+' : '−';
      button.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
      button.setAttribute('aria-label', collapsed ? 'Kaydı genişlet' : 'Kaydı daralt');
    });
    head.insertBefore(button, head.querySelector('.managed-delete') || null);
  }

  function buildWorkspaceTools() {
    root.querySelectorAll('.admin-panel').forEach(function (panel) {
      if (panel.querySelector('.content-workspace-tools')) return;

      const tools = document.createElement('div');
      tools.className = 'content-workspace-tools';
      const copy = document.createElement('div');
      copy.className = 'tools-copy';
      copy.innerHTML = '<strong>İçerik çalışma alanı</strong><small>Uzun kayıtları daraltın; görsel ve belge alanlarını ayrı yönetin.</small>';

      const actions = document.createElement('div');
      actions.className = 'workspace-actions';
      const collapse = document.createElement('button');
      collapse.type = 'button';
      collapse.dataset.collapseAll = '';
      collapse.textContent = 'Tüm kayıtları daralt';
      const expand = document.createElement('button');
      expand.type = 'button';
      expand.dataset.expandAll = '';
      expand.textContent = 'Tüm kayıtları genişlet';
      actions.append(collapse, expand);
      tools.append(copy, actions);
      panel.insertBefore(tools, panel.firstElementChild);
    });
  }

  function enhanceSingleImage(row) {
    if (row.dataset.assetEnhanced === '1') return;
    row.dataset.assetEnhanced = '1';
    row.classList.remove('form-row');
    row.classList.add('asset-field', 'single');

    const label = row.querySelector('.fld-label');
    const target = row.querySelector('[data-upload-target]');
    const preview = row.querySelector('[data-upload-preview]');
    const uploadLabel = first(row, ['.upload-controls .upload-btn', '.upload-btn']);
    const status = row.querySelector('[data-upload-status]');

    const head = document.createElement('div');
    head.className = 'asset-field-head';
    if (label) head.append(label);
    const kind = document.createElement('span');
    kind.className = 'asset-kind';
    kind.textContent = 'Görsel';
    head.append(kind);

    const body = document.createElement('div');
    body.className = 'asset-field-body';
    const previewBox = document.createElement('div');
    previewBox.className = 'asset-preview';
    if (preview) {
      preview.hidden = !preview.getAttribute('src');
      previewBox.append(preview);
    }
    if (!preview || !preview.getAttribute('src')) {
      const empty = document.createElement('span');
      empty.className = 'asset-preview-empty';
      empty.textContent = 'Görsel önizlemesi';
      previewBox.append(empty);
    }

    const stack = document.createElement('div');
    stack.className = 'asset-input-stack';
    if (target) stack.append(target);
    if (uploadLabel) {
      uploadLabel.classList.remove('btn', 'btn-outline', 'btn-sm');
      uploadLabel.classList.add('asset-upload');
      stack.append(uploadLabel);
    }
    if (status) {
      status.classList.remove('upload-status');
      status.classList.add('asset-status');
      stack.append(status);
    }
    body.append(previewBox, stack);
    row.replaceChildren(head, body);
  }

  function enhanceMultiImage(row) {
    if (row.dataset.assetEnhanced === '1') return;
    row.dataset.assetEnhanced = '1';
    row.classList.remove('form-row');
    row.classList.add('asset-field', 'multi');

    const label = row.querySelector('.fld-label');
    const target = row.querySelector('[data-append-target]');
    const uploadLabel = first(row, ['.upload-controls .upload-btn', '.upload-btn']);
    const status = row.querySelector('[data-append-status]');

    const head = document.createElement('div');
    head.className = 'asset-field-head';
    if (label) head.append(label);
    const kind = document.createElement('span');
    kind.className = 'asset-kind';
    kind.textContent = 'Çoklu görsel';
    head.append(kind);

    const body = document.createElement('div');
    body.className = 'asset-field-body';
    if (target) body.append(target);
    const uploadRow = document.createElement('div');
    uploadRow.className = 'asset-upload-row';
    if (uploadLabel) {
      uploadLabel.classList.remove('btn', 'btn-outline', 'btn-sm');
      uploadLabel.classList.add('asset-upload');
      uploadRow.append(uploadLabel);
    }
    if (status) {
      status.classList.remove('upload-status');
      status.classList.add('asset-status');
      uploadRow.append(status);
    }
    body.append(uploadRow);
    row.replaceChildren(head, body);
  }

  function enhanceDocuments(row) {
    if (row.dataset.assetEnhanced === '1') return;
    row.dataset.assetEnhanced = '1';
    row.classList.remove('form-row');
    row.classList.add('resource-field');

    const label = row.querySelector('.fld-label');
    const hidden = row.querySelector('[data-docs-json]');
    const list = row.querySelector('[data-docs-list]');
    const uploadLabel = first(row, ['.upload-controls .upload-btn', '.upload-btn']);
    const status = row.querySelector('[data-docs-status]');

    const head = document.createElement('div');
    head.className = 'asset-field-head';
    if (label) head.append(label);
    const kind = document.createElement('span');
    kind.className = 'asset-kind';
    kind.textContent = 'Belgeler';
    head.append(kind);

    const uploadRow = document.createElement('div');
    uploadRow.className = 'asset-upload-row';
    if (uploadLabel) {
      uploadLabel.classList.remove('btn', 'btn-outline', 'btn-sm');
      uploadLabel.classList.add('asset-upload');
      uploadRow.append(uploadLabel);
    }
    if (status) {
      status.classList.remove('upload-status');
      status.classList.add('asset-status');
      uploadRow.append(status);
    }

    const children = [head];
    if (hidden) children.push(hidden);
    if (list) children.push(list);
    children.push(uploadRow);
    row.replaceChildren(...children);
  }

  function enhanceResources(scope) {
    scope.querySelectorAll('.form-row').forEach(function (row) {
      if (row.dataset.resourceEnhanced === '1' || row.matches('[data-upload],[data-append],[data-docs]')) return;
      const field = row.querySelector('textarea[name*="_videos"],textarea[name*="_locations"],textarea[name*="_links"]');
      if (!field) return;
      row.dataset.resourceEnhanced = '1';
      row.classList.add('resource-field');
    });
  }

  function enhance(scope) {
    if (scope.matches && scope.matches('.managed-item')) addCollapseControl(scope);
    scope.querySelectorAll && scope.querySelectorAll('.managed-item').forEach(addCollapseControl);
    if (scope.matches && scope.matches('.form-row[data-upload]')) enhanceSingleImage(scope);
    if (scope.matches && scope.matches('.form-row[data-append]')) enhanceMultiImage(scope);
    if (scope.matches && scope.matches('.form-row[data-docs]')) enhanceDocuments(scope);
    scope.querySelectorAll && scope.querySelectorAll('.form-row[data-upload]').forEach(enhanceSingleImage);
    scope.querySelectorAll && scope.querySelectorAll('.form-row[data-append]').forEach(enhanceMultiImage);
    scope.querySelectorAll && scope.querySelectorAll('.form-row[data-docs]').forEach(enhanceDocuments);
    enhanceResources(scope);
  }

  function syncPreview(row) {
    const image = row.querySelector('[data-upload-preview]');
    const empty = row.querySelector('.asset-preview-empty');
    if (image) image.hidden = !image.getAttribute('src');
    if (empty) empty.hidden = !!(image && image.getAttribute('src'));
  }

  function handleWorkspaceClick(event) {
    const collapse = event.target.closest('[data-collapse-all]');
    const expand = event.target.closest('[data-expand-all]');
    if (!collapse && !expand) return;
    const panel = event.target.closest('.admin-panel');
    if (!panel) return;
    panel.querySelectorAll('.managed-item').forEach(function (card) {
      card.classList.toggle('is-collapsed', !!collapse);
      const button = card.querySelector('.managed-collapse');
      if (button) {
        button.textContent = collapse ? '+' : '−';
        button.setAttribute('aria-expanded', collapse ? 'false' : 'true');
      }
    });
  }

  enhance(root);
  buildWorkspaceTools();
  root.addEventListener('click', handleWorkspaceClick);

  const observer = new MutationObserver(function (mutations) {
    mutations.forEach(function (mutation) {
      mutation.addedNodes.forEach(function (node) {
        if (node.nodeType === 1) enhance(node);
      });
    });
  });
  observer.observe(root, { childList: true, subtree: true });

  // Keep the upload preview placeholder in sync after the existing upload handler runs.
  root.addEventListener('change', function (event) {
    if (event.target.matches('[data-upload-input]')) {
      const row = event.target.closest('[data-upload]');
      if (row) window.setTimeout(function () { syncPreview(row); }, 0);
    }
  });
})();