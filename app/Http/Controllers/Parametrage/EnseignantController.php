<?php

namespace App\Http\Controllers\Parametrage;

use App\Services\Parametrage\TeacherDocumentService;
use App\Support\TeacherDocuments;
use App\Http\Controllers\Controller;
use App\Services\Parametrage\EnseignantService;
use App\Services\Parametrage\InspectionAcademieService;
use App\Services\Parametrage\IefService;
use App\Services\Parametrage\CorpsService;
use App\Services\Parametrage\CategorieService;
use App\Services\Parametrage\DiplomeService;
use App\Services\Parametrage\SpecialiteService;
use App\Services\Parametrage\LieuServiceService;
use App\Services\Parametrage\InstitutionFinanciereService;
use App\Services\Api\ApiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;

class EnseignantController extends Controller
{
    public function index(
        Request $request,
        EnseignantService $service,
        InspectionAcademieService $academies,
        CorpsService $corps,
        IefService $iefs,
        CategorieService $categories,
        DiplomeService $diplomes,
        SpecialiteService $disciplines,
        InstitutionFinanciereService $institutions,
        ApiClient $apiClient,
    ): View|RedirectResponse
    {
        $access = app(\App\Services\Organisation\InterfaceAccess::class);
        if ($access->isIa()) {
            return app(\App\Http\Controllers\IaWorkspaceController::class)->teachers($request);
        }
        if ($access->isDrh() && ! app(\App\Services\Organisation\OrganisationContext::class)->isScoped()) {
            return view('pages.enseignants.index', array_merge(array_fill_keys([
                'items', 'academies', 'filterIefs', 'regionOptions', 'iefOptions', 'corpsOptions',
                'categorieOptions', 'diplomeOptions', 'disciplineOptions', 'institutionOptions', 'statutOptions', 'syndicatOptions',
            ], []), [
                'pagination' => ['current_page' => 1, 'last_page' => 1, 'total' => 0],
                'error' => 'Aucun périmètre organisationnel n’est encore associé à votre compte. Les dossiers seront disponibles après son attribution.',
            ]));
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'prenom' => ['nullable', 'string', 'max:50'],
            'nom' => ['nullable', 'string', 'max:50'],
            'corps_id' => ['nullable', 'integer', 'min:1'],
            'diplome_id' => ['nullable', 'integer', 'min:1'],
            'ia_id' => ['nullable', 'integer', 'min:1'],
            'ief_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $result = $service->getAll(array_merge($filters, [
            'page' => max(1, $request->integer('page', 1)),
            'per_page' => 20,
        ]));
        if ($result['unauthorized']) {
            $request->session()->forget(['access_token', 'sicore_user']);
            return redirect()->route('login')->with('warning', $result['error']);
        }
        if ($result['error'] !== null) {
            return view('pages.enseignants.index', array_merge($result, array_fill_keys([
                'academies', 'filterIefs', 'regionOptions', 'iefOptions', 'corpsOptions',
                'categorieOptions', 'diplomeOptions', 'disciplineOptions', 'institutionOptions',
                'statutOptions', 'syndicatOptions',
            ], [])));
        }
        $iaResult = $academies->getAll(1, 100);
        $result['academies'] = $iaResult['items'];
        $result['filterIefs'] = $request->filled('ia_id') ? $academies->getIefs($request->integer('ia_id'))['items'] : [];
        $result['regionOptions'] = $academies->regions();
        $result['iefOptions'] = $iefs->getAll(['per_page' => 100])['items'];
        $result['statutOptions'] = app(\App\Services\Parametrage\StatutEnseignantService::class)->getAll(['per_page' => 100])['items'];
        $result['corpsOptions'] = $corps->getAll(['per_page' => 100])['items'];
        $result['categorieOptions'] = $categories->getAll(['per_page' => 100])['items'];
        $result['diplomeOptions'] = $diplomes->options();
        $result['disciplineOptions'] = $disciplines->getActiveForSelection();
        $result['institutionOptions'] = $institutions->getAll(1, 100, ['statut' => 'actif'])['items'];
        try {
            $syndicatsResponse = $apiClient->get('syndicats');
            $result['syndicatOptions'] = $syndicatsResponse->successful()
                ? collect($syndicatsResponse->json('data') ?? $syndicatsResponse->json() ?? [])
                    ->filter(fn (array $syndicat): bool => (bool) ($syndicat['est_actif'] ?? false))
                    ->values()
                    ->all()
                : [];
        } catch (ConnectionException) {
            $result['syndicatOptions'] = [];
        }
        return view('pages.enseignants.index', $result);
    }

    public function export(Request $request, EnseignantService $service): \Symfony\Component\HttpFoundation\BinaryFileResponse|RedirectResponse
    {
        $filters = $this->listFilters($request);
        $rows = (function () use ($service, $filters) {
            $page = 1;
            do {
                $result = $service->getAll(array_merge($filters, ['page' => $page, 'per_page' => 100]));
                if ($result['error']) {
                    throw new \RuntimeException($result['error'], $result['unauthorized'] ? 401 : 502);
                }
                foreach ($result['items'] as $teacher) {
                    yield [
                        $teacher['matricule'] ?? '', $teacher['nom'] ?? '', $teacher['prenom'] ?? '',
                        data_get($teacher, 'ia.libelle', data_get($teacher, 'ia.nom', '')),
                        data_get($teacher, 'corps.libelle', ''), data_get($teacher, 'statut_enseignant.libelle', ''), $teacher['statut_libelle'] ?? $teacher['statut'] ?? '',
                    ];
                }
                $page++;
            } while ($page <= $result['pagination']['last_page']);
        })();

        try {
            $path = (new \App\Services\Exports\TeacherExcelExport)->create($rows);
        } catch (\RuntimeException $exception) {
            if ($exception->getCode() === 401) {
                $request->session()->forget(['access_token', 'sicore_user']);
                return redirect()->route('login')->with('warning', $exception->getMessage());
            }
            return redirect()->route('enseignants.index', $filters)->with('error', $exception->getMessage());
        }

        return response()->download($path, 'enseignants_'.now()->format('Y-m-d_His').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ])->deleteFileAfterSend(true);
    }

    private function listFilters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'statut_enseignant_id' => ['nullable', 'integer', 'min:1'],
            'prenom' => ['nullable', 'string', 'max:50', "regex:/\A\p{L}[\p{L}\p{M} ’'-]*\z/u"],
            'nom' => ['nullable', 'string', 'max:50', "regex:/\A\p{L}[\p{L}\p{M} ’'-]*\z/u"],
            'corps_id' => ['nullable', 'integer', 'min:1'],
            'diplome_id' => ['nullable', 'integer', 'min:1'],
            'ia_id' => ['nullable', 'integer', 'min:1'],
            'ief_id' => ['nullable', 'integer', 'min:1'],
        ]);
    }

    public function ieFs(Request $request, InspectionAcademieService $academies): \Illuminate\Http\JsonResponse
    {
        if (app(\App\Services\Organisation\InterfaceAccess::class)->isIa()) {
            $response = app(ApiClient::class)->get('ia/teacher-options');
            abort_unless($response->successful(), $response->status());
            return response()->json(['items' => $response->json('data.iefOptions', []), 'error' => null]);
        }

        $result = $academies->getIefs($request->integer('ia_id'));
        return response()->json(['items' => $result['items'], 'error' => $result['error']]);
    }

    public function etablissements(Request $request, LieuServiceService $lieux): JsonResponse
    {
        if (app(\App\Services\Organisation\InterfaceAccess::class)->isIa()) {
            $response = app(ApiClient::class)->get('ia/teacher-options');
            abort_unless($response->successful(), $response->status());
            $items = collect($response->json('data.etablissements', []))->filter(fn ($item) =>
                (int) ($item['ief_id'] ?? 0) === $request->integer('ief_id')
                && ! str_starts_with((string) ($item['code'] ?? ''), 'ORG-IEF-'))->values();
            return response()->json(['items' => $items, 'error' => null]);
        }

        $filters = $request->validate(['ief_id' => ['required', 'integer', 'min:1']]);
        $items = [];
        $page = 1;
        do {
            $result = $lieux->getAll($page, 100, $filters);
            if ($result['error']) {
                return response()->json(['items' => [], 'error' => $result['error']], $result['unauthorized'] ? 401 : 502);
            }
            $items = array_merge($items, $result['items']);
            $page++;
        } while ($page <= $result['pagination']['last_page']);

        // L'IEF synchronisee est un lieu de service administratif, pas un etablissement.
        $items = array_values(array_filter($items, static function (array $item): bool {
            $code = strtoupper(trim((string) ($item['code'] ?? '')));
            $iefCode = strtoupper(trim((string) data_get($item, 'ief.code', '')));
            return ! str_starts_with($code, 'ORG-IEF-')
                && ! ($code !== '' && $iefCode !== '' && $code === $iefCode);
        }));

        return response()->json(['items' => $items, 'error' => null]);
    }

    public function submissions(Request $request, ApiClient $api): View
    {
        abort_unless(app(\App\Services\Organisation\InterfaceAccess::class)->can('enseignants.validate'), 403);
        $response = $api->get('admin/personnel/enseignants/submissions', $request->only('page'));
        abort_unless($response->successful(), $response->status());
        return view('pages.enseignants.submissions', ['data' => $response->json('data', []), 'stats' => (array) $response->json('stats', []), 'error' => null, 'reviewing' => true]);
    }

    public function approveSubmission(Request $request, int $id, ApiClient $api): RedirectResponse
    {
        abort_unless(app(\App\Services\Organisation\InterfaceAccess::class)->can('enseignants.validate'), 403);
        $response = $api->post('admin/personnel/enseignants/submissions/'.$id.'/approve', []);
        if (! $response->successful()) return back()->withErrors($response->json('errors', []))
            ->with('error', $response->json('message', 'Validation impossible.'));
        return back()->with('success', $response->json('message'));
    }

    public function create(): View
    {
        return view('pages.enseignants.create', ['teacher' => null, 'editing' => false]);
    }

    public function store(Request $request, EnseignantService $service, TeacherDocumentService $documents): RedirectResponse
    {
        $data = $this->validated($request);
        $pieces = TeacherDocuments::validate($request);
        $result = $service->create($data);
        return $this->redirect($this->withDocuments($result, $pieces, $documents, data_get($result, 'data.id')));
    }

    public function storeReferentiel(
        Request $request,
        CorpsService $corps,
        InspectionAcademieService $academies,
        IefService $iefs,
        CategorieService $categories,
        SpecialiteService $disciplines,
        DiplomeService $diplomes,
        LieuServiceService $lieux,
        InstitutionFinanciereService $institutions,
    ): JsonResponse {
        $type = $request->string('type')->toString();
        $rules = config('teacher_referentiels')[$type] ?? null;
        abort_if($rules === null, 422, 'Type de référentiel inconnu.');
        $data = $request->validate($rules);
        $result = match ($type) {
            'corps' => $corps->create($data),
            'statut_enseignant' => app(\App\Services\Parametrage\StatutEnseignantService::class)->create($data),
            'categorie' => $categories->create($data),
            'discipline' => $disciplines->create($data),
            'lieu_service' => $lieux->create($data),
            'banque' => $institutions->create($data),
            'diplome' => $diplomes->create($data),
            'ia' => $academies->create($data),
            'ief' => $iefs->create($data),
        };

        if (! ($result['success'] ?? false)) {
            return response()->json(['message' => $result['message'] ?? 'Création impossible.', 'errors' => $result['errors'] ?? []], 422);
        }

        return response()->json(['message' => $result['message'] ?? 'Référentiel créé.', 'data' => $result['data'] ?? null]);
    }

    public function edit(int $enseignant, EnseignantService $service): View|RedirectResponse
    {
        $result = $service->find($enseignant);
        if (! $result['success']) {
            return redirect()->route('enseignants.index')->with('error', $result['message']);
        }
        return view('pages.enseignants.create', ['teacher' => $result['data'], 'editing' => true]);
    }

    public function update(Request $request, int $enseignant, EnseignantService $service, TeacherDocumentService $documents): RedirectResponse
    {
        $data = $this->validated($request);
        $pieces = TeacherDocuments::validate($request);
        return $this->redirect($this->withDocuments($service->update($enseignant, $data), $pieces, $documents, $enseignant));
    }

    /**
     * Dossier enregistré : envoie les pièces justificatives jointes au formulaire.
     * Un échec d'envoi n'annule pas l'enregistrement du dossier ; il est signalé pour que
     * l'agent recharge les pièces depuis « Modifier ».
     */
    private function withDocuments(array $result, array $pieces, TeacherDocumentService $documents, mixed $teacherId): array
    {
        if (! ($result['success'] ?? false) || $pieces === [] || ! $teacherId) {
            return $result;
        }
        $upload = $documents->upload(TeacherDocumentService::teacherBase((int) $teacherId), $pieces);
        if (! $upload['success']) {
            $result['warning'] = $upload['message'].' Le dossier est enregistré : rechargez les pièces depuis « Modifier ».';
        } else {
            $result['message'] = trim(($result['message'] ?? '').' '.$upload['message']);
        }

        return $result;
    }

    public function destroy(int $enseignant, EnseignantService $service): RedirectResponse
    {
        return $this->redirect($service->delete($enseignant));
    }

    public function checkIdentity(Request $request, \App\Services\Api\ApiClient $api)
    {
        $data = $request->validate([
            'field' => ['required', 'in:cni,matricule,indice,email'],
            'value' => ['required', 'string', 'max:100'],
            'id' => ['nullable', 'integer', 'min:1'],
        ]);
        try {
            $endpoint = app(\App\Services\Organisation\InterfaceAccess::class)->isIa()
                ? 'ia/enseignants/check-identity' : 'admin/personnel/enseignants/check-identity';
            $response = $api->post($endpoint, $data);
            return response()->json($response->json() ?? [], $response->status());
        } catch (\Illuminate\Http\Client\ConnectionException $exception) {
            return response()->json(['message' => 'Vérification indisponible. Veuillez réessayer.'], 503);
        }
    }

    private function validated(Request $request): array
    {
        $request->merge(['compte_bancaire' => \App\Support\TeacherRib::prepare($request->input('compte_bancaire'))]);
        $request->validate(['statut_enseignant_id' => ['required', 'integer', 'min:1']]);
        $result = app(\App\Services\Parametrage\StatutEnseignantService::class)->find($request->integer('statut_enseignant_id'));
        if (! $result['success'] || ! is_array($result['data'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['statut_enseignant_id' => $result['message']]);
        }
        $status = $result['data'];
        $fonctionnaire = in_array(mb_strtolower(trim($status['libelle'] ?? '')), ['fonctionnaire', 'fonctionnaires'], true)
            || in_array(mb_strtolower(trim($status['code'] ?? '')), ['fonctionnaire', 'fonc'], true);
        if (! $fonctionnaire) {
            $request->merge(['indice' => null]);
        } else {
            $request->merge(array_fill_keys(['salaire_brut', 'date_recrutement',
                'annee_recrutement', 'diplome_id', 'categorie_id', 'date_fin_contrat'], null));
            // La situation (en activité, décédé, abandon, retraité…) s'applique aussi aux fonctionnaires.
            $request->merge(['nombre_enfants' => 0, 'nombre_femmes' => 0,
                'est_en_couple' => false, 'situation_matrimoniale' => null, 'nombre_parts_fiscales' => 1]);
        }
        if ($request->filled('situation_matrimoniale')) {
            $request->merge(['est_en_couple' => $request->input('situation_matrimoniale') === 'marie']);
        }
        $married = $request->boolean('est_en_couple');
        $request->merge([
            'nombre_femmes' => $married ? ($request->input('nombre_femmes') ?? 0) : 0,
            'conjoint_travaille' => $married ? ($request->input('conjoint_travaille') ?? false) : false,
            'nombre_parts_fiscales' => $fonctionnaire
                ? 1
                : min(5, ($request->input('situation_matrimoniale') === 'celibataire' ? 1 : 2) + max(0, $request->integer('nombre_enfants')) * .5),
        ]);
        return $request->validate([
            'matricule' => ['bail', 'required', 'string', $fonctionnaire ? 'regex:~\A[0-9]{6}/[A-Z]\z~' : 'regex:~\A[0-9]{9}/[A-Z]\z~'],
            'indice' => [\Illuminate\Validation\Rule::requiredIf($fonctionnaire), 'nullable', 'regex:/\A[0-9]{4,6}\z/'],
            'nom' => ['required', 'string', 'max:50', "regex:/\A\p{L}[\p{L}\p{M} ’'-]*\z/u"],
            'prenom' => ['required', 'string', 'max:50', "regex:/\A\p{L}[\p{L}\p{M} ’'-]*\z/u"],
            'date_naissance' => ['required', 'date', 'before_or_equal:'.now()->subYears(18)->format('Y-m-d')],
            'telephone' => ['required', 'string', 'max:20', "regex:/\A\+?[0-9][0-9 ()-]*\z/"],
            'email' => [$request->isMethod('post') ? 'required' : 'nullable', 'email', 'max:100'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'lieu_naissance' => ['nullable', 'string', 'max:100'],
            'cni' => ['required', 'string', 'regex:/\A[0-9]{13,15}\z/'],
            'genre' => ['nullable', 'in:M,F'],
            'diplome_id' => ['nullable', 'integer', 'min:1'],
            'discipline_id' => ['nullable', 'integer', 'min:1'],
            'lieu_service_id' => ['nullable', 'integer', 'min:1'],
            'salaire_brut' => ['nullable', 'numeric', 'min:0'],
            'annee_recrutement' => ['nullable', 'integer', 'min:1900', 'max:'.now()->year],
            'situation_matrimoniale' => [\Illuminate\Validation\Rule::requiredIf(! $fonctionnaire), 'nullable', 'in:celibataire,marie,veuf,divorce'],
            'statut_enseignant_id' => ['required', 'integer', 'min:1'],
            'date_fin_contrat' => ['nullable', 'date', 'after_or_equal:date_recrutement'],
            'est_en_couple' => ['nullable', 'boolean'],
            'nombre_enfants' => [\Illuminate\Validation\Rule::requiredIf(! $fonctionnaire), 'nullable', 'integer', 'min:0'],
            'nombre_femmes' => ['nullable', 'integer', 'min:0'],
            'nombre_parts_fiscales' => ['required', 'numeric', 'min:1', 'max:5'],
            'conjoint_travaille' => ['nullable', 'boolean'],
            'compte_bancaire' => ['required', 'array'],
            'compte_bancaire.institut_financier_id' => ['nullable', 'integer', 'min:1'],
            'compte_bancaire.code_banque' => ['required', 'string', 'size:5', 'regex:/\ASN[0-9]{3}\z/'],
            'compte_bancaire.code_guichet' => ['required', 'string', 'size:5', "regex:/\A[0-9]+\z/", \App\Support\TeacherRib::keyRule($request->input('compte_bancaire'), 'code_guichet')],
            'compte_bancaire.numero_compte' => ['required', 'string', 'size:12', 'regex:/\A[0-9]{12}\z/', \App\Support\TeacherRib::keyRule($request->input('compte_bancaire'), 'numero_compte')],
            'compte_bancaire.cle_rib' => ['required', 'string', 'size:2', "regex:/\A[0-9]+\z/", \App\Support\TeacherRib::keyRule($request->input('compte_bancaire'))],
            'compte_bancaire.iban' => ['nullable', 'string', 'max:34'],
            'compte_bancaire.bic' => ['nullable', 'string', 'max:11'],
            'compte_bancaire.titulaire_compte' => ['nullable', 'string', 'max:100'],
            'compte_bancaire.type_virement' => ['nullable', 'in:unitaire,masse'],
            'date_recrutement' => ['nullable', 'date'],
            'date_prise_service' => ['nullable', 'date'],
            'ia_id' => ['required', 'integer'],
            'ief_id' => ['required', 'integer'],
            'corps_id' => [\Illuminate\Validation\Rule::requiredIf($fonctionnaire), 'nullable', 'integer', 'min:1'],
            'categorie_id' => ['nullable', 'integer', 'min:1'],
            'statut' => ['required', 'in:en_activite,retraite,suspension_provisoire,abandon,decede,integre,radie,cessation_paiement'],
            'date_statut' => ['nullable', 'date', 'before_or_equal:today'],
            'est_actif' => ['required', 'boolean'],
            'syndicat' => ['nullable', 'array'],
            'syndicat.syndicat_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'compte_bancaire.code_banque.size' => 'Le code banque doit comporter exactement 5 caractères.',
            'compte_bancaire.code_guichet.size' => 'Le code guichet doit comporter exactement 5 caractères.',
            'compte_bancaire.numero_compte.size' => 'Le numéro de compte doit comporter exactement 12 caractères.',
            'compte_bancaire.cle_rib.size' => 'La clé RIB doit comporter exactement 2 caractères.',
            'date_statut.before_or_equal' => 'La date du changement de statut ne peut pas être dans le futur.',
            'compte_bancaire.required' => 'Les coordonnées bancaires (RIB complet de 24 caractères) sont obligatoires.',
            'date_naissance.before_or_equal' => 'L’enseignant doit avoir au moins 18 ans.',
            'date_naissance.date' => 'Veuillez saisir une date de naissance valide.',
            'email.email' => 'Veuillez saisir une adresse e-mail valide.',
            'email.required' => 'L’adresse e-mail est obligatoire : elle sert à créer le compte SICORE de l’enseignant.',
            'date_naissance.required' => 'La date de naissance est obligatoire.',
            'matricule.string' => 'Le matricule doit être saisi au format chiffres/lettre majuscule.',
            'matricule.regex' => $fonctionnaire
                ? 'Le matricule d’un fonctionnaire doit contenir 6 chiffres suivis de / et d’une lettre majuscule (exemple : 543678/F), sans espaces.'
                : 'Le matricule doit contenir 9 chiffres suivis de / et d’une lettre majuscule (exemple : 202409675/H), sans espaces.',
            'indice.required' => 'L’indice est obligatoire pour le statut Fonctionnaire.',
            'indice.regex' => 'L’indice doit contenir entre 4 et 6 chiffres, sans lettres ni espaces.',
            'cni.regex' => 'Le numéro de carte d’identité doit contenir entre 13 et 15 chiffres.',
            'matricule.required' => 'Le matricule est obligatoire.',
            'matricule.unique' => 'Ce matricule existe déjà.',
            'nom.required' => 'Le nom est obligatoire.',
            'prenom.required' => 'Le prénom est obligatoire.',
            'corps_id.required' => 'Le corps est obligatoire.',
        ]);
    }

    private function redirect(array $result): RedirectResponse
    {
        // Statut ou date de naissance peut-être modifiés : le bandeau « retraite » est recalculé.
        \App\Services\Parametrage\RetirementAlertService::forget();
        $redirect = redirect()->route('enseignants.index');
        return $result['success']
            ? $redirect->with('success', $result['message'])->with('warning', $result['warning'] ?? null)
            : back()->withInput()->withErrors($result['errors'] ?: ['api' => $result['message']]);
    }
}
