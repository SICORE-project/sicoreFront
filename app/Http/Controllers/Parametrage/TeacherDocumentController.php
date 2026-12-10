<?php

namespace App\Http\Controllers\Parametrage;

use App\Http\Controllers\Controller;
use App\Services\Parametrage\TeacherDocumentService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response as ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Pièces justificatives d'un enseignant ou d'un dossier soumis : relais vers l'API.
 * Le périmètre (IA / IEF) et les permissions sont contrôlés par le back.
 */
class TeacherDocumentController extends Controller
{
    public function __construct(private readonly TeacherDocumentService $documents) {}

    public function index(int $enseignant): JsonResponse
    {
        $result = $this->documents->list(TeacherDocumentService::teacherBase($enseignant));

        return response()->json(['data' => $result['data'], 'message' => $result['message']], $result['success'] ? 200 : ($result['status'] ?? 503));
    }

    public function download(int $enseignant, int $document): Response
    {
        return $this->file(fn () => $this->documents->download(TeacherDocumentService::teacherBase($enseignant), $document));
    }

    public function destroy(int $enseignant, int $document): JsonResponse
    {
        try {
            $response = $this->documents->delete(TeacherDocumentService::teacherBase($enseignant), $document);
        } catch (ConnectionException) {
            return response()->json(['message' => 'Service indisponible. Veuillez réessayer.'], 503);
        }

        return response()->json([
            'message' => $response->json('message', $response->successful() ? 'Pièce supprimée.' : 'Suppression impossible.'),
            'data' => $response->json('data', []),
        ], $response->status());
    }

    public function submissionDownload(int $id, int $document): Response
    {
        return $this->file(fn () => $this->documents->download(TeacherDocumentService::submissionBase($id), $document));
    }

    /** Fichier servi « inline » (PDF/images s'ouvrent dans le navigateur). */
    private function file(\Closure $call): Response
    {
        try {
            /** @var ApiResponse $response */
            $response = $call();
        } catch (ConnectionException) {
            abort(503, 'Le service est momentanément indisponible.');
        }
        abort_unless($response->successful(), in_array($response->status(), [401, 403, 404], true) ? $response->status() : 502);

        $type = (string) $response->header('Content-Type');
        abort_unless(preg_match('~^(application/pdf|image/(jpeg|png))~i', $type) === 1, 502);
        $name = 'piece';
        if (preg_match('/filename\*?=(?:UTF-8\'\')?"?([^";]+)"?/i', (string) $response->header('Content-Disposition'), $match)) {
            $name = rawurldecode($match[1]);
        }
        $name = str_replace(['"', '\\', "\r", "\n"], '', $name);

        return response($response->body(), 200, [
            'Content-Type' => $type,
            'Content-Disposition' => 'inline; filename="'.addcslashes(\Illuminate\Support\Str::ascii($name), '"').'"; filename*=UTF-8\'\''.rawurlencode($name),
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
