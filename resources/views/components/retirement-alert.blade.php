{{--
  Bandeau d'alerte « départs à la retraite » (60 ans), affiché sur toutes les pages
  des gestionnaires tant qu'un enseignant concerné n'est pas déclaré retraité.
  Non masquable : il disparaît quand l'alerte est résolue.
--}}
@php
  $retirementAlert = null;
  if (! request()->routeIs('enseignants.retraites')) {
      try {
          $retirementAlert = app(\App\Services\Parametrage\RetirementAlertService::class)->summary();
      } catch (\Throwable) {
          $retirementAlert = null;
      }
  }
@endphp
@if ($retirementAlert)
  <div class="retirement-alert {{ $retirementAlert['echues'] ? 'is-overdue' : '' }}" role="alert" id="retirement-alert">
    <i class="fa-solid fa-hourglass-half" aria-hidden="true"></i>
    <p>
      <strong>Départs à la retraite :</strong>
      {{ $retirementAlert['total'] }} enseignant(s) atteignent 60 ans d’ici un mois
      @if ($retirementAlert['echues'])
        — dont <strong>{{ $retirementAlert['echues'] }} ont déjà dépassé la date</strong> sans être déclarés retraités
      @endif.
    </p>
    <a class="retirement-alert__link" href="{{ route('enseignants.retraites') }}">Voir la liste</a>
  </div>
  @once
  @push('styles')
  <style>
    .retirement-alert { display: flex; align-items: center; gap: 12px; margin: 12px 24px 0; padding: 10px 16px; border-radius: 10px;
      background: #fff7ed; border: 1px solid #fdba74; border-left: 5px solid #ea580c; color: #7c2d12; }
    .retirement-alert.is-overdue { background: #fef2f2; border-color: #fca5a5; border-left-color: #dc2626; color: #7f1d1d; }
    .retirement-alert p { margin: 0; flex: 1; }
    .retirement-alert > i { font-size: 1.2rem; }
    .retirement-alert__link { font-weight: 700; color: inherit; white-space: nowrap; text-decoration: underline; }
  </style>
  @endpush
  @push('scripts')
  <script>
    // Placé dans la zone de contenu, sous l'en-tête de la page (suit la largeur de la barre latérale).
    (function () {
      var alert = document.getElementById('retirement-alert');
      var main = document.querySelector('.main-content');
      if (!alert || !main) return;
      var topbar = main.querySelector('.topbar');
      topbar ? topbar.insertAdjacentElement('afterend', alert) : main.insertBefore(alert, main.firstChild);
    }());
  </script>
  @endpush
  @endonce
@endif
