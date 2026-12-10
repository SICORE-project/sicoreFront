<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Alerte retraite (60 ans) : bandeau persistant, page de liste, déclaration. */
class TeacherRetirementAlertTest extends TestCase
{
    private array $alerts = [
        'data' => [
            ['id' => 5, 'matricule' => '202600005/A', 'prenom' => 'Awa', 'nom' => 'Diop', 'date_naissance' => '1965-03-01',
                'date_retraite' => '2025-03-01', 'alerte_retraite' => true, 'jours_avant_retraite' => -648, 'statut_libelle' => 'En activité', 'ief' => 'IEF Dakar'],
            ['id' => 6, 'matricule' => '202600006/B', 'prenom' => 'Moussa', 'nom' => 'Fall', 'date_naissance' => '1966-12-20',
                'date_retraite' => '2026-12-20', 'alerte_retraite' => true, 'jours_avant_retraite' => 11, 'statut_libelle' => 'En activité', 'ief' => 'IEF Dakar'],
        ],
        'meta' => ['total' => 2, 'echues' => 1, 'age' => 60, 'preavis_mois' => 1],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->withSession(['access_token' => 'test', 'sicore_user' => [
            'name' => 'Fatou Fall', 'role_slug' => 'gestionnaire_ia', 'role' => 'Gestionnaire IA',
            'ia_id' => 1, 'ia' => ['id' => 1, 'libelle' => 'Dakar'],
            'permissions' => ['enseignants.read', 'enseignants.update'],
        ]]);
    }

    public function test_page_lists_alerts_and_offers_declaration_only_once_the_date_is_reached(): void
    {
        Http::fake(['*/ia/enseignants/alertes-retraite*' => Http::response($this->alerts)]);

        $this->get(route('enseignants.retraites'))->assertOk()
            ->assertSee('Awa Diop')->assertSee('01/03/2025')->assertSee('Dépassée de 648 jour(s)')
            ->assertSee('Moussa Fall')->assertSee('Dans 11 jour(s)')->assertSee('À partir du 20/12/2026')
            ->assertSee(route('enseignants.retraites.declare', 5), false)
            ->assertDontSee(route('enseignants.retraites.declare', 6), false)
            ->assertSee('retirement-declare-modal', false);
    }

    public function test_declaration_is_sent_to_the_ia_endpoint(): void
    {
        Http::fake(['*/ia/enseignants/5/retraite*' => Http::response(['message' => 'Awa Diop est déclaré(e) retraité(e).'])]);

        $this->post(route('enseignants.retraites.declare', 5), ['date_statut' => '2025-03-01'])
            ->assertRedirect(route('enseignants.retraites'))->assertSessionHas('success');
        Http::assertSent(fn ($request) => $request->method() === 'POST' && str_contains($request->url(), '/ia/enseignants/5/retraite')
            && $request['date_statut'] === '2025-03-01');

        $this->post(route('enseignants.retraites.declare', 5), ['date_statut' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors('date_statut');
    }

    public function test_banner_is_shown_on_other_pages_until_the_alert_is_resolved(): void
    {
        Http::fake([
            '*/ia/enseignants/alertes-retraite*' => Http::sequence()
                ->push($this->alerts)
                ->push(['data' => [], 'meta' => ['total' => 0, 'echues' => 0]]),
            '*/ia/enseignants*' => Http::response(['data' => [
                ['id' => 5, 'matricule' => '202600005/A', 'prenom' => 'Awa', 'nom' => 'Diop', 'statut' => 'en_activite',
                    'date_retraite' => '2025-03-01', 'alerte_retraite' => true, 'jours_avant_retraite' => -648],
            ], 'total' => 1, 'current_page' => 1, 'last_page' => 1]),
            '*/ia/referentiels*' => Http::response(['data' => ['iefs' => [], 'etablissements' => []]]),
        ]);

        $this->get(route('enseignants.index'))->assertOk()
            ->assertSee('Départs à la retraite :')->assertSee('2 enseignant(s) atteignent 60 ans')
            ->assertSee('dont <strong>1 ont déjà dépassé la date</strong>', false)
            ->assertSee('Retraite dépassée');

        // Résolution : le cache est oublié (fiche enregistrée), l'API ne renvoie plus rien → plus de bandeau.
        \App\Services\Parametrage\RetirementAlertService::forget();
        $this->get(route('enseignants.index'))->assertOk()->assertDontSee('Départs à la retraite :');
    }
}
