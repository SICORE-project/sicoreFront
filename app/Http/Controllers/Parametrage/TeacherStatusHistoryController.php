<?php

namespace App\Http\Controllers\Parametrage;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiClient;
use App\Services\Parametrage\TeacherDocumentService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;

/** Historique des statuts d'un enseignant : relais vers l'API (périmètre contrôlé par le back). */
class TeacherStatusHistoryController extends Controller
{
    public function __construct(private readonly ApiClient $api) {}

    public function index(int $enseignant): JsonResponse
    {
        try {
            $response = $this->api->get(TeacherDocumentService::teacherBase($enseignant).'/statuts');
        } catch (ConnectionException) {
            return response()->json(['data' => [], 'message' => 'Service indisponible.'], 503);
        }

        return response()->json([
            'data' => $response->successful() ? (array) $response->json('data', []) : [],
            'message' => $response->successful() ? '' : $response->json('message', 'Impossible de charger l’historique.'),
        ], $response->successful() ? 200 : $response->status());
    }
}
