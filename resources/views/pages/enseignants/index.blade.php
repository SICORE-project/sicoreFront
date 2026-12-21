@extends('layouts.app')
@inject('drhAccess', 'App\Services\Organisation\InterfaceAccess')

{{--
  PAGE : Liste des enseignants — URL /enseignants dans routes/web.php.
  En-tête et recherche : components/topbar.blade.php + public/assets/js/app.js.
  Filtre IA/IEF : public/assets/js/education-structures.js.
  Les lignes sont actuellement écrites dans cette vue ; l'équipe Enseignants
  pourra les remplacer par des données de son contrôleur ou de son API.
--}}
@section('title', 'SiCore - Liste des enseignants')
@section('content')
@php
  $isFonctionnaireStatus = static function ($status) {
      $label = mb_strtolower(trim((string) data_get($status, 'libelle', '')));
      $code = mb_strtolower(trim((string) data_get($status, 'code', '')));
      return !str_contains($label, 'vacataire') && !str_contains($label, 'contractuel')
          && (in_array($label, ['fonctionnaire', 'fonctionnaires'], true) || in_array($code, ['fonc', 'fonctionnaire'], true));
  };
@endphp
<main class="main-content">
    <x-topbar
      title="Liste des enseignants"
      subtitle="Paramétrage > Enseignants"
      icon="fa-solid fa-chalkboard-user"
    />

    <section class="content-area">
      @if (!empty($iaSubmissionForm))
        <p>Le dossier sera transmis à la DAGE pour validation avant son ajout à la liste.</p>
        @if(session('error'))<p class="alert alert-danger">{{ session('error') }}</p>@endif
        <a class="btn-secondary" href="{{ route('enseignants.index') }}">Retour aux enseignants</a>
        <button class="btn-primary" type="button" data-modal-open="teacher-create-modal">Ouvrir le formulaire</button>
      @else

      @if ($drhAccess->isDrh())
        <p class="breadcrumb">Périmètre : {{ app(\App\Services\Organisation\OrganisationContext::class)->label() }}</p>
      @endif
      @if ($error ?? null)
        <p class="alert alert-warning" role="alert">{{ $error }}</p>
      @endif
      @include('pages.enseignants.import-report')
      @if(session('success'))<p class="alert alert-success" role="status">{{ session('success') }}</p>@endif
      @if (!empty($stats))
        <div class="stats-grid four">
          <article class="stat-card">
            <div><p class="stat-label">Total des enseignants</p><p class="stat-value">{{ number_format((int) ($stats['total'] ?? 0), 0, ',', ' ') }}</p><p class="stat-note">Tous les enseignants</p></div>
            <span class="stat-icon green"><i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i></span>
          </article>
          <article class="stat-card">
            <div><p class="stat-label">Enseignants en activité</p><p class="stat-value">{{ number_format((int) ($stats['en_activite'] ?? 0), 0, ',', ' ') }}</p><p class="stat-note">Statut en activité</p></div>
            <span class="stat-icon blue"><i class="fa-solid fa-user-check" aria-hidden="true"></i></span>
          </article>
          <article class="stat-card">
            <div><p class="stat-label">Enseignants avec un compte</p><p class="stat-value">{{ number_format((int) ($stats['avec_compte'] ?? 0), 0, ',', ' ') }}</p><p class="stat-note">Accès à la plateforme</p></div>
            <span class="stat-icon purple"><i class="fa-solid fa-user-shield" aria-hidden="true"></i></span>
          </article>
          <article class="stat-card">
            <div><p class="stat-label">IA couvertes</p><p class="stat-value">{{ number_format((int) ($stats['ia_couvertes'] ?? 0), 0, ',', ' ') }}</p><p class="stat-note">Couverture territoriale</p></div>
            <span class="stat-icon yellow"><i class="fa-solid fa-building-columns" aria-hidden="true"></i></span>
          </article>
        </div>
      @endif
      <div class="actions-row teacher-list-actions">
        <p class="breadcrumb">Gestion du personnel &gt; Enseignants</p>
        <div class="actions-group">
          <a class="btn-secondary" href="{{ route('enseignants.export', request()->only(['search', 'prenom', 'nom', 'statut_enseignant_id', 'corps_id', 'diplome_id', 'ia_id', 'ief_id'])) }}" title="Exporter tous les enseignants correspondant aux filtres appliqués">
            <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
            Excel
          </a>
          @if ($drhAccess->can('enseignants.validate'))<a class="btn-secondary" href="{{ route('enseignants.submissions') }}">Dossiers IA</a>@endif
          @if(in_array(session('sicore_user.role_slug'), ['admin', 'super_admin', 'gestionnaire_ia'], true))
          <button class="btn-secondary" type="button" data-modal-open="teacher-import-modal">
            <i class="fa-solid fa-file-import" aria-hidden="true"></i> Importer
          </button>
          @endif
          <button class="btn-primary" type="button" data-modal-open="teacher-create-modal">
            <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
            Ajouter
          </button>
        </div>
      </div>

      <form class="filter-panel teacher-filters" method="GET" action="{{ route('enseignants.index') }}">
        <div class="form-group"><label for="filter-teacher-search">Prénom, nom ou matricule</label><input class="form-control" id="filter-teacher-search" name="search" value="{{ request('search') }}" placeholder="Rechercher par prénom, nom ou matricule…" maxlength="100"></div>
        <div class="form-group"><label for="filter-teacher-statut_enseignant_id">Statut</label><select class="form-control" id="filter-teacher-statut_enseignant_id" name="statut_enseignant_id"><option value="">Tous les statuts</option>@foreach($statutOptions ?? [] as $option)<option value="{{ data_get($option, 'id') }}" @selected((string) request('statut_enseignant_id') === (string) data_get($option, 'id'))>{{ data_get($option, 'libelle') }}</option>@endforeach</select></div>
        <div class="form-group"><label for="filter-teacher-corps_id">Corps</label><select class="form-control" id="filter-teacher-corps_id" name="corps_id"><option value="">Tous les choix</option>@foreach ($corpsOptions ?? [] as $option)<option value="{{ data_get($option, 'id') }}" @selected((string) request('corps_id') === (string) data_get($option, 'id'))>{{ data_get($option, 'libelle', data_get($option, 'nom')) }}</option>@endforeach</select></div>
        <div class="form-group">
          <label for="filter-teacher-diplome_id">Diplôme</label>
          <select class="form-control" id="filter-teacher-diplome_id" name="diplome_id">
            <option value="">Tous les choix</option>
            @php
              $diplomeGroups = collect($diplomeOptions ?? [])->groupBy(function ($option) {
                $label = data_get($option, 'libelle', data_get($option, 'nom', ''));

                return mb_strtolower(preg_replace('/\s+/u', ' ', trim($label)));
              });
            @endphp
            @foreach ($diplomeGroups as $options)
              @php
                $option = $options->first(fn ($item) => (string) data_get($item, 'id') === (string) request('diplome_id')) ?? $options->first();
              @endphp
              <option value="{{ data_get($option, 'id') }}" @selected((string) request('diplome_id') === (string) data_get($option, 'id'))>{{ data_get($option, 'libelle', data_get($option, 'nom')) }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group"><label for="filter-teacher-ia_id">IA</label><select class="form-control" id="filter-teacher-ia_id" name="ia_id"><option value="">Tous les choix</option>@foreach ($academies ?? [] as $option)<option value="{{ data_get($option, 'id') }}" @selected((string) request('ia_id') === (string) data_get($option, 'id'))>{{ data_get($option, 'libelle', data_get($option, 'nom')) }}</option>@endforeach</select></div>
        <div class="form-group"><label for="filter-teacher-ief_id">IEF</label><select class="form-control" id="filter-teacher-ief_id" name="ief_id" @disabled(!request('ia_id'))><option value="">Tous les choix</option>@foreach ($filterIefs ?? [] as $option)<option value="{{ data_get($option, 'id') }}" @selected((string) request('ief_id') === (string) data_get($option, 'id'))>{{ data_get($option, 'libelle', data_get($option, 'nom')) }}</option>@endforeach</select></div>
      </form>

      <section class="table-card">
        <div class="panel-header">
          <div>
            <h2>Liste des enseignants</h2>
            <p>{{ $pagination['total'] }} résultat(s)</p>
          </div>
        </div>
        <div class="table-responsive">
          <table class="table" id="teacherTable">
            <thead>
              <tr>
                <th>Enseignant</th>
                <th>Matricule</th>
                <!-- <th>Corps</th> -->
                <th>Statut</th>
                <th>E-mail</th>
                <th>Téléphone</th>
                <!-- <th>Situation</th> -->
                <th class="actions-cell">Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($items as $teacher)
              <tr>
                <td><span class="teacher-list-name">{{ trim(data_get($teacher, 'prenom', '').' '.data_get($teacher, 'nom', '')) ?: '—' }} @if(data_get($teacher, 'is_online')) @include('components.online-indicator') @endif</span>@include('pages.enseignants.partials.retirement-badge')</td>
                <td><span class="teacher-list-matricule">{{ data_get($teacher, 'matricule') ?: '—' }}</span></td>
                <!-- <td>{{ data_get($teacher, 'corps.libelle') ?: '—' }}</td> -->
                <td>{{ data_get($teacher, 'statut_enseignant.libelle') ?: 'Non renseigné' }}</td>
                <td>{{ data_get($teacher, 'email') ?: '—' }}</td>
                <td>{{ data_get($teacher, 'telephone') ?: '—' }}</td>
                <!-- <td><span class="badge {{ data_get($teacher, 'est_actif') ? 'badge-active' : 'badge-suspended' }}">{{ data_get($teacher, 'statut_libelle') ?: data_get($teacher, 'statut', '—') }}</span></td> -->
                <td class="actions-cell"><button class="icon-action" type="button" title="Voir les détails" aria-label="Voir les détails de {{ data_get($teacher, 'prenom') }} {{ data_get($teacher, 'nom') }}" data-modal-open="teacher-view-modal" data-view-teacher='@json($teacher)'><i class="fa-solid fa-eye" aria-hidden="true"></i></button><button class="icon-action" type="button" title="Modifier" data-edit-teacher='@json($teacher)'><i class="fa-solid fa-pen" aria-hidden="true"></i></button><form method="POST" action="{{ route('enseignants.destroy', data_get($teacher, 'id')) }}" class="inline-form" onsubmit="return confirm('Voulez-vous supprimer cet enseignant ?');">@csrf @method('DELETE')<button class="icon-action icon-action-danger" type="submit" title="Supprimer"><i class="fa-solid fa-trash" aria-hidden="true"></i></button></form></td>
              </tr>
              @empty
              <tr><td colspan="8" class="empty-message"><x-table-empty-state>Aucun enseignant trouvé.</x-table-empty-state></td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if ($pagination['last_page'] > 1)
          <nav class="pagination" aria-label="Pagination des enseignants">
            @if ($pagination['current_page'] > 1)<a class="page-btn" href="{{ route('enseignants.index', array_merge(request()->only(['search', 'prenom', 'nom', 'statut_enseignant_id', 'corps_id', 'diplome_id', 'ia_id', 'ief_id']), ['page' => $pagination['current_page'] - 1])) }}">&#8592;</a>@endif
            <span class="page-btn active">{{ $pagination['current_page'] }} / {{ $pagination['last_page'] }}</span>
            @if ($pagination['current_page'] < $pagination['last_page'])<a class="page-btn" href="{{ route('enseignants.index', array_merge(request()->only(['search', 'prenom', 'nom', 'statut_enseignant_id', 'corps_id', 'diplome_id', 'ia_id', 'ief_id']), ['page' => $pagination['current_page'] + 1])) }}">&#8594;</a>@endif
          </nav>
        @endif
      </section>
      @endif
    </section>
  </main>

<x-module-indemnite type="modal" id="teacher-create-modal" title="Ajouter un enseignant" :open="!empty($iaSubmissionForm) || ($errors->getBag('default')->any() && !$errors->has('csv') && !old('_editing_id'))">
  <form class="teacher-form" method="POST" action="{{ !empty($iaSubmissionForm) ? route('ia.teachers.submit') : route('enseignants.store') }}" enctype="multipart/form-data" novalidate>
    @csrf
    @if ($errors->any())
      <div class="teacher-error-summary" role="alert" tabindex="-1">
        <strong>Veuillez corriger les erreurs suivantes :</strong>
        <ul>@foreach ($errors->messages() as $field => $messages)@foreach ($messages as $message)<li data-error-field="{{ $field }}"><b data-error-step>{{ $field === 'matricule' ? 'Étape 1 — Identité : ' : '' }}</b>{{ $message }}</li>@endforeach @endforeach</ul>
      </div>
    @endif
    <div class="wizard-progress" aria-label="Progression de la création">
      <button class="wizard-step active" type="button" data-create-step="1"><span class="wizard-step-number">1</span><i class="fa-solid fa-address-card wizard-step-icon" aria-hidden="true"></i><span>Identité</span></button>
      <button class="wizard-step" type="button" data-create-step="2"><span class="wizard-step-number">2</span><i class="fa-solid fa-briefcase wizard-step-icon" aria-hidden="true"></i><span>Carrière</span></button>
      <button class="wizard-step" type="button" data-create-step="3"><span class="wizard-step-number">3</span><i class="fa-solid fa-people-roof wizard-step-icon" aria-hidden="true"></i><span>Situation matrimoniale</span></button>
      <button class="wizard-step" type="button" data-create-step="4"><span class="wizard-step-number">4</span><i class="fa-solid fa-building-columns wizard-step-icon" aria-hidden="true"></i><span>Coordonnées, banque &amp; pièces</span></button>
    </div>
    <div class="form-grid">
      <div class="form-group" data-teacher-indice-field hidden>
        <label for="teacher-indice">Indice <span class="required">*</span></label>
        <input class="form-control" id="teacher-indice" name="indice" type="text" inputmode="numeric" minlength="4" maxlength="6" pattern="[0-9]{4,6}" value="{{ old('indice') }}" disabled aria-describedby="teacher-indice-error">
        <span class="teacher-identity-error" id="teacher-indice-error" role="alert" hidden></span>
      </div>
      <div class="form-group">
        <label for="teacher-matricule">Matricule <span class="required">*</span></label>
        <input class="form-control" id="teacher-matricule" name="matricule" value="{{ old('matricule') }}" maxlength="11" pattern="[0-9]{6}/[A-Z]|[0-9]{9}/[A-Z]" title="Exemples : 543678/C pour un fonctionnaire, 202409675/E pour un vacataire ou contractuel" required aria-describedby="teacher-matricule-error"><span class="teacher-identity-error" id="teacher-matricule-error" role="alert" hidden></span>
      </div>
      <div class="form-group">
        <label for="teacher-nom">Nom <span class="required">*</span></label>
        <input class="form-control" id="teacher-nom" name="nom" value="{{ old('nom') }}" maxlength="50" required>
      </div>
      <div class="form-group">
        <label for="teacher-prenom">Prénom <span class="required">*</span></label>
        <input class="form-control" id="teacher-prenom" name="prenom" value="{{ old('prenom') }}" maxlength="50" required>
      </div>
      <div class="form-group">
        <label for="teacher-email">E-mail <span class="required">*</span></label>
        <input class="form-control" id="teacher-email" name="email" type="email" value="{{ old('email') }}" maxlength="100" required aria-describedby="teacher-email-hint">
        <small id="teacher-email-hint" class="text-muted">Le compte SICORE de l’enseignant est créé avec cette adresse et une invitation lui est envoyée.</small>
      </div>
      <div class="form-group">
        <label for="teacher-date-naissance">Date de naissance <span class="required">*</span></label>
        <input class="form-control" id="teacher-date-naissance" name="date_naissance" type="date" required value="{{ old('date_naissance') }}" max="{{ now()->subYears(18)->format('Y-m-d') }}" aria-describedby="teacher-date-naissance-error"><span class="teacher-birth-error" id="teacher-date-naissance-error" role="alert" hidden></span>
      </div>
      <div class="form-group">
        <label for="teacher-date-recrutement">Date de recrutement</label>
        <input class="form-control" id="teacher-date-recrutement" name="date_recrutement" type="date" value="{{ old('date_recrutement') }}" max="{{ now()->format('Y-m-d') }}">
      </div>
      <div class="form-group">
        <label for="teacher-telephone">Téléphone <span class="required">*</span></label>
        <input class="form-control" id="teacher-telephone" name="telephone" value="{{ old('telephone') }}" maxlength="20" required>
      </div>
      <div class="form-group">
        <label for="teacher-ia">Inspection académique (IA) <span class="required">*</span></label>
        <div class="teacher-select-create"><select class="form-control" id="teacher-ia" name="ia_id" required data-teacher-ia data-iefs-url="{{ route('enseignants.iefs') }}">
          <option value="">Sélectionner une IA</option>
          @foreach ($academies as $academy)
            <option value="{{ data_get($academy, 'id') }}">{{ data_get($academy, 'libelle', data_get($academy, 'nom', 'IA')) }}</option>
          @endforeach
        </select>@if ($drhAccess->allowsRoute('enseignants.referentiels.store'))<button class="icon-action" type="button" data-referentiel-open="ia" data-referentiel-target="teacher-ia" title="Ajouter une IA" aria-label="Ajouter une IA"><i class="fa-solid fa-plus"></i></button>@endif</div>
      </div>
      <div class="form-group">
        <label for="teacher-ief">Inspection de l’Éducation et de la Formation (IEF) <span class="required">*</span></label>
        <div class="teacher-select-create"><select class="form-control" id="teacher-ief" name="ief_id" required disabled data-teacher-ief>
          <option value="">Sélectionner d’abord une IA</option>
        </select>@if ($drhAccess->allowsRoute('enseignants.referentiels.store'))<button class="icon-action" type="button" data-referentiel-open="ief" data-referentiel-target="teacher-ief" title="Ajouter un IEF" aria-label="Ajouter un IEF"><i class="fa-solid fa-plus"></i></button>@endif</div>
      </div>
      <div class="form-group"><label for="teacher-statut-enseignant">Statut <span class="required">*</span></label><div class="teacher-select-create"><select class="form-control" id="teacher-statut-enseignant" name="statut_enseignant_id" required><option value="">Sélectionner un statut</option>@foreach ($statutOptions ?? [] as $option)<option value="{{ data_get($option, 'id') }}" data-corps-code="{{ data_get($option, 'code') }}" data-fonctionnaire="{{ $isFonctionnaireStatus($option) ? '1' : '0' }}" @selected((string) old('statut_enseignant_id') === (string) data_get($option, 'id'))>{{ data_get($option, 'libelle') }}</option>@endforeach</select><button class="icon-action" type="button" data-referentiel-open="statut_enseignant" data-referentiel-target="teacher-statut-enseignant" title="Ajouter un statut"><i class="fa-solid fa-plus"></i></button></div></div>
<div class="form-group" data-teacher-corps-field>
        <label for="teacher-corps">Corps <span class="required">*</span></label>
        <div class="teacher-select-create"><select class="form-control" id="teacher-corps" name="corps_id" required>
          <option value="">Sélectionner un corps</option>
          @foreach ($corpsOptions as $corps)
            <option value="{{ data_get($corps, 'id') }}" data-corps-code="{{ data_get($corps, 'code') }}" @selected((string) old('corps_id') === (string) data_get($corps, 'id'))>{{ data_get($corps, 'libelle', 'Corps') }}</option>
          @endforeach
        </select>@if ($drhAccess->allowsRoute('enseignants.referentiels.store'))<button class="icon-action" type="button" data-referentiel-open="corps" data-referentiel-target="teacher-corps" title="Ajouter un corps" aria-label="Ajouter un corps"><i class="fa-solid fa-plus"></i></button>@endif</div>
      </div>
      <div class="form-group"><label for="teacher-diplome">Diplôme</label><div class="teacher-select-create"><select class="form-control" id="teacher-diplome" name="diplome_id"><option value="">Sélectionner un diplôme</option>@foreach($diplomeOptions as $diplome)<option value="{{ data_get($diplome, 'id') }}" data-salaire-brut="{{ data_get($diplome, 'salaire_brut') }}" data-categorie-id="{{ data_get($diplome, 'categorie_id', data_get($diplome, 'categorie.id')) }}" @selected((string) old('diplome_id') === (string) data_get($diplome, 'id'))>{{ data_get($diplome, 'libelle') }}</option>@endforeach</select>@if ($drhAccess->allowsRoute('enseignants.referentiels.store'))<button class="icon-action" type="button" data-referentiel-open="diplome" data-referentiel-target="teacher-diplome" title="Ajouter un diplôme" aria-label="Ajouter un diplôme"><i class="fa-solid fa-plus"></i></button>@endif</div></div>
      <div class="form-group"><label for="teacher-syndicat">Syndicat</label><select class="form-control" id="teacher-syndicat" name="syndicat[syndicat_id]"><option value="">Aucun syndicat</option>@foreach($syndicatOptions ?? [] as $syndicat)<option value="{{ data_get($syndicat, 'id') }}" @selected((string) old('syndicat.syndicat_id') === (string) data_get($syndicat, 'id'))>{{ data_get($syndicat, 'libelle') }}</option>@endforeach</select></div>
      <div class="form-group" data-create-categorie-field hidden>
        <label for="teacher-categorie">Catégorie <span class="required">*</span></label>
        <div class="teacher-select-create"><select class="form-control" id="teacher-categorie" name="categorie_id" disabled>
          <option value="">Sélectionner une catégorie</option>
          @foreach ($categorieOptions as $categorie)
            <option value="{{ data_get($categorie, 'id') }}" data-corps-id="{{ data_get($categorie, 'corps_id', data_get($categorie, 'corps.id')) }}" @selected((string) old('categorie_id') === (string) data_get($categorie, 'id'))>{{ data_get($categorie, 'libelle', 'Catégorie') }}</option>
          @endforeach
        </select>@if ($drhAccess->allowsRoute('enseignants.referentiels.store'))<button class="icon-action" type="button" data-referentiel-open="categorie" data-referentiel-target="teacher-categorie" title="Ajouter une catégorie" aria-label="Ajouter une catégorie"><i class="fa-solid fa-plus"></i></button>@endif</div>
      </div>
      <div class="form-group">
        <label for="teacher-statut">Statut <span class="required">*</span></label>
        <select class="form-control" id="teacher-statut" name="statut" required>
          <option value="en_activite" @selected(old('statut', 'en_activite') === 'en_activite')>En activité</option>
          <option value="abandon" @selected(old('statut') === 'abandon')>Abandon</option>
          <option value="retraite" @selected(old('statut') === 'retraite')>Retraité</option>
          <option value="integre" @selected(old('statut') === 'integre')>Intégré (mis en solde)</option>
          <option value="decede" @selected(old('statut') === 'decede')>Décédé</option>
          <option value="suspension_provisoire" @selected(old('statut') === 'suspension_provisoire')>Suspension provisoire</option>
          <option value="cessation_paiement" @selected(old('statut') === 'cessation_paiement')>Cessation de paiement</option>
        </select>
        <small class="text-muted">Décédé, abandon, retraité ou intégré (mis en solde) : l’enseignant est automatiquement désactivé.</small>
      </div>
      <div class="form-group">
        <label for="teacher-date-statut">Date du statut</label>
        <input class="form-control" id="teacher-date-statut" name="date_statut" type="date" value="{{ old('date_statut') }}" max="{{ now()->toDateString() }}">
        <small class="text-muted">Par défaut : date d’enregistrement.</small>
      </div>

      <div class="form-group"><label for="teacher-lieu-naissance">Lieu de naissance</label><input class="form-control" id="teacher-lieu-naissance" name="lieu_naissance" value="{{ old('lieu_naissance') }}" maxlength="100"></div>
      <div class="form-group"><label for="teacher-cni">N° carte d’identité <span class="required">*</span></label><input class="form-control" id="teacher-cni" name="cni" value="{{ old('cni') }}" minlength="13" maxlength="15" pattern="[0-9]{13,15}" inputmode="numeric" title="De 13 à 15 chiffres, sans lettres ni espaces" required></div>
      <div class="form-group"><label for="teacher-genre">Genre</label><select class="form-control" id="teacher-genre" name="genre"><option value="">Sélectionner</option><option value="M" @selected(old('genre') === 'M')>Masculin</option><option value="F" @selected(old('genre') === 'F')>Féminin</option></select></div>
      <div class="form-group"><label for="teacher-discipline">Spécialité</label><div class="teacher-select-create"><select class="form-control" id="teacher-discipline" name="discipline_id"><option value="">Sélectionner une spécialité</option>@foreach($disciplineOptions as $discipline)<option value="{{ data_get($discipline, 'id') }}">{{ data_get($discipline, 'libelle', data_get($discipline, 'nom')) }}</option>@endforeach</select>@if ($drhAccess->allowsRoute('enseignants.referentiels.store'))<button class="icon-action" type="button" data-referentiel-open="discipline" data-referentiel-target="teacher-discipline" title="Ajouter une spécialité" aria-label="Ajouter une spécialité"><i class="fa-solid fa-plus"></i></button>@endif</div></div>
      <div class="form-group"><label for="teacher-lieu-service">Établissement</label><div class="teacher-select-create"><select class="form-control" id="teacher-lieu-service" name="lieu_service_id" disabled data-etablissements-url="{{ route('enseignants.etablissements') }}"><option value="">Sélectionner d’abord une IEF</option></select>@if ($drhAccess->allowsRoute('enseignants.referentiels.store'))<button class="icon-action" type="button" data-referentiel-open="lieu_service" data-referentiel-target="teacher-lieu-service" title="Ajouter un établissement" aria-label="Ajouter un établissement"><i class="fa-solid fa-plus"></i></button>@endif</div></div>
      <div class="form-group"><label for="teacher-salaire">Salaire brut</label><input class="form-control" id="teacher-salaire" name="salaire_brut" type="number" min="0" step="1" value="{{ old('salaire_brut') }}" readonly></div>
      <div class="form-group"><label for="teacher-couple">Situation matrimoniale</label><select class="form-control" id="teacher-couple" name="situation_matrimoniale" required><option value="celibataire">Célibataire</option><option value="marie" @selected(old('situation_matrimoniale') === 'marie')>Marié(e)</option></select></div>
      <div class="form-group"><label for="teacher-enfants">Nombre d’enfants <span class="required">*</span></label><input class="form-control" id="teacher-enfants" name="nombre_enfants" type="number" min="0" value="{{ old('nombre_enfants') }}" required></div>
      <div class="form-group"><label for="teacher-femmes">Nombre de femme(s) <span class="optional-label">(facultatif)</span></label><input class="form-control" id="teacher-femmes" name="nombre_femmes" type="number" min="0" value="{{ old('nombre_femmes') }}"></div>
      <div class="form-group"><label for="teacher-parts">Nombre de parts</label><input class="form-control" id="teacher-parts" name="nombre_parts_fiscales" type="number" step="0.5" min="1" max="5" value="{{ old('nombre_parts_fiscales', 1) }}" readonly></div>
      <div class="form-group"><label for="teacher-conjoint-travaille">Le conjoint travaille</label><select class="form-control" id="teacher-conjoint-travaille" name="conjoint_travaille"><option value="0">Non</option><option value="1" @selected(old('conjoint_travaille') == 1)>Oui</option></select></div>
      <div class="form-group"><label for="teacher-banque">Banque</label><div class="teacher-select-create"><select class="form-control" id="teacher-banque" name="compte_bancaire[institut_financier_id]"><option value="">Sélectionner une banque</option>@foreach($institutionOptions as $institution)<option value="{{ data_get($institution, 'id') }}" data-code-banque="{{ data_get($institution, 'code_banque', '') }}">{{ data_get($institution, 'libelle', data_get($institution, 'nom')) }}</option>@endforeach</select><button class="icon-action" type="button" data-referentiel-open="banque" data-referentiel-target="teacher-banque" title="Ajouter une banque" aria-label="Ajouter une banque"><i class="fa-solid fa-plus"></i></button></div></div>
      <div class="form-group"><label for="teacher-code-banque">Code banque <span class="required">*</span></label><input class="form-control" id="teacher-code-banque" name="compte_bancaire[code_banque]" pattern="SN[0-9]{3}" title="SN suivi de 3 chiffres" minlength="5" maxlength="5" required value="{{ old('compte_bancaire.code_banque') }}"></div>
      <div class="form-group"><label for="teacher-code-guichet">Code guichet <span class="required">*</span></label><input class="form-control" id="teacher-code-guichet" name="compte_bancaire[code_guichet]" pattern="[0-9]{5}" inputmode="numeric" minlength="5" maxlength="5" required value="{{ old('compte_bancaire.code_guichet') }}"></div>
      <div class="form-group"><label for="teacher-numero-compte">Numéro de compte <span class="required">*</span></label><input class="form-control" id="teacher-numero-compte" name="compte_bancaire[numero_compte]" pattern="[0-9]{12}" inputmode="numeric" minlength="12" maxlength="12" required value="{{ old('compte_bancaire.numero_compte') }}"></div>
      <div class="form-group"><label for="teacher-cle-rib">Clé RIB <span class="required">*</span></label><input class="form-control" id="teacher-cle-rib" name="compte_bancaire[cle_rib]" pattern="[0-9]{2}" inputmode="numeric" placeholder="2 chiffres" minlength="2" maxlength="2" required value="{{ old('compte_bancaire.cle_rib') }}"></div>
    </div>
    @include('pages.enseignants.partials.documents', ['prefix' => 'teacher-create'])
    <input type="hidden" name="est_actif" value="1">

    <div class="form-actions">
      <button class="btn-secondary" type="button" data-modal-close>Annuler</button>
      <button class="btn-secondary" type="button" data-create-prev hidden>Précédent</button>
      <button class="btn-primary" type="button" data-create-next>Suivant</button>
      <button class="btn-primary" type="submit" data-create-submit hidden><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> {{ !empty($iaSubmissionForm) ? 'Soumettre à la DAGE' : 'Enregistrer' }}</button>
    </div>
  </form>
</x-module-indemnite>

<x-module-indemnite type="modal" id="teacher-referentiel-modal" title="Ajouter un référentiel">
  <form class="teacher-form" id="teacher-referentiel-form">
    @csrf
    <input type="hidden" name="type" id="teacher-referentiel-type">
    <div class="form-grid">
      <div class="form-group" data-referentiel-field="libelle"><label for="teacher-referentiel-libelle">Libellé <span class="required">*</span></label><input class="form-control" id="teacher-referentiel-libelle" name="libelle" maxlength="150"></div>
      <div class="form-group" data-referentiel-field="code"><label for="teacher-referentiel-code">Code <span class="required">*</span></label><input class="form-control" id="teacher-referentiel-code" name="code" maxlength="30"></div>
      <div class="form-group" data-referentiel-field="corps_id"><label for="teacher-referentiel-corps">Corps</label><select class="form-control" id="teacher-referentiel-corps" name="corps_id"><option value="">Sélectionner un corps</option>@foreach ($corpsOptions as $corps)<option value="{{ data_get($corps, 'id') }}">{{ data_get($corps, 'libelle', 'Corps') }}</option>@endforeach</select></div>
      <div class="form-group" data-referentiel-field="categorie_id"><label for="teacher-referentiel-categorie">Catégorie <span class="required">*</span></label><select class="form-control" id="teacher-referentiel-categorie" name="categorie_id"><option value="">Sélectionner une catégorie</option>@foreach ($categorieOptions as $categorie)<option value="{{ data_get($categorie, 'id') }}">{{ data_get($categorie, 'libelle', 'Catégorie') }}</option>@endforeach</select></div>
      <div class="form-group" data-referentiel-field="salaire_brut"><label for="teacher-referentiel-salaire">Salaire brut <span class="required">*</span></label><input class="form-control" id="teacher-referentiel-salaire" name="salaire_brut" type="number" min="0" step="0.01"></div>
      <div class="form-group" data-referentiel-field="ia_id"><label for="teacher-referentiel-ia">IA <span class="required">*</span></label><select class="form-control" id="teacher-referentiel-ia" name="ia_id"><option value="">Sélectionner une IA</option>@foreach ($academies as $academy)<option value="{{ data_get($academy, 'id') }}">{{ data_get($academy, 'libelle', data_get($academy, 'nom', 'IA')) }}</option>@endforeach</select></div>
      <div class="form-group" data-referentiel-field="ief_id"><label for="teacher-referentiel-ief">IEF <span class="required">*</span></label><select class="form-control" id="teacher-referentiel-ief" name="ief_id"><option value="">Sélectionner une IEF</option></select></div>
      <div class="form-group" data-referentiel-field="sigle"><label for="teacher-referentiel-sigle">Sigle <span class="required">*</span></label><input class="form-control" id="teacher-referentiel-sigle" name="sigle" maxlength="30"></div>
      <div class="form-group" data-referentiel-field="type_institution"><label for="teacher-referentiel-type-institution">Type <span class="required">*</span></label><input class="form-control" id="teacher-referentiel-type-institution" name="type_institution" value="Banque" maxlength="100"></div>
      <div class="form-group" data-referentiel-field="ordre"><label for="teacher-referentiel-ordre">Ordre</label><input class="form-control" id="teacher-referentiel-ordre" name="ordre" type="number" min="0" step="1"></div>
      <div class="form-group" data-referentiel-field="adresse"><label for="teacher-referentiel-adresse">Adresse</label><input class="form-control" id="teacher-referentiel-adresse" name="adresse" type="text"></div>
      <div class="form-group" data-referentiel-field="telephone"><label for="teacher-referentiel-telephone">Téléphone</label><input class="form-control" id="teacher-referentiel-telephone" name="telephone" type="tel"></div>
      <div class="form-group" data-referentiel-field="email"><label for="teacher-referentiel-email">E-mail</label><input class="form-control" id="teacher-referentiel-email" name="email" type="email"></div>
      <div class="form-group" data-referentiel-field="responsable"><label for="teacher-referentiel-responsable">Responsable</label><input class="form-control" id="teacher-referentiel-responsable" name="responsable" type="text"></div>
      <div class="form-group" data-referentiel-field="code_banque"><label for="teacher-referentiel-code_banque">Code banque</label><input class="form-control" id="teacher-referentiel-code_banque" name="code_banque" type="text"></div>
      <div class="form-group" data-referentiel-field="code_guichet"><label for="teacher-referentiel-code_guichet">Code guichet</label><input class="form-control" id="teacher-referentiel-code_guichet" name="code_guichet" type="text"></div>
      <div class="form-group" data-referentiel-field="est_actif"><label for="teacher-referentiel-est_actif">Statut</label><select class="form-control" id="teacher-referentiel-est_actif" name="est_actif"><option value="1">Actif</option><option value="0">Inactif</option></select></div>
      <div class="form-group" data-referentiel-field="statut"><label for="teacher-referentiel-statut">Statut</label><select class="form-control" id="teacher-referentiel-statut" name="statut"><option value="actif">Actif</option><option value="inactif">Inactif</option></select></div>
      <div class="form-group" data-referentiel-field="region_id"><label for="teacher-referentiel-region">Région</label><select class="form-control" id="teacher-referentiel-region" name="region_id"><option value="">Sélectionner une région</option>@foreach ($regionOptions ?? [] as $region)<option value="{{ data_get($region, 'id') }}">{{ data_get($region, 'libelle', data_get($region, 'nom')) }}</option>@endforeach</select></div>
      <div class="form-group full" data-referentiel-field="description"><label for="teacher-referentiel-description">Description</label><textarea class="form-control" id="teacher-referentiel-description" name="description" rows="3" maxlength="255"></textarea></div>
    </div>
    <div class="form-actions"><button class="btn-secondary" type="button" data-modal-close>Annuler</button><button class="btn-primary" type="submit">Ajouter</button></div>
  </form>
</x-module-indemnite>

<x-module-indemnite type="modal" id="teacher-view-modal" title="Détails de l’enseignant">
  @include('pages.enseignants.partials.profile')
  @include('pages.enseignants.partials.documents', ['prefix' => 'teacher-view', 'readonly' => true])
  @include('pages.enseignants.partials.status-history')
  <div class="form-actions"><button class="btn-secondary" type="button" data-modal-close>Fermer</button></div>
</x-module-indemnite>

<x-module-indemnite type="modal" id="teacher-edit-modal" title="Modifier un enseignant" :open="$errors->any() && old('_editing_id')">
  <form class="teacher-form" method="POST" id="teacher-edit-form" data-action-template="{{ route('enseignants.update', ['enseignant' => '__id__']) }}" data-documents-template="{{ route('enseignants.documents.index', ['enseignant' => '__id__']) }}" enctype="multipart/form-data" novalidate>
    @csrf
    @method('PUT')
    <input type="hidden" name="_editing_id" id="edit-teacher-id" value="{{ old('_editing_id') }}">
    @if ($errors->any() && old('_editing_id'))
      <div class="teacher-error-summary" role="alert" tabindex="-1">
        <strong>Veuillez corriger les erreurs suivantes :</strong>
        <ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
      </div>
    @endif
    <div class="wizard-progress" aria-label="Progression de la modification">
      <button class="wizard-step active" type="button" data-edit-step="1"><span class="wizard-step-number">1</span><i class="fa-solid fa-address-card wizard-step-icon" aria-hidden="true"></i><span>Identité</span></button>
      <button class="wizard-step" type="button" data-edit-step="2"><span class="wizard-step-number">2</span><i class="fa-solid fa-briefcase wizard-step-icon" aria-hidden="true"></i><span>Carrière</span></button>
      <button class="wizard-step" type="button" data-edit-step="3"><span class="wizard-step-number">3</span><i class="fa-solid fa-people-roof wizard-step-icon" aria-hidden="true"></i><span>Situation matrimoniale</span></button>
      <button class="wizard-step" type="button" data-edit-step="4"><span class="wizard-step-number">4</span><i class="fa-solid fa-building-columns wizard-step-icon" aria-hidden="true"></i><span>Coordonnées, banque &amp; pièces</span></button>
    </div>
    <section class="wizard-panel" data-edit-panel="1">
      <div class="form-section"><h3>Informations de l’enseignant</h3><div class="form-grid">
      <div class="form-group" data-teacher-indice-field hidden>
        <label for="edit-teacher-indice">Indice <span class="required">*</span></label>
        <input class="form-control" id="edit-teacher-indice" name="indice" type="text" inputmode="numeric" minlength="4" maxlength="6" pattern="[0-9]{4,6}" value="" disabled aria-describedby="edit-teacher-indice-error">
        <span class="teacher-identity-error" id="edit-teacher-indice-error" role="alert" hidden></span>
      </div>
        <div class="form-group"><label for="edit-teacher-matricule">Matricule <span class="required">*</span></label><input class="form-control" id="edit-teacher-matricule" name="matricule" maxlength="11" pattern="[0-9]{6}/[A-Z]|[0-9]{9}/[A-Z]" title="Exemples : 543678/C pour un fonctionnaire, 202409675/E pour un vacataire ou contractuel" required aria-describedby="edit-teacher-matricule-error"><span class="teacher-identity-error" id="edit-teacher-matricule-error" role="alert" hidden></span></div>
        <div class="form-group"><label for="edit-teacher-nom">Nom <span class="required">*</span></label><input class="form-control" id="edit-teacher-nom" name="nom" maxlength="50" required></div>
        <div class="form-group"><label for="edit-teacher-prenom">Prénom <span class="required">*</span></label><input class="form-control" id="edit-teacher-prenom" name="prenom" maxlength="50" required></div>
        <div class="form-group"><label for="edit-teacher-lieu-naissance">Lieu de naissance</label><input class="form-control" id="edit-teacher-lieu-naissance" name="lieu_naissance" maxlength="100"></div>
        <div class="form-group"><label for="edit-teacher-cni">N° carte d’identité <span class="required">*</span></label><input class="form-control" id="edit-teacher-cni" name="cni" minlength="13" maxlength="15" pattern="[0-9]{13,15}" inputmode="numeric" title="De 13 à 15 chiffres, sans lettres ni espaces" required></div>
        <div class="form-group"><label for="edit-teacher-genre">Genre</label><select class="form-control" id="edit-teacher-genre" name="genre"><option value="">Sélectionner</option><option value="M">Masculin</option><option value="F">Féminin</option></select></div>
        <div class="form-group"><label for="edit-teacher-ia">Inspection académique (IA) <span class="required">*</span></label><div class="teacher-select-create"><select class="form-control" id="edit-teacher-ia" name="ia_id" required data-edit-teacher-ia data-iefs-url="{{ route('enseignants.iefs') }}"><option value="">Sélectionner une IA</option>@foreach ($academies as $academy)<option value="{{ data_get($academy, 'id') }}">{{ data_get($academy, 'libelle', data_get($academy, 'nom', 'IA')) }}</option>@endforeach</select>@if ($drhAccess->allowsRoute('enseignants.referentiels.store'))<button class="icon-action" type="button" data-referentiel-open="ia" data-referentiel-target="edit-teacher-ia" title="Ajouter une IA" aria-label="Ajouter une IA"><i class="fa-solid fa-plus"></i></button>@endif</div></div>
        <div class="form-group"><label for="edit-teacher-ief">Inspection de l’Éducation et de la Formation (IEF) <span class="required">*</span></label><div class="teacher-select-create"><select class="form-control" id="edit-teacher-ief" name="ief_id" required disabled data-edit-teacher-ief><option value="">Sélectionner d’abord une IA</option></select>@if ($drhAccess->allowsRoute('enseignants.referentiels.store'))<button class="icon-action" type="button" data-referentiel-open="ief" data-referentiel-target="edit-teacher-ief" title="Ajouter un IEF" aria-label="Ajouter un IEF"><i class="fa-solid fa-plus"></i></button>@endif</div></div>
        <div class="form-group"><label for="edit-teacher-date-recrutement">Date de recrutement</label><input class="form-control" id="edit-teacher-date-recrutement" name="date_recrutement" type="date"></div>
        <div class="form-group"><label for="edit-teacher-statut">Statut <span class="required">*</span></label><select class="form-control" id="edit-teacher-statut" name="statut" required><option value="en_activite">En activité</option><option value="abandon">Abandon</option><option value="retraite">Retraité</option><option value="integre">Intégré (mis en solde)</option><option value="decede">Décédé</option><option value="suspension_provisoire">Suspension provisoire</option><option value="cessation_paiement">Cessation de paiement</option></select></div>
        <div class="form-group"><label for="edit-teacher-date-statut">Date du changement de statut</label><input class="form-control" id="edit-teacher-date-statut" name="date_statut" type="date" max="{{ now()->toDateString() }}"><small class="text-muted" id="edit-teacher-statut-trace" aria-live="polite"></small></div>
        <div class="form-group"><label for="edit-teacher-statut-enseignant">Statut <span class="required">*</span></label><div class="teacher-select-create"><select class="form-control" id="edit-teacher-statut-enseignant" name="statut_enseignant_id" required><option value="">Sélectionner un statut</option>@foreach ($statutOptions ?? [] as $option)<option value="{{ data_get($option, 'id') }}" data-corps-code="{{ data_get($option, 'code') }}" data-fonctionnaire="{{ $isFonctionnaireStatus($option) ? '1' : '0' }}" @selected((string) old('statut_enseignant_id') === (string) data_get($option, 'id'))>{{ data_get($option, 'libelle') }}</option>@endforeach</select><button class="icon-action" type="button" data-referentiel-open="statut_enseignant" data-referentiel-target="edit-teacher-statut-enseignant" title="Ajouter un statut"><i class="fa-solid fa-plus" aria-hidden="true"></i></button></div></div>
<div class="form-group" data-teacher-corps-field><label for="edit-teacher-corps">Corps <span class="required">*</span></label><div class="teacher-select-create"><select class="form-control" id="edit-teacher-corps" name="corps_id" required><option value="">Sélectionner un corps</option>@foreach ($corpsOptions as $corps)<option value="{{ data_get($corps, 'id') }}" data-corps-code="{{ data_get($corps, 'code') }}">{{ data_get($corps, 'libelle', 'Corps') }}</option>@endforeach</select><button class="icon-action" type="button" data-referentiel-open="corps" data-referentiel-target="edit-teacher-corps" title="Ajouter un corps" aria-label="Ajouter un corps"><i class="fa-solid fa-plus"></i></button></div></div>
      <div class="form-group"><label for="edit-teacher-diplome">Diplôme</label><div class="teacher-select-create"><select class="form-control" id="edit-teacher-diplome" name="diplome_id"><option value="">Sélectionner un diplôme</option>@foreach($diplomeOptions as $diplome)<option value="{{ data_get($diplome, 'id') }}" data-salaire-brut="{{ data_get($diplome, 'salaire_brut') }}" data-categorie-id="{{ data_get($diplome, 'categorie_id', data_get($diplome, 'categorie.id')) }}">{{ data_get($diplome, 'libelle') }}</option>@endforeach</select><button class="icon-action" type="button" data-referentiel-open="diplome" data-referentiel-target="edit-teacher-diplome" title="Ajouter un diplôme" aria-label="Ajouter un diplôme"><i class="fa-solid fa-plus"></i></button></div></div>
      <div class="form-group"><label for="edit-teacher-syndicat">Syndicat</label><select class="form-control" id="edit-teacher-syndicat" name="syndicat[syndicat_id]"><option value="">Aucun changement</option>@foreach($syndicatOptions ?? [] as $syndicat)<option value="{{ data_get($syndicat, 'id') }}">{{ data_get($syndicat, 'libelle') }}</option>@endforeach</select></div>
        <div class="form-group" data-edit-categorie-field hidden><label for="edit-teacher-categorie">Catégorie <span class="required">*</span></label><div class="teacher-select-create"><select class="form-control" id="edit-teacher-categorie" name="categorie_id" disabled><option value="">Sélectionner une catégorie</option>@foreach ($categorieOptions as $categorie)<option value="{{ data_get($categorie, 'id') }}" data-corps-id="{{ data_get($categorie, 'corps_id', data_get($categorie, 'corps.id')) }}">{{ data_get($categorie, 'libelle', 'Catégorie') }}</option>@endforeach</select><button class="icon-action" type="button" data-referentiel-open="categorie" data-referentiel-target="edit-teacher-categorie" title="Ajouter une catégorie" aria-label="Ajouter une catégorie"><i class="fa-solid fa-plus"></i></button></div></div>
      </div></div>
    </section>
    <section class="wizard-panel" data-edit-panel="2" hidden><div class="form-section"><h3>Informations professionnelles</h3><div class="form-grid">
      <div class="form-group"><label for="edit-teacher-discipline">Spécialité</label><div class="teacher-select-create"><select class="form-control" id="edit-teacher-discipline" name="discipline_id"><option value="">Sélectionner une spécialité</option>@foreach($disciplineOptions as $discipline)<option value="{{ data_get($discipline, 'id') }}">{{ data_get($discipline, 'libelle', data_get($discipline, 'nom')) }}</option>@endforeach</select>@if ($drhAccess->allowsRoute('enseignants.referentiels.store'))<button class="icon-action" type="button" data-referentiel-open="discipline" data-referentiel-target="edit-teacher-discipline" title="Ajouter une spécialité" aria-label="Ajouter une spécialité"><i class="fa-solid fa-plus"></i></button>@endif</div></div>
      <div class="form-group"><label for="edit-teacher-lieu-service">Établissement</label><div class="teacher-select-create"><select class="form-control" id="edit-teacher-lieu-service" name="lieu_service_id" disabled data-etablissements-url="{{ route('enseignants.etablissements') }}"><option value="">Sélectionner d’abord une IEF</option></select>@if ($drhAccess->allowsRoute('enseignants.referentiels.store'))<button class="icon-action" type="button" data-referentiel-open="lieu_service" data-referentiel-target="edit-teacher-lieu-service" title="Ajouter un établissement" aria-label="Ajouter un établissement"><i class="fa-solid fa-plus"></i></button>@endif</div></div>
      <div class="form-group"><label for="edit-teacher-salaire">Salaire brut</label><input class="form-control" id="edit-teacher-salaire" name="salaire_brut" type="number" min="0" readonly></div>
    </div></div></section>
    <section class="wizard-panel" data-edit-panel="3" hidden><div class="form-section"><h3>Situation matrimoniale et parts</h3><div class="form-grid">
      <div class="form-group"><label for="edit-teacher-couple">Situation matrimoniale</label><select class="form-control" id="edit-teacher-couple" name="situation_matrimoniale" required><option value="celibataire">Célibataire</option><option value="marie" @selected(old('situation_matrimoniale') === 'marie')>Marié(e)</option></select></div>
      <div class="form-group"><label for="edit-teacher-enfants">Nombre d’enfants <span class="required">*</span></label><input class="form-control" id="edit-teacher-enfants" name="nombre_enfants" type="number" min="0" required></div>
      <div class="form-group"><label for="edit-teacher-femmes">Nombre de femme(s) <span class="optional-label">(facultatif)</span></label><input class="form-control" id="edit-teacher-femmes" name="nombre_femmes" type="number" min="0"></div>
      <div class="form-group"><label for="edit-teacher-parts">Nombre de parts</label><input class="form-control" id="edit-teacher-parts" name="nombre_parts_fiscales" type="number" step="0.5" min="1" max="5" readonly></div>
      <div class="form-group"><label for="edit-teacher-conjoint-travaille">Le conjoint travaille</label><select class="form-control" id="edit-teacher-conjoint-travaille" name="conjoint_travaille"><option value="0">Non</option><option value="1">Oui</option></select></div>
    </div></div></section>
    <section class="wizard-panel" data-edit-panel="4" hidden>
      <div class="form-section"><h3>Contact</h3><div class="form-grid">
        <div class="form-group"><label for="edit-teacher-email">E-mail</label><input class="form-control" id="edit-teacher-email" name="email" type="email" maxlength="100"></div>
        <div class="form-group"><label for="edit-teacher-telephone">Téléphone <span class="required">*</span></label><input class="form-control" id="edit-teacher-telephone" name="telephone" maxlength="20" required></div>
        <div class="form-group"><label for="edit-teacher-date-naissance">Date de naissance</label><input class="form-control" id="edit-teacher-date-naissance" name="date_naissance" type="date" required max="{{ now()->subYears(18)->format('Y-m-d') }}" aria-describedby="edit-teacher-date-naissance-error"><span class="teacher-birth-error" id="edit-teacher-date-naissance-error" role="alert" hidden></span></div>

        <div class="form-group"><label for="edit-teacher-banque">Banque</label><div class="teacher-select-create"><select class="form-control" id="edit-teacher-banque" name="compte_bancaire[institut_financier_id]"><option value="">Sélectionner une banque</option>@foreach($institutionOptions as $institution)<option value="{{ data_get($institution, 'id') }}" data-code-banque="{{ data_get($institution, 'code_banque', '') }}">{{ data_get($institution, 'libelle', data_get($institution, 'nom')) }}</option>@endforeach</select><button class="icon-action" type="button" data-referentiel-open="banque" data-referentiel-target="edit-teacher-banque" title="Ajouter une banque" aria-label="Ajouter une banque"><i class="fa-solid fa-plus"></i></button></div></div>
        <div class="form-group"><label for="edit-teacher-code-banque">Code banque <span class="required">*</span></label><input class="form-control" id="edit-teacher-code-banque" name="compte_bancaire[code_banque]" pattern="SN[0-9]{3}" title="SN suivi de 3 chiffres" minlength="5" maxlength="5" required></div>
        <div class="form-group"><label for="edit-teacher-code-guichet">Code guichet <span class="required">*</span></label><input class="form-control" id="edit-teacher-code-guichet" name="compte_bancaire[code_guichet]" pattern="[0-9]{5}" inputmode="numeric" minlength="5" maxlength="5" required></div>
        <div class="form-group"><label for="edit-teacher-numero-compte">Numéro de compte <span class="required">*</span></label><input class="form-control" id="edit-teacher-numero-compte" name="compte_bancaire[numero_compte]" pattern="[0-9]{12}" inputmode="numeric" minlength="12" maxlength="12" required></div>
        <div class="form-group"><label for="edit-teacher-cle-rib">Clé RIB <span class="required">*</span></label><input class="form-control" id="edit-teacher-cle-rib" name="compte_bancaire[cle_rib]" pattern="[0-9]{2}" inputmode="numeric" placeholder="2 chiffres" minlength="2" maxlength="2" required></div>
      </div></div>
      @include('pages.enseignants.partials.documents', ['prefix' => 'teacher-edit', 'canDelete' => true, 'listUrl' => old('_editing_id') ? route('enseignants.documents.index', (int) old('_editing_id')) : null])
    </section>
    <input type="hidden" name="est_actif" value="1">
    <div class="form-actions"><button class="btn-secondary" type="button" data-modal-close>Annuler</button><button class="btn-secondary" type="button" data-edit-prev hidden>Précédent</button><button class="btn-primary" type="button" data-edit-next>Suivant</button><button class="btn-primary" type="submit" data-edit-submit hidden><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Enregistrer les modifications</button></div>
  </form>
</x-module-indemnite>
@if(in_array(session('sicore_user.role_slug'), ['admin', 'super_admin', 'gestionnaire_ia'], true))
<x-module-indemnite type="modal" id="teacher-import-modal" title="Importer des enseignants" :open="$errors->has('csv')">
  <p>Excel ou CSV : 500 enseignants maximum, 2 Mo. Un bilan indique les lignes acceptées et bloquées.</p>
  @if(session('sicore_user.role_slug') === 'gestionnaire_ia')
  <p>Les dossiers importés seront soumis à la DAGE.</p>
  @endif
  @include('pages.enseignants.import-error')
  <p>Libellés : statut, IEF, corps et catégorie. Les informations facultatives pourront être complétées après création.</p>
  <details><summary>Libellés disponibles</summary>
    @foreach(['Statuts enseignants' => $statutOptions ?? [], 'Corps' => $corpsOptions ?? [], 'Catégories' => $categorieOptions ?? [], 'IEF' => $iefOptions ?? []] as $label => $options)
      <p><strong>{{ $label }}</strong> : @foreach($options as $option){{ data_get($option, 'libelle', data_get($option, 'nom')) }}{{ $loop->last ? '' : ' ; ' }}@endforeach</p>
    @endforeach
  </details>
  <a class="btn-secondary" href="{{ route('enseignants.import.template') }}">Télécharger le modèle Excel</a>
  <form method="POST" action="{{ route('enseignants.import.store') }}" enctype="multipart/form-data">@csrf
    <div class="form-group"><label for="teacher-import-csv">Fichier Excel ou CSV *</label><input class="form-control" id="teacher-import-csv" name="csv" type="file" accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" required></div>
    <button class="btn-primary" type="submit">Importer</button>
  </form>
</x-module-indemnite>
@endif
@endsection

@push('styles')
@if (!empty($iaSubmissionForm))<style>#teacher-create-modal [data-referentiel-open] { display: none; }</style>@endif
<link rel="stylesheet" href="{{ asset('assets/css/teacher-profile.css') }}?v={{ filemtime(public_path('assets/css/teacher-profile.css')) }}">
<style>
  .teacher-list-actions { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
  .teacher-list-actions .breadcrumb { margin: 0; }
  .teacher-list-actions .actions-group { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
  .teacher-list-actions .btn-primary, .teacher-list-actions .btn-secondary { padding: 9px 14px; font-size: 14px; min-height: 40px; white-space: nowrap; gap: 7px; }
  .teacher-form:not(:has(select[name="statut_enseignant_id"] option[data-fonctionnaire="1"]:checked)) [data-teacher-corps-field] {
    display: none !important;
  }
  .teacher-error-summary { color: #b91c1c; background: #fef2f2; border: 1px solid #fecaca; border-left: 4px solid #dc2626; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; font-size: 13px; }
  .teacher-error-summary ul { margin: 8px 0 0; padding-left: 20px; }
  .teacher-error-summary li { margin: 4px 0; }

  #teacherTable .teacher-list-name { font-weight: 600; color: #263d34; }
  #teacherTable .teacher-list-matricule { font-variant-numeric: tabular-nums; white-space: nowrap; font-size: 12px; }
  #teacherTable .teacher-list-location { display: grid; gap: 4px; min-width: 180px; max-width: 320px; }
  #teacherTable .teacher-list-location strong { font-size: 12px; font-weight: 500; }
  #teacherTable .teacher-list-territories { display: flex; flex-wrap: wrap; gap: 5px; }
  #teacherTable .teacher-list-territories span { color: #77808b; font-size: 11px; }
  #teacherTable .teacher-list-etab-label { color: #166534; font-weight: 700; }
  #teacherTable .teacher-list-territories b { color: #166534; font-weight: 600; }
  #teacherTable td { vertical-align: middle; }

  [data-teacher-indice-field][hidden], [data-view-indice][hidden] { display: none !important; }
  .teacher-form .is-invalid, input[name="date_naissance"].is-invalid { border-color: #dc2626; background-color: #fff5f5; box-shadow: 0 0 0 2px #dc26261a; }
  .teacher-field-error { display: block; color: #b91c1c; font-size: .875rem; line-height: 1.4; margin-top: 5px; }
  .teacher-field-error[hidden] { display: none; }
  .teacher-identity-error, .teacher-birth-error { color: #b91c1c; font-size: .875rem; line-height: 1.4; }

  .filter-panel.teacher-filters { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px; }
  .teacher-filters .actions-group { grid-column: 1 / -1; }
  @media (max-width: 600px) { .filter-panel.teacher-filters { grid-template-columns: minmax(0, 1fr); } }

  #teacher-referentiel-modal { z-index: 1010; }
  #teacher-view-modal .modal-dialog { width: min(920px, calc(100% - 32px)); }
  #teacher-create-modal .wizard-progress,
  #teacher-edit-modal .wizard-progress {
    display: flex;
    justify-content: flex-start;
    gap: 6px;
    max-width: 100%;
    padding: 10px 14px 0;
    overflow-x: auto;
  }
  #teacher-create-modal .wizard-step,
  #teacher-edit-modal .wizard-step {
    width: max-content;
    min-width: max-content;
    min-height: 34px;
    flex: 0 0 max-content;
    gap: 6px;
    padding: 5px 9px;
    border-radius: 9px;
    font-size: 11px;
    white-space: nowrap;
  }
  #teacher-create-modal .wizard-step-number,
  #teacher-edit-modal .wizard-step-number {
    width: 21px;
    height: 21px;
    flex-basis: 21px;
    font-size: 10px;
  }
  .teacher-form .optional-label { color: #64748b; font-size: 11px; font-weight: 500; }
  #teacher-create-modal .wizard-step-icon,
  #teacher-edit-modal .wizard-step-icon {
    width: 14px;
    color: currentColor;
    font-size: 12px;
    text-align: center;
  }
  .teacher-profile { padding: 4px; }
  .teacher-select-create { display: flex; align-items: center; gap: 6px; }
  .teacher-select-create .form-control { min-width: 0; flex: 1; }
  .teacher-select-create .icon-action { flex: 0 0 34px; }
</style>
@endpush

@push('scripts')
<script src="{{ asset('assets/js/teacher-profile.js') }}?v={{ filemtime(public_path('assets/js/teacher-profile.js')) }}"></script>
<script type="application/json" id="teacher-validation-errors">@json(['editing' => (bool) old('_editing_id'), 'errors' => $errors->messages()])</script>
<script src="{{ asset('assets/js/teacher-live-identity.js') }}?v={{ filemtime(public_path('assets/js/teacher-live-identity.js')) }}"></script>
<script src="{{ asset('assets/js/teacher-validation.js') }}?v={{ filemtime(public_path('assets/js/teacher-validation.js')) }}"></script>
<script src="{{ asset('assets/js/teacher-rib.js') }}?v={{ filemtime(public_path('assets/js/teacher-rib.js')) }}"></script>
<script src="{{ asset('assets/js/teacher-field-rules.js') }}?v={{ filemtime(public_path('assets/js/teacher-field-rules.js')) }}"></script>
<script src="{{ asset('assets/js/teacher-status-fields.js') }}?v={{ filemtime(public_path('assets/js/teacher-status-fields.js')) }}"></script>
<script src="{{ asset('assets/js/teacher-documents.js') }}?v={{ filemtime(public_path('assets/js/teacher-documents.js')) }}"></script>
<script src="{{ asset('assets/js/teacher-status-history.js') }}?v={{ filemtime(public_path('assets/js/teacher-status-history.js')) }}"></script>
  {{-- Gestion de la dépendance IA → IEF sur cette page. --}}
<script src="{{ asset('assets/js/charts.js') }}" defer></script>
<div id="teacher-page-config" hidden
  data-check-identity-url="{{ route('enseignants.check-identity') }}"
  data-referentiel-url="{{ route('enseignants.referentiels.store') }}"
  data-referentiel-rules="{{ json_encode(config('teacher_referentiels')) }}"
  data-iefs-url="{{ route('enseignants.iefs') }}"
  data-old-ia="{{ (string) old('ia_id', '') }}"
  data-old-ief="{{ (string) old('ief_id', '') }}"
  data-old-lieu-service="{{ (string) old('lieu_service_id', '') }}"></div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var pageConfig = document.getElementById('teacher-page-config').dataset;
  @if (!empty($iaSubmissionForm))
  setTimeout(function () {
    var academy = document.getElementById('teacher-ia');
    if (!academy.value) {
      academy.value = @json((string) data_get($academies, '0.id'));
      loadTeacherHierarchy(academy, document.getElementById('teacher-ief'), pageConfig.oldIef, pageConfig.oldLieuService);
    }
  }, 0);
  @endif
  ['teacher-', 'edit-teacher-'].forEach(function (prefix) {
    var banque = document.getElementById(prefix + 'banque');
    var code = document.getElementById(prefix + 'code-banque');
    if (!banque || !code) return;
    banque.addEventListener('change', function () {
      code.value = banque.selectedOptions[0]?.dataset.codeBanque || '';
      code.setCustomValidity('');
      code.classList.remove('is-invalid');
      code.setAttribute('aria-invalid', 'false');
      code.dispatchEvent(new Event('input', { bubbles: true }));
    });
  });
  function isFonctionnaireCorpsValue(corps) {
    if (!corps) { return false; }
    var label = String(corps.libelle || '').trim().toLowerCase();
    var code = String(corps.code || '').trim().toLowerCase();
    if (label.includes('vacataire') || label.includes('contractuel')) { return false; }
    return ['fonctionnaire', 'fonctionnaires'].includes(label) || ['fonctionnaire', 'fonc'].includes(code);
  }

  function isFonctionnaireCorps(select) {
    var option = select && select.options[select.selectedIndex];
    return !!(option && option.value && isFonctionnaireCorpsValue({ libelle: option.textContent, code: option.dataset.corpsCode }));
  }

  function updateTeacherIdentity(prefix, visible) {
    var corps = document.getElementById(prefix + 'statut-enseignant');
    if (!corps || !document.getElementById(prefix + 'matricule')) { return; }
    var matricule = document.getElementById(prefix + 'matricule');
    var indice = document.getElementById(prefix + 'indice');
    var fonctionnaire = isFonctionnaireCorps(corps);
    var length = fonctionnaire ? 6 : 9;
    matricule.pattern = corps.value ? '[0-9]{' + length + '}/[A-Z]' : '[0-9]{6}/[A-Z]|[0-9]{9}/[A-Z]';
    matricule.minLength = corps.value ? length + 2 : 8;
    matricule.maxLength = 11;
    matricule.title = 'Saisissez ' + length + ' chiffres : la lettre après / est calculée automatiquement.';
    indice.required = fonctionnaire;
    indice.disabled = !fonctionnaire;
    indice.closest('.form-group').hidden = !fonctionnaire || !visible;
    indice.closest('.form-group').style.display = fonctionnaire && visible ? '' : 'none';
    if (!fonctionnaire) { indice.value = ''; indice.setCustomValidity(''); }
  }

  function teacherMatriculeLetter(digits) {
    var difference = 0;
    for (var index = 0; index < digits.length; index++) {
      difference += (index % 2 === 1 ? 1 : -1) * Number(digits[index]);
    }
    var value = Math.abs(difference);
    return value > 25 ? null : (value === 0 ? 'Z' : String.fromCharCode(64 + value));
  }

  function formatTeacherMatricule(prefix, event) {
    var corps = document.getElementById(prefix + 'statut-enseignant');
    var field = document.getElementById(prefix + 'matricule');
    if (!corps || !corps.value || !field || (event && event.isComposing)) { return; }
    var length = isFonctionnaireCorps(corps) ? 6 : 9;
    if (event && String(event.inputType).startsWith('delete')) {
      field.value = field.value.replace(/\/$/, '');
      return;
    }
    var match = field.value.match(new RegExp('^([0-9]{' + length + '})(?:/?[a-zA-Z]?)$'));
    if (!match) { return; }
    var letter = teacherMatriculeLetter(match[1]);
    var cursor = field.selectionStart;
    field.value = match[1] + (letter === null ? '' : '/' + letter);
    if (cursor !== null && cursor !== undefined) {
      var position = cursor >= length ? field.value.length : cursor;
      field.setSelectionRange(position, position);
    }
  }

  function validateTeacherIdentity(prefix, showRequired) {
    var corps = document.getElementById(prefix + 'statut-enseignant');
    if (!corps || !document.getElementById(prefix + 'matricule')) { return; }
    var matricule = document.getElementById(prefix + 'matricule');
    var indice = document.getElementById(prefix + 'indice');
    var fonctionnaire = isFonctionnaireCorps(corps);
    var length = fonctionnaire ? 6 : 9;
    var messages = {};
    messages.matricule = !matricule.value
      ? (showRequired ? 'Le matricule est obligatoire.' : '')
      : (!(corps.value ? new RegExp('^[0-9]{' + length + '}/[A-Z]$') : /^(?:[0-9]{6}|[0-9]{9})\/[A-Z]$/).test(matricule.value) || /\s/.test(matricule.value)
        ? 'Le matricule doit contenir ' + length + ' chiffres suivis de / et d’une lettre majuscule (exemple : ' + (fonctionnaire ? '543678/C' : '202409675/E') + '), sans espaces.' : '');
    var digits = matricule.value.match(/^([0-9]{6}|[0-9]{9})(?:\/[A-Z]?)?$/);
    if (corps.value && /^[0-9]+$/.test(matricule.value) && matricule.value.length < length) {
      var missing = length - matricule.value.length;
      messages.matricule = matricule.value.length + ' chiffres saisis sur ' + length + ' chiffres attendus. Il manque ' + missing
        + ' chiffre' + (missing > 1 ? 's' : '') + ' ; la lettre sera calculée automatiquement.';
    }
    if (digits && teacherMatriculeLetter(digits[1]) === null) {
      messages.matricule = 'La différence entre les sommes des positions paires et impaires dépasse 25. Vérifiez les chiffres du matricule.';
    }
    messages.indice = fonctionnaire && !indice.value && showRequired
      ? 'L’indice est obligatoire pour le statut Fonctionnaire.' : '';
    if (fonctionnaire && indice.value && (!/^[0-9]{4,6}$/.test(indice.value) || /\s/.test(indice.value))) {
      messages.indice = 'L’indice doit contenir entre 4 et 6 chiffres, sans lettres ni espaces.';
    }
    Object.keys(messages).forEach(function (name) {
      var field = document.getElementById(prefix + name);
      var error = document.getElementById(prefix + name + '-error');
      field.setCustomValidity(messages[name]);
      field.classList.toggle('is-invalid', !!messages[name]);
      field.setAttribute('aria-invalid', messages[name] ? 'true' : 'false');
      error.textContent = messages[name];
      error.hidden = !messages[name];
    });
  }

  ['teacher-', 'edit-teacher-'].forEach(function (prefix) {
    ['statut-enseignant', 'matricule', 'indice'].forEach(function (name) {
      var field = document.getElementById(prefix + name);
      field.addEventListener('input', function (event) {
        if (name === 'statut-enseignant') {
          if (prefix === 'teacher-') { refreshCreateTeacherStatus(); }
          else { refreshEditTeacherStatus(); }
          return;
        }
        if (name === 'matricule') { formatTeacherMatricule(prefix, event); }
        validateTeacherIdentity(prefix, false);
      });
      field.addEventListener('change', function () {
        if (name === 'statut-enseignant') {
          if (prefix === 'teacher-') { refreshCreateTeacherStatus(); }
          else { refreshEditTeacherStatus(); }
          return;
        }
        if (name === 'matricule') { formatTeacherMatricule(prefix); }
        validateTeacherIdentity(prefix, true);
      });
      field.addEventListener('blur', function () {
        if (name === 'matricule') { formatTeacherMatricule(prefix); }
        validateTeacherIdentity(prefix, true);
      });
    });
    updateTeacherIdentity(prefix, true);
  });

  function validateTeacherBirthDate(input, showRequired) {
    var message = '';
    if (input.value && input.value > input.max) {
      message = 'L’enseignant doit avoir au moins 18 ans. Veuillez saisir une date de naissance correspondant à un âge supérieur ou égal à 18 ans.';
    } else if (input.validity.badInput) {
      message = 'Veuillez saisir une date de naissance valide.';
    } else if (!input.value && showRequired) {
      message = 'La date de naissance est obligatoire.';
    }
    input.setCustomValidity(message);
    input.classList.toggle('is-invalid', !!message);
    input.setAttribute('aria-invalid', message ? 'true' : 'false');
    var error = document.getElementById(input.id + '-error');
    error.textContent = message;
    error.hidden = !message;
  }
  document.querySelectorAll('input[name="date_naissance"]').forEach(function (input) {
    input.addEventListener('input', function () { validateTeacherBirthDate(input, false); });
    input.addEventListener('change', function () { validateTeacherBirthDate(input, true); });
    input.addEventListener('blur', function () { validateTeacherBirthDate(input, true); });
    input.addEventListener('invalid', function () { validateTeacherBirthDate(input, true); });
    validateTeacherBirthDate(input, false);
  });

  var filterForm = document.querySelector('.teacher-filters');
  var filterSearch = document.getElementById('filter-teacher-search');
  var filterTimer;
  var focusKey = 'teacher-filter-focus';
  if (filterForm && filterSearch) {
  try {
    var savedFocus = JSON.parse(sessionStorage.getItem(focusKey) || 'null');
    sessionStorage.removeItem(focusKey);
    if (savedFocus && savedFocus.value === filterSearch.value) {
      filterSearch.focus();
      filterSearch.setSelectionRange(savedFocus.start, savedFocus.end);
    }
  } catch (error) {}
  filterSearch.addEventListener('input', function (event) {
    clearTimeout(filterTimer);
    if (event.isComposing) return;
    filterTimer = setTimeout(function () { filterForm.requestSubmit(); }, 450);
  });
  filterSearch.addEventListener('compositionend', function () {
    clearTimeout(filterTimer);
    filterTimer = setTimeout(function () { filterForm.requestSubmit(); }, 450);
  });
  filterForm.querySelectorAll('select').forEach(function (select) {
    select.addEventListener('change', function () {
      if (select.name === 'ia_id') {
        var ief = document.getElementById('filter-teacher-ief_id');
        ief.value = '';
        ief.disabled = true;
      }
      filterForm.requestSubmit();
    });
  });
  filterForm.addEventListener('submit', function () {
    clearTimeout(filterTimer);
    if (document.activeElement === filterSearch) {
      try { sessionStorage.setItem(focusKey, JSON.stringify({ value: filterSearch.value, start: filterSearch.selectionStart, end: filterSearch.selectionEnd })); } catch (error) {}
    }
  });
  }
  document.querySelectorAll('input[name="cni"]').forEach(function (input) {
    input.addEventListener('input', function () {
      var cursor = input.selectionStart;
      var beforeCursor = input.value.slice(0, cursor).replace(/[^0-9]/g, '').length;
      input.value = input.value.replace(/[^0-9]/g, '').slice(0, 15);
      input.setSelectionRange(Math.min(beforeCursor, 15), Math.min(beforeCursor, 15));
    });
    input.addEventListener('paste', function (event) {
      if (!event.clipboardData) { return; }
      event.preventDefault();
      var digits = event.clipboardData.getData('text').replace(/[^0-9]/g, '');
      var available = 15 - (input.value.length - (input.selectionEnd - input.selectionStart));
      input.setRangeText(digits.slice(0, Math.max(0, available)), input.selectionStart, input.selectionEnd, 'end');
      input.dispatchEvent(new Event('input', { bubbles: true }));
    });
  });
  var referentielModal = document.getElementById('teacher-referentiel-modal');
  var referentielForm = document.getElementById('teacher-referentiel-form');
  var referentielFields = Array.from(referentielForm.querySelectorAll('[data-referentiel-field]'));
  var referentielTrigger = null;
  var referentielUrl = pageConfig.referentielUrl;
  var referentielRules = JSON.parse(pageConfig.referentielRules);
  var referentielLabels = {
    statut_enseignant: 'Ajouter un statut', corps: 'Ajouter un corps', categorie: 'Ajouter une catégorie', discipline: 'Ajouter une spécialité',
    diplome: 'Ajouter un diplôme', lieu_service: 'Ajouter un établissement', banque: 'Ajouter une banque', ia: 'Ajouter une IA', ief: 'Ajouter un IEF'
  };

  function resetReferentielForm(type) {
    referentielForm.reset();
    referentielFields.forEach(function (field) { field.parentNode.appendChild(field); });
    if (type === 'lieu_service') {
      ['telephone', 'libelle', 'ief_id', 'ia_id'].forEach(function (name) {
        var field = referentielForm.querySelector('[data-referentiel-field="' + name + '"]');
        field.parentNode.insertBefore(field, field.parentNode.firstChild);
      });
    }
    referentielForm.querySelector('[data-referentiel-field="libelle"] label').textContent = type === 'lieu_service' ? 'Nom de l’établissement' : 'Libellé';
    referentielForm.querySelector('[data-referentiel-field="telephone"] label').textContent = 'Téléphone (facultatif)';
    document.getElementById('teacher-referentiel-type').value = type;
    referentielModal.querySelector('[data-modal-title-text]').textContent = referentielLabels[type];
    var icons = { statut_enseignant: 'fa-user-tag', corps: 'fa-users', categorie: 'fa-layer-group', discipline: 'fa-book-open', diplome: 'fa-graduation-cap', lieu_service: 'fa-location-dot', banque: 'fa-building-columns', ia: 'fa-school', ief: 'fa-school' };
    referentielModal.querySelector('[data-modal-title-icon]').className = 'fa-solid ' + icons[type];
    referentielForm.querySelectorAll('[data-referentiel-field]').forEach(function (field) {
      var fieldName = field.dataset.referentielField;
      var input = field && field.querySelector('[name="' + fieldName + '"]');
      var rules = (referentielRules[type][fieldName] || '').split('|');
      var visible = Object.prototype.hasOwnProperty.call(referentielRules[type], fieldName);
      if (field) { field.hidden = !visible; }
      if (input) {
        input.disabled = !visible;
        input.required = visible && rules.indexOf('required') !== -1;
        var maxRule = rules.find(function (rule) { return rule.indexOf('max:') === 0; });
        input.removeAttribute('maxlength');
        if (maxRule && rules.indexOf('integer') === -1 && rules.indexOf('numeric') === -1) { input.setAttribute('maxlength', maxRule.slice(4)); }
        var label = field.querySelector('label');
        var marker = label.querySelector('.required');
        if (marker) { marker.remove(); }
        if (input.required) { label.insertAdjacentHTML('beforeend', ' <span class="required">*</span>'); }
      }
    });
  }

  function appendReferentielOption(type, targetId, item) {
    if (!item || !item.id || !(item.libelle || item.nom || item.label)) {
      throw new Error('Enregistrement créé, mais la réponse ne permet pas de mettre à jour la liste. Rechargez la page.');
    }
    var target = document.getElementById(targetId);
    var parentForm = target.closest('form');
    var parentIa = parentForm.querySelector('[name="ia_id"]');
    if (type === 'lieu_service') {
      var parentIef = parentForm.querySelector('[name="ief_id"]');
      if (String(parentIef.value) !== String(item.ief_id)) {
        if (String(parentIa.value) !== String(item.ia_id)) {
          parentIa.value = item.ia_id;
          parentIef.replaceChildren(new Option('Sélectionner une IEF', ''));
        }
        parentIef.iefRequest = (parentIef.iefRequest || 0) + 1;
        if (!Array.from(parentIef.options).some(function (option) { return option.value === String(item.ief_id); })) {
          parentIef.add(new Option((item.ief && item.ief.libelle) || 'IEF ' + item.ief_id, item.ief_id));
        }
        parentIef.value = item.ief_id;
        parentIef.disabled = false;
        parentIef.dispatchEvent(new Event('change'));
      }
    }
    if (type === 'ief' && String(parentIa.value) !== String(item.ia_id)) {
      parentIa.value = item.ia_id;
      target.replaceChildren(new Option('Sélectionner une IEF', ''));
      // Invalide les chargements en cours pour l’ancienne IA.
      target.iefRequest = (target.iefRequest || 0) + 1;
    }
    document.querySelectorAll('[data-referentiel-open="' + type + '"]').forEach(function (button) {
      var select = document.getElementById(button.dataset.referentielTarget);
      if (!select) { return; }
      if (type === 'lieu_service') {
        var iefSelect = select.closest('form').querySelector('[name="ief_id"]');
        if (String(iefSelect.value) !== String(item.ief_id)) { return; }
        select.createdEtablissements = select.createdEtablissements || new Map();
        select.createdEtablissements.set(String(item.id), item);
      }
      if (type === 'ief') {
        var iaSelect = select.closest('form').querySelector('[name="ia_id"]');
        if (String(iaSelect.value) !== String(item.ia_id)) { return; }
        select.createdIefs = select.createdIefs || new Map();
        select.createdIefs.set(String(item.id), item);
      }
      var previousValue = select.value;
      var option = Array.from(select.options).find(function (candidate) { return candidate.value === String(item.id); });
      if (!option) { option = new Option('', item.id); select.add(option); }
      option.textContent = item.libelle || item.nom || item.label;
      option.hidden = false;
      option.disabled = false;
      if (type === 'corps' || type === 'statut_enseignant') { option.dataset.corpsCode = item.code || ''; }
      if (type === 'statut_enseignant') { option.dataset.fonctionnaire = isFonctionnaireCorpsValue(item) ? '1' : '0'; }
      if (type === 'categorie') { option.dataset.corpsId = item.corps_id || (item.corps && item.corps.id) || ''; }
      if (type === 'banque') { option.dataset.codeBanque = item.code_banque || ''; }
      if (type === 'diplome') {
        option.dataset.salaireBrut = item.salaire_brut ?? '';
        option.dataset.categorieId = item.categorie_id || (item.categorie && item.categorie.id) || '';
        select.diplomaOptions = (select.diplomaOptions || []).filter(function (candidate) { return candidate.value !== String(item.id); });
        select.diplomaOptions.push(option.cloneNode(true));
        hideDuplicateDiplomas(select, select === target ? item.id : previousValue);
      }
      select.value = select === target ? item.id : previousValue;
    });
    target.disabled = false;
    target.dispatchEvent(new Event('change', { bubbles: true }));
  }

  document.querySelectorAll('[data-referentiel-open]').forEach(function (button) {
    button.addEventListener('click', function () {
      resetReferentielForm(button.dataset.referentielOpen);
      referentielTrigger = button;
      referentielForm.dataset.target = button.dataset.referentielTarget;
      var parentForm = button.closest('form');
      ['corps_id', 'categorie_id', 'ia_id', 'ief_id'].forEach(function (name) {
        var source = parentForm.querySelector('[name="' + name + '"]');
        var destination = referentielForm.elements[name];
        if (source && destination) {
          destination.replaceChildren.apply(destination, Array.from(source.options).map(function (option) {
            var copy = option.cloneNode(true);
            copy.hidden = false;
            copy.disabled = false;
            return copy;
          }));
          destination.value = source.value;
        }
      });
      if (!referentielForm.elements.ief_id.disabled && !referentielForm.elements.ief_id.value) { referentielIa.dispatchEvent(new Event('change')); }
      referentielModal.hidden = false;
      referentielModal.setAttribute('aria-hidden', 'false');
      referentielForm.querySelector('[data-referentiel-field]:not([hidden]) input, [data-referentiel-field]:not([hidden]) select').focus();
    });
  });

  function closeReferentielModal() {
    referentielModal.hidden = true;
    referentielModal.setAttribute('aria-hidden', 'true');
    if (referentielTrigger) { referentielTrigger.focus(); }
  }

  referentielModal.addEventListener('click', function (event) {
    if (event.target === referentielModal || event.target.closest('[data-modal-close]')) {
      closeReferentielModal();
    }
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && !referentielModal.hidden) {
      event.preventDefault();
      event.stopImmediatePropagation();
      closeReferentielModal();
    }
  }, true);

  var referentielIa = document.getElementById('teacher-referentiel-ia');
  if (referentielIa) {
    referentielIa.addEventListener('change', function () {
      var iefSelect = document.getElementById('teacher-referentiel-ief');
      iefSelect.innerHTML = '<option value="">Chargement des IEF...</option>';
      if (!this.value) { iefSelect.innerHTML = '<option value="">Sélectionner une IEF</option>'; return; }
      fetch(pageConfig.iefsUrl + '?ia_id=' + encodeURIComponent(this.value), { headers: { Accept: 'application/json' } })
        .then(function (response) { return response.json(); })
        .then(function (payload) {
          iefSelect.innerHTML = '<option value="">Sélectionner une IEF</option>';
          (payload.items || []).forEach(function (item) { iefSelect.appendChild(new Option(item.libelle || item.nom || 'IEF', item.id)); });
        })
        .catch(function () { iefSelect.innerHTML = '<option value="">Impossible de charger les IEF</option>'; });
    });
  }

  referentielForm.addEventListener('submit', function (event) {
    event.preventDefault();
    var submit = referentielForm.querySelector('[type="submit"]');
    submit.disabled = true;
    fetch(referentielUrl, { method: 'POST', body: new FormData(referentielForm), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (response) { return response.json().then(function (payload) { return { response: response, payload: payload }; }); })
      .then(function (result) {
        if (!result.response.ok) {
          var errors = Object.values(result.payload.errors || {}).flat();
          throw new Error(errors.length ? errors.join('\n') : (result.payload.message || 'Impossible de créer le référentiel.'));
        }
        var returnedItem = result.payload.data && (result.payload.data.data || result.payload.data);
        var item = returnedItem && Object.assign({}, Object.fromEntries(new FormData(referentielForm)), returnedItem);
        appendReferentielOption(referentielForm.elements.type.value, referentielForm.dataset.target, item);
        closeReferentielModal();
      })
      .catch(function (error) { window.alert(error.message); })
      .finally(function () { submit.disabled = false; });
  });

  var ia = document.querySelector('[data-teacher-ia]');
  var ief = document.querySelector('[data-teacher-ief]');

  function resetTeacherEtablissements(select) {
    select.etablissementRequest = (select.etablissementRequest || 0) + 1;
    select.replaceChildren(new Option('Sélectionner d’abord une IEF', ''));
    select.disabled = true;
  }

  function loadTeacherEtablissements(iefSelect, select, selectedId) {
    resetTeacherEtablissements(select);
    var iefId = String(iefSelect.value);
    var requestId = select.etablissementRequest;
    if (!iefId) { return Promise.resolve(); }
    select.replaceChildren(new Option('Chargement des établissements...', ''));
    return fetch(select.dataset.etablissementsUrl + '?ief_id=' + encodeURIComponent(iefId), { headers: { Accept: 'application/json' } })
      .then(function (response) { if (!response.ok) { throw new Error('Chargement impossible'); } return response.json(); })
      .then(function (payload) {
        if (select.etablissementRequest !== requestId || String(iefSelect.value) !== iefId) { return; }
        if (payload.error) { throw new Error(payload.error); }
        var currentValue = select.value || selectedId || '';
        var items = new Map((payload.items || []).filter(function (item) {
          return String(item.ief_id || (item.ief && item.ief.id)) === iefId;
        }).map(function (item) { return [String(item.id), item]; }));
        (select.createdEtablissements || new Map()).forEach(function (item, id) {
          if (String(item.ief_id) === iefId) { items.set(id, item); }
        });
        select.replaceChildren(new Option(items.size ? 'Sélectionner un établissement' : 'Aucun établissement pour cette IEF', ''));
        items.forEach(function (item) { select.add(new Option(item.libelle, item.id)); });
        select.value = currentValue;
        select.disabled = false;
      })
      .catch(function () {
        if (select.etablissementRequest !== requestId || String(iefSelect.value) !== iefId || select.value) { return; }
        select.replaceChildren(new Option('Impossible de charger les établissements', ''));
        select.disabled = true;
      });
  }

  function loadTeacherHierarchy(iaSelect, iefSelect, selectedIefId, selectedLieuId) {
    var select = iefSelect.closest('form').querySelector('[name="lieu_service_id"]');
    resetTeacherEtablissements(select);
    loadTeacherIefs(iaSelect, iefSelect, selectedIefId, function () {
      loadTeacherEtablissements(iefSelect, select, select.value || (String(iefSelect.value) === String(selectedIefId) ? selectedLieuId : ''));
    });
  }

  function loadTeacherIefs(iaSelect, iefSelect, selectedId, onLoaded) {
    var iaId = iaSelect.value;
    var requestId = (iefSelect.iefRequest || 0) + 1;
    iefSelect.iefRequest = requestId;
    iefSelect.innerHTML = '<option value="">Chargement des IEF...</option>';
    iefSelect.disabled = true;
    if (!iaId) { iefSelect.innerHTML = '<option value="">Sélectionner d’abord une IA</option>'; return; }
    fetch(iaSelect.dataset.iefsUrl + '?ia_id=' + encodeURIComponent(iaId), { headers: { Accept: 'application/json' } })
      .then(function (response) { if (!response.ok) { throw new Error('Chargement impossible'); } return response.json(); })
      .then(function (payload) {
        if (iefSelect.iefRequest !== requestId || iaSelect.value !== iaId) { return; }
        if (payload.error) { throw new Error(payload.error); }
        var currentValue = iefSelect.value || selectedId || '';
        var items = new Map((payload.items || []).map(function (item) { return [String(item.id), item]; }));
        (iefSelect.createdIefs || new Map()).forEach(function (item, id) {
          if (String(item.ia_id) === String(iaId)) { items.set(id, item); }
        });
        iefSelect.replaceChildren(new Option('Sélectionner une IEF', ''));
        items.forEach(function (item) { iefSelect.add(new Option(item.libelle || item.nom || 'IEF', item.id)); });
        iefSelect.value = currentValue;
        iefSelect.disabled = false;
        if (onLoaded) { onLoaded(); }
      })
      .catch(function () {
        if (iefSelect.iefRequest !== requestId || iaSelect.value !== iaId) { return; }
        if (iefSelect.value) { return; }
        iefSelect.innerHTML = '<option value="">Impossible de charger les IEF</option>';
      });
  }
  if (ia && ief) {
    ia.addEventListener('change', function () { loadTeacherHierarchy(ia, ief, '', ''); });
    ief.addEventListener('change', function () { loadTeacherEtablissements(ief, document.getElementById('teacher-lieu-service'), ''); });
    ia.value = pageConfig.oldIa;
    if (ia.value) { loadTeacherHierarchy(ia, ief, pageConfig.oldIef, pageConfig.oldLieuService); }
  }

  var createForm = document.querySelector('#teacher-create-modal form');
  var createStatus = document.getElementById('teacher-statut-enseignant');
  var createCorps = document.getElementById('teacher-corps');
  var createCategorie = document.getElementById('teacher-categorie');
  var createCategorieField = document.querySelector('[data-create-categorie-field]');
  var createStep = 1;
  var createGroups = [
    ['teacher-statut-enseignant', 'teacher-corps', 'teacher-matricule', 'teacher-indice', 'teacher-cni', 'teacher-nom', 'teacher-prenom', 'teacher-date-naissance', 'teacher-lieu-naissance', 'teacher-genre'],
    ['teacher-ia', 'teacher-ief', 'teacher-lieu-service', 'teacher-diplome', 'teacher-syndicat', 'teacher-categorie', 'teacher-salaire', 'teacher-discipline', 'teacher-date-recrutement', 'teacher-statut', 'teacher-date-statut'],
    ['teacher-couple', 'teacher-conjoint-travaille', 'teacher-enfants', 'teacher-femmes', 'teacher-parts'],
    ['teacher-email', 'teacher-telephone', 'teacher-banque', 'teacher-code-banque', 'teacher-code-guichet', 'teacher-numero-compte', 'teacher-cle-rib']
  ];

  function applyTeacherStatus(prefix) {
    var status = document.getElementById(prefix + 'statut-enseignant');
    if (!status) return;
    var official = isFonctionnaireCorps(status);
    var corps = document.getElementById(prefix + 'corps');
    var group = corps.closest('.form-group');
    var identityVisible = prefix === 'teacher-' ? createStep === 1 : true;
    group.hidden = !official || !identityVisible;
    group.style.display = group.hidden ? 'none' : '';
    corps.required = official;
    corps.disabled = !official;
    assignStatusCorps(status, corps);
    if (!official) {
      corps.classList.remove('is-invalid');
    }
    var situation = document.getElementById(prefix + 'statut');
    if (situation) {
      var situationVisible = prefix !== 'teacher-' || createStep === 2;
      situation.disabled = false;
      situation.closest('.form-group').hidden = !situationVisible;
      situation.closest('.form-group').style.display = situationVisible ? '' : 'none';
    }
    ['salaire', 'date-recrutement', 'diplome'].forEach(function (name) {
      var field = document.getElementById(prefix + name);
      if (!field) return;
      field.disabled = official;
      var wrapper = field.closest('.form-group');
      var visible = !official && (prefix !== 'teacher-' || createStep === 2);
      wrapper.hidden = !visible;
      wrapper.style.display = visible ? '' : 'none';
      wrapper.querySelectorAll('[data-referentiel-open]').forEach(function (button) {
        button.disabled = official;
      });
    });
    ['couple', 'enfants', 'femmes', 'conjoint-travaille', 'parts'].forEach(function (name) {
      var field = document.getElementById(prefix + name);
      var wrapper = field.closest('.form-group');
      var visible = !official && (prefix !== 'teacher-' || createStep === 3);
      wrapper.hidden = !visible;
      wrapper.style.display = visible ? '' : 'none';
      field.disabled = official || (['femmes', 'conjoint-travaille'].includes(name) && document.getElementById(prefix + 'couple').value !== 'marie');
      if (name === 'couple' || name === 'enfants') field.required = !official;
    });
    var familyStep = document.querySelector('[' + (prefix === 'teacher-' ? 'data-create-step' : 'data-edit-step') + '="3"]');
    familyStep.hidden = official;
    familyStep.style.display = official ? 'none' : '';
  }

  function reorderFormGroups(container, ids) {
    if (!container) { return; }
    ids.forEach(function (id) {
      var field = document.getElementById(id);
      var group = field ? field.closest('.form-group') : null;
      if (group) { container.appendChild(group); }
    });
  }

  var createGrid = createForm ? createForm.querySelector('.form-grid') : null;
  createGroups.forEach(function (ids) { reorderFormGroups(createGrid, ids); });

  var editFieldGroups = {
    1: ['edit-teacher-statut-enseignant', 'edit-teacher-corps', 'edit-teacher-matricule', 'edit-teacher-indice', 'edit-teacher-cni', 'edit-teacher-nom', 'edit-teacher-prenom', 'edit-teacher-date-naissance', 'edit-teacher-lieu-naissance', 'edit-teacher-genre'],
    2: ['edit-teacher-ia', 'edit-teacher-ief', 'edit-teacher-lieu-service', 'edit-teacher-diplome', 'edit-teacher-syndicat', 'edit-teacher-categorie', 'edit-teacher-salaire', 'edit-teacher-discipline', 'edit-teacher-date-recrutement', 'edit-teacher-statut', 'edit-teacher-date-statut'],
    3: ['edit-teacher-couple', 'edit-teacher-conjoint-travaille', 'edit-teacher-enfants', 'edit-teacher-femmes', 'edit-teacher-parts'],
    4: ['edit-teacher-email', 'edit-teacher-telephone', 'edit-teacher-banque', 'edit-teacher-code-banque', 'edit-teacher-code-guichet', 'edit-teacher-numero-compte', 'edit-teacher-cle-rib']
  };
  Object.keys(editFieldGroups).forEach(function (step) {
    var panel = document.querySelector('[data-edit-panel="' + step + '"]');
    reorderFormGroups(panel ? panel.querySelector('.form-grid') : null, editFieldGroups[step]);
  });

  function isContractuelStatus(select) {
    var option = select && select.options[select.selectedIndex];
    if (!option || !option.value) { return false; }
    var code = String(option.dataset.corpsCode || '').trim().toLowerCase();
    var label = String(option.textContent || '').trim().toLowerCase();
    return code === 'contractuel' || label === 'contractuel';
  }

  function isVacataireStatus(select) {
    var option = select && select.options[select.selectedIndex];
    if (!option || !option.value) { return false; }
    var code = String(option.dataset.corpsCode || '').trim().toLowerCase();
    var label = String(option.textContent || '').trim().toLowerCase();
    return code === 'vac' || code.includes('vacat') || label.includes('vacat');
  }

  function diplomaLabel(option) {
    return option.textContent.normalize('NFC').trim().replace(/\s+/g, ' ').toUpperCase();
  }

  function hideDuplicateDiplomas(select, selectedId) {
    if (!select.diplomaOptions) {
      select.diplomaOptions = Array.from(select.options).map(function (option) { return option.cloneNode(true); });
    }
    var value = selectedId === undefined ? select.value : String(selectedId || '');
    var selected = select.diplomaOptions.find(function (option) { return option.value === value; });
    var representatives = new Map();
    select.diplomaOptions.forEach(function (option) {
      var label = diplomaLabel(option);
      if (!representatives.has(label) || option === selected) { representatives.set(label, option); }
    });
    select.replaceChildren();
    representatives.forEach(function (option) {
      var uniqueOption = option.cloneNode(true);
      uniqueOption.hidden = false;
      if (uniqueOption.value) { uniqueOption.textContent = diplomaLabel(option); }
      select.appendChild(uniqueOption);
    });
    select.value = value;
  }
  ['teacher-diplome', 'edit-teacher-diplome'].forEach(function (id) {
    hideDuplicateDiplomas(document.getElementById(id));
  });

  function applyDiplomeSalary(diplomeSelect, statutSelect, categorieSelect, salaryInput) {
    var option = diplomeSelect && diplomeSelect.selectedOptions[0];
    diplomeSelect.setCustomValidity('');
    hideDuplicateDiplomas(diplomeSelect);
    if (isVacataireStatus(statutSelect)) {
      salaryInput.value = '150000';
      return;
    }
    var categoryId = categorieSelect && !categorieSelect.disabled ? categorieSelect.value : '';
    var match = option && option.value ? option : null;
    if (match && categoryId) {
      match = diplomeSelect.diplomaOptions.find(function (candidate) {
        return candidate.value && diplomaLabel(candidate) === diplomaLabel(option)
          && String(candidate.dataset.categorieId || '') === String(categoryId);
      });
    } else if (isContractuelStatus(statutSelect)) {
      match = null;
    }
    hideDuplicateDiplomas(diplomeSelect, match ? match.value : diplomeSelect.value);
    salaryInput.value = match ? (match.dataset.salaireBrut || '0') : '';
    diplomeSelect.setCustomValidity(option && option.value && categoryId && !match
      ? 'Aucun salaire brut paramétré pour ce diplôme et cette catégorie.' : '');
  }

  function filterCategories(select, corpsId, diplomeSelect) {
    var diploma = diplomeSelect.selectedOptions[0];
    var categoryIds = new Set();
    if (diploma && diploma.value) {
      diplomeSelect.diplomaOptions.forEach(function (option) {
        if (option.value && diplomaLabel(option) === diplomaLabel(diploma)) {
          categoryIds.add(String(option.dataset.categorieId || ''));
        }
      });
    }
    var available = 0;
    Array.from(select.options).forEach(function (option, index) {
      if (index === 0) { return; }
      var matches = categoryIds.has(String(option.value))
        && !!corpsId && String(option.dataset.corpsId || '') === String(corpsId);
      option.hidden = !matches;
      option.disabled = !matches;
      if (matches) { available++; }
    });
    select.options[0].textContent = !diploma || !diploma.value
      ? 'Sélectionner d’abord un diplôme'
      : (available ? 'Sélectionner une catégorie' : 'Aucune catégorie pour ce diplôme');
  }

  function assignStatusCorps(status, corps) {
    var contractuel = isContractuelStatus(status);
    var vacataire = isVacataireStatus(status);
    if (!contractuel && !vacataire) {
      if (isFonctionnaireCorps(status)) {
        Array.from(corps.options).forEach(function (option) {
          var code = String(option.dataset.corpsCode || '').trim().toLowerCase();
          var reserved = ['pc', 'vac', 'vacataire'].includes(code)
            || option.textContent.trim().toLowerCase() === 'vacataire';
          option.disabled = reserved;
          option.hidden = reserved;
        });
        corps.disabled = false;
        corps.required = true;
      }
      return;
    }
    var match = Array.from(corps.options).find(function (option) {
      var code = String(option.dataset.corpsCode || '').trim().toLowerCase();
      return contractuel ? code === 'pc'
        : ['vac', 'vacataire'].includes(code) || option.textContent.trim().toLowerCase() === 'vacataire';
    });
    corps.value = match ? match.value : '';
    corps.disabled = true;
    corps.required = false;
    if (match) { match.disabled = false; match.hidden = false; }
  }

  function updateCreateCategorieVisibility() {
    assignStatusCorps(createStatus, createCorps);
    var contractuel = isContractuelStatus(createStatus);
    var visible = createStep === 2 && contractuel;
    createCategorieField.hidden = !visible;
    createCategorieField.style.display = visible ? '' : 'none';
    createCategorie.disabled = !contractuel;
    createCategorie.required = contractuel;
    filterCategories(createCategorie, createCorps.value, document.getElementById('teacher-diplome'));
    var selected = createCategorie.selectedOptions[0];
    if (!contractuel || (selected && selected.hidden)) { createCategorie.value = ''; createCategorie.classList.remove('is-invalid'); }
  }

  function validateCreateStep(step) {
    if (step === 1) { validateTeacherIdentity('teacher-', true); }
    var valid = true;
    createGroups[step - 1].forEach(function (id) {
      var field = document.getElementById(id);
      if (!field) { return; }
      if (field.disabled || (!field.required && !field.value)) {
        field.classList.remove('is-invalid');
        field.setAttribute('aria-invalid', 'false');
        window.validateTeacherField(field, '');
        return;
      }
      var value = field.value ? field.value.trim() : '';
      if (field.name === 'date_naissance') { validateTeacherBirthDate(field, true); }
      var invalid = !value || !field.validity.valid;
      if (!invalid && field.type === 'email') { invalid = !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value); }
      if (!invalid && field.type === 'date' && field.id === 'teacher-date-naissance') { invalid = value > field.max; }
      field.classList.toggle('is-invalid', invalid);
      field.setAttribute('aria-invalid', invalid ? 'true' : 'false');
      if (!window.validateTeacherField(field) || invalid) { valid = false; }
    });
    if (!valid) {
      var firstInvalid = createGroups[step - 1].map(function (id) { return document.getElementById(id); }).find(function (field) { return field && field.classList.contains('is-invalid'); });
      if (firstInvalid) { firstInvalid.focus(); }
    }
    return valid;
  }

  function showCreateStep(step) {
    if (step === 3 && isFonctionnaireCorps(document.getElementById('teacher-statut-enseignant'))) step = createStep < 3 ? 4 : 2;
    createStep = Math.max(1, Math.min(4, step));
    createGroups.forEach(function (group, index) {
      var visible = index + 1 === createStep;
      group.forEach(function (id) {
        var field = document.getElementById(id);
        var wrapper = field ? field.closest('.form-group') : null;
        if (wrapper) { wrapper.hidden = !visible; wrapper.style.display = visible ? '' : 'none'; }
        if (field && field !== document.getElementById('teacher-ief') && field !== document.getElementById('teacher-lieu-service')) { field.disabled = !visible; }
      });
    });
    document.querySelectorAll('[data-create-step]').forEach(function (button) {
      var buttonStep = Number(button.dataset.createStep);
      button.classList.toggle('active', buttonStep === createStep);
      button.classList.toggle('done', buttonStep < createStep);
      var marker = button.querySelector('.wizard-step-number');
      if (marker) { marker.textContent = buttonStep < createStep ? '✓' : String(buttonStep); }
    });
    createForm.querySelector('[data-create-prev]').hidden = createStep === 1;
    createForm.querySelector('[data-create-next]').hidden = createStep === 4;
    createForm.querySelector('[data-create-submit]').hidden = createStep !== 4;
    var createDocuments = createForm.querySelector('[data-teacher-documents]');
    if (createDocuments) { createDocuments.hidden = createStep !== 4; }
    updateCreateCategorieVisibility();
    updateTeacherIdentity('teacher-', createStep === 1);
    applyTeacherStatus('teacher-');
  }

  function calculateCreateParts() {
    var married = document.getElementById('teacher-couple').value === 'marie';
    var children = document.getElementById('teacher-enfants');
    var wives = document.getElementById('teacher-femmes');
    var spouse = document.getElementById('teacher-conjoint-travaille');
    wives.disabled = !married;
    spouse.disabled = !married;
    wives.required = false;
    children.required = true;
    if (!married) { wives.value = '0'; spouse.value = '0'; }
    var single = document.getElementById('teacher-couple').value === 'celibataire';
    // Conjoint qui travaille : 0,5 part de moins (même règle que l'API).
    var base = single ? 1 : (married && spouse.value === '1' ? 1.5 : 2);
    document.getElementById('teacher-parts').value = Math.min(5, base + Math.max(0, Number(children.value) || 0) * .5);
    applyTeacherStatus('teacher-');
  }
  function refreshCreateTeacherStatus() {
    applyTeacherStatus('teacher-');
    calculateCreateParts();
    showCreateStep(createStep);
    formatTeacherMatricule('teacher-');
    validateTeacherIdentity('teacher-', false);
  }
  if (createForm) {
    document.getElementById('teacher-couple').addEventListener('change', calculateCreateParts);
    document.getElementById('teacher-enfants').addEventListener('input', calculateCreateParts);
    document.getElementById('teacher-conjoint-travaille').addEventListener('change', calculateCreateParts);
    calculateCreateParts();
    document.querySelectorAll('[data-create-step]').forEach(function (button) {
      button.addEventListener('click', function () {
        var target = Number(button.dataset.createStep);
        if (target <= createStep) { showCreateStep(target); return; }
        var nextStep = createStep === 2 && isFonctionnaireCorps(document.getElementById('teacher-statut-enseignant')) ? 4 : createStep + 1;
        if (target === nextStep && validateCreateStep(createStep)) { showCreateStep(target); }
      });
    });
    createForm.querySelector('[data-create-prev]').addEventListener('click', function () { showCreateStep(createStep - 1); });
    createForm.querySelector('[data-create-next]').addEventListener('click', function () { if (validateCreateStep(createStep)) { showCreateStep(createStep + 1); } });
    createForm.addEventListener('submit', function (event) {
      createGroups.forEach(function (group) {
        group.forEach(function (id) {
          var field = document.getElementById(id);
          if (!field) { return; }
          field.disabled = false;
        });
      });
      updateCreateCategorieVisibility();
      updateTeacherIdentity('teacher-', createStep === 1);
      applyDiplomeSalary(document.getElementById('teacher-diplome'), createStatus, createCategorie, document.getElementById('teacher-salaire'));
      calculateCreateParts();
      applyTeacherStatus('teacher-');
      for (var step = 1; step <= 4; step += 1) {
        if (!validateCreateStep(step)) { event.preventDefault(); showCreateStep(step); return; }
      }
    });
    document.querySelectorAll('[data-modal-open="teacher-create-modal"]').forEach(function (button) { button.addEventListener('click', function () { showCreateStep(1); }); });
    createCorps.addEventListener('change', function () {
      updateCreateCategorieVisibility();
      applyDiplomeSalary(document.getElementById('teacher-diplome'), createStatus, createCategorie, document.getElementById('teacher-salaire'));
    });
    createStatus.addEventListener('change', function () {
      updateCreateCategorieVisibility();
      applyDiplomeSalary(document.getElementById('teacher-diplome'), createStatus, createCategorie, document.getElementById('teacher-salaire'));
    });
    createCategorie.addEventListener('change', function () {
      applyDiplomeSalary(document.getElementById('teacher-diplome'), createStatus, createCategorie, document.getElementById('teacher-salaire'));
    });
    document.getElementById('teacher-diplome').addEventListener('change', function () {
      updateCreateCategorieVisibility();
      applyDiplomeSalary(this, createStatus, createCategorie, document.getElementById('teacher-salaire'));
    });
    var firstErrorStep = null;
    var errorStepNames = ['Identité', 'Carrière', 'Situation matrimoniale', 'Coordonnées, banque & pièces'];
    createForm.querySelectorAll('[data-error-field]').forEach(function (item) {
      var field = Array.from(createForm.elements).find(function (input) { return input.name === item.dataset.errorField; });
      var index = field ? createGroups.findIndex(function (group) { return group.includes(field.id); }) : -1;
      if (index >= 0) {
        item.querySelector('[data-error-step]').textContent = 'Étape ' + (index + 1) + ' — ' + errorStepNames[index] + ' : ';
        if (firstErrorStep === null) { firstErrorStep = index + 1; }
        field.classList.add('is-invalid');
        field.setAttribute('aria-invalid', 'true');
      }
    });
    // Erreurs sur les pièces justificatives : elles sont à l'étape 4.
    if (firstErrorStep === null && createForm.querySelector('[data-error-field^="documents"]')) { firstErrorStep = 4; }
    showCreateStep(firstErrorStep || 1);
    var errorSummary = createForm.querySelector('.teacher-error-summary');
    if (errorSummary) { requestAnimationFrame(function () { errorSummary.focus(); }); }
    applyDiplomeSalary(document.getElementById('teacher-diplome'), createStatus, createCategorie, document.getElementById('teacher-salaire'));
  }

  var editModal = document.getElementById('teacher-edit-modal');
  var editForm = document.getElementById('teacher-edit-form');
  var editIa = document.getElementById('edit-teacher-ia');
  var editIef = document.getElementById('edit-teacher-ief');
  var editStatus = document.getElementById('edit-teacher-statut-enseignant');
  var editCorps = document.getElementById('edit-teacher-corps');
  var editCategorie = document.getElementById('edit-teacher-categorie');
  var editCategorieField = document.querySelector('[data-edit-categorie-field]');
  var editStep = 1;

  function updateEditCategorieVisibility() {
    assignStatusCorps(editStatus, editCorps);
    var visible = isContractuelStatus(editStatus);
    editCategorieField.hidden = !visible;
    editCategorieField.style.display = visible ? '' : 'none';
    editCategorie.disabled = !visible;
    editCategorie.required = visible;
    filterCategories(editCategorie, editCorps.value, document.getElementById('edit-teacher-diplome'));
    var selected = editCategorie.selectedOptions[0];
    if (!visible || (selected && selected.hidden)) { editCategorie.value = ''; editCategorie.classList.remove('is-invalid'); }
  }

  function loadEditIefs(iaId, selectedId, selectedLieuId) {
    loadTeacherHierarchy(editIa, editIef, selectedId, selectedLieuId);
  }

  function showEditStep(step) {
    if (step === 3 && isFonctionnaireCorps(document.getElementById('edit-teacher-statut-enseignant'))) step = editStep < 3 ? 4 : 2;
    editStep = Math.max(1, Math.min(4, step));
    editForm.querySelectorAll('[data-edit-panel]').forEach(function (panel) { panel.hidden = Number(panel.dataset.editPanel) !== editStep; });
    editForm.querySelectorAll('[data-edit-step]').forEach(function (button) {
      var buttonStep = Number(button.dataset.editStep);
      button.classList.toggle('active', buttonStep === editStep);
      button.classList.toggle('done', buttonStep < editStep);
      var marker = button.querySelector('.wizard-step-number');
      if (marker) { marker.textContent = buttonStep < editStep ? '✓' : String(buttonStep); }
    });
    editForm.querySelector('[data-edit-prev]').hidden = editStep === 1;
    editForm.querySelector('[data-edit-next]').hidden = editStep === 4;
    editForm.querySelector('[data-edit-submit]').hidden = editStep !== 4;
    applyTeacherStatus('edit-teacher-');
  }

  function validateEditStep() {
    if (editStep === 1) { validateTeacherIdentity('edit-teacher-', true); }
    var panel = editForm.querySelector('[data-edit-panel="' + editStep + '"]');
    var valid = true;
    panel.querySelectorAll('input, select, textarea').forEach(function (field) {
      if (field.disabled || (!field.required && !field.value)) {
        field.classList.remove('is-invalid');
        field.setAttribute('aria-invalid', 'false');
        window.validateTeacherField(field, '');
        return;
      }
      var value = field.value ? field.value.trim() : '';
      if (field.name === 'date_naissance') { validateTeacherBirthDate(field, true); }
      var invalid = !value || !field.validity.valid;
      if (!invalid && field.type === 'email') { invalid = !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value); }
      field.classList.toggle('is-invalid', invalid);
      if (!window.validateTeacherField(field) || invalid) { valid = false; }
    });
    if (!valid) { panel.querySelector('.is-invalid').focus(); }
    return valid;
  }

  function validateAllEditSteps() {
    var firstInvalidStep = null;
    for (var step = 1; step <= 4; step += 1) {
      editStep = step;
      if (!validateEditStep() && firstInvalidStep === null) { firstInvalidStep = step; }
    }
    if (firstInvalidStep !== null) { showEditStep(firstInvalidStep); return false; }
    return true;
  }

  // Modale « Détails » : pièces justificatives de l'enseignant consulté.
  document.querySelectorAll('[data-view-teacher]').forEach(function (button) {
    button.addEventListener('click', function () {
      var block = document.querySelector('#teacher-view-modal [data-teacher-documents]');
      var teacher = JSON.parse(button.dataset.viewTeacher);
      if (block && window.teacherDocuments && editForm) {
        window.teacherDocuments.load(block, editForm.dataset.documentsTemplate.replace('__id__', teacher.id));
      }
      var history = document.querySelector('#teacher-view-modal [data-teacher-status-history]');
      if (history && window.teacherStatusHistory) {
        window.teacherStatusHistory.load(history, history.dataset.template.replace('__id__', teacher.id));
      }
    });
  });

  document.querySelectorAll('[data-edit-teacher]').forEach(function (button) {
    button.addEventListener('click', function () {
      var teacher = JSON.parse(button.dataset.editTeacher);
      editForm.action = editForm.dataset.actionTemplate.replace('__id__', teacher.id);
      var editDocuments = editForm.querySelector('[data-teacher-documents]');
      if (editDocuments && window.teacherDocuments) {
        window.teacherDocuments.reset(editDocuments);
        window.teacherDocuments.load(editDocuments, editForm.dataset.documentsTemplate.replace('__id__', teacher.id));
      }
      document.getElementById('edit-teacher-id').value = teacher.id;
      document.getElementById('edit-teacher-indice').value = teacher.indice ?? '';
      document.getElementById('edit-teacher-matricule').value = teacher.matricule || '';
      document.getElementById('edit-teacher-nom').value = teacher.nom || '';
      document.getElementById('edit-teacher-prenom').value = teacher.prenom || '';
      document.getElementById('edit-teacher-lieu-naissance').value = teacher.lieu_naissance || '';
      document.getElementById('edit-teacher-cni').value = teacher.cni || '';
      document.getElementById('edit-teacher-genre').value = teacher.genre || '';
      document.getElementById('edit-teacher-date-naissance').value = (teacher.date_naissance || '').slice(0, 10);
      validateTeacherBirthDate(document.getElementById('edit-teacher-date-naissance'), false);
      document.getElementById('edit-teacher-email').value = teacher.email || '';
      document.getElementById('edit-teacher-telephone').value = teacher.telephone || '';
      editIa.value = teacher.ia ? teacher.ia.id : '';
      editCorps.value = teacher.corps ? teacher.corps.id : '';
      document.getElementById('edit-teacher-statut-enseignant').value = teacher.statut_enseignant_id || '';
      document.getElementById('edit-teacher-syndicat').value = teacher.syndicat ? teacher.syndicat.id : '';
      updateTeacherIdentity('edit-teacher-', true);
      validateTeacherIdentity('edit-teacher-', false);
      hideDuplicateDiplomas(document.getElementById('edit-teacher-diplome'), teacher.diplome ? teacher.diplome.id : '');
      editCategorie.value = teacher.categorie ? teacher.categorie.id : '';
      updateEditCategorieVisibility();
      document.getElementById('edit-teacher-date-recrutement').value = teacher.date_recrutement || '';
      document.getElementById('edit-teacher-statut').value = teacher.statut || 'en_activite';
      var editStatut = document.getElementById('edit-teacher-statut');
      var editDateStatut = document.getElementById('edit-teacher-date-statut');
      editDateStatut.value = teacher.date_statut || '';
      // Nouveau statut : la date proposée est celle du jour, pas celle de l'ancien statut.
      editStatut.onchange = function () {
        editDateStatut.value = editStatut.value === (teacher.statut || 'en_activite')
          ? (teacher.date_statut || '') : editDateStatut.max;
      };
      document.getElementById('edit-teacher-statut-trace').textContent = teacher.date_statut
        ? 'Statut « ' + (teacher.statut_libelle || teacher.statut) + ' » depuis le ' + teacher.date_statut.split('-').reverse().join('/')
          + (teacher.statut_modifie_par ? ', modifié par ' + teacher.statut_modifie_par : '') + '.'
        : 'Aucun changement de statut enregistré.';
      document.getElementById('edit-teacher-discipline').value = teacher.discipline ? teacher.discipline.id : '';
      document.getElementById('edit-teacher-salaire').value = teacher.salaire_brut || '';
      document.getElementById('edit-teacher-couple').value = teacher.situation_matrimoniale || (teacher.est_en_couple ? 'marie' : 'celibataire');
      document.getElementById('edit-teacher-enfants').value = teacher.nombre_enfants ?? '';
      document.getElementById('edit-teacher-femmes').value = teacher.nombre_femmes === null || teacher.nombre_femmes === undefined ? '' : teacher.nombre_femmes;
      document.getElementById('edit-teacher-conjoint-travaille').value = teacher.conjoint_travaille ? '1' : '0';
      var account = teacher.compte_bancaire || {};
      document.getElementById('edit-teacher-banque').value = account.institut_financier ? account.institut_financier.id : '';
      document.getElementById('edit-teacher-code-banque').value = account.code_banque || '';
      document.getElementById('edit-teacher-code-guichet').value = account.code_guichet || '';
      document.getElementById('edit-teacher-numero-compte').value = account.numero_compte || '';
      document.getElementById('edit-teacher-cle-rib').value = account.cle_rib || '';
      if (window.teacherRibCheck) window.teacherRibCheck('edit-teacher-');
      document.getElementById('edit-teacher-code-banque').dispatchEvent(new Event('input', { bubbles: true }));
      applyDiplomeSalary(document.getElementById('edit-teacher-diplome'), editStatus, editCategorie, document.getElementById('edit-teacher-salaire'));
      calculateEditParts();
      loadEditIefs(editIa.value, teacher.ief ? teacher.ief.id : '', teacher.lieu_service ? teacher.lieu_service.id : '');
      showEditStep(1);
      editModal.hidden = false;
    });
  });
  editIef.addEventListener('change', function () { loadTeacherEtablissements(editIef, document.getElementById('edit-teacher-lieu-service'), ''); });
  editIa.addEventListener('change', function () { loadEditIefs(editIa.value, ''); });
  editCorps.addEventListener('change', function () {
    updateEditCategorieVisibility();
    applyDiplomeSalary(document.getElementById('edit-teacher-diplome'), editStatus, editCategorie, document.getElementById('edit-teacher-salaire'));
  });
  editStatus.addEventListener('change', function () {
    // Les valeurs liées à l'ancien statut ne doivent pas être soumises avec
    // les règles du nouveau statut (matricule, indice/corps, catégorie).
    document.getElementById('edit-teacher-matricule').value = '';
    document.getElementById('edit-teacher-indice').value = '';
    editCorps.value = '';
    editCategorie.value = '';
    editForm.querySelectorAll('#edit-teacher-matricule, #edit-teacher-indice, #edit-teacher-corps, #edit-teacher-categorie').forEach(function (field) {
      field.setCustomValidity('');
      field.classList.remove('is-invalid');
      field.setAttribute('aria-invalid', 'false');
    });
    updateEditCategorieVisibility();
    applyDiplomeSalary(document.getElementById('edit-teacher-diplome'), editStatus, editCategorie, document.getElementById('edit-teacher-salaire'));
    refreshEditTeacherStatus();
  });
  editCategorie.addEventListener('change', function () {
    applyDiplomeSalary(document.getElementById('edit-teacher-diplome'), editStatus, editCategorie, document.getElementById('edit-teacher-salaire'));
  });
  document.getElementById('edit-teacher-diplome').addEventListener('change', function () {
    updateEditCategorieVisibility();
    applyDiplomeSalary(this, editStatus, editCategorie, document.getElementById('edit-teacher-salaire'));
  });
  function calculateEditParts() {
    var married = document.getElementById('edit-teacher-couple').value === 'marie';
    var children = document.getElementById('edit-teacher-enfants');
    var wives = document.getElementById('edit-teacher-femmes');
    var spouse = document.getElementById('edit-teacher-conjoint-travaille');
    wives.disabled = !married;
    spouse.disabled = !married;
    wives.required = false;
    children.required = true;
    if (!married) { wives.value = '0'; spouse.value = '0'; }
    var single = document.getElementById('edit-teacher-couple').value === 'celibataire';
    // Conjoint qui travaille : 0,5 part de moins (même règle que l'API).
    var base = single ? 1 : (married && spouse.value === '1' ? 1.5 : 2);
    document.getElementById('edit-teacher-parts').value = Math.min(5, base + Math.max(0, Number(children.value) || 0) * .5);
    applyTeacherStatus('edit-teacher-');
  }
  document.getElementById('edit-teacher-couple').addEventListener('change', calculateEditParts);
  document.getElementById('edit-teacher-enfants').addEventListener('input', calculateEditParts);
  document.getElementById('edit-teacher-conjoint-travaille').addEventListener('change', calculateEditParts);
  function refreshEditTeacherStatus() {
    applyTeacherStatus('edit-teacher-');
    calculateEditParts();
    updateEditCategorieVisibility();
    showEditStep(editStep);
    updateTeacherIdentity('edit-teacher-', editStep === 1);
    formatTeacherMatricule('edit-teacher-');
    validateTeacherIdentity('edit-teacher-', false);
  }
  editForm.querySelectorAll('[data-edit-step]').forEach(function (button) {
    button.addEventListener('click', function () {
      var targetStep = Number(button.dataset.editStep);
      if (targetStep <= editStep) { showEditStep(targetStep); return; }
      if (targetStep === editStep + 1 && validateEditStep()) { showEditStep(targetStep); }
    });
  });
  editForm.querySelector('[data-edit-prev]').addEventListener('click', function () { showEditStep(editStep - 1); });
  editForm.querySelector('[data-edit-next]').addEventListener('click', function () { if (validateEditStep()) showEditStep(editStep + 1); });
  editForm.addEventListener('submit', function (event) {
    calculateEditParts();
    applyTeacherStatus('edit-teacher-');
    if (!validateAllEditSteps()) { event.preventDefault(); }
  });
  var previousEdit = @json(old('_editing_id'));
  if (previousEdit) {
    var previousInput = @json(session()->getOldInput());
    var button = Array.from(document.querySelectorAll('[data-edit-teacher]')).find(function (candidate) {
      return String(JSON.parse(candidate.dataset.editTeacher).id) === String(previousEdit);
    });
    if (button) button.click();
    editForm.action = editForm.dataset.actionTemplate.replace('__id__', previousEdit);
    editForm.querySelectorAll('input, select, textarea').forEach(function (field) {
      if (['_token', '_method'].includes(field.name)) return;
      var keys = field.name.replace(/\]/g, '').split('[');
      var value = keys.reduce(function (item, key) { return item == null ? undefined : item[key]; }, previousInput);
      if (value !== undefined) field.value = value == null ? '' : value;
    });
    showEditStep(1);
  }
});
</script>
@endpush
