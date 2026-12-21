{{--
  Édition IA : état de la validation du mois et modifications de fiches faites
  depuis la dernière validation. Les fiches se modifient dans Gestion du
  personnel > Enseignants ; la validation se fait avec le bouton « Valider
  l'Édition » en bas du tableau.
  Données : sicoreBack PayrollEditionService::pageData() (clé « edition »).
  Envoi : route ia.edition.validate (POST).
--}}
@php
  // Contractuels et vacataires se valident séparément, dans l'ordre choisi par le gestionnaire.
  $corpsLabel = $edition['corps_label'] ?? null;
  $statusLabels = [
    'jamais' => ['Non validée', 'badge-pending', 'Aucune validation de ce corps pour ce mois. Son État des salaires reste bloqué tant que son Édition n’est pas validée. La validation est définitive.'],
    'partielle' => ['Validée en partie', 'badge-pending', 'Un seul des deux corps est validé pour ce mois. Choisissez l’autre corps dans le filtre « Corps d’enseignant » pour le valider.'],
    'validee' => ['Validée', 'badge-active', $corpsLabel
      ? 'L’Édition des '.mb_strtolower($corpsLabel).' de ce mois est validée définitivement : leurs bulletins sont arrêtés et leur État des salaires est disponible. Les mises à jour faites après cette validation seront prises en compte le mois suivant.'
      : 'Les Éditions des contractuels et des vacataires de ce mois sont validées définitivement.'],
  ];
  [$statusText, $statusBadge, $statusHelp] = $statusLabels[$edition['status']] ?? $statusLabels['jamais'];
@endphp

<section class="table-card edition-workflow" aria-labelledby="editionWorkflowTitle">
  <h2 id="editionWorkflowTitle">Validation de l’Édition — {{ $edition['period_label'] ?? '' }}@if ($corpsLabel) — {{ $corpsLabel }}@endif
    <span class="badge {{ $statusBadge }}">{{ $statusText }}</span>
  </h2>
  <p class="table-card-subtitle">{{ $statusHelp }}</p>
  @if (!empty($edition['corps_status']))
    <ul class="edition-corps-status">
      @foreach ($edition['corps_status'] as $part)
        <li><strong>{{ $part['corps_label'] }}</strong> :
          @if ($part['status'] === 'validee')
            validée le {{ \Illuminate\Support\Carbon::parse($part['validated_at'])->format('d/m/Y à H:i') }}@if (!empty($part['validated_by'])) par {{ $part['validated_by'] }}@endif — {{ $part['payslip_count'] }} bulletin(s), net {{ number_format((float) $part['total_net'], 0, ',', ' ') }} FCFA
          @else
            non validée
          @endif
        </li>
      @endforeach
    </ul>
  @endif
  @if (!empty($edition['needs_corps']))
    <p class="table-card-subtitle edition-needs-corps">Pour valider, choisissez d’abord le corps dans le filtre « Corps d’enseignant » (Contractuel ou Vacataire) : chaque corps se valide séparément.</p>
  @endif
  @if (!empty($edition['validated_at']))
    <p class="table-card-subtitle">Dernière validation le {{ \Illuminate\Support\Carbon::parse($edition['validated_at'])->format('d/m/Y à H:i') }}@if (!empty($edition['validated_by'])) par {{ $edition['validated_by'] }}@endif — {{ $edition['payslip_count'] }} bulletin(s), net {{ number_format((float) $edition['total_net'], 0, ',', ' ') }} FCFA.</p>
  @endif
  <p class="table-card-subtitle">Les fiches des enseignants se mettent à jour dans Gestion du personnel &gt; Enseignants.</p>
  <div class="form-status" data-edition-status role="status" aria-live="polite"></div>

  @if (!empty($edition['changes']))
    <details class="edition-changes" open>
      <summary>{{ $edition['status'] === 'validee' ? 'Mises à jour reçues après la validation — prises en compte le mois suivant' : 'Mises à jour à prendre en compte à la validation de ce mois' }} ({{ count($edition['changes']) }})</summary>
      <ul>
        @foreach ($edition['changes'] as $change)
          <li>
            <strong>{{ $change['matricule'] }} — {{ $change['name'] }}</strong>
            <span class="edition-change-date">{{ \Illuminate\Support\Carbon::parse($change['at'])->format('d/m/Y H:i') }}</span>
            <ul>
              @foreach ($change['changes'] as $field)
                <li>{{ $field['label'] }} : <s>{{ $field['avant'] ?? '—' }}</s> → <strong>{{ $field['apres'] ?? '—' }}</strong></li>
              @endforeach
            </ul>
          </li>
        @endforeach
      </ul>
    </details>
  @endif
</section>

@push('styles')
<style>
  .edition-workflow { padding: 16px 18px; margin-bottom: 16px; }
  .edition-workflow h2 { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin: 0 0 4px; font-size: 1.05rem; }
  .edition-changes { margin-top: 12px; }
  .edition-corps-status { margin: 6px 0 4px 18px; padding: 0; color: #475569; }
  .edition-needs-corps { color: #92400e; font-weight: 600; }
  .edition-changes summary { cursor: pointer; font-weight: 600; }
  .edition-changes ul { margin: 8px 0 0 18px; padding: 0; }
  .edition-change-date { color: #64748b; font-size: .85em; margin-left: 6px; }
  @media print { .edition-workflow { display: none !important; } }
</style>
@endpush

@if (!empty($edition['can_validate']))
@php
  $editionJs = [
      'period_id' => $edition['period_id'],
      'period_label' => $edition['period_label'],
      'statut_enseignant_id' => $edition['statut_enseignant_id'] ?? null,
      'corps_label' => $edition['corps_label'] ?? '',
  ];
  $corpsLower = mb_strtolower((string) ($edition['corps_label'] ?? ''));
@endphp
<x-module-indemnite type="modal" id="edition-validate-modal" title="Valider l’Édition des {{ $corpsLower }} ?" icon="fa-circle-check">
  @push('styles')
    <style>
      #edition-validate-modal .modal-dialog { width: min(480px, calc(100vw - 32px)) !important; max-width: 480px !important; padding: 24px; border-radius: 16px; }
      #edition-validate-modal .modal-header { margin-bottom: 16px; }
      #edition-validate-modal .modal-header h2 { color: #0f172a; font-size: 18px; gap: 10px; }
      #edition-validate-modal .modal-header h2 > i { display: grid; place-items: center; width: 36px; height: 36px; border-radius: 10px; background: #e8f3ec; color: #1b5e3b; font-size: 16px; }
      #edition-validate-modal .modal-close { display: grid; place-items: center; width: 32px; height: 32px; border-radius: 8px; color: #64748b; }
      #edition-validate-modal .modal-close:hover { background: #f1f5f9; }
      #edition-validate-modal p { margin: 0 0 10px; color: #475569; font-size: 14px; line-height: 1.6; }
      #edition-validate-modal .edition-modal-warning { padding: 10px 12px; border-radius: 8px; background: #fff7e6; color: #92400e; }
      #edition-validate-modal .form-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; margin-top: 20px; padding-top: 16px; border-top: 1px solid #e2e8f0; }
      #edition-validate-modal .form-actions button { min-height: 40px; }
    </style>
  @endpush
  <p>Mois : <strong>{{ $edition['period_label'] ?? '' }}</strong> — corps : <strong>{{ $edition['corps_label'] ?? '' }}</strong>.</p>
  <p>Seuls les bulletins des {{ $corpsLower }} de votre IA seront recalculés avec les fiches à jour.</p>
  <p class="edition-modal-warning"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Cette validation est définitive : les mises à jour ultérieures iront au mois suivant.</p>
  <div class="form-actions">
    <button class="btn-secondary" type="button" data-modal-close>Annuler</button>
    <button class="btn-primary" type="button" data-edition-confirm>Valider</button>
  </div>
</x-module-indemnite>
@push('scripts')
<script>
  (function () {
    var edition = @json($editionJs);
    var csrf = @json(csrf_token());
    var validateUrl = @json(route('ia.edition.validate'));
    var status = document.querySelector('[data-edition-status]');
    var modal = document.getElementById('edition-validate-modal');
    var confirmButton = modal && modal.querySelector('[data-edition-confirm]');
    var button = null;

    document.querySelectorAll('[data-edition-validate]').forEach(function (trigger) {
      trigger.addEventListener('click', function () {
        button = trigger;
        modal.hidden = false;
        confirmButton.focus();
      });
    });

    if (confirmButton) {
      confirmButton.addEventListener('click', function () {
        modal.hidden = true;
        if (!button) return;
        button.disabled = true;
        status.textContent = 'Validation et recalcul des bulletins en cours…';
        status.scrollIntoView({ block: 'center' });
        fetch(validateUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'Idempotency-Key': 'edition-' + Date.now() + '-' + Math.random().toString(36).slice(2) },
          body: JSON.stringify({ payroll_period_id: edition.period_id, statut_enseignant_id: edition.statut_enseignant_id })
        }).then(function (r) {
          return r.json().catch(function () { return {}; }).then(function (json) {
            if (!r.ok) {
              var errs = json.errors || {};
              var list = Object.keys(errs).map(function (k) { return [].concat(errs[k]).join(' '); });
              status.textContent = (json.message || 'Validation impossible.') + (list.length ? ' ' + list.join(' ') : '');
              button.disabled = false;
              return;
            }
            status.textContent = json.message || 'Édition validée.';
            window.location.reload();
          });
        }).catch(function () { status.textContent = 'Le service est indisponible.'; button.disabled = false; });
      });
    }
  }());
</script>
@endpush
@endif
