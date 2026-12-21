<?php

namespace App\Http\Controllers;

use App\Contracts\SicoreApiClientInterface;
use App\Exceptions\SicoreApiException;
use App\Services\Organisation\InterfaceAccess;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class DelegationEngagementController extends Controller
{
    public function __construct(
        private readonly SicoreApiClientInterface $api
    ) {
    }

    /**
     * Afficher et consulter les engagements par délégation.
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
            $access->allowsRoute('paie.edition-engagement'),
            403
        );

        $token = (string) $request->session()->get('access_token');

        if ($token === '') {
            return $this->expired($request);
        }

        $options = [];
        $records = [];
        $stats = [];
        $anomalies = [];
        $periode = null;
        $apiError = null;
        $hasConsulted = false;

        $filters = [
            'annee_academique_id' => '',
            'period_id' => '',
            'corps_enseignant_id' => '',
            'ia_id' => '',
            'ief_id' => '',
            'numero_carton' => '',
            'type_edition' => 'salaire',
        ];

        $consultation = $request->boolean('consulter');

        if ($consultation) {

            $validated = $request->validate([
                'annee_academique_id' => [
                    'required',
                    'integer',
                    'min:1',
                ],

                'period_id' => [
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

                'numero_carton' => [
                    'nullable',
                    'string',
                    'max:255',
                ],

                'type_edition' => [
                    'required',
                    Rule::in(['salaire']),
                ],
            ]);

            $filters = array_replace($filters, $validated);
        }

        try {

            // Charger uniquement les référentiels à l'ouverture.
            $options = $this->api
                ->delegationEngagementOptions($token);

            // Sélectionner l'année académique active par défaut.
            if (! $consultation) {

                $anneeActive = collect(
                    $options['annees_academiques'] ?? []
                )->first(
                    fn ($annee) => (bool) ($annee['est_active'] ?? false)
                );

                $filters['annee_academique_id'] =
                    $anneeActive['id'] ?? '';
            }

            // Aucun calcul avant le clic sur Consulter.
            if ($consultation) {

                $apiFilters = array_filter(
                    $filters,
                    static fn ($value) =>
                        $value !== null && $value !== ''
                );

                $result = $this->api->delegationEngagements(
                    $token,
                    $apiFilters
                );

                $records = $result['data'] ?? [];
                $stats = $result['stats'] ?? [];
                $anomalies = $result['anomalies'] ?? [];
                $periode = $result['periode'] ?? null;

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
                        'Chargement des engagements impossible',
                },

                'message' => $exception->status === 422
                    ? $exception->getMessage()
                    : 'Impossible de charger les données. Veuillez réessayer.',

                'errors' => $exception->errors,
            ];
        }

        return view(
            'pages.paie.edition-engagement',
            compact(
                'options',
                'filters',
                'records',
                'stats',
                'anomalies',
                'periode',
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
