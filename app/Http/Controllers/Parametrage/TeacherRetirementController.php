<?php

namespace App\Http\Controllers\Parametrage;

use App\Http\Controllers\Controller;
use App\Services\Organisation\InterfaceAccess;
use App\Services\Parametrage\RetirementAlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Départs à la retraite : liste des alertes (60 ans) et déclaration de la retraite. */
class TeacherRetirementController extends Controller
{
    public function __construct(private readonly RetirementAlertService $alerts) {}

    public function index(InterfaceAccess $access): View
    {
        $result = $this->alerts->all();
        RetirementAlertService::forget();

        return view('pages.enseignants.retraites', [
            'alerts' => $result['data'],
            'meta' => $result['meta'],
            'error' => $result['success'] ? null : $result['message'],
            'canDeclare' => $access->allows('enseignants.update'),
            'isIa' => $access->isIa(),
        ]);
    }

    public function declare(Request $request, int $enseignant): RedirectResponse
    {
        $data = $request->validate([
            'date_statut' => ['required', 'date', 'before_or_equal:today'],
        ], [
            'date_statut.required' => 'Indiquez la date de départ à la retraite.',
            'date_statut.date' => 'La date de départ à la retraite est invalide.',
            'date_statut.before_or_equal' => 'La date de départ à la retraite ne peut pas être dans le futur.',
        ]);
        $result = $this->alerts->declare($enseignant, $data['date_statut']);

        return $result['success']
            ? redirect()->route('enseignants.retraites')->with('success', $result['message'])
            : redirect()->route('enseignants.retraites')->withErrors($result['errors'])->with('error', $result['message']);
    }
}
