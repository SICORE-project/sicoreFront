{{--
  Pièces justificatives du dossier enseignant.
  $prefix   : préfixe d'identifiants (ex. « teacher-create », « teacher-edit »).
  $listUrl  : URL JSON des pièces déjà enregistrées (null à la création) ; peut aussi être
              fixée en JS via data-documents-url (modale d'édition).
  $canDelete: afficher le bouton de suppression des pièces enregistrées.
  $readonly : consultation seule (pas d'ajout).
--}}
@php
  $prefix = $prefix ?? 'teacher-documents';
  $types = \App\Support\TeacherDocuments::TYPES;
@endphp
<div class="form-section teacher-documents" data-teacher-documents id="{{ $prefix }}-documents"
     @if (!empty($listUrl)) data-documents-url="{{ $listUrl }}" @endif
     data-can-delete="{{ !empty($canDelete) ? '1' : '0' }}">
  <h3>Pièces justificatives @if (empty($readonly))<span class="optional-label">(facultatif)</span>@endif</h3>
  @if (empty($readonly))
  <p class="text-muted">PDF, JPG ou PNG — 5 Mo au maximum par fichier, 10 fichiers par enregistrement. Les pièces sont envoyées à l’enregistrement du dossier.</p>
  @endif
  @if ($errors->has('documents') || collect($errors->keys())->contains(fn ($key) => str_starts_with($key, 'documents.')))
    <div class="alert alert-error" role="alert">
      @foreach (collect($errors->getMessages())->filter(fn ($m, $key) => str_starts_with($key, 'documents'))->flatten()->unique() as $message)
        <div>{{ $message }}</div>
      @endforeach
      <div>Pour des raisons de sécurité, le navigateur ne conserve pas les fichiers choisis : sélectionnez-les de nouveau.</div>
    </div>
  @endif

  <div class="teacher-documents-existing" data-documents-existing hidden>
    @if (empty($readonly))<h4>Pièces déjà enregistrées</h4>@endif
    <ul class="teacher-documents-list" data-documents-list></ul>
  </div>
  @if (!empty($readonly))
  <p class="text-muted" data-documents-empty>Aucune pièce justificative enregistrée.</p>
  @else

  <div class="teacher-documents-rows" data-documents-rows></div>
  <button class="btn-secondary" type="button" data-documents-add><i class="fa-solid fa-paperclip" aria-hidden="true"></i> Ajouter une pièce</button>

  <template data-documents-template>
    <div class="teacher-documents-row">
      <div class="form-group">
        <label>Type de pièce</label>
        <select class="form-control" data-document-type>
          <option value="">Sélectionner le type</option>
          @foreach ($types as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="form-group">
        <label>Fichier</label>
        <input class="form-control" type="file" data-document-file accept="{{ \App\Support\TeacherDocuments::accept() }}">
      </div>
      <button class="icon-action icon-action-danger" type="button" data-documents-remove title="Retirer cette pièce" aria-label="Retirer cette pièce"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
    </div>
  </template>
  @endif
</div>
@once
<style>
  .teacher-documents { margin-top: 16px; }
  .teacher-documents-row { display: grid; grid-template-columns: minmax(180px, 1fr) minmax(200px, 1.4fr) 34px; gap: 12px; align-items: end; margin-bottom: 8px; }
  .teacher-documents-row .form-group { margin-bottom: 0; }
  .teacher-documents-list { list-style: none; padding: 0; margin: 0 0 12px; }
  .teacher-documents-list li { display: flex; align-items: center; gap: 8px; padding: 6px 0; border-bottom: 1px solid #e5e7eb; flex-wrap: wrap; }
  .teacher-documents-list li a { font-weight: 600; word-break: break-all; }
  .teacher-documents-list li .icon-action { margin-left: auto; }
  @media (max-width: 640px) { .teacher-documents-row { grid-template-columns: 1fr; } }
</style>
@endonce
