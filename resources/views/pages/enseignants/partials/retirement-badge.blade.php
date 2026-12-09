{{-- Badge « retraite » d'un enseignant en alerte (60 ans dans moins d'un mois ou dépassés, non déclaré). --}}
@if (data_get($teacher, 'alerte_retraite'))
  @php
    $retirementDays = data_get($teacher, 'jours_avant_retraite');
    $retirementDate = data_get($teacher, 'date_retraite') ? \Illuminate\Support\Carbon::parse(data_get($teacher, 'date_retraite'))->format('d/m/Y') : '';
  @endphp
  <a class="teacher-retirement-badge {{ $retirementDays !== null && $retirementDays <= 0 ? 'is-overdue' : '' }}" href="{{ route('enseignants.retraites') }}"
     title="60 ans le {{ $retirementDate }} : retraite à déclarer">
    <i class="fa-solid fa-hourglass-half" aria-hidden="true"></i>
    {{ $retirementDays !== null && $retirementDays <= 0 ? 'Retraite dépassée' : 'Retraite le '.$retirementDate }}
  </a>
  @once
  @push('styles')
  <style>
    .teacher-retirement-badge { display: inline-flex; align-items: center; gap: 4px; margin-left: 6px; padding: 2px 8px; border-radius: 999px;
      background: #ffedd5; color: #9a3412; font-size: .75rem; font-weight: 700; text-decoration: none; white-space: nowrap; vertical-align: middle; }
    .teacher-retirement-badge.is-overdue { background: #fee2e2; color: #991b1b; }
  </style>
  @endpush
  @endonce
@endif
