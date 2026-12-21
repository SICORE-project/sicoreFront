/* Historique des statuts d'un enseignant (bloc partials/status-history). */
(function () {
  function frDate(value) {
    if (!value) return '—';
    var p = String(value).slice(0, 10).split('-');
    return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : value;
  }
  function cell(row, text, className) {
    var td = document.createElement('td');
    td.textContent = text;
    if (className) td.className = className;
    row.appendChild(td);
    return td;
  }
  function load(block, url) {
    if (!block || !url) return;
    var message = block.querySelector('[data-status-history-message]');
    var wrapper = block.querySelector('[data-status-history-table]');
    var body = wrapper.querySelector('tbody');
    body.innerHTML = '';
    wrapper.hidden = true;
    message.hidden = false;
    message.textContent = 'Chargement…';
    fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (response) { return response.json().then(function (json) { return { ok: response.ok, json: json }; }); })
      .then(function (result) {
        var rows = (result.json && result.json.data) || [];
        if (!result.ok) { message.textContent = (result.json && result.json.message) || 'Historique indisponible.'; return; }
        if (!rows.length) { message.textContent = 'Aucun historique.'; return; }
        rows.forEach(function (item) {
          var tr = document.createElement('tr');
          cell(tr, frDate(item.date_statut));
          var statut = cell(tr, item.nouveau_statut_libelle || item.nouveau_statut, item.nouveau_statut === 'integre' ? 'status-integre' : '');
          if (item.origine === 'creation' || item.origine === 'reprise') {
            var origin = document.createElement('div');
            origin.className = 'status-origin';
            origin.textContent = item.origine === 'creation' ? 'Enrôlement' : 'Statut au démarrage de l’historique';
            statut.appendChild(origin);
          }
          cell(tr, item.ancien_statut_libelle || '—');
          cell(tr, item.modifie_par || '—');
          cell(tr, item.enregistre_le ? frDate(item.enregistre_le) + ' ' + String(item.enregistre_le).slice(11, 16) : '—');
          body.appendChild(tr);
        });
        message.hidden = true;
        wrapper.hidden = false;
      })
      .catch(function () { message.textContent = 'Historique indisponible.'; });
  }
  window.teacherStatusHistory = { load: load };
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-teacher-status-history][data-url]').forEach(function (block) { load(block, block.dataset.url); });
  });
}());
