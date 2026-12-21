{{--
  COMPOSANT VISUEL PARTAGÉ PAR LES MODULES SICORE

  Appelé depuis : resources/views/pages/*/*.blade.php avec <x-module-page>.
  Préparé par : app/View/Components/ModulePage.php.
  Textes statiques : config/module-pages.php.
  Formulaires Paie : config/payroll-forms.php.
  Données Paie : sicoreBack/app/Services/PayrollPageService.php via SicoreApi.php.
  Interactions Paie : public/assets/js/payroll.js.

  Modifier ici pour changer toutes les pages. Pour les colonnes ou données
  d'une page Paie, modifier sa méthode dans PayrollPageService.php.
--}}
<main @class(['main-content', 'salary-statement-page' => $slug === 'paie-etat-salaires']) @if($connected) data-payroll-module="{{ $slug }}" @endif>
  {{-- En-tête commun : titre, fil d'Ariane et recherche générale. --}}
  <x-topbar
    :title="$page['title']"
    :subtitle="$page['breadcrumb']"
    :icon="$pageIcon"
    :search-id="$slug === 'utilisateurs' ? null : 'moduleSearch'"
    search-placeholder="Rechercher…"
    filter-target="#moduleTable"
  />

  <section class="content-area">
    {{-- État de la communication avec le backend. --}}
    @if ($error)
      @php
        $errorTitle = is_array($error) ? ($error['title'] ?? 'Chargement des données impossible') : 'Chargement des données impossible';
        $errorMessage = is_array($error) ? ($error['message'] ?? '') : $error;
      @endphp
      <section class="connection-banner connection-banner-error" role="alert">
        <i class="fa-solid fa-plug-circle-xmark" aria-hidden="true"></i>
        <div>
          <strong>{{ $errorTitle }}</strong>
          <p>{{ $errorMessage }}</p>
        </div>
      </section>
    @elseif ($connected)
      <section class="connection-banner" role="status">
        <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
        <div>
          <strong>Données de paie sécurisées et synchronisées</strong>
          <p>{{ $moduleData['notice'] ?? 'Les données affichées proviennent du backend SICORE.' }}</p>
        </div>
      </section>
    @endif


    {{-- Cartes statistiques : données API en Paie, configuration sinon. --}}
    @if (! empty($page['stats']))
    <div class="stats-grid four">
      @foreach ($page['stats'] as $stat)
        <article class="stat-card">
          <div>
            <p class="stat-label">{{ $stat['label'] }}</p>
            <p class="stat-value">{{ $stat['value'] }}</p>
            <p class="stat-note">{{ $stat['note'] }}</p>
          </div>
          <span class="stat-icon {{ $stat['color'] }}">
            <i class="{{ str_contains((string) $stat['icon'], 'fa-') ? $stat['icon'] : ($statIconMap[$stat['icon']] ?? 'fa-solid fa-circle') }}" aria-hidden="true"></i>
          </span>
        </article>
      @endforeach
    </div>
    @endif

    {{-- Boutons globaux : export ou commandes métier. --}}
    <div class="actions-row">
      <p class="breadcrumb">{{ $page['breadcrumb'] }}</p>
      <div class="actions-group">
        @if ($connected)
          @foreach ($page['actions'] as $action)
            @if (($action['code'] ?? '') === 'export')
              @php
                $exportParameters = array_filter([
                  'slug' => $slug,
                  'period_id' => in_array($slug, ['paie-avance-tabaski', 'paie-retenue-tabaski'], true)
                    ? null
                    : data_get($moduleData, 'period.id'),
                ]);
                if ($slug === 'paie-edition') {
                  $exportParameters = array_merge($exportParameters, request()->only([
                    'search', 'statuts_enseignant_id', 'corps_id', 'annee_academique_id',
                    'period_id', 'ia_id', 'ief_id', 'matricule',
                  ]));
                }
                if ($slug === 'paie-etat-salaires') {
                  $exportParameters = array_merge(
                    $exportParameters,
                    request()->only([
                      'payroll_month', 'academic_year_id', 'statut_enseignant_id', 'ia_id', 'ief_id', 'matricule',
                      'payment_place_id', 'training_center_id', 'tabaski_only',
                      'with_signature', 'without_service_done', 'dage_signatory',
                    ])
                  );
                }
              @endphp
              <a
                class="btn-secondary"
                href="{{ $action['url'] ?? route('paie.export', $exportParameters) }}"
              >
                <i class="fa-solid fa-file-csv" aria-hidden="true"></i>
                {{ $action['label'] }}
              </a>
            @else
              <button
                class="{{ ($action['style'] ?? '') === 'primary' ? 'btn-primary' : (($action['style'] ?? '') === 'danger' ? 'btn-danger-soft' : 'btn-secondary') }}"
                type="button"
                data-payroll-action="{{ $action['code'] }}"
                data-action-defaults="{{ json_encode($action['defaults'] ?? [], JSON_UNESCAPED_UNICODE) }}"
              >
                {{ $action['label'] }}
              </button>
            @endif
          @endforeach
        @else
          @foreach ($page['actions'] as $index => $label)
            @php
              $actionText = is_array($label) ? ($label['label'] ?? '') : $label;
              $actionUrl = is_array($label) ? ($label['url'] ?? null) : null;
              $actionClass = $index === 0 ? 'btn-primary' : 'btn-secondary';
              $isNewUserButton = ($slug ?? '') === 'utilisateurs' && trim((string) $actionText) === 'Nouvel utilisateur';
            @endphp

            @if ($isNewUserButton)
              <button class="{{ $actionClass }}" type="button" data-modal-open="create-user-modal">{{ $actionText }}</button>
            @elseif ($actionUrl)
              <a class="{{ $actionClass }}" href="{{ $actionUrl }}">{{ $actionText }}</a>
            @else
              <button
                class="{{ $actionClass }}"
                type="button"
                @if (! empty($page['calculator']) && $actionText === 'Calculer') data-calculate-indemnity @endif
              >
                {{ $actionText }}
              </button>
            @endif
          @endforeach
        @endif

        @if (! $connected && ! empty($page['closePeriod']))
          <button
            class="btn-danger-soft"
            type="button"
            data-confirm="Êtes-vous sûr de vouloir fermer cette période de paie ? Cette action est sensible."
            data-success-message="Période de paie fermée."
          >
            Fermer la période
          </button>
        @endif
      </div>
    </div>

    @if ($connected && ! empty($moduleData['report_catalog']))
      <section class="periodic-reports" aria-labelledby="periodicReportsTitle">
        <header class="periodic-reports-header">
          <div>
            <span class="auth-kicker">Centre des éditions de paie</span>
            <h2 id="periodicReportsTitle">Rapports des travaux périodiques</h2>
            <p>La période choisie est transmise automatiquement à chaque consultation.</p>
          </div>
          <div class="periodic-reports-toolbar">
            <form method="GET" class="periodic-period-form" aria-label="Choisir la période des rapports">
              <label for="periodicReportsPeriod">Période de paie</label>
              <select class="form-control" id="periodicReportsPeriod" name="period_id" data-payroll-months="{{ json_encode($moduleData['periods'] ?? []) }}" data-payroll-years="{{ json_encode($moduleData['academic_years'] ?? []) }}">
                @include('pages.paie.partials.month-options', ['monthSelected' => data_get($moduleData, 'period.id')])
              </select>
              <button class="btn-secondary" type="submit">Actualiser</button>
            </form>
            <span class="periodic-reports-count">{{ count($moduleData['report_catalog']) }} rapports</span>
          </div>
        </header>

        @foreach (collect($moduleData['report_catalog'])->groupBy('group') as $group => $reports)
          <section class="periodic-report-group" aria-labelledby="periodic-group-{{ $loop->index }}">
            <h3 id="periodic-group-{{ $loop->index }}">{{ $group }}</h3>
            <div class="periodic-report-grid">
              @foreach ($reports as $report)
                @php
                  $reportUrl = url('/paie/'.Illuminate\Support\Str::after($report['slug'], 'paie-'));
                  $periodId = data_get($moduleData, 'period.id');
                @endphp
                <a
                  class="periodic-report-card"
                  href="{{ $reportUrl.($periodId ? '?period_id='.$periodId : '') }}"
                  data-periodic-report="{{ $report['slug'] }}"
                >
                  <span class="periodic-report-icon" aria-hidden="true">
                    <i class="{{ $report['icon'] }}"></i>
                  </span>
                  <span class="periodic-report-copy">
                    <strong>{{ $report['label'] }}</strong>
                    <small>{{ $report['description'] }}</small>
                  </span>
                  <i class="fa-solid fa-arrow-right periodic-report-arrow" aria-hidden="true"></i>
                </a>
              @endforeach
            </div>
          </section>
        @endforeach
      </section>
    @endif

    @if ($connected && $slug === 'paie-etat-salaires' && ! empty($moduleData['salary_statement']))
      @include('pages.paie.etat-salaire.partials.salary-statement', [
        'statement' => $moduleData['salary_statement'],
      ])
    @else
    {{-- Filtre de période transmis par GET au contrôleur. --}}
    {{-- Filtre de période transmis par GET au contrôleur. --}}
    @if ($connected)
      @if (empty($moduleData['report_catalog']))
        @php
            // On utilise les filtres de l'API s'ils existent (pour paie-edition), sinon ceux de la config
            $activeFilters = !empty($moduleData['filters']) ? $moduleData['filters'] : ($page['filters'] ?? []);
        @endphp
        
        @if (! empty($activeFilters))
        <form class="filter-panel" method="GET" action="{{ url()->current() }}" aria-label="Filtres de la page">
        @if ($slug === 'paie-edition')
          <input type="hidden" name="search" value="1">
        @endif
        @foreach ($activeFilters as $index => $filter)
          @php
            $filterId = $slug.'-filter-'.$index;
            $filterName = is_array($filter) ? ($filter['name'] ?? $index) : $index;
            $filterLabel = is_array($filter) ? ($filter['label'] ?? $filterName) : $filter;
            $filterValue = is_array($filter) ? ($filter['value'] ?? '') : '';
            $filterOptions = is_array($filter) ? ($filter['options'] ?? []) : [];
            // Filtre obligatoire (corps de l'Édition : Contractuel ou Vacataire) : pas d'option « Tous ».
            $filterRequired = is_array($filter) && ! empty($filter['required']);
          @endphp
          <div class="form-group">
            <label for="{{ $filterId }}">{{ $filterLabel }}</label>

            {{-- Si c'est le matricule, on affiche un champ texte --}}
            @if ($slug === 'paie-edition' && $filterName === 'ia_id' && !empty($moduleData['scope_ia_id']))
                <input class="form-control" id="{{ $filterId }}" value="{{ $moduleData['scope_label'] ?? ($filterOptions[0]['label'] ?? $moduleData['scope_ia_id']) }}" readonly>
                <input type="hidden" name="ia_id" value="{{ $moduleData['scope_ia_id'] }}">
            @elseif ($filterName === 'matricule')
                <input class="form-control" id="{{ $filterId }}" name="{{ $filterName }}" type="search" value="{{ $filterValue }}" placeholder="Saisir un matricule">
            @else
                <select class="form-control" id="{{ $filterId }}" name="{{ $filterName === 'period_id' && $slug === 'paie-edition' && array_key_exists('payroll_months', $moduleData) ? 'payroll_month' : $filterName }}" @if($filterName === 'period_id' && !($slug === 'paie-edition' && array_key_exists('payroll_months', $moduleData))) data-payroll-months="{{ json_encode($moduleData['periods'] ?? []) }}" data-payroll-years="{{ json_encode($moduleData['academic_years'] ?? []) }}" @endif @if ($filterRequired) required @endif>
                  @unless ($filterRequired)
                  <option value="">Tous</option>
                  @endunless
                  @if ($filterName === 'period_id')
                    @include('pages.paie.partials.month-options', ['monthSelected' => $filterValue, 'useCatalogue' => $slug === 'paie-edition'])
                  @else
                  @foreach ($filterOptions as $option)
                    <option
                      value="{{ $option['value'] }}"
                      @selected((string) $option['value'] === (string) $filterValue)
                    >
                      {{ $option['label'] }}
                    </option>
                  @endforeach
                  @endif
                </select>
            @endif
          </div>
        @endforeach
        <div class="actions-group"
     @if ($slug === 'paie-edition')
         style="
             grid-column: span 2;
             display: flex;
             align-items: center;
             justify-content: flex-end;
             align-self: end;
             gap: 12px;
             padding-left: 16px;
             flex-wrap: nowrap;
         "
     @endif>

    @php
        // Édition : un mois déjà validé par l'IA se consulte, il ne se régénère pas.
        $editionConsult = $slug === 'paie-edition' && data_get($moduleData, 'edition.status') === 'validee';
    @endphp
    <button class="btn-secondary"
            type="submit"
            style="white-space: nowrap;"
            @if ($slug === 'paie-edition') data-edition-generate @endif>

        <i class="fa-solid {{ $editionConsult ? 'fa-eye' : 'fa-filter' }}" aria-hidden="true"></i>

        <span data-generate-label>{{ $slug === 'paie-edition' ? ($editionConsult ? 'Consulter' : 'Générer la paie') : 'Appliquer' }}</span>

    </button>
    @if ($slug === 'paie-edition')
        @include('pages.paie.partials.generate-once', [
            'selector' => '[data-edition-generate]', 'states' => $moduleData['edition_months'] ?? [],
            'generate' => 'Générer la paie', 'consult' => 'Consulter', 'rule' => 'validated',
        ])
    @endif

    @if ($slug === 'paie-edition')
        <a class="btn-secondary"
           href="{{ url()->current() }}"
           style="white-space: nowrap;">

            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>

            Réinitialiser

        </a>
    @endif

</div>
        </form>
        @endif

      {{-- Recherche instantanée IA → IEF → matricule, sans rechargement. --}}
        @if (! empty($moduleData['supports_hierarchy_filter']))
        <section class="payroll-live-filter" data-payroll-live-filter aria-labelledby="payrollLiveFilterTitle">
          <header class="payroll-live-filter-header">
            <span class="payroll-live-filter-icon" aria-hidden="true">
              <i class="fa-solid fa-magnifying-glass"></i>
            </span>
            <div>
              <h2 id="payrollLiveFilterTitle">Recherche administrative instantanée</h2>
              <p>Filtrez les résultats sans recharger la page.</p>
            </div>
          </header>

          <div class="payroll-live-filter-grid">
            <div class="form-group">
              <label for="payrollLiveIa">Inspection académique (IA)</label>
              @if (! empty($moduleData['scope_ia_id']))
                <input class="form-control" value="{{ $moduleData['scope_label'] }}" readonly aria-label="IA de rattachement">
                <select id="payrollLiveIa" data-payroll-live-ia hidden><option value="{{ $moduleData['scope_ia_id'] }}" selected>{{ $moduleData['scope_label'] }}</option></select>
              @else
              <select class="form-control" id="payrollLiveIa" data-payroll-live-ia>
                <option value="">Toutes les IA</option>
                @foreach (($moduleData['academic_inspections'] ?? []) as $inspection)
                  <option value="{{ $inspection['id'] }}">{{ $inspection['label'] }}</option>
                @endforeach
              </select>
              @endif
            </div>

            <div class="form-group">
              <label for="payrollLiveIef">Inspection de l’Éducation et de la Formation (IEF)</label>
              <select class="form-control" id="payrollLiveIef" data-payroll-live-ief disabled>
                <option value="">Choisissez d’abord une IA</option>
              </select>
            </div>

            <div class="form-group">
              <label for="payrollLiveMatricule">Matricule</label>
              <input
                class="form-control"
                id="payrollLiveMatricule"
                type="search"
                list="payrollLiveMatriculeSuggestions"
                placeholder="Saisir un matricule"
                autocomplete="off"
                autocapitalize="characters"
                spellcheck="false"
                data-payroll-live-matricule
              >
              <datalist id="payrollLiveMatriculeSuggestions" data-payroll-live-suggestions></datalist>
            </div>

            <button class="payroll-live-reset" type="button" data-payroll-live-reset disabled>
              <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
              Réinitialiser
            </button>
          </div>

          <p class="payroll-live-results" aria-live="polite">
            <i class="fa-solid fa-bolt" aria-hidden="true"></i>
            <span data-payroll-live-results>Affichage de tous les résultats.</span>
          </p>
        </section>
        @endif
      @endif
    @elseif ($slug === 'utilisateurs')
      @include('pages.administration.utilisateurs.filters')
    @else
      <section class="filter-panel" aria-label="Filtres de la page">
        @foreach ($page['filters'] as $index => $filter)
          @php
            $filterId = $slug.'-filter-'.$index;
          @endphp
          <div class="form-group">
            <label for="{{ $filterId }}">{{ $filter }}</label>
            <select class="form-control" id="{{ $filterId }}">
              <option value="">Tous</option>
              <option>Juin 2026</option>
              <option>IA Dakar</option>
              <option>Validé</option>
            </select>
          </div>
        @endforeach
        <div class="actions-group">
          <button class="btn-secondary" type="button">Filtrer</button>
        </div>
      </section>
    @endif

    @if (! empty($page['helpText']))
      <section class="help-card">
        <h2>{{ $page['helpTitle'] }}</h2>
        <p>{{ $page['helpText'] }}</p>
      </section>
    @endif

    @if (! $connected && ! empty($page['chart']))
      @php
        $heights = [58, 74, 48, 86, 66, 96];
      @endphp
      <section class="panel">
        <div class="panel-header">
          <div>
            <h2>Graphique mensuel</h2>
            <p>Vue synthétique de la période</p>
          </div>
        </div>
        <div class="mini-chart">
          @foreach ($page['chart'] as $index => $label)
            <div class="mini-bar">
              <span style="height: {{ $heights[$index % count($heights)] }}px"></span>
              {{ $label }}
            </div>
          @endforeach
        </div>
      </section>
    @endif

    @if (! empty($page['calculator']))
      <section class="result-card" data-indemnity-result hidden></section>
    @endif

    @if ($slug === 'paie-edition')
      <style>
        .payroll-edition-grid .table-responsive { overflow-x: auto; }
        .payroll-edition-grid #moduleTable {
          border-collapse: collapse;
          border-spacing: 0;
          width: max-content;
          min-width: 100%;
          font-size: 13px;
          color: #24352d;
        }
        .payroll-edition-grid #moduleTable th,
        .payroll-edition-grid #moduleTable td {
          border: 1px solid #cbd9d0;
          padding: 9px 12px;
          vertical-align: middle;
          white-space: nowrap;
          min-width: 90px;
        }
        .payroll-edition-grid #moduleTable thead th {
          background: #196438;
          color: #fff;
          font-weight: 700;
          text-align: center;
          white-space: normal;
          min-width: 100px;
        }
        .payroll-edition-grid #moduleTable tbody td { background: #fff; text-align: right; }
        .payroll-edition-grid #moduleTable tbody tr:nth-child(even) td { background: #f0f7f2; }
        .payroll-edition-grid #moduleTable tbody tr:hover td { background: #e1f1e6; }
        .payroll-edition-grid #moduleTable tbody td:nth-child(-n+3) { text-align: left; }
        .payroll-edition-grid #moduleTable tbody td:first-child { text-align: center; }
        .payroll-edition-grid #moduleTable .table-empty-cell { text-align: center; padding: 24px; }
        .payroll-edition-grid #moduleTable td.edition-text-cell { text-align: left; }
        @media print {
          .payroll-edition-grid #moduleTable th { color: #172b20; background: #e1f1e6; }
          .payroll-edition-grid #moduleTable th, .payroll-edition-grid #moduleTable td { padding: 3px 5px; font-size: 9px; }
        }
      </style>
    @endif

    @if ($slug === 'paie-edition' && !empty($moduleData['edition']))
      @include('pages.paie.partials.edition-workflow', ['edition' => $moduleData['edition']])
    @endif

    {{-- Tableau générique construit avec columns et rows. --}}
    @if ($connected && $slug === 'paie-avance-tabaski' && empty($page['rows']))
      @include('pages.paie.partials.tabaski-empty-advances')
    @else
    <section class="table-card">
    <section @class(['table-card', 'payroll-edition-grid' => $slug === 'paie-edition'])>
      <div class="table-responsive">
      <table class="table" id="moduleTable" @if(!in_array($slug, ['utilisateurs', 'paie-edition'])) data-paginated-table @endif>
          <thead>
            <tr>
              @foreach ($page['columns'] ?? [] as $column)
                <th @class(['actions-cell' => $loop->last && $slug !== 'paie-edition'])>{{ $column }}</th>
              @endforeach
            </tr>
          </thead>
          <tbody>
            @if (!empty($page['rows']))
            @foreach ($page['rows'] as $row)
              @php
                $rowIndex = $loop->index;
                $rowFilter = data_get($moduleData, 'row_filters.'.$rowIndex, []);
              @endphp
              <tr
                data-table-row
                @if ($connected)
                  data-payroll-row
                  data-payroll-ia="{{ data_get($rowFilter, 'ia_id') }}"
                  data-payroll-ief="{{ data_get($rowFilter, 'ief_id') }}"
                  data-payroll-matricule="{{ data_get($rowFilter, 'matricule') }}"
                @endif
              >
                @foreach ($row as $cell)
                  <td @class(['actions-cell' => $loop->last && $slug !== 'paie-edition', 'edition-text-cell' => $slug === 'paie-edition' && in_array(mb_strtolower(trim((string) ($page['columns'][$loop->index] ?? ''))), ['prénom(s)', 'nom', 'compte', 'banque', 'sortant', 'syndicat', 'syndicatdeux', 'categ.', 'etab', 'numerobanque', 'codeguichet'], true)])>
                    {{-- Une cellule peut être un badge, des actions ou du texte. --}}
                    @if ($connected && is_array($cell) && isset($cell['badge']))
                      <span class="badge badge-{{ $cell['badge'] }}">{{ $cell['value'] }}</span>
                    @elseif ($connected && is_array($cell) && isset($cell['actions']))
                      @foreach ($cell['actions'] as $cellAction)
                        @if ($cellAction['code'] === 'view-payslip')
                          <a
                            class="btn-table-action"
                            href="{{ $cellAction['url'] ?? route('paie.payslip', ['payslip' => data_get($cellAction, 'payload.payroll_payslip_id')]) }}"
                          >
                            {{ $cellAction['label'] }}
                          </a>
                        @else
                          <button
                            class="btn-table-action"
                            type="button"
                            data-payroll-action="{{ $cellAction['code'] }}"
                            data-action-defaults="{{ json_encode($cellAction['payload'] ?? [], JSON_UNESCAPED_UNICODE) }}"
                          >
                            {{ $cellAction['label'] }}
                          </button>
                        @endif
                      @endforeach
                    @elseif ($connected)
                      {{ $cell }}
                    @else
                      {!! $cell !!}
                    @endif
                  </td>
                @endforeach
              </tr>
            @endforeach
            @else
              <tr class="table-empty-row">
                <td colspan="{{ max(1, count($page['columns'] ?? [])) }}" class="table-empty-cell">
                  Aucune donnée disponible pour cette sélection.
                </td>
              </tr>
            @endif
          </tbody>
        </table>
      </div>
      {{-- Boutons de validation uniquement pour la page Édition --}}
      @if ($slug === 'paie-edition' && !empty($page['rows']))
      @php
        $editionRows = collect($page['rows'] ?? []);
        $editionColumns = collect($page['columns'] ?? [])->values();
        $editionFilterLabel = function ($names, $fallback) use ($moduleData, $page) {
          $filter = collect($moduleData['filters'] ?? $page['filters'] ?? [])->first(fn ($f) => is_array($f) && in_array($f['name'] ?? '', $names, true));
          $value = $filter['value'] ?? '';
          $option = collect($filter['options'] ?? [])->first(fn ($o) => (string) ($o['value'] ?? '') === (string) $value);
          return filled($value) ? ($option['label'] ?? $fallback) : $fallback;
        };
        $editionNetIndex = $editionColumns->search(fn ($c) => in_array(mb_strtolower(trim($c)), ['net à percevoir', 'salaire net'], true));
        $editionNetValues = $editionRows->map(function ($row) use ($editionNetIndex) {
          if ($editionNetIndex === false) return null;
          $value = preg_replace('/[\s\x{00A0}\x{202F}]/u', '', str_replace('FCFA', '', (string) ($row[$editionNetIndex] ?? '')));
          return is_numeric($value) ? (float) $value : null;
        });
        $editionTotal = $editionNetValues->containsStrict(null) ? 'Non calculé' : number_format($editionNetValues->sum(), 0, ',', ' ').' FCFA';
      @endphp
      <template id="editionPrintTemplate">
        <article class="salary-statement-document">
          <header class="salary-statement-official-header">
            <div class="salary-statement-republic">
              <img src="{{ asset('assets/images/flag-senegal.svg') }}" alt="Drapeau du Sénégal">
              <div><strong>République du Sénégal</strong><span>Un Peuple · Un But · Une Foi</span></div>
            </div>
            <div class="salary-statement-title">
              <span>Ministère de l’Emploi et de la Formation Professionnelle et Technique</span>
              <h2>Édition de la paie</h2>
              <strong>{{ mb_strtoupper(data_get($moduleData, 'period.label', '') ?? '') }}</strong>
            </div>
            <div class="salary-statement-edition-meta">
              <span>Année académique</span><strong>{{ $editionFilterLabel(['annee_academique_id', 'academic_year_id'], 'Toutes') }}</strong>
              <small>Édité le {{ now()->format('d/m/Y à H:i') }}</small>
            </div>
          </header>
          <section class="salary-statement-scope">
            <div><span>Corps</span><strong>{{ $editionFilterLabel(['statuts_enseignant_id', 'statut_enseignant_id', 'corps_id'], 'Tous les corps') }}</strong></div>
            <div><span>Inspection académique</span><strong>{{ $moduleData['scope_label'] ?? $editionFilterLabel(['ia_id'], 'Toutes les IA') }}</strong></div>
            <div><span>IEF</span><strong>{{ $editionFilterLabel(['ief_id'], 'Toutes les IEF') }}</strong></div>
            <div><span>Effectif</span><strong>{{ $editionRows->count() }} agent(s)</strong></div>
            <div><span>Unité</span><strong>Franc CFA (FCFA)</strong></div>
          </section>
          <div class="salary-statement-table-wrap">
            <table class="salary-statement-table">
              <thead><tr>@foreach ($editionColumns as $column)<th>{{ $column }}</th>@endforeach</tr></thead>
              <tbody>
                @foreach ($editionRows as $row)
                  <tr>@foreach ($editionColumns as $index => $column)<td>{{ $row[$index] ?? '—' }}</td>@endforeach</tr>
                @endforeach
              </tbody>
            </table>
          </div>
          <p class="edition-print-total">Montant total à engager : <strong>{{ $editionTotal }}</strong></p>
          <footer class="salary-statement-footer">
            <div><strong>État préparatoire de paie</strong><span>Document établi à partir des données de l’édition sélectionnée. Ne vaut pas certification du service fait.</span></div>
            <div class="salary-statement-signatory"><span>Ordonnateur de crédit</span><strong>L’Inspecteur de l’Éducation et de la Formation (IEF)</strong></div>
            <div class="salary-statement-signatory"><span>Visa et signature</span><strong>Le responsable habilité de la paie</strong></div>
          </footer>
        </article>
      </template>
      <script>
        function printPayrollEdition() {
          const template = document.getElementById('editionPrintTemplate');
          const popup = window.open('', '_blank');
          if (!popup) { alert('Autorisez les fenêtres contextuelles pour imprimer.'); return; }
          const css = `
            @page { size: A3 landscape; margin: 9mm; }
            * { box-sizing: border-box; }
            body { font-family: Arial, sans-serif; color: #24352d; margin: 0; font-size: 10pt; }
            .salary-statement-official-header { display: grid; grid-template-columns: 1fr 2fr 1fr; gap: 12px; align-items: center; border-bottom: 2px solid #196438; padding: 12px 0; }
            .salary-statement-republic { display: flex; align-items: center; gap: 10px; }
            .salary-statement-republic img { width: 44px; }
            .salary-statement-republic span, .salary-statement-edition-meta span, .salary-statement-edition-meta small, .salary-statement-footer span { display: block; }
            .salary-statement-title { text-align: center; }
            .salary-statement-title h2 { color: #196438; margin: 5px 0; text-transform: uppercase; }
            .salary-statement-edition-meta { text-align: right; }
            .salary-statement-scope { display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px; margin: 12px 0; }
            .salary-statement-scope div { border: 1px solid #cbd9d0; padding: 7px; }
            .salary-statement-scope span { display: block; color: #52665a; font-size: 9pt; }
            .salary-statement-table { border-collapse: collapse; width: 100%; table-layout: fixed; font-size: 6.5pt; }
            .salary-statement-table th, .salary-statement-table td { border: 1px solid #a9bdb0; padding: 3px 2px; overflow-wrap: anywhere; vertical-align: middle; }
            .salary-statement-table th { background: #196438; color: white; text-align: center; }
            .salary-statement-table td { text-align: right; }
            .salary-statement-table td:nth-child(-n+3) { text-align: left; }
            .salary-statement-table th:nth-child(2), .salary-statement-table th:nth-child(3) { width: 5%; }
            .salary-statement-table tbody tr:nth-child(even) { background: #f0f7f2; }
            thead { display: table-header-group; } tr { break-inside: avoid; }
            .edition-print-total { text-align: right; padding: 8px; border: 1px solid #cbd9d0; }
            .salary-statement-footer { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 20px; margin-top: 18px; break-inside: avoid; }
            .salary-statement-signatory { text-align: center; min-height: 65px; }
            @media print { * { print-color-adjust: exact; -webkit-print-color-adjust: exact; } }
          `;
          popup.document.open();
          popup.document.write('<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Édition de la paie - SICORE</title><style>' + css + '</style></head><body></body></html>');
          popup.document.body.appendChild(popup.document.importNode(template.content, true));
          popup.document.close();
          const images = Array.from(popup.document.images);
          Promise.all(images.map(img => img.complete ? Promise.resolve() : new Promise(resolve => { img.addEventListener('load', resolve, {once:true}); img.addEventListener('error', resolve, {once:true}); }))).then(() => { popup.focus(); popup.print(); });
        }
      </script>
      <div class="edition-footer-actions" style="display: flex; align-items: center; justify-content: space-between; padding: 15px; background: #f8fafc; border-top: 1px solid #e2e8f0; margin-top: 10px;">
        <div style="display: flex; gap: 10px;">
          @if (data_get($moduleData, 'edition.can_validate') && data_get($moduleData, 'edition.status') !== 'validee')
            <button type="button" class="btn-primary" data-edition-validate>Valider l’Édition des {{ mb_strtolower((string) data_get($moduleData, 'edition.corps_label')) }}</button>
          @endif
          <button type="button" class="btn-secondary" onclick="printPayrollEdition()">Imprimer</button>
          <button type="button" class="btn-secondary">Annuler</button>
        </div>
        <div style="font-weight: bold; font-size: 1.1rem;">
          Montant à engager : <span style="color: #b91c1c;">{{ $editionTotal }}</span>
        </div>
      </div>
      @endif
      <p class="empty-message">Aucune donnée trouvée.</p>
      {{--
        Pagination locale commune à toutes les pages. Le script
        public/assets/js/app.js affiche uniquement les lignes de la page
        courante et recalcule les pages après une recherche IA/IEF/matricule.
      --}}
      @if ($slug === 'utilisateurs')
        @include('pages.administration.utilisateurs.pagination')
      @else
      <nav
        class="pagination"
        data-table-pagination
        data-table-target="#moduleTable"
        data-current-page="1"
        aria-label="Pagination du tableau"
      >
        <p class="pagination-summary" data-pagination-summary aria-live="polite"></p>
        <div class="pagination-controls">
          <button class="page-btn page-btn-direction" type="button" data-page-action="previous" aria-label="Page précédente">Précédent</button>
          <span class="page-numbers" data-page-numbers></span>
          <button class="page-btn page-btn-direction" type="button" data-page-action="next" aria-label="Page suivante">Suivant</button>
          <label class="visually-hidden" for="{{ $slug }}-page-size">Nombre de lignes par page</label>
          <select class="page-size-select" id="{{ $slug }}-page-size" data-page-size aria-label="Nombre de lignes par page">
            <option value="10" selected>10</option>
            <option value="20">20</option>
            <option value="50">50</option>
          </select>
        </div>
      </nav>
      @endif
    </section>
    @endif
    @endif
  </section>
</main>

@if ($connected)
  {{--
    Modale unique des actions Paie. payroll.js crée les champs dans
    data-payroll-fields depuis la configuration JavaScript située plus bas.
  --}}
  <div class="payroll-modal-backdrop" data-payroll-modal hidden>
    <section class="payroll-modal" role="dialog" aria-modal="true" aria-labelledby="payrollModalTitle">
      <form data-payroll-form novalidate>
        <header class="payroll-modal-header">
          <div>
            <span class="auth-kicker">Opération sécurisée</span>
            <h2 id="payrollModalTitle" data-payroll-modal-title>Gestion de la paie</h2>
          </div>
          <button class="payroll-modal-close" type="button" data-payroll-modal-close aria-label="Fermer">&times;</button>
        </header>
        <p class="payroll-confirmation" data-payroll-confirmation hidden></p>
        <div class="payroll-form-grid" data-payroll-fields></div>
        <div class="form-status" data-payroll-status role="alert"></div>
        <footer class="payroll-modal-actions">
          <button class="btn-secondary" type="button" data-payroll-modal-close>Annuler</button>
          <button class="btn-primary" type="submit" data-payroll-submit>
            <i class="fa-solid fa-check" aria-hidden="true"></i>
            Confirmer
          </button>
        </footer>
      </form>
    </section>
  </div>

  @push('scripts')
    {{-- Transmettre proprement les données PHP au script payroll.js. --}}
    <script>
      window.SICOREPayrollPage = {{ Illuminate\Support\Js::from([
        'slug' => $slug,
        'data' => $moduleData,
        'forms' => $payrollForms,
        'actionUrl' => route('paie.action', ['action' => '__ACTION__']),
      ]) }};
    </script>
    <script src="{{ asset('assets/js/payroll.js') }}?v={{ filemtime(public_path('assets/js/payroll.js')) }}" defer></script>
  @endpush
@endif
