<?php

namespace App\Http\Controllers;

use App\Contracts\SicoreApiClientInterface;
use App\Exceptions\SicoreApiException;
use App\Services\Organisation\InterfaceAccess;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class DelegationCreditReportController extends Controller
{
    public function __construct(
        private readonly SicoreApiClientInterface $api
    ) {
    }

    /**
     * Afficher et consulter les délégations de crédits.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $access = app(InterfaceAccess::class);

        // Module interdit aux gestionnaires IA.
        abort_if(
            $access->isIa(),
            403,
            'Ce module est réservé à l’administration centrale.'
        );

        abort_unless(
            $access->allowsRoute('paie.edition-delegation'),
            403
        );

        $token = (string) $request->session()->get('access_token');

        if ($token === '') {
            return $this->expired($request);
        }

        $options = [];
        $records = [];
        $stats = [];
        $apiError = null;
        $hasConsulted = false;

        $filters = [
            'annee_academique_id' => '',
            'corps_enseignant_id' => '',
            'ia_id' => '',
            'ief_id' => '',
            'date_debut' => '',
            'date_fin' => '',
            'type_edition' => 'salaire',
        ];

        $consultation = $request->boolean('consulter');

        if ($consultation) {

            $validated = $request->validate(
                [
                    'annee_academique_id' => [
                        'required',
                        'integer',
                        'min:1',
                    ],

                    'corps_enseignant_id' => [
                        'required',
                        'integer',
                        'min:1',
                    ],

                    'ia_id' => [
                        'nullable',
                        'integer',
                        'min:1',
                    ],

                    'ief_id' => [
                        'nullable',
                        'integer',
                        'min:1',
                    ],

                    'date_debut' => [
                        'nullable',
                        'date_format:Y-m-d',
                    ],

                    'date_fin' => [
                        'nullable',
                        'date_format:Y-m-d',
                        Rule::when(
                            $request->filled('date_debut'),
                            ['after_or_equal:date_debut']
                        ),
                    ],

                    'type_edition' => [
                        'required',
                        Rule::in(['salaire']),
                    ],
                ],
                [
                    'annee_academique_id.required' =>
                        'Veuillez sélectionner une année académique.',

                    'corps_enseignant_id.required' =>
                        'Veuillez sélectionner un corps d’enseignant.',

                    'date_debut.date_format' =>
                        'La date de début est invalide.',

                    'date_fin.date_format' =>
                        'La date de fin est invalide.',

                    'date_fin.after_or_equal' =>
                        'La date de fin doit être supérieure ou égale à la date de début.',

                    'type_edition.required' =>
                        'Veuillez sélectionner un type d’édition.',

                    'type_edition.in' =>
                        'Ce type d’édition n’est pas encore disponible.',
                ]
            );

            $filters = array_replace($filters, $validated);
        }

        try {

            // Charger les référentiels du formulaire.
            $options = $this->api
                ->delegationCreditReportOptions($token);

            // Sélectionner l'année académique active.
            if (! $consultation) {

                $anneeActive = collect(
                    $options['annees_academiques'] ?? []
                )->first(
                    fn ($annee) =>
                        (bool) ($annee['est_active'] ?? false)
                );

                $filters['annee_academique_id'] =
                    $anneeActive['id'] ?? '';
            }

            // Aucun résultat avant le clic sur Consulter.
            if ($consultation) {

                $apiFilters = array_filter(
                    $filters,
                    static fn ($value) =>
                        $value !== null && $value !== ''
                );

                $result = $this->api->delegationCreditReport(
                    $token,
                    $apiFilters
                );

                $records = $result['data'] ?? [];
                $stats = $result['stats'] ?? [];

                $hasConsulted = true;
            }

        } catch (SicoreApiException $exception) {

            if ($exception->status === 401) {
                return $this->expired($request);
            }

            if ($exception->status === 403) {
                abort(
                    403,
                    'Vous ne disposez pas des droits nécessaires.'
                );
            }

            $apiError = [
                'title' => match ($exception->status) {
                    404 => 'Donnée introuvable',
                    422 => 'Critères de consultation invalides',
                    429 => 'Trop de tentatives',
                    500, 502, 503, 504 =>
                        'Service SICORE indisponible',
                    default =>
                        'Chargement des délégations impossible',
                },

                'message' => $exception->status === 422
                    ? $exception->getMessage()
                    : 'Impossible de charger les données. Veuillez réessayer.',

                'errors' => $exception->errors,
            ];
        }

        return view(
            'pages.paie.edition-delegation',
            compact(
                'options',
                'filters',
                'records',
                'stats',
                'apiError',
                'hasConsulted'
            )
        );
    }

    /**
     * Gérer une session API expirée.
     */
    private function expired(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with(
                'warning',
                'Votre session a expiré. Veuillez vous reconnecter.'
            );
    }
}