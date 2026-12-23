@extends('layouts.app')
@section('title', 'SICORE - Édition des délégations de crédits')
@section('content')
@php
    $indicateurs = [
        ['key'=>'nombre_delegations','label'=>'Délégations','icon'=>'fa-file-signature','color'=>'blue'],
        ['key'=>'nombre_ventilations','label'=>'Ventilations','icon'=>'fa-layer-group','color'=>'purple'],
        ['key'=>'nombre_ias','label'=>'IA concernées','icon'=>'fa-building','color'=>'gray'],
        ['key'=>'nombre_iefs','label'=>'IEF concernées','icon'=>'fa-school','color'=>'orange'],
        ['key'=>'montant_total','label'=>'Total des crédits ventilés','icon'=>'fa-money-bill-transfer','color'=>'green'],
    ];
    $formatMontant = static function ($value) {
        if ($value === null) return '—';
        $parts = explode('.', (string) $value, 2);
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', ' ', $parts[0]);
        $decimal = str_pad($parts[1] ?? '', 2, '0');
        return $whole . ($decimal === '00' ? '' : ',' . $decimal);
    };
    $columns = ['numero_carton'=>'N° Carton','reference_lettre'=>'Référence','date_delegation'=>'Date de délégation','periode_paie'=>'Période','corps_libelle'=>'Corps','ia_libelle'=>'IA','ief_libelle'=>'IEF','centre_execution'=>'Centre d’exécution','budget'=>'Budget','activite'=>'Activité','imputation_budgetaire'=>'Imputation','numero_autorisation'=>'N° Autorisation'];
@endphp
<main class="main-content dcr-page">
    <x-topbar title="Édition des délégations de crédits" subtitle="Gestion de la paie > Délégations de crédits" icon="fa-solid fa-file-signature" :search-id="null" />
    <section class="content-area">
        @if($errors->any())
            <div class="dcr-alert dcr-alert-error" role="alert"><strong>Critères invalides</strong><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
        @endif
        @if(!empty($apiError))
            <div class="dcr-alert dcr-alert-error" role="alert"><strong>{{ $apiError['title'] }}</strong><p>{{ $apiError['message'] }}</p>
            @foreach(($apiError['errors'] ?? []) as $messages)
                @foreach((array) $messages as $message)<div>{{ $message }}</div>@endforeach
            @endforeach
            </div>
        @endif
        <div class="dcr-panel">
            <div class="dcr-panel-header"><div class="dcr-header-icon"><i class="fa-solid fa-filter"></i></div><div><h2>Critères de consultation</h2><p>Sélectionnez les critères pour consulter les crédits délégués.</p></div></div>
            <form method="GET" action="{{ route('paie.edition-delegation') }}" id="dcr-form">
                <input type="hidden" name="consulter" value="1">
                <div class="dcr-filter-grid">
                    <div class="dcr-field">
                        <label for="dcr-annee_academique_id">Année académique <span class="dcr-required">*</span></label>
                        <select id="dcr-annee_academique_id" name="annee_academique_id" required>
                            <option value="">Sélectionner</option>
                            @foreach(($options['annees_academiques'] ?? []) as $option)
                                <option value="{{ $option['id'] }}" @selected((string) old('annee_academique_id', $filters['annee_academique_id'] ?? '') === (string) $option['id'])>{{ $option['libelle'] ?? $option['code'] ?? $option['id'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="dcr-field">
                        <label for="dcr-corps_enseignant_id">Corps d’enseignant <span class="dcr-required">*</span></label>
                        <select id="dcr-corps_enseignant_id" name="corps_enseignant_id" required>
                            <option value="">Sélectionner</option>
                            @foreach(($options['corps_enseignants'] ?? []) as $option)
                                <option value="{{ $option['id'] }}" @selected((string) old('corps_enseignant_id', $filters['corps_enseignant_id'] ?? '') === (string) $option['id'])>{{ $option['libelle'] ?? $option['code'] ?? $option['id'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="dcr-field">
                        <label for="dcr-ia_id">Inspection d’académie (IA)</label>
                        <select id="dcr-ia_id" name="ia_id">
                            <option value="">Toutes les IA</option>
                            @foreach(($options['ias'] ?? []) as $option)
                                <option value="{{ $option['id'] }}" @selected((string) old('ia_id', $filters['ia_id'] ?? '') === (string) $option['id'])>{{ $option['libelle'] ?? $option['code'] ?? $option['id'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="dcr-field">
                        <label for="dcr-ief_id">IEF</label>
                        <select id="dcr-ief_id" name="ief_id">
                            <option value="">Toutes les IEF</option>
                            @foreach(($options['iefs'] ?? []) as $option)
                                <option value="{{ $option['id'] }}" data-ia="{{ $option['ia_id'] ?? '' }}" @selected((string) old('ief_id', $filters['ief_id'] ?? '') === (string) $option['id'])>{{ $option['libelle'] ?? $option['code'] ?? $option['id'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="dcr-field"><label for="dcr-date_debut">Date de délégation du</label><input type="date" id="dcr-date_debut" name="date_debut" value="{{ old('date_debut', $filters['date_debut'] ?? '') }}"></div>
                    <div class="dcr-field"><label for="dcr-date_fin">Au</label><input type="date" id="dcr-date_fin" name="date_fin" value="{{ old('date_fin', $filters['date_fin'] ?? '') }}"></div>
                </div>
                <fieldset class="dcr-edition-type"><legend>Type d’édition</legend>
                    <label class="dcr-radio"><input type="radio" name="type_edition" value="salaire" checked> État sur salaire</label>
                    <label class="dcr-radio dcr-disabled"><input type="radio" disabled> État sur prime scolaire (indisponible)</label>
                </fieldset>
                <div class="dcr-form-actions">
                    <a class="btn-secondary" href="{{ route('paie.edition-delegation') }}"><i class="fa-solid fa-rotate-left"></i> Réinitialiser</a>
                    <button type="submit" class="btn-primary" id="dcr-consulter"><i class="fa-solid fa-magnifying-glass"></i> Consulter</button>
                </div>
            </form>
        </div>
        <div id="dcr-results">
            @if($hasConsulted)
                <div class="dcr-result-heading"><div><h2>Synthèse des délégations de crédits</h2><p>Crédits ventilés correspondant aux critères sélectionnés.</p></div></div>
                <div class="dcr-stats-grid">
                    @foreach($indicateurs as $indicateur)
                        <article class="dcr-stat-card"><div class="dcr-stat-top"><span class="dcr-stat-icon {{ $indicateur['color'] }}"><i class="fa-solid {{ $indicateur['icon'] }}"></i></span><span class="dcr-stat-label">{{ $indicateur['label'] }}</span></div>
                            <div class="dcr-stat-value {{ $indicateur['color'] }}">{{ $indicateur['key'] === 'montant_total' ? $formatMontant($stats['montant_total'] ?? '0.00') : ($stats[$indicateur['key']] ?? 0) }}</div>
                            @if($indicateur['key'] === 'montant_total')<div class="dcr-stat-note">FCFA</div>@endif
                        </article>
                    @endforeach
                </div>
                <div class="dcr-panel dcr-table-panel">
                    <div class="dcr-panel-header"><div class="dcr-header-icon"><i class="fa-solid fa-table-list"></i></div><div><h2>Liste des délégations de crédits</h2><p>{{ count($records) }} ventilation(s) correspondant aux critères.</p></div></div>
                    @if(count($records))
                        <div class="dcr-table-responsive"><table class="dcr-table"><thead><tr>@foreach($columns as $label)<th scope="col">{{ $label }}</th>@endforeach<th scope="col" class="dcr-number">Montant (FCFA)</th></tr></thead>
                            <tbody>@foreach($records as $record)<tr data-dcr-row>
                                @foreach($columns as $key => $label)
                                    <td>@if($key === 'date_delegation' && !empty($record[$key])){{ \Illuminate\Support\Carbon::parse($record[$key])->format('d/m/Y') }}@else{{ $record[$key] ?? '—' }}@endif</td>
                                @endforeach
                                <td class="dcr-number dcr-green">{{ $formatMontant($record['montant'] ?? null) }}</td>
                            </tr>@endforeach</tbody>
                            <tfoot><tr><td colspan="{{ count($columns) }}">TOTAL GÉNÉRAL (FCFA)</td><td class="dcr-number dcr-green">{{ $formatMontant($stats['montant_total'] ?? null) }}</td></tr></tfoot>
                        </table></div>
                        <div class="dcr-pagination"><span id="dcr-info"></span><div class="dcr-pagination-buttons"><button type="button" class="btn-secondary" id="dcr-prev">Précédent</button><span id="dcr-page-number"></span><button type="button" class="btn-secondary" id="dcr-next">Suivant</button></div></div>
                    @else
                        <div class="dcr-empty"><i class="fa-solid fa-folder-open"></i><h3>Aucun résultat trouvé</h3><p>Aucune ventilation ne correspond aux critères sélectionnés.</p></div>
                    @endif
                </div>
                <div class="dcr-information"><i class="fa-solid fa-circle-info"></i> Les montants correspondent aux crédits ventilés, et non aux engagements. Le filtre IEF concerne uniquement les ventilations directement affectées à une IEF.</div>
            @else
                <div class="dcr-panel"><div class="dcr-empty"><i class="fa-solid fa-file-invoice-dollar"></i><h3>{{ !empty($apiError) ? 'Consultation indisponible' : 'Aucune consultation effectuée' }}</h3><p>Sélectionnez une année académique et un corps d’enseignant, puis cliquez sur Consulter.</p></div></div>
            @endif
        </div>
        <div class="dcr-alert dcr-alert-warning" id="dcr-changed" hidden>Les critères ont changé. Cliquez sur Consulter pour actualiser les résultats.</div>
    </section>
</main>
<style>

    .dcr-page {
        --dcr-blue: #2563eb;
        --dcr-green: #15803d;
        --dcr-orange: #b45309;
        --dcr-border: #e2e8f0;
        --dcr-muted: #64748b;
        --dcr-dark: #1e293b;
    }

    .dcr-page .dcr-panel {
        background: #fff;
        border: 1px solid var(--dcr-border);
        border-radius: 12px;
        padding: 24px;
        margin-bottom: 22px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, .03);
    }

    .dcr-page .dcr-panel-header {
        display: flex;
        align-items: center;
        gap: 14px;
        padding-bottom: 18px;
        margin-bottom: 22px;
        border-bottom: 1px solid var(--dcr-border);
    }

    .dcr-page .dcr-header-icon {
        width: 44px;
        height: 44px;
        flex-shrink: 0;
        display: grid;
        place-items: center;
        border-radius: 10px;
        background: #eff6ff;
        color: var(--dcr-blue);
        font-size: 18px;
    }

    .dcr-page .dcr-panel-header h2,
    .dcr-page .dcr-result-heading h2 {
        margin: 0 0 5px;
        font-size: 18px;
        font-weight: 700;
        color: var(--dcr-dark);
    }

    .dcr-page .dcr-panel-header p,
    .dcr-page .dcr-result-heading p {
        margin: 0;
        color: var(--dcr-muted);
        font-size: 13px;
    }

    .dcr-page .dcr-filter-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 20px;
    }

    .dcr-page .dcr-field {
        display: flex;
        flex-direction: column;
        gap: 8px;
        min-width: 0;
    }

    .dcr-page .dcr-field label {
        font-size: 13px;
        font-weight: 600;
        color: #334155;
    }

    .dcr-page .dcr-required {
        color: #dc2626;
    }

    .dcr-page .dcr-field select,
    .dcr-page .dcr-field input {
        width: 100%;
        box-sizing: border-box;
        min-height: 44px;
        padding: 10px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        background: #fff;
        color: #334155;
        font-size: 13px;
    }

    .dcr-page .dcr-field select:focus,
    .dcr-page .dcr-field input:focus {
        border-color: var(--dcr-blue);
        outline: 2px solid #dbeafe;
    }

    .dcr-page .dcr-edition-type {
        border: 1px solid var(--dcr-border);
        border-radius: 8px;
        background: #f8fafc;
        padding: 14px 18px;
        margin: 24px 0 0;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 24px;
    }

    .dcr-page .dcr-edition-type legend {
        padding: 0 6px;
        font-size: 13px;
        font-weight: 600;
        color: #334155;
    }

    .dcr-page .dcr-radio {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        cursor: pointer;
    }

    .dcr-page .dcr-radio input {
        accent-color: var(--dcr-blue);
    }

    .dcr-page .dcr-disabled {
        color: #94a3b8;
        cursor: not-allowed;
    }

    .dcr-page .dcr-form-actions {
        display: flex;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 24px;
    }

    .dcr-page .dcr-result-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin: 26px 0 16px;
    }

    .dcr-page .dcr-period-label {
        padding: 8px 12px;
        border-radius: 6px;
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 12px;
        font-weight: 600;
    }

    .dcr-page .dcr-stats-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }

    .dcr-page .dcr-stat-card {
        background: #fff;
        border: 1px solid var(--dcr-border);
        border-radius: 10px;
        padding: 18px;
        min-width: 0;
    }

    .dcr-page .dcr-stat-top {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 14px;
    }

    .dcr-page .dcr-stat-icon {
        width: 36px;
        height: 36px;
        display: grid;
        place-items: center;
        flex-shrink: 0;
        border-radius: 9px;
    }

    .dcr-page .dcr-stat-icon.blue {
        color: #2563eb;
        background: #eff6ff;
    }

    .dcr-page .dcr-stat-icon.green {
        color: #15803d;
        background: #dcfce7;
    }

    .dcr-page .dcr-stat-icon.orange {
        color: #b45309;
        background: #fff7ed;
    }

    .dcr-page .dcr-stat-icon.purple {
        color: #7c3aed;
        background: #f3e8ff;
    }

    .dcr-page .dcr-stat-icon.gray {
        color: #475569;
        background: #f1f5f9;
    }

    .dcr-page .dcr-stat-label {
        font-size: 13px;
        font-weight: 600;
        color: #475569;
    }

    .dcr-page .dcr-stat-value {
        font-size: clamp(18px, 2vw, 25px);
        font-weight: 750;
        color: var(--dcr-dark);
        overflow-wrap: anywhere;
        font-variant-numeric: tabular-nums;
    }

    .dcr-page .dcr-stat-value.green {
        color: var(--dcr-green);
    }

    .dcr-page .dcr-stat-value.orange {
        color: var(--dcr-orange);
    }

    .dcr-page .dcr-stat-note {
        margin-top: 6px;
        color: var(--dcr-muted);
        font-size: 11px;
    }

    .dcr-page .dcr-table-responsive {
        width: 100%;
        overflow-x: auto;
    }

    .dcr-page .dcr-table {
        width: 100%;
        min-width: 1450px;
        border-collapse: collapse;
        font-size: 12px;
    }

    .dcr-page .dcr-table th {
        background: #f1f5f9;
        color: #334155;
        font-weight: 700;
        padding: 13px 12px;
        text-align: left;
        white-space: nowrap;
        border-bottom: 1px solid #cbd5e1;
    }

    .dcr-page .dcr-table td {
        padding: 14px 12px;
        color: #334155;
        border-bottom: 1px solid var(--dcr-border);
        vertical-align: middle;
    }

    .dcr-page .dcr-table tbody tr:hover {
        background: #f8fafc;
    }

    .dcr-page .dcr-table tfoot td {
        background: #f1f5f9;
        font-weight: 700;
        border-top: 2px solid #cbd5e1;
    }

    .dcr-page .dcr-table .dcr-number {
        text-align: right;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .dcr-page .dcr-orange {
        color: var(--dcr-orange) !important;
        font-weight: 600;
    }

    .dcr-page .dcr-green {
        color: var(--dcr-green) !important;
        font-weight: 700;
    }

    .dcr-page .dcr-red {
        color: #dc2626 !important;
        font-weight: 700;
    }

    .dcr-page .dcr-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        padding-top: 20px;
        color: var(--dcr-muted);
        font-size: 12px;
    }

    .dcr-page .dcr-pagination-buttons {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .dcr-page .dcr-pagination button:disabled {
        opacity: .45;
        cursor: not-allowed;
    }

    .dcr-page .dcr-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        padding: 45px 20px;
    }

    .dcr-page .dcr-empty > i {
        color: #94a3b8;
        font-size: 38px;
        margin-bottom: 18px;
    }

    .dcr-page .dcr-empty h3 {
        font-size: 16px;
        color: #334155;
        margin: 0 0 8px;
    }

    .dcr-page .dcr-empty p {
        font-size: 13px;
        line-height: 1.6;
        color: var(--dcr-muted);
        max-width: 550px;
        margin: 0;
    }

    .dcr-page .dcr-alert {
        padding: 16px;
        border-radius: 8px;
        margin-bottom: 18px;
        font-size: 13px;
    }

    .dcr-page .dcr-alert-error {
        background: #fef2f2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }

    .dcr-page .dcr-alert-warning {
        background: #fffbeb;
        color: #92400e;
        border: 1px solid #fde68a;
    }

    .dcr-page .dcr-information {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        color: var(--dcr-muted);
        font-size: 12px;
        line-height: 1.6;
        padding: 4px 0 18px;
    }

    .dcr-page .dcr-information i {
        margin-top: 3px;
        color: var(--dcr-blue);
    }

    .dcr-page [hidden] {
        display: none !important;
    }

    @media (max-width: 1100px) {

        .dcr-page .dcr-filter-grid,
        .dcr-page .dcr-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

    }

    @media (max-width: 650px) {

        .dcr-page .dcr-filter-grid,
        .dcr-page .dcr-stats-grid {
            grid-template-columns: 1fr;
        }

        .dcr-page .dcr-panel {
            padding: 16px;
        }

        .dcr-page .dcr-form-actions {
            justify-content: stretch;
        }

        .dcr-page .dcr-form-actions > * {
            flex: 1;
            justify-content: center;
        }

    }

</style>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('dcr-form');
    const ia = document.getElementById('dcr-ia_id');
    const ief = document.getElementById('dcr-ief_id');
    const results = document.getElementById('dcr-results');
    const changed = document.getElementById('dcr-changed');
    const button = document.getElementById('dcr-consulter');
    const options = Array.from(ief.options).map(o => o.cloneNode(true));
    function filterIef(keep) {
        const selected = keep ? ief.value : '';
        ief.replaceChildren(...options.filter(o => !o.value || !ia.value || o.dataset.ia === ia.value).map(o => o.cloneNode(true)));
        ief.value = Array.from(ief.options).some(o => o.value === selected) ? selected : '';
    }
    filterIef(true);
    ia.addEventListener('change', () => filterIef(false));
    form.addEventListener('change', () => { results.hidden = true; changed.hidden = false; });
    form.addEventListener('submit', () => { button.disabled = true; button.textContent = 'Consultation…'; });
    window.addEventListener('pageshow', () => { button.disabled = false; button.innerHTML = '<i class="fa-solid fa-magnifying-glass"></i> Consulter'; });
    const rows = Array.from(document.querySelectorAll('[data-dcr-row]'));
    if (!rows.length) return;
    const prev = document.getElementById('dcr-prev');
    const next = document.getElementById('dcr-next');
    let page = 1;
    const pages = Math.ceil(rows.length / 10);
    function render() {
        const start = (page - 1) * 10;
        const end = Math.min(start + 10, rows.length);
        rows.forEach((row, i) => { row.hidden = i < start || i >= end; });
        prev.disabled = page === 1; next.disabled = page === pages;
        document.getElementById('dcr-page-number').textContent = `${page} / ${pages}`;
        document.getElementById('dcr-info').textContent = `Affichage de ${start + 1} à ${end} sur ${rows.length} ventilation(s)`;
    }
    prev.addEventListener('click', () => { if (page > 1) { page--; render(); } });
    next.addEventListener('click', () => { if (page < pages) { page++; render(); } });
    render();
});
</script>
@endsection
