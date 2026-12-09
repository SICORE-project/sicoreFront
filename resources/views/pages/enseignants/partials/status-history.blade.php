{{--
  Historique des statuts d'un enseignant (lecture seule).
  Paramètres : listUrl (facultatif ; sinon chargé par window.teacherStatusHistory.load(block, url)).
--}}
<section class="teacher-status-history" data-teacher-status-history data-template="{{ route('enseignants.statuts.index', ['enseignant' => '__id__']) }}" @if(!empty($listUrl)) data-url="{{ $listUrl }}" @endif>
  <h3><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Historique du statut</h3>
  <p class="text-muted" data-status-history-message>Chargement…</p>
  <div class="table-responsive" hidden data-status-history-table>
    <table class="data-table">
      <thead><tr><th>Date du statut</th><th>Statut</th><th>Ancien statut</th><th>Modifié par</th><th>Enregistré le</th></tr></thead>
      <tbody></tbody>
    </table>
  </div>
</section>
@once
@push('styles')
<style>
  .teacher-status-history { margin-top: 18px; }
  .teacher-status-history h3 { font-size: 1rem; margin: 0 0 8px; color: #196438; }
  .teacher-status-history .status-integre { font-weight: 700; color: #196438; }
  .teacher-status-history .status-origin { font-size: .8rem; color: #64748b; }
</style>
@endpush
@endonce
