@extends('layouts.app')
@section('title', 'SICORE - Projections budgétaires')
@section('content')
@php
    $options = $options ?? [];
    $filters = $filters ?? [];
    $records = $records ?? [];
    $periodes = $periodes ?? [];
    $stats = $stats ?? [];
    $anomalies = $anomalies ?? [];
    $calendrier = $calendrier ?? [];
    $hasConsulted = $hasConsulted ?? false;

    // Conserver la précision des montants décimaux retournés par l'API.
    $montant = static function ($value) {
        if ($value === null || $value === '') return '—';
        $parts = explode('.', (string) $value, 2);
        $entier = preg_replace('/\B(?=(\d{3})+(?!\d))/', ' ', $parts[0]);
        $decimales = str_pad($parts[1] ?? '', 2, '0');
        return $entier . ($decimales === '00' ? '' : ',' . $decimales);
    };
    $pourcentage = static fn ($v) => $v === null ? '—' : number_format((float) $v, 2, ',', ' ') . ' %';
    $estPositif = static fn ($v) => is_numeric($v) && (float) $v > 0;
    $valeurFiltre = static fn ($cle, $defaut = '') => $hasConsulted ? ($filters[$cle] ?? $defaut) : old($cle, $filters[$cle] ?? $defaut);
    $choix = static function (string $key, string $list) use ($options, $filters) {
        $id = (string) ($filters[$key] ?? '');
        $option = collect($options[$list] ?? [])->first(fn ($item) => (string) ($item['id'] ?? '') === $id);
        return $option['libelle'] ?? $option['label'] ?? '—';
    };
    $reference = $calendrier['periode_reference']['label'] ?? '—';
    $corpsLibelle = $choix('corps_enseignant_id', 'corps_enseignants');
    $anneeLibelle = $choix('annee_academique_id', 'annees_academiques');
    $iaLibelle = empty($filters['ia_id']) ? 'Toutes les IA' : $choix('ia_id', 'ias');
    $iaNoms = collect($options['ias'] ?? [])->pluck('libelle', 'id');
    $cartes = [
        ['key'=>'montant_ventile','label'=>'Crédits ventilés','icon'=>'fa-layer-group','tone'=>'blue'],
        ['key'=>'engagement_cumule','label'=>'Engagements cumulés','icon'=>'fa-file-invoice-dollar','tone'=>'orange'],
        ['key'=>'montant_disponible_initial','label'=>'Crédits disponibles','icon'=>'fa-wallet','tone'=>'green'],
        ['key'=>'besoins_anterieurs','label'=>'Besoins antérieurs connus','icon'=>'fa-clock-rotate-left','tone'=>'orange'],
        ['key'=>'besoins_futurs_connus','label'=>'Besoins futurs connus','icon'=>'fa-calendar-days','tone'=>'blue'],
        ['key'=>'credit_complementaire_estime','label'=>'Crédits complémentaires estimés','icon'=>'fa-triangle-exclamation','tone'=>'red'],
        ['key'=>'montant_disponible_final','label'=>'Solde prévisionnel final','icon'=>'fa-coins','tone'=>'green'],
        ['key'=>'taux_consommation_previsionnel','label'=>'Consommation prévisionnelle','icon'=>'fa-chart-pie','tone'=>'blue'],
    ];

    // Échelle uniquement graphique, sans incidence sur les calculs financiers.
    $points = [];
    if ($hasConsulted) {
        $points[] = ['label' => $reference, 'value' => $stats['montant_disponible_initial'] ?? null];
        foreach ($periodes as $p) {
            $points[] = ['label' => $p['label'] ?? $p['code'] ?? '—', 'value' => $p['montant_disponible_apres'] ?? null];
        }
    }
    $maximumGraphique = max(1, ...array_map(fn ($point) => abs((float) ($point['value'] ?? 0)), $points ?: [['value'=>0]]));
    $moisVirtuels = count(array_filter($periodes, fn ($p) => !empty($p['est_virtuelle'])));
@endphp

<main class="main-content dp-page">
    <x-topbar title="Projections budgétaires" subtitle="Gestion de la paie > Délégations de crédits" icon="fa-solid fa-chart-line" :search-id="null" />
    <section class="content-area">
        @if($errors->any())
            <div class="dp-alert dp-alert-error" role="alert">
                <strong>Critères invalides</strong>
                <ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
            </div>
        @endif
        @if(!empty($apiError))
            <div class="dp-alert dp-alert-error" role="alert">
                <strong>{{ $apiError['title'] ?? 'Projection indisponible' }}</strong>
                <p>{{ $apiError['message'] ?? '' }}</p>
                @foreach(($apiError['errors'] ?? []) as $messages)
                    @foreach((array) $messages as $message)<div>{{ $message }}</div>@endforeach
                @endforeach
            </div>
        @endif

        <section class="dp-panel dp-filter-panel">
            <header class="dp-panel-header">
                <span class="dp-heading-icon"><i class="fa-solid fa-filter" aria-hidden="true"></i></span>
                <div><h2>Critères de projection</h2><p>Sélectionnez une période de référence et un corps d'enseignant.</p></div>
            </header>
            <form id="dp-form" method="GET" action="{{ route('paie.projection') }}">
                <input type="hidden" name="consulter" value="1">
                <input type="hidden" name="type_edition" value="salaire">
                <div class="dp-filter-grid">
                    <div class="dp-field">
                        <label for="dp-annee">Année académique <span class="dp-required">*</span></label>
                        <select id="dp-annee" name="annee_academique_id" required>
                            <option value="">Sélectionner</option>
                            @foreach($options['annees_academiques'] ?? [] as $option)
                                <option value="{{ $option['id'] }}" @selected((string) $valeurFiltre('annee_academique_id') === (string) $option['id'])>{{ $option['libelle'] ?? $option['id'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="dp-field">
                        <label for="dp-periode">Période de référence <span class="dp-required">*</span></label>
                        <select id="dp-periode" name="period_id" required>
                            <option value="">Sélectionner</option>
                            @foreach($options['periodes_paie'] ?? [] as $option)
                                <option value="{{ $option['id'] }}" data-year="{{ $option['annee_academique_id'] ?? '' }}" @selected((string) $valeurFiltre('period_id') === (string) $option['id'])>{{ $option['label'] ?? $option['code'] ?? $option['id'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="dp-field">
                        <label for="dp-corps">Corps d'enseignant <span class="dp-required">*</span></label>
                        <select id="dp-corps" name="corps_enseignant_id" required>
                            <option value="">Sélectionner</option>
                            @foreach($options['corps_enseignants'] ?? [] as $option)
                                <option value="{{ $option['id'] }}" @selected((string) $valeurFiltre('corps_enseignant_id') === (string) $option['id'])>{{ $option['libelle'] ?? $option['code'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="dp-field">
                        <label for="dp-ia">Inspection d'académie</label>
                        <select id="dp-ia" name="ia_id">
                            <option value="">Toutes les IA</option>
                            @foreach($options['ias'] ?? [] as $option)
                                <option value="{{ $option['id'] }}" @selected((string) $valeurFiltre('ia_id') === (string) $option['id'])>{{ $option['libelle'] ?? $option['code'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="dp-field">
                        <label for="dp-horizon">Horizon de projection</label>
                        <select id="dp-horizon" name="horizon" required>
                            @for($h = 1; $h <= 12; $h++)
                                <option value="{{ $h }}" @selected((int) $valeurFiltre('horizon', 12) === $h)>{{ $h === 12 ? 'Jusqu’à la fin du cycle (septembre)' : $h . ' mois' }}</option>
                            @endfor
                        </select>
                    </div>
                </div>
                <div class="dp-form-footer">
                    <p><i class="fa-solid fa-circle-info" aria-hidden="true"></i> La simulation commence après le mois de référence et s'arrête au plus tard en septembre.</p>
                    <div class="dp-actions">
                        <a href="{{ route('paie.projection') }}" class="btn-secondary"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Réinitialiser</a>
                        <button type="submit" id="dp-submit" class="btn-primary"><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Projeter</button>
                    </div>
                </div>
            </form>
        </section>

        <div id="dp-changed" class="dp-alert dp-alert-info" hidden role="status">
            <i class="fa-solid fa-circle-info" aria-hidden="true"></i> Les filtres ont changé. Cliquez sur <strong>Projeter</strong> pour actualiser les résultats.
        </div>

        @if($hasConsulted)
        <div id="dp-results">
            <header class="dp-result-heading">
                <div>
                    <h2>Synthèse de la projection</h2>
                    <p>{{ $corpsLibelle }} · {{ $iaLibelle }} · {{ $anneeLibelle }}</p>
                    <p>Référence : {{ $reference }} @if(count($periodes)) · {{ count($periodes) }} mois projeté(s) @endif</p>
                </div>
                <div class="dp-actions dp-export">
                    <button type="button" class="btn-secondary" id="dp-print"><i class="fa-solid fa-print" aria-hidden="true"></i> Imprimer / PDF</button>
                    <button type="button" class="btn-secondary" id="dp-csv-month"><i class="fa-solid fa-file-csv" aria-hidden="true"></i> CSV mensuel</button>
                    <button type="button" class="btn-secondary" id="dp-csv-ia"><i class="fa-solid fa-file-csv" aria-hidden="true"></i> CSV par IA</button>
                </div>
            </header>

            @if(empty($stats['donnees_completes']))
                <div class="dp-alert dp-alert-warning" role="status">
                    <strong><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Projection partielle</strong>
                    <p>{{ $stats['nombre_ias_sans_reference'] ?? 0 }} IA sans paie de référence exploitable sur {{ $stats['nombre_ias'] ?? count($records) }}. {{ $stats['nombre_ias_projection_partielle'] ?? 0 }} IA présentent une projection partielle. Les montants affichés concernent uniquement les besoins connus ; ils ne constituent pas une estimation exhaustive.</p>
                </div>
            @endif

            @if($estPositif($stats['montant_a_affecter'] ?? null))
                <div class="dp-alert dp-alert-warning">
                    <strong>Affectations à vérifier : {{ $montant($stats['montant_a_affecter']) }} FCFA</strong>
                    <p>Ces besoins non couverts nécessitent un rapprochement budgétaire ; ils ne sont pas intégrés aux crédits complémentaires estimés.</p>
                </div>
            @endif

            <div class="dp-stats">
                @foreach($cartes as $carte)
                    @php
                        $v = $stats[$carte['key']] ?? null;
                        $unite = $carte['key'] === 'taux_consommation_previsionnel' ? '' : 'FCFA';
                        $ton = $carte['tone'];
                        if ($carte['key'] === 'montant_disponible_final' && is_numeric($v) && (float) $v < 0) $ton = 'red';
                        if ($carte['key'] === 'credit_complementaire_estime' && !$estPositif($v)) $ton = 'green';
                    @endphp
                    <article class="dp-stat">
                        <span class="dp-stat-icon dp-{{ $ton }}"><i class="fa-solid {{ $carte['icon'] }}" aria-hidden="true"></i></span>
                        <span class="dp-stat-label">{{ $carte['label'] }}</span>
                        <strong class="dp-stat-number dp-{{ $ton }}">{{ $unite === '' ? $pourcentage($v) : $montant($v) }}</strong>
                        @if($unite !== '')<small>{{ $unite }}</small>@endif
                    </article>
                @endforeach
            </div>

            <section class="dp-panel">
                <header class="dp-panel-header">
                    <span class="dp-heading-icon"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i></span>
                    <div><h2>Couverture des besoins connus</h2><p>Les crédits ne sont pas transférés entre IA ni entre lignes budgétaires.</p></div>
                </header>
                @php
                    $besoinsConnus = $stats['besoins_totaux_connus'] ?? null;
                    $couvert = $stats['montant_couvert'] ?? null;
                    $ratioCouverture = is_numeric($besoinsConnus) && (float) $besoinsConnus > 0 && is_numeric($couvert)
                        ? min(100, max(0, ((float) $couvert / (float) $besoinsConnus) * 100))
                        : null;
                @endphp
                <div class="dp-coverage-grid">
                    <div><span>Besoins totaux connus</span><strong>{{ $montant($besoinsConnus) }} F</strong></div>
                    <div><span>Montant couvert simulé</span><strong class="dp-green">{{ $montant($couvert) }} F</strong></div>
                    <div><span>Montant non couvert connu</span><strong class="dp-red">{{ $montant($stats['montant_non_couvert'] ?? null) }} F</strong></div>
                </div>
                @if($ratioCouverture !== null)
                    <div class="dp-progress" role="progressbar" aria-label="Taux de couverture des besoins connus" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($ratioCouverture, 2) }}"><span style="width:{{ round($ratioCouverture, 4) }}%"></span></div>
                    <p class="dp-muted">{{ $pourcentage($ratioCouverture) }} des besoins connus couverts dans la simulation.</p>
                @else
                    <p class="dp-muted">Taux de couverture non calculable en l'absence de besoins connus positifs.</p>
                @endif
            </section>

            <section class="dp-panel">
                <header class="dp-panel-header">
                    <span class="dp-heading-icon"><i class="fa-solid fa-chart-column" aria-hidden="true"></i></span>
                    <div><h2>Évolution des crédits disponibles</h2><p>Solde de référence puis soldes simulés à chaque fin de mois (FCFA).</p></div>
                </header>
                @if(count($periodes) > 0)
                    <div class="dp-chart" role="img" aria-label="Évolution des crédits disponibles ; chiffres détaillés dans le tableau mensuel">
                        @foreach($points as $index => $point)
                            @php $hauteur = min(100, abs((float) ($point['value'] ?? 0)) / $maximumGraphique * 100); @endphp
                            <div class="dp-chart-column">
                                <strong>{{ $montant($point['value']) }}</strong>
                                <div class="dp-bar-area"><div class="dp-bar {{ (float) ($point['value'] ?? 0) < 0 ? 'dp-bar-negative' : ($index === 0 ? 'dp-initial-bar' : '') }}" style="height:{{ $hauteur }}%"></div></div>
                                <span>{{ $point['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    @if(collect($points)->contains(fn ($p) => (float) ($p['value'] ?? 0) < 0))
                        <p class="dp-muted">Les barres représentent la valeur absolue des soldes. Un solde négatif est signalé en rouge.</p>
                    @endif
                @else
                    <p class="dp-muted">Le cycle se termine à la période de référence : aucun mois futur à projeter.</p>
                @endif
            </section>

            <section class="dp-panel">
                <header class="dp-panel-header">
                    <span class="dp-heading-icon"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></span>
                    <div><h2>Projections mensuelles</h2><p>Montants en FCFA · hors besoins antérieurs, déjà traités au début de la simulation.</p></div>
                </header>
                @if($moisVirtuels > 0)<p class="dp-note"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> {{ $moisVirtuels }} mois prévisionnel(s) n'ont pas encore de période de paie enregistrée.</p>@endif
                <div class="dp-table-wrap">
                    <table id="dp-month-table" class="dp-table">
                        <thead><tr><th scope="col">Période</th><th scope="col">Type</th><th scope="col" class="dp-num">Besoins connus</th><th scope="col" class="dp-num">Couvert</th><th scope="col" class="dp-num">Non couvert</th><th scope="col" class="dp-num">À affecter</th><th scope="col" class="dp-num">Solde après projection</th><th scope="col">Qualité des données</th></tr></thead>
                        <tbody>
                        @forelse($periodes as $p)
                            <tr data-export-row>
                                <td><strong>{{ $p['label'] ?? $p['code'] ?? '—' }}</strong></td>
                                <td>{{ !empty($p['est_virtuelle'])
    ? 'Période virtuelle'
    : 'Période existante' }}</td>
                                @foreach(['montant_demande_connu','montant_couvert','montant_non_couvert','montant_a_affecter','montant_disponible_apres'] as $key)
                                    @php $val = $p[$key] ?? null; @endphp
                                    <td class="dp-num {{ $key === 'montant_non_couvert' && $estPositif($val) ? 'dp-red' : '' }}" data-csv="{{ $val === null ? '' : str_replace('.', ',', (string) $val) }}">{{ $montant($val) }}</td>
                                @endforeach
                                <td><span class="dp-tag {{ !empty($p['donnees_completes']) ? 'dp-tag-green' : 'dp-tag-orange' }}">{{ !empty($p['donnees_completes']) ? 'Complètes' : 'Partielles' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="dp-empty-cell">Aucune période future dans le cycle.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="dp-panel">
                <header class="dp-panel-header">
                    <span class="dp-heading-icon"><i class="fa-solid fa-building-columns" aria-hidden="true"></i></span>
                    <div><h2>Situation par inspection d'académie</h2><p>Montants connus en FCFA · {{ count($records) }} IA dans le périmètre simulé.</p></div>
                </header>
                @if(count($records))
                    <div class="dp-table-tools">
                        <div class="dp-field"><label for="dp-search-ia">Rechercher une IA</label><input id="dp-search-ia" type="search" placeholder="Nom de l’inspection"></div>
                        <div class="dp-field"><label for="dp-size">Lignes par page</label><select id="dp-size"><option>5</option><option selected>10</option><option>25</option><option>50</option></select></div>
                    </div>
                @endif
                <div class="dp-table-wrap">
                    <table id="dp-ia-table" class="dp-table">
                        <thead><tr><th scope="col">IA</th><th scope="col">Dernière paie</th><th scope="col" class="dp-num">Masse mensuelle</th><th scope="col" class="dp-num">Crédit disponible</th><th scope="col" class="dp-num">Besoins antérieurs</th><th scope="col" class="dp-num">Besoins futurs</th><th scope="col" class="dp-num">Non couvert connu</th><th scope="col" class="dp-num">À affecter</th><th scope="col" class="dp-num">Solde final</th><th scope="col">Qualité de la projection</th></tr></thead>
                        <tbody>
                        @forelse($records as $row)
                            @php
                                $nom = $row['ia'] ?? $iaNoms[$row['ia_id'] ?? 0] ?? 'IA non identifiée';
                                $referenceAbsente = ($row['masse_salariale_mensuelle'] ?? null) === null;
                            @endphp
                            <tr data-export-row data-ia-row data-name="{{ $nom }}">
                                <td><strong>{{ $nom }}</strong></td>
                                <td>{{ $row['periode_reference_paie'] ?? 'Indisponible' }}
                                    @if(!empty($row['retard_mois']))<small class="dp-subcell">Retard : {{ $row['retard_mois'] }} mois</small>@endif
                                </td>
                                @foreach(['masse_salariale_mensuelle','montant_disponible_initial','besoins_anterieurs','besoins_futurs_connus','montant_non_couvert','montant_a_affecter','montant_disponible_final'] as $key)
                                    @php $val = $key === 'besoins_futurs_connus' && $referenceAbsente ? null : ($row[$key] ?? null); @endphp
                                    <td class="dp-num {{ $key === 'montant_non_couvert' && $estPositif($val) ? 'dp-red' : '' }}" data-csv="{{ $val === null ? '' : str_replace('.', ',', (string) $val) }}">{{ $montant($val) }}</td>
                                @endforeach
                                <td><span class="dp-tag {{ !empty($row['donnees_completes']) ? 'dp-tag-green' : 'dp-tag-orange' }}">{{ $referenceAbsente ? 'Sans référence' : (!empty($row['donnees_completes']) ? 'Complète' : 'Partielle') }}</span>
                                    @if($estPositif($row['montant_non_couvert'] ?? null))<small class="dp-subcell dp-red">Besoins non couverts</small>@endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="dp-empty-cell">Aucune IA dans le périmètre.</td></tr>
                        @endforelse
                            <tr id="dp-no-match" hidden><td colspan="10" class="dp-empty-cell">Aucune IA ne correspond à la recherche.</td></tr>
                        </tbody>
                    </table>
                </div>
                @if(count($records))
                    <div class="dp-pagination">
                        <span id="dp-count" aria-live="polite"></span>
                        <div class="dp-actions"><button type="button" id="dp-prev" class="btn-secondary">Précédent</button><span id="dp-page"></span><button type="button" id="dp-next" class="btn-secondary">Suivant</button></div>
                    </div>
                @endif
            </section>

            @if(count($anomalies))
                <details class="dp-panel dp-anomalies">
                    <summary><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Anomalies et références à vérifier ({{ count($anomalies) }})</summary>
                    <ul>
                        @foreach($anomalies as $anomalie)
                            <li><strong>{{ $anomalie['ia'] ?? $iaNoms[$anomalie['ia_id'] ?? 0] ?? 'Périmètre sélectionné' }}</strong> : {{ $anomalie['message'] ?? $anomalie['type'] ?? 'Situation à vérifier' }} @if(!empty($anomalie['mois']) && is_array($anomalie['mois'])) <small>({{ implode(', ', $anomalie['mois']) }})</small>@endif</li>
                        @endforeach
                    </ul>
                </details>
            @endif
            <div class="dp-note"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Simulation consultative, sans écriture financière. Les paies futures reposent sur les références disponibles, sans préjuger de l'évolution des effectifs ou des salaires.</div>
        </div>
        @else
            <section class="dp-panel dp-empty" id="dp-empty">
                <span class="dp-empty-icon"><i class="fa-solid fa-chart-line" aria-hidden="true"></i></span>
                <h2>{{ !empty($apiError) ? 'Projection indisponible' : 'En attente de projection' }}</h2>
                <p>{{ !empty($apiError) ? 'Veuillez vérifier les critères ou réessayer.' : 'Sélectionnez une année académique, une période et un corps d’enseignant, puis cliquez sur Projeter.' }}</p>
            </section>
        @endif
    </section>
</main>

<style>
.dp-page { --dp-ink:#172c31; --dp-muted:#64748b; --dp-border:#e2e8f0; --dp-green:#15765a; --dp-blue:#215caf; --dp-orange:#a85d0c; --dp-red:#b42318; color:var(--dp-ink); }
.dp-page [hidden]{display:none!important}
.dp-page .dp-panel { background:#fff; border:1px solid var(--dp-border); border-radius:12px; padding:22px; margin-bottom:20px; box-shadow:0 2px 8px rgba(15,23,42,.035); }
.dp-page .dp-panel-header { display:flex; align-items:center; gap:13px; padding-bottom:15px; margin-bottom:18px; border-bottom:1px solid var(--dp-border); }
.dp-page h2 {font-size:18px; font-weight:700; margin:0; line-height:1.35}
.dp-page p{margin:5px 0; line-height:1.5}
.dp-page .dp-panel-header p,.dp-page .dp-result-heading p,.dp-page .dp-muted { color:var(--dp-muted); font-size:13px; }
.dp-page .dp-heading-icon{ width:44px;height:44px;display:grid;place-items:center;flex-shrink:0;border-radius:10px;background:#eaf5ee;color:var(--dp-green);font-size:19px }
.dp-page .dp-filter-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(205px,1fr));gap:16px}
.dp-page .dp-field{min-width:0;display:flex;flex-direction:column;gap:7px}
.dp-page .dp-field label{font-weight:600;font-size:13px}
.dp-page .dp-field select,.dp-page .dp-field input{height:42px;min-width:0;width:100%;border:1px solid #ccd6df;border-radius:7px;background:#fff;padding:8px 10px;color:var(--dp-ink);font:inherit;font-size:14px}
.dp-page .dp-field select:focus,.dp-page .dp-field input:focus{outline:2px solid #86caaa;outline-offset:2px}
.dp-page .dp-required{color:var(--dp-red)}
.dp-page .dp-form-footer,.dp-page .dp-result-heading,.dp-page .dp-pagination{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}
.dp-page .dp-form-footer{margin-top:20px;padding-top:16px;border-top:1px solid var(--dp-border)}
.dp-page .dp-form-footer p{color:var(--dp-muted);font-size:12px;max-width:620px}
.dp-page .dp-actions{display:flex;align-items:center;gap:9px;flex-wrap:wrap}
.dp-page .dp-actions button:disabled{opacity:.5;cursor:not-allowed}
.dp-page .dp-result-heading{margin:26px 0 18px}
.dp-page .dp-result-heading h2{font-size:21px}
.dp-page .dp-alert{padding:14px 16px;border:1px solid;border-radius:9px;margin-bottom:18px;font-size:13px;line-height:1.55}
.dp-page .dp-alert ul{margin:7px 0 0;padding-left:20px}
.dp-page .dp-alert-warning{background:#fffbeb;border-color:#f3d48d;color:#854d0e}
.dp-page .dp-alert-error{background:#fef2f2;border-color:#fecaca;color:#991b1b}
.dp-page .dp-alert-info{background:#eff6ff;border-color:#bfdbfe;color:#1e40af}
.dp-page .dp-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}

@media (max-width: 1150px) {
    .dp-page .dp-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 480px) {
    .dp-page .dp-stats {
        grid-template-columns: 1fr;
    }
}
.dp-page .dp-stat{display:grid;grid-template-columns:40px minmax(0,1fr);align-items:center;column-gap:10px;row-gap:8px;background:#fff;border:1px solid var(--dp-border);border-radius:11px;padding:16px;box-shadow:0 2px 8px rgba(15,23,42,.03)}
.dp-page .dp-stat-icon{height:38px;width:38px;display:grid;place-items:center;font-size:17px;border-radius:9px;background:#f1f5f9}
.dp-page .dp-stat-label{font-size:12px;font-weight:600;color:#475569;line-height:1.4}
.dp-page .dp-stat-number{grid-column:1/-1;font-size:clamp(21px,2vw,28px);font-weight:750;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
.dp-page .dp-stat small{grid-column:1/-1;font-size:11px;color:var(--dp-muted)}
.dp-page .dp-green{color:var(--dp-green)} .dp-page .dp-blue{color:var(--dp-blue)} .dp-page .dp-orange{color:var(--dp-orange)} .dp-page .dp-red{color:var(--dp-red)}
.dp-page .dp-coverage-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:15px}
.dp-page .dp-coverage-grid div{display:flex;flex-direction:column;gap:6px}
.dp-page .dp-coverage-grid span{font-size:12px;color:var(--dp-muted)}
.dp-page .dp-coverage-grid strong{font-variant-numeric:tabular-nums;font-size:19px;overflow-wrap:anywhere}
.dp-page .dp-progress{height:13px;border-radius:20px;background:#f9dddd;overflow:hidden;margin:8px 0}
.dp-page .dp-progress span{height:100%;background:#25976c;display:block;border-radius:20px}
.dp-page .dp-chart{display:flex;align-items:stretch;gap:12px;overflow:auto;padding:15px 0 5px}
.dp-page .dp-chart-column{flex:1 0 95px;min-width:95px;display:flex;flex-direction:column;align-items:center;text-align:center;gap:9px;font-variant-numeric:tabular-nums}
.dp-page .dp-chart-column strong{font-size:12px;white-space:nowrap}
.dp-page .dp-chart-column span{font-size:11px;color:#475569;min-height:28px}
.dp-page .dp-bar-area{height:155px;width:100%;display:flex;align-items:flex-end;justify-content:center;background:repeating-linear-gradient(to top,#edf2f3 0,#edf2f3 1px,transparent 1px,transparent 25%);border-bottom:1px solid var(--dp-border)}
.dp-page .dp-bar{width:62%;max-width:75px;background:#3a9b79;border-radius:5px 5px 0 0}
.dp-page .dp-initial-bar{background:#315da7} .dp-page .dp-bar-negative{background:#c0473d}
.dp-page .dp-table-wrap{overflow-x:auto;max-width:100%;border:1px solid var(--dp-border);border-radius:8px}
.dp-page .dp-table{width:100%;border-collapse:collapse;font-size:12px}
.dp-page .dp-table thead th{background:#edf5f0;color:#26463a;font-weight:700;text-align:left;vertical-align:bottom;min-width:94px;line-height:1.35}
.dp-page .dp-table :is(td,th){padding:12px 11px;border-bottom:1px solid var(--dp-border);vertical-align:middle}
.dp-page .dp-table tbody tr:last-child td{border-bottom:0}
.dp-page .dp-table tbody tr:nth-child(even){background:#f8fafc}
.dp-page .dp-table tbody tr:hover{background:#f0f7f3}
.dp-page .dp-table .dp-num{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
.dp-page .dp-subcell{display:block;font-size:11px;margin-top:4px;line-height:1.35;color:var(--dp-muted)}
.dp-page .dp-subcell.dp-red{color:var(--dp-red)}
.dp-page .dp-tag{display:inline-block;padding:4px 7px;border-radius:6px;font-weight:600;font-size:11px;white-space:nowrap}
.dp-page .dp-tag-green{color:#166534;background:#dcfce7}
.dp-page .dp-tag-orange{color:#92400e;background:#fef3c7}
.dp-page .dp-table-tools{display:flex;align-items:end;gap:12px;flex-wrap:wrap;margin-bottom:15px}
.dp-page .dp-table-tools .dp-field:first-child{flex:1 0 210px;max-width:340px}
.dp-page .dp-pagination{font-size:12px;color:var(--dp-muted);padding-top:16px}
.dp-page .dp-empty-cell{text-align:center!important;color:var(--dp-muted);padding:28px!important}
.dp-page .dp-empty{padding:50px 20px;text-align:center}
.dp-page .dp-empty-icon{display:grid;place-items:center;margin:0 auto 16px;height:60px;width:60px;border-radius:16px;background:#ecf5ef;color:var(--dp-green);font-size:27px}
.dp-page .dp-empty p{color:var(--dp-muted);max-width:550px;margin:8px auto 0;font-size:14px}
.dp-page .dp-note{font-size:12px;color:#475569;background:#f2f6f8;border-radius:7px;padding:10px 12px;margin:0 0 14px;line-height:1.55}
.dp-page .dp-anomalies summary{font-weight:700;cursor:pointer;color:#854d0e}
.dp-page .dp-anomalies ul{font-size:13px;line-height:1.6;padding-left:21px;margin:14px 0 0}
.dp-page .dp-anomalies li{padding:4px 0}
@media(max-width:650px){
    .dp-page .dp-panel{padding:15px}
    .dp-page .dp-filter-grid{grid-template-columns:1fr}
    .dp-page .dp-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
    .dp-page .dp-stat{padding:12px;grid-template-columns:1fr}
    .dp-page .dp-stat-number{font-size:20px}
    .dp-page .dp-form-footer .dp-actions{width:100%}
}
@media(max-width:360px){.dp-page .dp-stats{grid-template-columns:1fr}}
@media print {
    .dp-page .dp-filter-panel,.dp-page .dp-export,.dp-page .dp-table-tools,.dp-page .dp-pagination,.dp-page #dp-changed{display:none!important}
    .dp-page #dp-results:not([hidden]) [data-ia-row][hidden]{display:table-row!important}
    .dp-page .dp-table-wrap,.dp-page .dp-chart{overflow:visible}
    .dp-page .dp-panel,.dp-page .dp-stat{box-shadow:none}
    .dp-page .dp-panel-header{break-after:avoid}
    .dp-page .dp-table{font-size:9px}
    .dp-page .dp-table :is(td,th){padding:5px 4px;white-space:normal!important;min-width:0}
    .dp-page .dp-table thead{display:table-header-group}
    .dp-page .dp-table tr{break-inside:avoid}
    .dp-page .dp-chart-column{min-width:0;flex:1}
}
</style>
<script>
(function () {
    const form = document.getElementById('dp-form');
    const year = document.getElementById('dp-annee');
    const period = document.getElementById('dp-periode');
    const results = document.getElementById('dp-results');
    const changed = document.getElementById('dp-changed');
    const submit = document.getElementById('dp-submit');
    if (!form || !year || !period) return;

    const syncPeriods = () => {
        let selectedValid = !period.value;
        [...period.options].forEach(option => {
            if (!option.value) return;
            const visible = year.value !== '' && option.dataset.year === year.value;
            option.hidden = !visible;
            option.disabled = !visible;
            if (option.selected && visible) selectedValid = true;
        });
        if (!selectedValid) period.value = '';
        period.disabled = !year.value;
    };
    syncPeriods();

    const signature = () => JSON.stringify([...new FormData(form)].map(([key,value]) => [key,String(value)]));
    const initial = signature();
    form.addEventListener('change', event => {
        if (event.target === year) syncPeriods();
        if (results && changed) {
            const dirty = signature() !== initial;
            results.hidden = dirty;
            changed.hidden = !dirty;
        }
    });
    form.addEventListener('submit', () => {
        if (submit) {
            submit.disabled = true;
            submit.textContent = 'Calcul en cours…';
        }
    });
    window.addEventListener('pageshow', () => {
        if (submit) {
            submit.disabled = false;
            submit.textContent = 'Projeter';
        }
    });

    const rows = [...document.querySelectorAll('[data-ia-row]')];
    const search = document.getElementById('dp-search-ia');
    const size = document.getElementById('dp-size');
    const prev = document.getElementById('dp-prev');
    const next = document.getElementById('dp-next');
    const pageLabel = document.getElementById('dp-page');
    const count = document.getElementById('dp-count');
    const noMatch = document.getElementById('dp-no-match');
    let page = 1;
    const normalize = value => String(value ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    const render = () => {
        if (!rows.length || !search || !size) return;
        const query = normalize(search.value);
        const shown = rows.filter(row => normalize(row.dataset.name).includes(query));
        const take = Number(size.value) || 10;
        const pages = Math.max(1, Math.ceil(shown.length / take));
        page = Math.min(Math.max(1, page), pages);
        const start = (page - 1) * take;
        rows.forEach(row => { row.hidden = true; });
        shown.slice(start, start + take).forEach(row => { row.hidden = false; });
        if (noMatch) noMatch.hidden = shown.length !== 0;
        if (count) count.textContent = shown.length ? (start + 1) + '–' + Math.min(start + take, shown.length) + ' sur ' + shown.length + ' IA' : '0 IA';
        if (pageLabel) pageLabel.textContent = page + ' / ' + pages;
        if (prev) prev.disabled = page === 1;
        if (next) next.disabled = page >= pages;
    };
    search?.addEventListener('input', () => { page = 1; render(); });
    size?.addEventListener('change', () => { page = 1; render(); });
    prev?.addEventListener('click', () => { page--; render(); });
    next?.addEventListener('click', () => { page++; render(); });
    render();

    // Export CSV UTF-8 avec séparateur français, importable dans Excel.
    // Les données textuelles non fiables sont protégées contre l'injection
    // de formules dans les tableurs.
    const exportCsv = (tableId, name) => {
        const table = document.getElementById(tableId);
        if (!table || results?.hidden) return;
        const output = [table.tHead.rows[0], ...table.querySelectorAll('tbody tr[data-export-row]')];
        const csv = output.map(row => [...row.cells].map(cell => {
            const isNumber = cell.hasAttribute('data-csv');
            let value = isNumber ? cell.dataset.csv : cell.innerText.trim().replace(/\s+/g, ' ');
            // innerText d'une ligne cachée peut être vide selon le navigateur.
            if (!isNumber && !value) value = cell.textContent.trim().replace(/\s+/g, ' ');
            if ((!isNumber || !/^-?\d+(,\d+)?$/.test(value)) && /^[=+\-@\t\r\n]/.test(value)) value = "'" + value;
            return '"' + value.replace(/"/g, '""') + '"';
        }).join(';')).join('\r\n');
        const url = URL.createObjectURL(new Blob(['\ufeff' + csv], {type:'text/csv;charset=utf-8;'}));
        const link = document.createElement('a');
        link.href = url;
        link.download = name + '.csv';
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    };
    document.getElementById('dp-csv-month')?.addEventListener('click', () => exportCsv('dp-month-table','sicore-projections-mensuelles'));
    document.getElementById('dp-csv-ia')?.addEventListener('click', () => exportCsv('dp-ia-table','sicore-projections-par-ia'));
    document.getElementById('dp-print')?.addEventListener('click', () => {
        if (!results?.hidden) window.print();
    });
})();
</script>
@endsection
