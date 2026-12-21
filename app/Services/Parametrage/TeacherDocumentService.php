<?php

namespace App\Services\Parametrage;

use App\Services\Api\ApiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;

/**
 * Pièces justificatives du dossier enseignant (API : …/documents).
 * $base vaut par exemple « admin/personnel/enseignants/12 », « ia/enseignants/12 »
 * ou « ia/teacher-submissions/5 ».
 */
class TeacherDocumentService
{
    public function __construct(private readonly ApiClient $api) {}

    /** Base API d'un enseignant selon l'interface (gestionnaire IA ou administration). */
    public static function teacherBase(int $id): string
    {
        return (app(\App\Services\Organisation\InterfaceAccess::class)->isIa() ? 'ia/enseignants/' : 'admin/personnel/enseignants/').$id;
    }

    public static function submissionBase(int $id): string
    {
        return (app(\App\Services\Organisation\InterfaceAccess::class)->isIa() ? 'ia/teacher-submissions/' : 'admin/personnel/enseignants/submissions/').$id;
    }

    /**
     * @param  array<int, array{type: string, fichier: UploadedFile}>  $documents
     * @return array{success: bool, message: string}
     */
    public function upload(string $base, array $documents): array
    {
        if ($documents === []) {
            return ['success' => true, 'message' => ''];
        }
        $data = [];
        $files = [];
        foreach (array_values($documents) as $index => $document) {
            $data["documents[$index][type]"] = $document['type'];
            $files[] = [
                'name' => "documents[$index][fichier]",
                'contents' => fopen($document['fichier']->getRealPath(), 'r'),
                'filename' => $document['fichier']->getClientOriginalName(),
            ];
        }

        try {
            $response = $this->api->postMultipart($base.'/documents', $data, $files, 60);
        } catch (ConnectionException) {
            return ['success' => false, 'message' => 'Les pièces justificatives n’ont pas pu être envoyées (service indisponible).'];
        }

        if ($response->successful()) {
            return ['success' => true, 'message' => (string) $response->json('message', 'Pièces justificatives enregistrées.')];
        }

        $errors = collect((array) $response->json('errors', []))->flatten()->implode(' ');

        return ['success' => false, 'message' => 'Les pièces justificatives n’ont pas été enregistrées : '
            .($errors ?: $response->json('message', 'erreur inconnue.'))];
    }

    public function list(string $base): array
    {
        try {
            $response = $this->api->get($base.'/documents');
        } catch (ConnectionException) {
            return ['success' => false, 'data' => [], 'message' => 'Service indisponible.'];
        }

        return ['success' => $response->successful(), 'data' => (array) $response->json('data', []),
            'message' => $response->successful() ? '' : $response->json('message', 'Impossible de charger les pièces.'), 'status' => $response->status()];
    }

    public function delete(string $base, int $document): \Illuminate\Http\Client\Response
    {
        return $this->api->delete($base.'/documents/'.$document);
    }

    public function download(string $base, int $document): \Illuminate\Http\Client\Response
    {
        return $this->api->get($base.'/documents/'.$document);
    }
}
