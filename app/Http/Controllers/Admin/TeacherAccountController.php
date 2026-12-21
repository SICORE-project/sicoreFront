<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiClient;
use Illuminate\Http\Client\ConnectionException;

/**
 * Les comptes enseignants sont créés automatiquement à l'enrôlement ;
 * seul le renvoi de l'invitation reste disponible depuis la liste des utilisateurs.
 */
class TeacherAccountController extends Controller
{
    public function resend(int $id, ApiClient $api)
    {
        try {
            $response = $api->post("admin/users/{$id}/teacher-invitation", [], 60);
        } catch (ConnectionException) {
            return back()->with('error', 'La messagerie est indisponible. Réessayez dans quelques instants.');
        }

        return back()->with($response->successful() ? 'success' : 'error', $response->json('message', 'Envoi impossible.'));
    }
}
