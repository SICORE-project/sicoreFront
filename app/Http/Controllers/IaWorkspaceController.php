<?php

namespace App\Http\Controllers;

use App\Services\Api\ApiClient;
use App\Services\Organisation\InterfaceAccess;
use App\Services\Organisation\OrganisationContext;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IaWorkspaceController extends Controller
{
    public function __construct(
        private ApiClient $api,
        private OrganisationContext $organisation
    ) {}

    /**
     * Valide les filtres et sécurise le périmètre IA.
     */
    private function filters(Request $request): array
    {
        abort_unless(
            app(InterfaceAccess::class)->isIa(),
            403
        );

        $scope = $this->organisation->query();

        // Empêcher le gestionnaire IA de consulter une autre IA.
        if ($request->has('ia_id')) {
            abort_unless(
                is_scalar($request->input('ia_id'))
                && (string) $request->input('ia_id')
                    === (string) ($scope['ia_id'] ?? ''),
                403
            );
        }

        return $request->validate([

            // Recherche et pagination.
            'search' => [
                'nullable',
                'string',
                'max:100',
            ],

            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'payroll_month' => ['nullable', 'integer', 'between:1,12'],
            // Période de paie.
            'period_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            // Structure administrative.
            'ief_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'lieu_service_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            // Engagement.
            'engagement' => [
                'nullable',
                'in:non_fonctionnaires,contractuel,vacataire',
            ],

            // Situation (cartes Décédés / Abandons / Retraités du tableau de bord).
            'statut' => [
                'nullable',
                'in:decede,abandon,retraite,integre',
            ],

            // Ancien filtre année académique.
            'academic_year_id' => [
                'nullable',
                'integer',
            ],

            // CORRECTION :
            // Année académique envoyée par paie-edition.
            'annee_academique_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            // Corps d'enseignant.
            'corps_id' => [
                'nullable',
                'integer',
            ],

            // Ancien filtre statut enseignant.
            'statut_enseignant_id' => [
                'nullable',
                'integer',
            ],

            // CORRECTION :
            // Filtre Vacataire / Contractuel.
            'statuts_enseignant_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            // Matricule.
            'matricule' => [
                'nullable',
                'string',
                'max:50',
            ],

            // Autres filtres de paie.
            'payment_place_id' => [
                'nullable',
                'integer',
            ],

            'training_center_id' => [
                'nullable',
                'integer',
            ],

            'tabaski_only' => [
                'nullable',
                'boolean',
            ],

            'with_signature' => [
                'nullable',
                'boolean',
            ],

            'without_service_done' => [
                'nullable',
                'boolean',
            ],

            'dage_signatory' => [
                'nullable',
                'boolean',
            ],

            // État des salaires : bulletins décochés, exclus du fichier SICA.
            'exclude' => [
                'nullable',
                'array',
                'max:5000',
            ],

            'exclude.*' => [
                'string',
                'max:100',
            ],

        ]);
    }

    /**
     * Exécute une requête GET vers le backend SICORE.
     */
    private function get(
        string $endpoint,
        array $filters
    ): array {
        try {
            $response = $this->api->get(
                $endpoint,
                $filters
            );

            abort_if(
                in_array(
                    $response->status(),
                    [401, 403, 404, 422]
                ),
                $response->status()
            );

            if (
                $response->successful()
                && is_array($response->json())
            ) {
                return [
                    $response->json(),
                    null,
                ];
            }

        } catch (ConnectionException) {
            // Garder la page disponible sans inventer de données.
        }

        return [
            [],
            'Les données sont momentanément indisponibles. Veuillez réessayer.',
        ];
    }

    /**
     * Liste des enseignants du périmètre IA.
     */
    public function teachers(Request $request): View
    {
        $filters = $this->filters($request);

        [$data, $error] = $this->get(
            'ia/enseignants',
            $filters
        );

        [$references, $referenceError] = $this->get(
            'ia/referentiels',
            []
        );

        return view('pages.ia.teachers', [
            'data' => $data,

            'error' => $error ?: $referenceError,

            'references' => $references['data'] ?? [],

            'filters' => $filters,

            'scopeLabel' => $this->organisation->label(),
        ]);
    }

    /**
     * Formulaire de création d'un enseignant.
     */
    public function createTeacher(Request $request): View
    {
        $this->filters($request);

        [$response, $error] = $this->get(
            'ia/teacher-options',
            []
        );

        abort_if(
            $error !== null,
            503,
            $error ?? ''
        );

        $options = $response['data'] ?? [];

        return view(
            'pages.enseignants.index',
            array_merge($options, [

                'items' => [],

                'pagination' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'total' => 0,
                ],

                'filterIefs' => $options['iefOptions'] ?? [],

                'error' => null,

                'iaSubmissionForm' => true,

            ])
        );
    }

    /**
     * Soumission d'un nouvel enseignant.
     */
    public function submitTeacher(Request $request)
    {
        // Pas de $this->filters() ici : ce sont les règles des filtres de liste
        // (ex. statut ∈ decede|abandon|retraite) et elles rejetaient le
        // formulaire (statut « en_activite »). La validation est faite par l'API.
        $pieces = \App\Support\TeacherDocuments::validate($request);

        try {
            $response = $this->api->post(
                'ia/teacher-submissions',
                $request->except([
                    '_token',
                    '_method',
                    'documents',
                ])
            );

        } catch (ConnectionException $exception) {

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Le service est indisponible. Veuillez réessayer.'
                );
        }

        if (! $response->successful()) {
            return back()
                ->withInput()
                ->withErrors(
                    $response->json('errors', [])
                )
                ->with(
                    'error',
                    $response->json(
                        'message',
                        'Soumission impossible.'
                    )
                );
        }

        $redirect = redirect()
            ->route('ia.teachers.submissions')
            ->with(
                'success',
                $response->json('message')
            );

        // Pièces justificatives jointes au dossier soumis (rattachées à l'enseignant à la validation DAGE).
        $submissionId = (int) $response->json('data.id');
        if ($pieces !== [] && $submissionId) {
            $upload = app(\App\Services\Parametrage\TeacherDocumentService::class)
                ->upload('ia/teacher-submissions/'.$submissionId, $pieces);
            if (! $upload['success']) {
                $redirect->with('warning', $upload['message'].' Le dossier est soumis sans ces pièces : contactez la DAGE ou rechargez-les après validation.');
            }
        }

        return $redirect;
    }

    /**
     * Liste des soumissions d'enseignants.
     */
    public function submissions(Request $request): View
    {
        $this->filters($request);

        [$response, $error] = $this->get(
            'ia/teacher-submissions',
            $request->only('page')
        );

        return view(
            'pages.enseignants.submissions',
            [
                'data' => $response['data'] ?? [],

                'error' => $error,

                'reviewing' => false,
            ]
        );
    }

    /**
     * Dossier d'un enseignant.
     */
    public function teacher(
        Request $request,
        int $id
    ): View {
        [$data, $error] = $this->get(
            'ia/enseignants/'.$id,
            $this->filters($request)
        );

        return view('pages.ia.teacher-show', [

            'record' => $data['data'] ?? [],

            'error' => $error,

            'title' => 'Dossier enseignant',

            'backRoute' => 'enseignants.index',

            'scopeLabel' => $this->organisation->label(),

            'fields' => [
                'matricule' => 'Matricule',
                'prenom' => 'Prénom',
                'nom' => 'Nom',
                'statut' => 'Statut',
                'type_engagement' => 'Engagement',
                'date_prise_service' => 'Date de prise de service',
            ],

        ]);
    }

    /**
     * Affiche une page de gestion de la paie.
     *
     * CORRECTION :
     * Tous les filtres de paie-edition sont transmis
     * au backend, y compris le statut enseignant
     * et l'année académique.
     */
    public function payroll(
        Request $request,
        string $slug
    ): View {
        // Récupérer les filtres validés.
        $filters = $this->filters($request);

        // Nettoyer uniquement les filtres vides
        // de l'édition de la paie.
        if ($slug === 'paie-edition') {

            $filters = array_filter(
                $filters,
                static fn ($value) =>
                    $value !== null && $value !== ''
            );

        }

        // Transmettre les filtres au backend IA.
        [$response, $error] = $this->get(
            'ia/payroll/pages/'.$slug,
            $filters
        );

        // Récupérer les données retournées par l'API.
        $moduleData = $response['data'] ?? [

            'stats' => [],

            'filters' => [],

            'actions' => [],

            'columns' => [],

            'rows' => [],

        ];

        // État des salaires : la première génération du mois est enregistrée (ensuite « Consulter l'état »).
        if ($slug === 'paie-etat-salaires' && $request->boolean('document')
            && ! empty($moduleData['rows']) && data_get($moduleData, 'period.id')) {
            try {
                $this->api->post('ia/etat-salaires/genere', array_filter([
                    'payroll_period_id' => data_get($moduleData, 'period.id'),
                    // Génération enregistrée pour le corps filtré (ou pour chaque corps validé).
                    'statut_enseignant_id' => $request->input('statut_enseignant_id') ?: $request->input('statuts_enseignant_id'),
                ]));
            } catch (ConnectionException) {
                // Le document reste affiché ; seul le libellé du bouton ne sera pas mis à jour.
            }
        }

        // Adapter les liens d'export au périmètre IA.
        foreach ($moduleData['actions'] as &$action) {

            if (($action['code'] ?? '') === 'export') {

                $action['url'] = route(
                    'ia.payroll.export',
                    array_merge(
                        $filters,
                        [
                            'slug' => $slug,
                        ]
                    )
                );

            }

        }

        unset($action);

        // Adapter les liens de consultation des bulletins.
        foreach ($moduleData['rows'] as &$row) {

            foreach ($row as &$cell) {

                if (
                    ! is_array($cell)
                    || ! isset($cell['actions'])
                ) {
                    continue;
                }

                foreach ($cell['actions'] as &$action) {

                    if (
                        ($action['code'] ?? '')
                        === 'view-payslip'
                    ) {

                        $action['url'] = route(
                            'ia.payroll.show',
                            [
                                'id' => $action['payload']['payroll_payslip_id'],
                            ]
                        );

                    }

                }

                unset($action);

            }

            unset($cell);

        }

        unset($row);

        // Afficher la page de paie correspondante.
        return view(
            PayrollController::viewFor(
                $slug,
                $request->boolean('document')
            ),
            [
                'moduleData' => $moduleData,

                'apiError' => $error,
            ]
        );
    }

    /**
     * Consultation d'un bulletin de paie.
     */
    public function payslip(
        Request $request,
        int $id
    ): View {
        [$response, $error] = $this->get(
            'ia/payroll/payslips/'.$id,
            $this->filters($request)
        );

        abort_if(
            $error !== null,
            503,
            $error ?? ''
        );

        return view('pages.paie.payslip', [
            'data' => $response['data'],
        ]);
    }

    /**
     * Export CSV des données de paie du périmètre IA.
     */
    public function export(Request $request)
    {
        $filters = $this->filters($request);

        try {

            // CORRECTION :
            // Ajout de paie-edition aux exports autorisés.
            $slug = $request->validate([

                'slug' => [
                    'nullable',

                    'in:paie-edition,'
                    .'paie-montants-engages-banque,'
                    .'paie-edition-salaires-banque,'
                    .'paie-elements-saisie-dashboard,'
                    .'paie-recap-elements-corps,'
                    .'paie-cumul-enseignants-ief,'
                    .'paie-effectifs-corps,'
                    .'paie-non-generee,'
                    .'paie-edition-enseignants,'
                    .'paie-edition-fonctionnaires,'
                    .'paie-mutuelles-sante,'
                    .'paie-situation-affectations,'
                    .'paie-prime-scolaire,'
                    .'paie-reliquats,'
                    .'paie-double-flux,'
                    .'paie-directeurs-interim,'
                    .'paie-heures-supplementaires-interim,'
                    .'paie-bulletins,'
                    .'paie-travaux-periodiques,'
                    .'paie-etat-salaires,'
                    .'paie-cotisations-sociales,'
                    .'paie-recap-banque,'
                    .'paie-generee-ief,'
                    .'paie-sommes-percues',
                ],

            ])['slug'] ?? null;

            // Conserver les filtres utilisés dans le tableau.
            if ($slug === 'paie-edition') {

                $filters = array_filter(
                    $filters,
                    static fn ($value) =>
                        $value !== null && $value !== ''
                );

            }

            $response = $this->api->get(
                $slug
                    ? 'ia/payroll/pages/'.$slug.'/export'
                    : 'ia/paie/export',
                $filters
            );

        } catch (ConnectionException) {

            abort(
                503,
                'Export temporairement indisponible.'
            );

        }

        abort_unless(
            $response->successful(),

            in_array(
                $response->status(),
                [401, 403, 422]
            )
                ? $response->status()
                : 503
        );

        return response(
            $response->body(),
            200,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',

                'Content-Disposition' => 'attachment; filename="bulletins-ia.csv"',

                'Cache-Control' => 'no-store, private',
            ]
        );
    }

    /**
     * Référentiels IA et IEF.
     */
    public function references(Request $request): View
    {
        [$data, $error] = $this->get(
            'ia/referentiels',
            $this->filters($request)
        );

        $isIa = $request->routeIs('ia.structure');

        $ia = $data['data']['ia'] ?? null;

        $items = collect(
            $isIa
                ? ($ia ? [$ia] : [])
                : ($data['data']['iefs'] ?? [])
        );

        // Recherche dans les référentiels.
        $search = mb_strtolower(
            trim(
                (string) $request->input('search', '')
            )
        );

        if ($search !== '') {

            $items = $items->filter(
                fn ($item) => str_contains(
                    mb_strtolower(
                        ($item['code'] ?? '')
                        .' '
                        .$item['libelle']
                    ),
                    $search
                )
            );

        }

        // Filtre région.
        if (
            $isIa
            && $request->filled('region_id')
        ) {

            $items = $items->where(
                'region_id',
                $request->input('region_id')
            );

        }

        // Pagination.
        $page = max(
            1,
            $request->integer('page', 1)
        );

        $total = $items->count();

        $items = $items
            ->slice(
                ($page - 1) * 10,
                10
            )
            ->values();

        // Nombre d'établissements rattachés à une IEF de l'IA (liste déjà renvoyée par ia/referentiels).
        $iefIds = collect($data['data']['iefs'] ?? [])->pluck('id')->all();
        $stats = [
            'etablissements' => collect($data['data']['etablissements'] ?? [])->whereIn('ief_id', $iefIds)->count(),
        ];

        // Associer les IEF à leur IA.
        if (! $isIa) {

            $items = $items->map(
                fn ($item) => array_merge(
                    $item,
                    [
                        'ia' => $ia,
                    ]
                )
            );

        }

        return view(
            $isIa
                ? 'pages.parametres.ia-index'
                : 'pages.parametres.ief',
            [

                'items' => $items->all(),

                'stats' => $stats,

                'error' => $error,

                'scopeLabel' => $this->organisation->label(),

                'pagination' => [

                    'current_page' => $page,

                    'last_page' => max(
                        1,
                        (int) ceil($total / 10)
                    ),

                    'total' => $total,

                ],

                'regions' => isset($ia['region'])
                    ? [$ia['region']]
                    : [],

                'regionCount' => isset($ia['region'])
                    ? 1
                    : 0,

                'ias' => $ia
                    ? [$ia]
                    : [],

                'iefs' => $ia
                    ? ($data['data']['iefs'] ?? [])
                    : [],

                'usingDemoData' => false,

                'scopedReadOnly' => true,

                'listRoute' => $isIa
                    ? 'ia.structure'
                    : 'ia.iefs',

            ]
        );
    }

    /**
     * Formulaire « Modifier » d'une fiche (Gestion du personnel > Enseignants).
     */
    public function editTeacher(Request $request, int $id): View
    {
        [$data, $error] = $this->get('ia/enseignants/'.$id.'/formulaire', []);

        return view('pages.ia.teacher-edit', [
            'form' => $data['data'] ?? null,
            'error' => $error,
            'scopeLabel' => $this->organisation->label(),
        ]);
    }

    /**
     * Enregistre la fiche : seuls les champs modifiés sont transmis au backend.
     */
    public function updateTeacher(Request $request, int $id)
    {
        [$data] = $this->get('ia/enseignants/'.$id.'/formulaire', []);
        $current = $data['data']['values'] ?? [];
        $input = $request->except(['_token', '_method', 'documents']);
        $pieces = \App\Support\TeacherDocuments::validate($request);
        $documents = app(\App\Services\Parametrage\TeacherDocumentService::class);
        $same = fn (string $key) => (string) ($input[$key] ?? '') === (string) ($current[$key] ?? '');

        $payload = [];
        foreach (['situation_matrimoniale', 'nombre_enfants', 'nombre_femmes', 'date_prise_service', 'date_recrutement',
            'date_fin_contrat', 'ief_id', 'lieu_service_id', 'diplome_id', 'categorie_id', 'statut', 'date_statut'] as $key) {
            if (! $same($key)) $payload[$key] = ($input[$key] ?? '') === '' ? null : $input[$key];
        }
        if ($request->boolean('conjoint_travaille') !== (bool) ($current['conjoint_travaille'] ?? false)) {
            $payload['conjoint_travaille'] = $request->boolean('conjoint_travaille');
        }
        if (! $same('syndicat_id')) $payload['syndicat'] = ['syndicat_id' => $input['syndicat_id'] ?: null];
        if (! $same('mutuelle_id')) $payload['mutuelle'] = ['mutuelle_id' => $input['mutuelle_id'] ?: null];
        $bank = ['institut_financier_id', 'code_banque', 'code_guichet', 'numero_compte', 'cle_rib'];
        if (collect($bank)->contains(fn ($key) => ! $same($key))) {
            $payload['compte_bancaire'] = collect($bank)->mapWithKeys(fn ($key) => [$key => ($input[$key] ?? '') === '' ? null : $input[$key]])->all();
        }
        if ($payload === []) {
            if ($pieces !== []) {
                $upload = $documents->upload('ia/enseignants/'.$id, $pieces);

                return $upload['success']
                    ? redirect()->route('ia.teachers.show', $id)->with('success', $upload['message'])
                    : back()->withInput()->with('error', $upload['message']);
            }

            return redirect()->route('ia.teachers.show', $id)->with('success', 'Aucune modification à enregistrer.');
        }

        try {
            $response = $this->api->put('ia/enseignants/'.$id, $payload);
        } catch (ConnectionException) {
            return back()->withInput()->with('error', 'Le service est indisponible. Veuillez réessayer.');
        }
        if (! $response->successful()) {
            $errors = collect((array) $response->json('errors', []))
                ->mapWithKeys(fn ($messages, $key) => [preg_replace('/^(compte_bancaire|syndicat|mutuelle)\./', '', $key) => $messages])
                ->all();

            return back()->withInput()->withErrors($errors)->with('error', $response->json('message', 'Enregistrement impossible.'));
        }

        \App\Services\Parametrage\RetirementAlertService::forget();
        $redirect = redirect()->route('ia.teachers.show', $id)->with('success', $response->json('message'));
        $upload = $documents->upload('ia/enseignants/'.$id, $pieces);
        if (! $upload['success']) {
            $redirect->with('warning', $upload['message'].' La fiche est enregistrée : rechargez les pièces depuis « Modifier ».');
        }

        return $redirect;
    }

    /**
     * Édition IA : valide le mois pour l'IA (recalcul des bulletins de l'IA).
     */
    public function validateEdition(Request $request): \Illuminate\Http\JsonResponse
    {
        return $this->relayJson(fn () => $this->api->post(
            'ia/edition/valider',
            // Le corps (Contractuel ou Vacataire) est validé séparément.
            $request->only(['payroll_period_id', 'statut_enseignant_id']),
            180
        ), 'Validation impossible.');
    }

    private function relayJson(\Closure $call, string $fallback): \Illuminate\Http\JsonResponse
    {
        try {
            $response = $call();
        } catch (ConnectionException) {
            return response()->json(['message' => 'Le service est indisponible. Veuillez réessayer.'], 503);
        }

        return response()->json([
            'message' => $response->json('message', $response->successful() ? 'Opération effectuée.' : $fallback),
            'errors' => (array) $response->json('errors', []),
            'data' => $response->json('data'),
        ], $response->status());
    }
}
