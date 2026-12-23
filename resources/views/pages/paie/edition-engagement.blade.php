
@extends('layouts.app')

@section('title', 'SICORE - Édition des engagements par délégation')

@php
    $annees = $options['annees_academiques'] ?? [];
    $periodes = $options['periodes_paie'] ?? [];
    $corps = $options['corps_enseignants'] ?? [];
    $ias = $options['ias'] ?? [];
    $iefs = $options['iefs'] ?? [];

    $records = $records ?? [];
    $stats = $stats ?? [];
    $filters = $filters ?? [];
    $hasConsulted = $hasConsulted ?? false;

    $formatMontant = static function ($value) {
        if ($value === null || !is_numeric($value)) {
            return '—';
        }

        return number_format((float) $value, 2, ',', ' ');
    };

    $indicateurs = [
        [
            'label' => 'Crédit ventilé',
            'key' => 'montant_ventile',
            'icon' => 'fa-wallet',
            'color' => 'blue',
        ],
        [
            'label' => 'Engagement antérieur',
            'key' => 'engagement_anterieur',
            'icon' => 'fa-clock-rotate-left',
            'color' => 'gray',
        ],
        [
            'label' => 'Engagement du mois',
            'key' => 'engagement_periode',
            'icon' => 'fa-calendar-check',
            'color' => 'orange',
        ],
        [
            'label' => 'Engagement cumulé',
            'key' => 'engagement_cumule',
            'icon' => 'fa-chart-line',
            'color' => 'orange',
        ],
        [
            'label' => 'Crédit disponible',
            'key' => 'montant_disponible',
            'icon' => 'fa-coins',
            'color' => 'green',
        ],
        [
            'label' => 'Ventilations',
            'key' => 'nombre_ventilations',
            'icon' => 'fa-layer-group',
            'color' => 'purple',
        ],
    ];
@endphp

@section('content')

<main class="main-content de-page">

    <x-topbar
        title="Édition des engagements par délégation"
        subtitle="Gestion de la paie > Délégations de crédits > Engagements"
        icon="fa-solid fa-file-invoice-dollar"
        :search-id="null"
    />

    <section class="content-area">

        {{-- Messages d'erreur --}}

        @if($errors->any())
            <div class="de-alert de-alert-error" role="alert">
                <strong>Veuillez vérifier les critères de consultation.</strong>

                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(!empty($apiError))
            <div class="de-alert de-alert-error" role="alert">

                <strong>
                    {{ $apiError['title'] ?? 'Erreur' }}
                </strong>

                <p>{{ $apiError['message'] ?? '' }}</p>

                @foreach(($apiError['errors'] ?? []) as $messages)
                    @foreach((array) $messages as $message)
                        <div>{{ $message }}</div>
                    @endforeach
                @endforeach

            </div>
        @endif

        {{-- Formulaire de consultation --}}

        <div class="de-panel">

            <div class="de-panel-header">

                <div class="de-header-icon">
                    <i class="fa-solid fa-filter"></i>
                </div>

                <div>
                    <h2>Période comptable</h2>

                    <p>
                        Renseignez les critères pour consulter
                        les engagements par délégation.
                    </p>
                </div>

            </div>

            <form
                method="GET"
                action="{{ route('paie.edition-engagement') }}"
                id="de-filter-form"
            >

                <input type="hidden" name="consulter" value="1">

                <div class="de-filter-grid">

                    {{-- Année académique --}}

                    <div class="de-field">

                        <label for="de-annee">
                            Année académique
                            <span class="de-required">*</span>
                        </label>

                        <select
                            name="annee_academique_id"
                            id="de-annee"
                            required
                        >
                            <option value="">
                                Sélectionner une année
                            </option>

                            @foreach($annees as $annee)
                                <option
                                    value="{{ $annee['id'] }}"
                                    @selected(
                                        (string) old(
                                            'annee_academique_id',
                                            $filters['annee_academique_id'] ?? ''
                                        ) === (string) $annee['id']
                                    )
                                >
                                    {{ $annee['libelle'] }}
                                </option>
                            @endforeach

                        </select>

                    </div>

                    {{-- Période de paie --}}

                    <div class="de-field">

                        <label for="de-periode">
                            Période de paie
                            <span class="de-required">*</span>
                        </label>

                        <select
                            name="period_id"
                            id="de-periode"
                            required
                        >
                            <option value="">
                                Sélectionner une période
                            </option>

                            @foreach($periodes as $item)
                                <option
                                    value="{{ $item['id'] }}"
                                    data-annee="{{ $item['annee_academique_id'] }}"
                                    @selected(
                                        (string) old(
                                            'period_id',
                                            $filters['period_id'] ?? ''
                                        ) === (string) $item['id']
                                    )
                                >
                                    {{ $item['label'] }}
                                </option>
                            @endforeach

                        </select>

                    </div>

                    {{-- Corps d'enseignant --}}

                    <div class="de-field">

                        <label for="de-corps">
                            Corps d'enseignant
                            <span class="de-required">*</span>
                        </label>

                        <select
                            name="corps_enseignant_id"
                            id="de-corps"
                            required
                        >
                            <option value="">
                                Sélectionner un corps
                            </option>

                            @foreach($corps as $item)
                                <option
                                    value="{{ $item['id'] }}"
                                    @selected(
                                        (string) old(
                                            'corps_enseignant_id',
                                            $filters['corps_enseignant_id'] ?? ''
                                        ) === (string) $item['id']
                                    )
                                >
                                    {{ $item['libelle'] }}
                                </option>
                            @endforeach

                        </select>

                    </div>

                    {{-- IA --}}

                    <div class="de-field">

                        <label for="de-ia">
                            Inspection d'académie (IA)
                        </label>

                        <select name="ia_id" id="de-ia">

                            <option value="">Toutes les IA</option>

                            @foreach($ias as $ia)
                                <option
                                    value="{{ $ia['id'] }}"
                                    @selected(
                                        (string) old(
                                            'ia_id',
                                            $filters['ia_id'] ?? ''
                                        ) === (string) $ia['id']
                                    )
                                >
                                    {{ $ia['libelle'] }}
                                </option>
                            @endforeach

                        </select>

                    </div>

                    {{-- IEF --}}

                    <div class="de-field">

                        <label for="de-ief">
                            Inspection de l'éducation (IEF)
                        </label>

                        <select name="ief_id" id="de-ief">

                            <option value="">Toutes les IEF</option>

                            @foreach($iefs as $ief)
                                <option
                                    value="{{ $ief['id'] }}"
                                    data-ia="{{ $ief['ia_id'] }}"
                                    @selected(
                                        (string) old(
                                            'ief_id',
                                            $filters['ief_id'] ?? ''
                                        ) === (string) $ief['id']
                                    )
                                >
                                    {{ $ief['libelle'] }}
                                </option>
                            @endforeach

                        </select>

                    </div>

                    {{-- Numéro de carton --}}

                    <div class="de-field">

                        <label for="de-carton">
                            N° Carton
                        </label>

                        <input
                            type="text"
                            name="numero_carton"
                            id="de-carton"
                            maxlength="255"
                            placeholder="Saisir le numéro de carton"
                            value="{{ old('numero_carton', $filters['numero_carton'] ?? '') }}"
                        >

                    </div>

                </div>

                {{-- Type d'édition --}}

                <fieldset class="de-edition-type">

                    <legend>Type d'édition</legend>

                    <label class="de-radio">

                        <input
                            type="radio"
                            name="type_edition"
                            value="salaire"
                            checked
                        >

                        <span>État sur salaire</span>

                    </label>

                    <label
                        class="de-radio de-disabled"
                        title="Fonctionnalité non encore disponible"
                    >

                        <input
                            type="radio"
                            name="type_edition"
                            value="prime_scolaire"
                            disabled
                        >

                        <span>État sur prime scolaire</span>

                    </label>

                </fieldset>

                <div class="de-form-actions">

                    <a
                        href="{{ route('paie.edition-engagement') }}"
                        class="btn-secondary"
                    >
                        <i class="fa-solid fa-rotate-left"></i>
                        Réinitialiser
                    </a>

                    <button
                        type="submit"
                        class="btn-primary"
                        id="de-consulter"
                    >
                        <i class="fa-solid fa-magnifying-glass"></i>
                        Consulter
                    </button>

                </div>

            </form>

        </div>

        {{-- Résultats de consultation --}}

        <div id="de-results">

            @if($hasConsulted)

                <div class="de-result-heading">

                    <div>
                        <h2>Synthèse des engagements</h2>

                        <p>
                            Situation comptable :
                            {{ $periode['label'] ?? '—' }}
                        </p>
                    </div>

                    <span class="de-period-label">
                        <i class="fa-solid fa-calendar-check"></i>
                        {{ $periode['label'] ?? '—' }}
                    </span>

                </div>

                @php
    $calculerTaux = static function ($credit, $engagement) {
        $credit = (float) ($credit ?? 0);
        $engagement = (float) ($engagement ?? 0);

        if ($credit <= 0) {
            return null;
        }

        return ($engagement / $credit) * 100;
    };

    $formatTaux = static function ($taux) {
        return $taux === null
            ? 'N/A'
            : number_format($taux, 2, ',', ' ') . ' %';
    };

    $couleurTaux = static function ($taux) {
        return match (true) {
            $taux === null => 'gray',
            $taux >= 90 => 'red',
            $taux >= 70 => 'orange',
            default => 'green',
        };
    };

    $libelleTaux = static function ($taux) {
        return match (true) {
            $taux === null => 'Taux non calculable : crédit nul ou invalide',
            $taux > 100 => 'Crédit dépassé',
            $taux >= 100 => 'Crédit épuisé',
            $taux >= 90 => 'Crédit presque épuisé',
            $taux >= 70 => 'Vigilance budgétaire',
            default => 'Consommation normale',
        };
    };

    $tauxGlobal = $calculerTaux(
        $stats['montant_ventile'] ?? 0,
        $stats['engagement_cumule'] ?? 0
    );
@endphp
                {{-- Statistiques financières --}}

                <div class="de-stats-grid">

                    @foreach($indicateurs as $indicateur)

                        <article class="de-stat-card">

                            <div class="de-stat-top">

                                <span class="de-stat-icon {{ $indicateur['color'] }}">
                                    <i class="fa-solid {{ $indicateur['icon'] }}"></i>
                                </span>

                                <span class="de-stat-label">
                                    {{ $indicateur['label'] }}
                                </span>

                            </div>

                            <div class="de-stat-value {{ $indicateur['color'] }}">

                                @if($indicateur['key'] === 'nombre_ventilations')

                                    {{ $stats[$indicateur['key']] ?? 0 }}

                                @else

                                    {{ $formatMontant($stats[$indicateur['key']] ?? null) }}

                                @endif

                            </div>

                            <div class="de-stat-note">

                                @if($indicateur['key'] === 'nombre_ventilations')
                                    Ventilations enregistrées
                                @else
                                    FCFA
                                @endif

                            </div>

                        </article>

                    @endforeach

                </div>

                {{-- Taux de consommation des crédits --}}

<div class="de-consumption-card">

    <div class="de-consumption-header">

        <div class="de-stat-top">

            <span class="de-stat-icon {{ $couleurTaux($tauxGlobal) }}">
                <i class="fa-solid fa-chart-pie"></i>
            </span>

            <span class="de-stat-label">
                Taux de consommation des crédits
            </span>

        </div>

        <div class="de-consumption-value {{ $couleurTaux($tauxGlobal) }}">
            {{ $formatTaux($tauxGlobal) }}
        </div>

    </div>

    <div class="de-consumption-track">

        <div
            class="de-consumption-progress {{ $couleurTaux($tauxGlobal) }}"
            style="width: {{ max(0, min(100, $tauxGlobal ?? 0)) }}%;"
        ></div>

    </div>

    <div class="de-consumption-footer">

        <span class="de-consumption-status {{ $couleurTaux($tauxGlobal) }}">
            {{ $libelleTaux($tauxGlobal) }}
        </span>

        @if($tauxGlobal !== null && $tauxGlobal <= 100)

            <span>
                {{ $formatTaux(100 - $tauxGlobal) }}
                de crédits disponibles
            </span>

        @elseif($tauxGlobal !== null)

            <span class="de-red">
                Dépassement de
                {{ $formatTaux($tauxGlobal - 100) }}
            </span>

        @endif

    </div>

</div>

                {{-- Anomalies éventuelles --}}

                @if(!empty($anomalies))

                    <div class="de-alert de-alert-warning">

                        <strong>
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            Anomalies détectées
                        </strong>

                        <ul>

                            @foreach($anomalies as $anomalie)

                                <li>
                                    Ventilation
                                    #{{ $anomalie['ventilation_credit_id'] ?? '—' }}
                                    :
                                    {{ $anomalie['message'] ?? 'Anomalie détectée' }}
                                </li>

                            @endforeach

                        </ul>

                    </div>

                @endif

                {{-- Tableau des engagements --}}

                <div class="de-panel de-table-panel">

                    <div class="de-panel-header">

                        <div class="de-header-icon">
                            <i class="fa-solid fa-table-list"></i>
                        </div>

                        <div>
                            <h2>Liste des engagements par délégation</h2>

                            <p>
                                {{ count($records) }}
                                ventilation(s) correspondant aux critères.
                            </p>
                        </div>

                    </div>

                    @if(count($records) > 0)

                        <div class="de-table-responsive">

                            <table class="de-table" id="de-table">

                                <thead>
                                    <tr>
                                        <th>N° Carton</th>
                                        <th>Référence</th>
                                        <th>Corps</th>
                                        <th>IA</th>
                                        <th>IEF</th>
                                        <th>Budget</th>
                                        <th>Imputation</th>
                                        <th class="de-number">Crédit ventilé</th>
                                        <th class="de-number">Engagement antérieur</th>
                                        <th class="de-number">Engagement du mois</th>
                                        <th class="de-number">Engagement cumulé</th>
                                        <th class="de-number">Disponible</th>
                                        <th class="de-number">Taux de consommation</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    @foreach($records as $record)

                                        <tr data-engagement-row>

                                            <td>
                                                <strong>
                                                    {{ $record['numero_carton'] ?? '—' }}
                                                </strong>
                                            </td>

                                            <td>
                                                {{ $record['reference_lettre'] ?? '—' }}
                                            </td>

                                            <td>
                                                {{ $record['corps'] ?? '—' }}
                                            </td>

                                            <td>
                                                {{ $record['ia'] ?? '—' }}
                                            </td>

                                            <td>
                                                {{ $record['ief'] ?? '—' }}
                                            </td>

                                            <td>
                                                {{ $record['budget'] ?? '—' }}
                                            </td>

                                            <td>
                                                {{ $record['imputation_budgetaire'] ?? '—' }}
                                            </td>

                                            <td class="de-number">
                                                {{ $formatMontant($record['montant_ventile'] ?? null) }}
                                            </td>

                                            <td class="de-number">
                                                {{ $formatMontant($record['engagement_anterieur'] ?? null) }}
                                            </td>

                                            <td class="de-number de-orange">
                                                {{ $formatMontant($record['engagement_periode'] ?? null) }}
                                            </td>

                                            <td class="de-number de-orange">
                                                {{ $formatMontant($record['engagement_cumule'] ?? null) }}
                                            </td>

                                            <td class="de-number {{ ($record['credit_depasse'] ?? false) ? 'de-red' : 'de-green' }}">
                                                {{ $formatMontant($record['montant_disponible'] ?? null) }}
                                            </td>

                                            @php
    $tauxVentilation = $calculerTaux(
        $record['montant_ventile'] ?? 0,
        $record['engagement_cumule'] ?? 0
    );
@endphp

<td class="de-number">

    <span class="de-rate-pill {{ $couleurTaux($tauxVentilation) }}">

        {{ $formatTaux($tauxVentilation) }}

    </span>

</td>

                                        </tr>

                                    @endforeach

                                </tbody>

                                <tfoot>

                                    <tr>

                                        <td colspan="7">
                                            TOTAL GÉNÉRAL (FCFA)
                                        </td>

                                        <td class="de-number">
                                            {{ $formatMontant($stats['montant_ventile'] ?? null) }}
                                        </td>

                                        <td class="de-number">
                                            {{ $formatMontant($stats['engagement_anterieur'] ?? null) }}
                                        </td>

                                        <td class="de-number">
                                            {{ $formatMontant($stats['engagement_periode'] ?? null) }}
                                        </td>

                                        <td class="de-number">
                                            {{ $formatMontant($stats['engagement_cumule'] ?? null) }}
                                        </td>

                                        <td class="de-number {{ (float) ($stats['montant_disponible'] ?? 0) < 0 ? 'de-red' : 'de-green' }}">
                                            {{ $formatMontant($stats['montant_disponible'] ?? null) }}
                                        </td>
                                        <td class="de-number">

    <span class="de-rate-pill {{ $couleurTaux($tauxGlobal) }}">

        {{ $formatTaux($tauxGlobal) }}

    </span>

</td>

                                    </tr>

                                </tfoot>

                            </table>

                        </div>

                        {{-- Pagination --}}

                        <div class="de-pagination">

                            <span id="de-pagination-info"></span>

                            <div class="de-pagination-buttons">

                                <button
                                    type="button"
                                    id="de-prev"
                                    class="btn-secondary"
                                >
                                    <i class="fa-solid fa-chevron-left"></i>
                                    Précédent
                                </button>

                                <span id="de-page-number"></span>

                                <button
                                    type="button"
                                    id="de-next"
                                    class="btn-secondary"
                                >
                                    Suivant
                                    <i class="fa-solid fa-chevron-right"></i>
                                </button>

                            </div>

                        </div>

                    @else

                        <div class="de-empty">

                            <i class="fa-solid fa-folder-open"></i>

                            <h3>Aucun résultat trouvé</h3>

                            <p>
                                Aucune ventilation ne correspond
                                aux critères sélectionnés.
                            </p>

                        </div>

                    @endif

                </div>

                <div class="de-information">

                    <i class="fa-solid fa-circle-info"></i>

                    Les montants présentés correspondent aux
                    engagements effectivement enregistrés jusqu'à
                    la période sélectionnée. Le filtre IEF concerne
                    les ventilations directement affectées à une IEF.

                </div>

            @else

                {{-- Aucun résultat avant consultation --}}

                <div class="de-panel">

                    <div class="de-empty">

                        <i class="fa-solid fa-file-invoice-dollar"></i>

                        <h3>
                            {{ !empty($apiError)
                                ? 'Consultation indisponible'
                                : 'Aucune consultation effectuée' }}
                        </h3>

                        <p>
                            Veuillez sélectionner une année académique,
                            une période de paie et un corps d'enseignant,
                            puis cliquer sur Consulter.
                        </p>

                    </div>

                </div>

            @endif

        </div>

    </section>

</main>

<style>

    .de-page {
        --de-blue: #2563eb;
        --de-green: #15803d;
        --de-orange: #b45309;
        --de-border: #e2e8f0;
        --de-muted: #64748b;
        --de-dark: #1e293b;
    }

    .de-page .de-panel {
        background: #fff;
        border: 1px solid var(--de-border);
        border-radius: 12px;
        padding: 24px;
        margin-bottom: 22px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, .03);
    }

    .de-page .de-panel-header {
        display: flex;
        align-items: center;
        gap: 14px;
        padding-bottom: 18px;
        margin-bottom: 22px;
        border-bottom: 1px solid var(--de-border);
    }

    .de-page .de-header-icon {
        width: 44px;
        height: 44px;
        flex-shrink: 0;
        display: grid;
        place-items: center;
        border-radius: 10px;
        background: #eff6ff;
        color: var(--de-blue);
        font-size: 18px;
    }

    .de-page .de-panel-header h2,
    .de-page .de-result-heading h2 {
        margin: 0 0 5px;
        font-size: 18px;
        font-weight: 700;
        color: var(--de-dark);
    }

    .de-page .de-panel-header p,
    .de-page .de-result-heading p {
        margin: 0;
        color: var(--de-muted);
        font-size: 13px;
    }

    .de-page .de-filter-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 20px;
    }

    .de-page .de-field {
        display: flex;
        flex-direction: column;
        gap: 8px;
        min-width: 0;
    }

    .de-page .de-field label {
        font-size: 13px;
        font-weight: 600;
        color: #334155;
    }

    .de-page .de-required {
        color: #dc2626;
    }

    .de-page .de-field select,
    .de-page .de-field input {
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

    .de-page .de-field select:focus,
    .de-page .de-field input:focus {
        border-color: var(--de-blue);
        outline: 2px solid #dbeafe;
    }

    .de-page .de-edition-type {
        border: 1px solid var(--de-border);
        border-radius: 8px;
        background: #f8fafc;
        padding: 14px 18px;
        margin: 24px 0 0;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 24px;
    }

    .de-page .de-edition-type legend {
        padding: 0 6px;
        font-size: 13px;
        font-weight: 600;
        color: #334155;
    }

    .de-page .de-radio {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        cursor: pointer;
    }

    .de-page .de-radio input {
        accent-color: var(--de-blue);
    }

    .de-page .de-disabled {
        color: #94a3b8;
        cursor: not-allowed;
    }

    .de-page .de-form-actions {
        display: flex;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 24px;
    }

    .de-page .de-result-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin: 26px 0 16px;
    }

    .de-page .de-period-label {
        padding: 8px 12px;
        border-radius: 6px;
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 12px;
        font-weight: 600;
    }

    .de-page .de-stats-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }

    .de-page .de-stat-card {
        background: #fff;
        border: 1px solid var(--de-border);
        border-radius: 10px;
        padding: 18px;
        min-width: 0;
    }

    .de-page .de-stat-top {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 14px;
    }

    .de-page .de-stat-icon {
        width: 36px;
        height: 36px;
        display: grid;
        place-items: center;
        flex-shrink: 0;
        border-radius: 9px;
    }

    .de-page .de-stat-icon.blue {
        color: #2563eb;
        background: #eff6ff;
    }

    .de-page .de-stat-icon.green {
        color: #15803d;
        background: #dcfce7;
    }

    .de-page .de-stat-icon.orange {
        color: #b45309;
        background: #fff7ed;
    }

    .de-page .de-stat-icon.purple {
        color: #7c3aed;
        background: #f3e8ff;
    }

    .de-page .de-stat-icon.gray {
        color: #475569;
        background: #f1f5f9;
    }

    .de-page .de-stat-label {
        font-size: 13px;
        font-weight: 600;
        color: #475569;
    }

    .de-page .de-stat-value {
        font-size: clamp(18px, 2vw, 25px);
        font-weight: 750;
        color: var(--de-dark);
        overflow-wrap: anywhere;
        font-variant-numeric: tabular-nums;
    }

    .de-page .de-stat-value.green {
        color: var(--de-green);
    }

    .de-page .de-stat-value.orange {
        color: var(--de-orange);
    }

    .de-page .de-stat-note {
        margin-top: 6px;
        color: var(--de-muted);
        font-size: 11px;
    }

    .de-page .de-table-responsive {
        width: 100%;
        overflow-x: auto;
    }

    .de-page .de-table {
        width: 100%;
        min-width: 1600px;
        border-collapse: collapse;
        font-size: 12px;
    }

    .de-page .de-table th {
        background: #f1f5f9;
        color: #334155;
        font-weight: 700;
        padding: 13px 12px;
        text-align: left;
        white-space: nowrap;
        border-bottom: 1px solid #cbd5e1;
    }

    .de-page .de-table td {
        padding: 14px 12px;
        color: #334155;
        border-bottom: 1px solid var(--de-border);
        vertical-align: middle;
    }

    .de-page .de-table tbody tr:hover {
        background: #f8fafc;
    }

    .de-page .de-table tfoot td {
        background: #f1f5f9;
        font-weight: 700;
        border-top: 2px solid #cbd5e1;
    }

    .de-page .de-table .de-number {
        text-align: right;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .de-page .de-orange {
        color: var(--de-orange) !important;
        font-weight: 600;
    }

    .de-page .de-green {
        color: var(--de-green) !important;
        font-weight: 700;
    }

    .de-page .de-red {
        color: #dc2626 !important;
        font-weight: 700;
    }

    .de-page .de-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        padding-top: 20px;
        color: var(--de-muted);
        font-size: 12px;
    }

    .de-page .de-pagination-buttons {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .de-page .de-pagination button:disabled {
        opacity: .45;
        cursor: not-allowed;
    }

    .de-page .de-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        padding: 45px 20px;
    }

    .de-page .de-empty > i {
        color: #94a3b8;
        font-size: 38px;
        margin-bottom: 18px;
    }

    .de-page .de-empty h3 {
        font-size: 16px;
        color: #334155;
        margin: 0 0 8px;
    }

    .de-page .de-empty p {
        font-size: 13px;
        line-height: 1.6;
        color: var(--de-muted);
        max-width: 550px;
        margin: 0;
    }

    .de-page .de-alert {
        padding: 16px;
        border-radius: 8px;
        margin-bottom: 18px;
        font-size: 13px;
    }

    .de-page .de-alert-error {
        background: #fef2f2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }

    .de-page .de-alert-warning {
        background: #fffbeb;
        color: #92400e;
        border: 1px solid #fde68a;
    }

    .de-page .de-information {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        color: var(--de-muted);
        font-size: 12px;
        line-height: 1.6;
        padding: 4px 0 18px;
    }

    .de-page .de-information i {
        margin-top: 3px;
        color: var(--de-blue);
    }

    .de-page [hidden] {
        display: none !important;
    }

    @media (max-width: 1100px) {

        .de-page .de-filter-grid,
        .de-page .de-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

    }

    @media (max-width: 650px) {

        .de-page .de-filter-grid,
        .de-page .de-stats-grid {
            grid-template-columns: 1fr;
        }

        .de-page .de-panel {
            padding: 16px;
        }

        .de-page .de-form-actions {
            justify-content: stretch;
        }

        .de-page .de-form-actions > * {
            flex: 1;
            justify-content: center;
        }

    }
    /* ==========================================
   TAUX DE CONSOMMATION DES CRÉDITS
========================================== */

.de-page .de-consumption-card {
    background: #fff;
    border: 1px solid var(--de-border);
    border-radius: 12px;
    padding: 22px;
    margin-bottom: 24px;
}

.de-page .de-consumption-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 18px;
}

.de-page .de-consumption-header .de-stat-top {
    margin-bottom: 0;
}

.de-page .de-consumption-value {
    font-size: 26px;
    font-weight: 750;
    font-variant-numeric: tabular-nums;
}

.de-page .de-consumption-track {
    width: 100%;
    height: 12px;
    background: #e2e8f0;
    border-radius: 20px;
    overflow: hidden;
}

.de-page .de-consumption-progress {
    height: 100%;
    border-radius: 20px;
    transition: width .4s ease;
}

.de-page .de-consumption-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 12px;
    font-size: 12px;
    color: var(--de-muted);
}

.de-page .de-consumption-status {
    font-weight: 600;
}

/* Couleurs selon le taux */

.de-page .de-consumption-value.green,
.de-page .de-consumption-status.green {
    color: #15803d;
}

.de-page .de-consumption-value.orange,
.de-page .de-consumption-status.orange {
    color: #b45309;
}

.de-page .de-consumption-value.red,
.de-page .de-consumption-status.red {
    color: #dc2626;
}

.de-page .de-consumption-value.gray,
.de-page .de-consumption-status.gray {
    color: #64748b;
}

.de-page .de-consumption-progress.green {
    background: #16a34a;
}

.de-page .de-consumption-progress.orange {
    background: #f59e0b;
}

.de-page .de-consumption-progress.red {
    background: #dc2626;
}

.de-page .de-consumption-progress.gray {
    background: #94a3b8;
}

.de-page .de-stat-icon.red {
    color: #dc2626;
    background: #fee2e2;
}

/* Taux dans le tableau */

.de-page .de-rate-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 72px;
    padding: 6px 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.de-page .de-rate-pill.green {
    color: #15803d;
    background: #dcfce7;
}

.de-page .de-rate-pill.orange {
    color: #b45309;
    background: #fef3c7;
}

.de-page .de-rate-pill.red {
    color: #b91c1c;
    background: #fee2e2;
}

.de-page .de-rate-pill.gray {
    color: #64748b;
    background: #f1f5f9;
}

@media (max-width: 650px) {

    .de-page .de-consumption-card {
        padding: 16px;
    }

    .de-page .de-consumption-value {
        font-size: 22px;
    }

}

</style>

<script>

document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('de-filter-form');

    const annee = document.getElementById('de-annee');
    const periode = document.getElementById('de-periode');
    const corps = document.getElementById('de-corps');

    const ia = document.getElementById('de-ia');
    const ief = document.getElementById('de-ief');

    const carton = document.getElementById('de-carton');

    const results = document.getElementById('de-results');
    const consulter = document.getElementById('de-consulter');

    if (!form) return;

    /*
    |--------------------------------------------------------------------------
    | Filtrage dynamique des périodes par année académique
    |--------------------------------------------------------------------------
    */

    const periodeOptions = Array.from(periode.options)
        .map(option => option.cloneNode(true));

    function filtrerPeriodes(conserverSelection = false) {

        const selected = conserverSelection
            ? periode.value
            : '';

        periode.replaceChildren();

        periodeOptions.forEach(function (option) {

            if (
                option.value === '' ||
                option.dataset.annee === annee.value
            ) {
                periode.appendChild(option.cloneNode(true));
            }

        });

        periode.value = Array.from(periode.options)
            .some(option => option.value === selected)
                ? selected
                : '';

        periode.disabled = !annee.value;

    }

    /*
    |--------------------------------------------------------------------------
    | Filtrage dynamique des IEF par IA
    |--------------------------------------------------------------------------
    */

    const iefOptions = Array.from(ief.options)
        .map(option => option.cloneNode(true));

    function filtrerIefs(conserverSelection = false) {

        const selected = conserverSelection
            ? ief.value
            : '';

        ief.replaceChildren();

        iefOptions.forEach(function (option) {

            if (
                option.value === '' ||
                !ia.value ||
                option.dataset.ia === ia.value
            ) {
                ief.appendChild(option.cloneNode(true));
            }

        });

        ief.value = Array.from(ief.options)
            .some(option => option.value === selected)
                ? selected
                : '';

    }

    /*
    |--------------------------------------------------------------------------
    | Masquer les anciens résultats après modification des filtres
    |--------------------------------------------------------------------------
    */

    function masquerResultats() {

        if (results) {
            results.hidden = true;
        }

    }

    annee.addEventListener('change', function () {

        filtrerPeriodes(false);
        masquerResultats();

    });

    ia.addEventListener('change', function () {

        filtrerIefs(false);
        masquerResultats();

    });

    [periode, corps, ief].forEach(function (element) {

        element.addEventListener('change', masquerResultats);

    });

    carton.addEventListener('input', masquerResultats);

    filtrerPeriodes(true);
    filtrerIefs(true);

    /*
    |--------------------------------------------------------------------------
    | Soumission du formulaire
    |--------------------------------------------------------------------------
    */

    form.addEventListener('submit', function () {

        if (!form.checkValidity()) {
            return;
        }

        consulter.disabled = true;

        consulter.innerHTML =
            '<i class="fa-solid fa-spinner fa-spin"></i> Consultation...';

    });

    window.addEventListener('pageshow', function () {

        consulter.disabled = false;

        consulter.innerHTML =
            '<i class="fa-solid fa-magnifying-glass"></i> Consulter';

    });

    /*
    |--------------------------------------------------------------------------
    | Pagination locale : 10 lignes par page
    |--------------------------------------------------------------------------
    */

    const rows = Array.from(
        document.querySelectorAll('[data-engagement-row]')
    );

    const previous = document.getElementById('de-prev');
    const next = document.getElementById('de-next');

    const pageNumber = document.getElementById('de-page-number');
    const paginationInfo = document.getElementById('de-pagination-info');

    if (!rows.length || !previous || !next) {
        return;
    }

    const pageSize = 10;

    let currentPage = 1;

    const totalPages = Math.ceil(rows.length / pageSize);

    function afficherPage() {

        const start = (currentPage - 1) * pageSize;
        const end = Math.min(start + pageSize, rows.length);

        rows.forEach(function (row, index) {

            row.hidden = index < start || index >= end;

        });

        previous.disabled = currentPage === 1;
        next.disabled = currentPage >= totalPages;

        pageNumber.textContent =
            currentPage + ' / ' + totalPages;

        paginationInfo.textContent =
            'Affichage de ' + (start + 1) +
            ' à ' + end +
            ' sur ' + rows.length + ' ventilation(s)';

    }

    previous.addEventListener('click', function () {

        if (currentPage > 1) {

            currentPage--;
            afficherPage();

        }

    });

    next.addEventListener('click', function () {

        if (currentPage < totalPages) {

            currentPage++;
            afficherPage();

        }

    });

    afficherPage();

});

</script>

@endsection
