/*
 * Pièces justificatives du dossier enseignant (partial pages/enseignants/partials/documents).
 * - lignes « type + fichier » ajoutées à la demande, nommées documents[i][type] / documents[i][fichier] ;
 * - contrôle immédiat du format (PDF, JPG, PNG) et de la taille (5 Mo) ;
 * - liste des pièces déjà enregistrées (data-documents-url), avec ouverture et suppression.
 * API publique : window.teacherDocuments.load(block, url) et .reset(block).
 */
(function () {
  'use strict';

  var MAX_BYTES = 5 * 1024 * 1024;
  var MAX_ROWS = 10;
  var EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];

  function csrf() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    var input = document.querySelector('input[name="_token"]');
    return meta ? meta.content : (input ? input.value : '');
  }

  function renumber(block) {
    block.querySelectorAll('.teacher-documents-row').forEach(function (row, index) {
      var type = row.querySelector('[data-document-type]');
      var file = row.querySelector('[data-document-file]');
      var id = block.id + '-' + index;
      type.name = 'documents[' + index + '][type]';
      file.name = 'documents[' + index + '][fichier]';
      type.id = id + '-type';
      file.id = id + '-fichier';
      row.querySelectorAll('label')[0].htmlFor = type.id;
      row.querySelectorAll('label')[1].htmlFor = file.id;
    });
    var add = block.querySelector('[data-documents-add]');
    if (add) add.disabled = block.querySelectorAll('.teacher-documents-row').length >= MAX_ROWS;
  }

  function checkFile(input) {
    var file = input.files && input.files[0];
    var message = '';
    if (file) {
      var extension = (file.name.split('.').pop() || '').toLowerCase();
      if (EXTENSIONS.indexOf(extension) === -1) message = 'Formats acceptés : PDF, JPG ou PNG.';
      else if (file.size > MAX_BYTES) message = 'Le fichier dépasse 5 Mo.';
    }
    input.setCustomValidity(message);
    input.classList.toggle('is-invalid', message !== '');
    if (message) input.reportValidity();
    return message === '';
  }

  function addRow(block) {
    if (block.querySelectorAll('.teacher-documents-row').length >= MAX_ROWS) return;
    var template = block.querySelector('[data-documents-template]');
    var row = template.content.firstElementChild.cloneNode(true);
    block.querySelector('[data-documents-rows]').appendChild(row);
    var type = row.querySelector('[data-document-type]');
    var file = row.querySelector('[data-document-file]');
    // Type et fichier vont ensemble : l'un rend l'autre obligatoire.
    function sync() {
      type.required = !!file.value;
      file.required = !!type.value;
    }
    type.addEventListener('change', sync);
    file.addEventListener('change', function () { checkFile(file); sync(); });
    row.querySelector('[data-documents-remove]').addEventListener('click', function () {
      row.remove();
      renumber(block);
    });
    renumber(block);
    type.focus();
  }

  function formatSize(bytes) {
    if (!bytes) return '';
    return bytes >= 1048576 ? (bytes / 1048576).toFixed(1).replace('.', ',') + ' Mo' : Math.max(1, Math.round(bytes / 1024)) + ' Ko';
  }

  function render(block, url, documents) {
    var list = block.querySelector('[data-documents-list]');
    var wrapper = block.querySelector('[data-documents-existing]');
    list.innerHTML = '';
    wrapper.hidden = !documents.length;
    var empty = block.querySelector('[data-documents-empty]');
    if (empty) empty.hidden = documents.length > 0;
    documents.forEach(function (doc) {
      var item = document.createElement('li');
      var link = document.createElement('a');
      link.href = url + '/' + doc.id;
      link.target = '_blank';
      link.rel = 'noopener';
      link.textContent = (doc.type_libelle || doc.type) + ' — ' + doc.nom_original;
      item.appendChild(link);
      var meta = document.createElement('small');
      meta.className = 'text-muted';
      meta.textContent = ' ' + [formatSize(doc.taille), doc.depose_le ? 'déposée le ' + doc.depose_le.split(' ')[0].split('-').reverse().join('/') : '', doc.depose_par ? 'par ' + doc.depose_par : ''].filter(Boolean).join(', ');
      item.appendChild(meta);
      if (block.dataset.canDelete === '1') {
        var remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'icon-action icon-action-danger';
        remove.title = 'Supprimer cette pièce';
        remove.setAttribute('aria-label', 'Supprimer la pièce ' + doc.nom_original);
        remove.innerHTML = '<i class="fa-solid fa-trash" aria-hidden="true"></i>';
        remove.addEventListener('click', function () {
          if (!window.confirm('Supprimer définitivement cette pièce justificative ?')) return;
          remove.disabled = true;
          fetch(url + '/' + doc.id, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' } })
            .then(function (response) { return response.json().then(function (body) { return { ok: response.ok, body: body }; }); })
            .then(function (result) {
              if (!result.ok) { window.alert(result.body.message || 'Suppression impossible.'); remove.disabled = false; return; }
              render(block, url, result.body.data || []);
            })
            .catch(function () { window.alert('Suppression impossible. Veuillez réessayer.'); remove.disabled = false; });
        });
        item.appendChild(remove);
      }
      list.appendChild(item);
    });
  }

  function load(block, url) {
    block.dataset.documentsUrl = url || '';
    var wrapper = block.querySelector('[data-documents-existing]');
    wrapper.hidden = true;
    if (!url) return;
    fetch(url, { headers: { Accept: 'application/json' } })
      .then(function (response) { return response.ok ? response.json() : { data: [] }; })
      .then(function (body) { render(block, url, body.data || []); })
      .catch(function () { /* liste facultative : le formulaire reste utilisable */ });
  }

  function reset(block) {
    var rows = block.querySelector('[data-documents-rows]');
    if (rows) rows.innerHTML = '';
    renumber(block);
  }

  function init(block) {
    var add = block.querySelector('[data-documents-add]');
    if (add) add.addEventListener('click', function () { addRow(block); });
    var form = add ? block.closest('form') : null;
    if (form) {
      form.setAttribute('enctype', 'multipart/form-data');
      // Lignes laissées vides : retirées avant l'envoi.
      form.addEventListener('submit', function (event) {
        var valid = true;
        block.querySelectorAll('.teacher-documents-row').forEach(function (row) {
          var type = row.querySelector('[data-document-type]');
          var file = row.querySelector('[data-document-file]');
          if (!type.value && !file.value) { row.remove(); return; }
          if (!checkFile(file)) valid = false;
          if (!type.value || !file.value) {
            valid = false;
            (type.value ? file : type).classList.add('is-invalid');
          }
        });
        renumber(block);
        if (!valid) {
          event.preventDefault();
          event.stopImmediatePropagation();
          var invalid = block.querySelector('.is-invalid');
          if (invalid) invalid.focus();
          window.alert('Pièces justificatives : choisissez le type et un fichier valide (PDF, JPG ou PNG, 5 Mo maximum) pour chaque pièce.');
        }
      }, true);
    }
    if (block.dataset.documentsUrl) load(block, block.dataset.documentsUrl);
    renumber(block);
  }

  window.teacherDocuments = { load: load, reset: reset };
  document.querySelectorAll('[data-teacher-documents]').forEach(init);
})();
