<?php

namespace App\Services\Parametrage;

use App\Services\Api\ApiClient;
use App\Services\Organisation\InterfaceAccess;
use Illuminate\Http\Client\ConnectionException;

/**
 * Alertes de départ à la retraite (60 ans, un mois avant, jusqu'à la déclaration),
 * calculées par l'API dans le périmètre du gestionnaire.
 * Le résultat est gardé 5 minutes en session pour le bandeau affiché sur toutes
 * les pages ; il est oublié dès qu'une fiche enseignant est enregistrée.
 */
class RetirementAlertService
{
    private const SESSION_KEY = 'sicore_retirement_alerts';

    private const TTL = 300;

    public function __construct(private readonly ApiClient $api, private readonly InterfaceAccess $access) {}

    /** L'utilisateur gère des enseignants (admin, DRH, DAGE, IA, IEF…). */
    public function concernsUser(): bool
    {
        return session()->has('access_token') && ! $this->access->isTeacher() && $this->access->allows('enseignants.read');
    }

    /** @return array{success: bool, data: array, meta: array, message: string} */
    public function all(): array
    {
        try {
            $response = $this->api->get($this->access->isIa() ? 'ia/enseignants/alertes-retraite' : 'admin/personnel/enseignants/alertes-retraite');
        } catch (ConnectionException) {
            return ['success' => false, 'data' => [], 'meta' => [], 'message' => 'Service indisponible.'];
        }

        return [
            'success' => $response->successful(),
            'data' => $response->successful() ? (array) $response->json('data', []) : [],
            'meta' => $response->successful() ? (array) $response->json('meta', []) : [],
            'message' => $response->successful() ? '' : (string) $response->json('message', 'Alertes indisponibles.'),
        ];
    }

    /** Résumé pour le bandeau : ['total' => n, 'echues' => n] ou null (rien à signaler / indisponible). */
    public function summary(): ?array
    {
        if (! $this->concernsUser()) {
            return null;
        }
        $cached = session(self::SESSION_KEY);
        if (is_array($cached) && ($cached['at'] ?? 0) > time() - self::TTL) {
            return $cached['summary'];
        }
        $result = $this->all();
        if (! $result['success']) {
            return null;
        }
        $summary = ($result['meta']['total'] ?? 0) > 0
            ? ['total' => (int) $result['meta']['total'], 'echues' => (int) ($result['meta']['echues'] ?? 0)]
            : null;
        session([self::SESSION_KEY => ['at' => time(), 'summary' => $summary]]);

        return $summary;
    }

    /** @return array{success: bool, message: string, errors: array} */
    public function declare(int $id, ?string $date): array
    {
        $base = $this->access->isIa() ? 'ia/enseignants/' : 'admin/personnel/enseignants/';
        try {
            $response = $this->api->post($base.$id.'/retraite', ['date_statut' => $date]);
        } catch (ConnectionException) {
            return ['success' => false, 'message' => 'Service indisponible. Veuillez réessayer.', 'errors' => []];
        }
        if ($response->successful()) {
            self::forget();
        }

        return [
            'success' => $response->successful(),
            'message' => (string) $response->json('message', $response->successful() ? 'Retraite enregistrée.' : 'Déclaration impossible.'),
            'errors' => (array) $response->json('errors', []),
        ];
    }

    public static function forget(): void
    {
        session()->forget(self::SESSION_KEY);
    }
}
