@extends('layouts.app')
@section('title', 'SICORE - Départs à la retraite')
@section('content')
@php
  $fr = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '—';
  $total = (int) ($meta['total'] ?? count($alerts));
  $echues = (int) ($meta['echues'] ?? 0);
  $maxDate = now()->toDateString();
@endphp
<main class="main-content">
  <x-topbar title="Départs à la retraite" subtitle="Enseignants atteignant 60 ans d’ici un mois, non encore déclarés retraités" icon="fa-solid fa-hourglass-half" />
  <section class="content-area">
    <div class="actions-group"><a class="btn-secondary" href="{{ route('enseignants.index') }}">Retour aux enseignants</a></div>

    @if (session('success'))<p class="alert alert-success" role="status">{{ session('success') }}</p>@endif
    @if (session('error') || $error)<p class="alert alert-danger" role="alert">{{ session('error') ?: $error }}</p>@endif
    @if ($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif

    <div class="stats-grid retirement-stats">
      <article class="stat-card">
        <div><p class="stat-label">Alertes en cours</p><p class="stat-value">{{ $total }}</p><p class="stat-note">60 ans dans moins d’un mois ou dépassés</p></div>
        <span class="stat-icon yellow"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i></span>
      </article>
      <article class="stat-card">
        <div><p class="stat-label">Date dépassée</p><p class="stat-value">{{ $echues }}</p><p class="stat-note">Retraite à déclarer sans attendre</p></div>
        <span class="stat-icon red"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
      </article>
    </div>

    <p class="retirement-help">L’alerte s’ouvre un mois avant les 60 ans de l’enseignant et reste affichée, même après la date, jusqu’à ce qu’il soit déclaré
      <strong>retraité</strong> (ou sorti : décédé, abandon, intégré, radié). La déclaration désactive l’enseignant et l’inscrit dans l’historique de ses statuts.</p>

    <section class="table-card"><div class="table-responsive"><table class="table">
      <thead><tr><th>Enseignant</th><th>Matricule</th><th>Type</th><th>{{ $isIa ? 'IEF' : 'IA / IEF' }}</th><th>Naissance</th><th>Retraite (60 ans)</th><th>Échéance</th>@if ($canDeclare)<th>Déclarer la retraite</th>@endif</tr></thead>
      <tbody>
        @forelse ($alerts as $alert)
          @php $days = $alert['jours_avant_retraite'] ?? null; @endphp
          <tr class="{{ $days !== null && $days < 0 ? 'retirement-row-overdue' : '' }}">
            <td>{{ $alert['prenom'] ?? '' }} {{ $alert['nom'] ?? '' }}<div class="text-muted">{{ $alert['statut_libelle'] ?? '' }}</div></td>
            <td>{{ $alert['matricule'] ?? '—' }}</td>
            <td>{{ $alert['type'] ?? '—' }}</td>
            <td>{{ $isIa ? ($alert['ief'] ?? '—') : trim(($alert['ia'] ?? '—').' / '.($alert['ief'] ?? '—')) }}</td>
            <td>{{ $fr($alert['date_naissance'] ?? null) }}</td>
            <td><strong>{{ $fr($alert['date_retraite'] ?? null) }}</strong></td>
            <td>
              @if ($days === null)
                —
              @elseif ($days < 0)
                <span class="retirement-badge is-overdue">Dépassée de {{ abs($days) }} jour(s)</span>
              @elseif ($days === 0)
                <span class="retirement-badge is-overdue">Aujourd’hui</span>
              @else
                <span class="retirement-badge">Dans {{ $days }} jour(s)</span>
              @endif
            </td>
            @if ($canDeclare)
              <td>
                @if ($days !== null && $days <= 0)
                  <button class="btn-primary" type="button" data-modal-open="retirement-declare-modal"
                          data-declare-action="{{ route('enseignants.retraites.declare', $alert['id']) }}"
                          data-declare-name="{{ trim(($alert['prenom'] ?? '').' '.($alert['nom'] ?? '')) }}"
                          data-declare-matricule="{{ $alert['matricule'] ?? '' }}"
                          data-declare-date="{{ min($alert['date_retraite'] ?? $maxDate, $maxDate) }}"><i class="fa-solid fa-user-clock" aria-hidden="true"></i> Déclarer</button>
                @else
                  <span class="text-muted">À partir du {{ $fr($alert['date_retraite'] ?? null) }}</span>
                @endif
              </td>
            @endif
          </tr>
        @empty
          <tr><td colspan="{{ $canDeclare ? 8 : 7 }}">Aucun départ à la retraite à signaler.</td></tr>
        @endforelse
      </tbody>
    </table></div></section>
  </section>
</main>
@if ($canDeclare)
<x-module-indemnite type="modal" id="retirement-declare-modal" title="Déclarer la retraite">
  <form method="POST" action="" id="retirement-declare-form">
    @csrf
    <p>Déclarer <strong data-declare-name></strong> (matricule <strong data-declare-matricule></strong>) retraité(e) ?</p>
    <div class="form-group">
      <label for="retirement-declare-date">Date de départ à la retraite <span class="required">*</span></label>
      <input class="form-control" id="retirement-declare-date" type="date" name="date_statut" required max="{{ $maxDate }}">
      <small class="text-muted">Par défaut, la date des 60 ans.</small>
    </div>
    <p class="text-muted">L’enseignant passera au statut « Retraité », sera désactivé (plus de paie SICORE) et l’alerte sera levée. Le changement est inscrit dans l’historique de ses statuts.</p>
    <div class="form-actions">
      <button class="btn-secondary" type="button" data-modal-close>Annuler</button>
      <button class="btn-primary" type="submit"><i class="fa-solid fa-check" aria-hidden="true"></i> Déclarer la retraite</button>
    </div>
  </form>
</x-module-indemnite>
@endif
@endsection
@push('scripts')
<script>
document.addEventListener('click', function (event) {
  var button = event.target.closest('[data-declare-action]');
  var form = document.getElementById('retirement-declare-form');
  if (!button || !form) { return; }
  form.action = button.dataset.declareAction;
  form.querySelector('[data-declare-name]').textContent = button.dataset.declareName || 'cet enseignant';
  form.querySelector('[data-declare-matricule]').textContent = button.dataset.declareMatricule || '—';
  form.querySelector('[name="date_statut"]').value = button.dataset.declareDate || '';
});
document.addEventListener('submit', function (event) {
  if (event.target.id !== 'retirement-declare-form') { return; }
  if (!event.target.getAttribute('action')) { event.preventDefault(); return; }
  var submit = event.target.querySelector('button[type="submit"]');
  submit.disabled = true;
  submit.textContent = 'Enregistrement…';
});
</script>
@endpush
@push('styles')
<style>
  .retirement-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); max-width: 760px; }
  .retirement-help { margin: 14px 0; color: #475569; }
  .retirement-badge { display: inline-block; padding: 3px 10px; border-radius: 999px; background: #ffedd5; color: #9a3412; font-weight: 600; white-space: nowrap; }
  .retirement-badge.is-overdue { background: #fee2e2; color: #991b1b; }
  .retirement-row-overdue td:first-child { border-left: 4px solid #dc2626; }
  @media (max-width: 640px) { .retirement-stats { grid-template-columns: 1fr; } }
</style>
@endpush
