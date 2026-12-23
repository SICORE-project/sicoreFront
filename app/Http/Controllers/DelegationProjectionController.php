<?php

namespace App\Http\Controllers;

use App\Contracts\SicoreApiClientInterface;
use App\Exceptions\SicoreApiException;
use App\Services\Organisation\InterfaceAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class DelegationProjectionController extends Controller
{
    public function __construct(
        private readonly SicoreApiClientInterface $api
    ) {
    }

    public function index(Request $request): Response|RedirectResponse
    {
        $access = app(InterfaceAccess::class);

        abort_if(
            $access->isIa(),
            403,
            'Ce module est réservé à l’administration centrale.'
        );

        abort_unless($access->allowsRoute('paie.projection'), 403);

        $token = (string) $request->session()->get('access_token');

        if ($token === '') {
            return $this->expired($request);
        }

        $options = [];
        $records = [];
        $periodes = [];
        $stats = [];
        $anomalies = [];
        $calendrier = [];
        $apiError = null;
        $hasConsulted = false;

        $filters = [
            'annee_academique_id' => '',
            'period_id' => '',
            'corps_enseignant_id' => '',
            'ia_id' => '',
            'horizon' => 12,
            'type_edition' => 'salaire',
        ];

        $consultation = $request->boolean('consulter');

        if ($consultation) {
            $validated = $request->validate([
                'annee_academique_id' => ['required', 'integer', 'min:1'],
                'period_id' => ['required', 'integer', 'min:1'],
                'corps_enseignant_id' => ['required', 'integer', 'min:1'],
                'ia_id' => ['nullable', 'integer', 'min:1'],
                'horizon' => ['required', 'integer', 'min:1', 'max:12'],
                'type_edition' => ['required', Rule::in(['salaire'])],
                'ief_id' => ['prohibited'],
                'numero_carton' => ['prohibited'],
            ]);

            $filters = array_replace($filters, $validated);
        }

        try {
            // À l'ouverture, seuls les référentiels sont récupérés.
            $options = $this->api->delegationProjectionOptions($token);

            if (!$consultation) {
                $anneeActive = collect($options['annees_academiques'] ?? [])
                    ->first(fn ($annee) => (bool) ($annee['est_active'] ?? false));

                $filters['annee_academique_id'] = $anneeActive['id'] ?? '';
            }

            // Calcul seulement après la soumission volontaire des filtres.
            if ($consultation) {
                $apiFilters = array_filter(
                    $filters,
                    static fn ($value) => $value !== null && $value !== ''
                );

                $result = $this->api->delegationProjections($token, $apiFilters);

                $records = $result['data'] ?? [];
                $periodes = $result['periodes'] ?? [];
                $stats = $result['stats'] ?? [];
                $anomalies = $result['anomalies'] ?? [];
                $calendrier = $result['calendrier'] ?? [];

                $hasConsulted = true;
            }
        } catch (SicoreApiException $exception) {
            if ($exception->status === 401) {
                return $this->expired($request);
            }

            if ($exception->status === 403) {
                abort(403, 'Vous ne disposez pas des droits nécessaires.');
            }

            $apiError = [
                'title' => match ($exception->status) {
                    404 => 'Donnée introuvable',
                    422 => 'Critères de projection invalides',
                    429 => 'Trop de tentatives',
                    500, 502, 503, 504 => 'Service SICORE indisponible',
                    default => 'Projection indisponible',
                },
                'message' => $exception->status === 422
                    ? $exception->getMessage()
                    : 'Impossible de charger les projections. Veuillez réessayer.',
                'errors' => $exception->errors ?? [],
            ];
        }

        return response()->view('pages.paie.projection', compact(
            'options',
            'filters',
            'records',
            'periodes',
            'stats',
            'anomalies',
            'calendrier',
            'apiError',
            'hasConsulted'
        ))->header('Cache-Control', 'private, no-store');
    }

    private function expired(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with(
            'warning',
            'Votre session a expiré. Veuillez vous reconnecter.'
        );
    }
}
