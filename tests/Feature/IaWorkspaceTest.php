<?php

namespace Tests\Feature;

use App\Services\Organisation\InterfaceAccess;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IaWorkspaceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->withSession(['access_token' => 'test', 'sicore_user' => [
            'name' => 'Fatou Fall', 'role_slug' => 'gestionnaire_ia', 'role' => 'Gestionnaire IA',
            'ia_id' => 1, 'ia' => ['id' => 1, 'libelle' => 'Dakar'],
            'permissions' => ['enseignants.read', 'paie.bulletins.read', 'paie.bulletins.export', 'parametrage.ia.manage', 'administration.users.read'],
        ]]);
    }

    public function test_teacher_page_uses_scoped_endpoints_without_ia_selector(): void
    {
        Http::fake([
            '*/ia/enseignants*' => Http::response(['data' => [['id' => 3, 'matricule' => 'MAT3', 'prenom' => 'Awa', 'nom' => 'Diop', 'type_engagement' => 'contractuel', 'statut' => 'en_activite']], 'total' => 1, 'current_page' => 1, 'last_page' => 1]),
            '*/ia/referentiels*' => Http::response(['data' => ['iefs' => [['id' => 1, 'libelle' => 'IEF de Dakar']], 'etablissements' => []]]),
        ]);
        $this->get('/parametrage/enseignants')->assertOk()->assertSee('Awa Diop')->assertSee('Périmètre : IA de Dakar')
            ->assertDontSee('name="ia_id"', false)->assertDontSee('Paramétrage')->assertDontSee('Gestion utilisateur')
            ->assertSee(route('enseignants.import.store'), false)
            ->assertSee('Importer et soumettre à la DAGE');
        // Liste, référentiels et alertes retraite (bandeau) : uniquement des routes de l'IA.
        Http::assertSentCount(3);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/ia/enseignants/alertes-retraite'));
        Http::assertSent(fn ($r) => str_contains($r->url(), '/ia/enseignants') && $r['ia_id'] == 1);
    }

    public function test_frontend_scope_tampering_and_foreign_teacher_are_forbidden(): void
    {
        $this->get('/parametrage/enseignants?ia_id=2')->assertForbidden();
        Http::assertNothingSent();
        Http::fake(['*/ia/enseignants/9*' => Http::response([], 403)]);
        $this->get('/ia/enseignants/9')->assertForbidden();
    }

    public function test_payroll_page_and_export_use_ia_endpoints(): void
    {
        Http::fake([
            '*/ia/paie/export*' => Http::response('MAT1;Local', 200, ['Content-Type' => 'text/csv']),
            '*/ia/payroll/pages/*' => Http::response(['data' => ['notice' => 'Périmètre : IA de Dakar', 'stats' => [], 'actions' => [], 'columns' => [], 'rows' => [], 'filters' => [['name' => 'period_id', 'label' => 'Période', 'options' => [['value' => 4, 'label' => '2026-09']]]]]]),
        ]);
        $this->get(route('paie.bulletins'))->assertOk()->assertSee('2026-09')->assertSee('Périmètre : IA de Dakar')->assertDontSee('name="ia_id"', false);
        $this->get('/ia/paie/export?period_id=4')->assertOk()->assertSee('MAT1;Local');
        Http::assertSentCount(2);
    }

    public function test_ia_never_gets_settings_or_user_management_even_with_legacy_permissions(): void
    {
        request()->setLaravelSession(app('session.store'));
        $access = app(InterfaceAccess::class);
        $this->assertFalse($access->allowsRoute('parametres.ia.index'));
        $this->assertFalse($access->allowsRoute('utilisateurs.index'));
        $this->assertFalse($access->allowsRoute('indemnites.convocations'));
        $this->assertTrue($access->allowsRoute('enseignants.index'));
        $this->assertTrue($access->allowsRoute('paie.bulletins'));
        $this->assertFalse($access->allowsRoute('paie.sommes-percues'));
        session()->push('sicore_user.permissions', 'paie.sommes_percues.read');
        $this->assertTrue($access->allowsRoute('paie.sommes-percues'));
    }

    public function test_login_redirects_ia_to_dashboard_even_with_payroll_return_url(): void
    {
        $this->flushSession();
        Http::fake(['*/login' => Http::response(['message' => 'Bienvenue', 'access_token' => 'new-token', 'user' => [
            'id' => 1, 'nom' => 'Fall', 'prenom' => 'Fatou', 'email' => 'ia@example.test',
            'role' => ['slug' => 'gestionnaire_ia', 'nom' => 'Gestionnaire IA', 'permissions' => ['enseignants.read']],
            'ia' => ['id' => 1, 'libelle' => 'Dakar'], 'ia_id' => 1,
        ]])]);
        $this->post('/login', ['email' => 'ia@example.test', 'password' => 'secret123', 'next' => '/paie/bulletins'])
            ->assertRedirect(route('dashboard'))->assertSessionHas('sicore_user.ia_id', 1);
    }
    public function test_teacher_detail_uses_shared_profile(): void
    {
        Http::fake(['*/ia/enseignants/3*' => Http::response(['data' => [
            'id' => 3, 'prenom' => 'Awa', 'nom' => 'Diop',
            'cni' => '1234567890123', 'ief' => ['libelle' => 'IEF Dakar'],
        ]])]);
        $this->get('/ia/enseignants/3')->assertOk()
            ->assertViewIs('pages.ia.teacher-show')
            ->assertSee('teacher-profile-hero', false)
            ->assertSee('data-teacher-detail="cni"', false)
            ->assertSee('teacher-profile.js', false);
    }
    public function test_ia_can_open_creation_form_and_submit_for_validation(): void
    {
        $options = array_fill_keys(['statutOptions', 'corpsOptions', 'categorieOptions', 'diplomeOptions',
            'disciplineOptions', 'institutionOptions', 'syndicatOptions', 'regionOptions', 'iefOptions'], []);
        $options['academies'] = [['id' => 1, 'libelle' => 'Dakar']];
        Http::fake([
            '*/ia/teacher-options*' => Http::response(['data' => $options]),
            '*/ia/teacher-submissions' => Http::response(['message' => 'Dossier soumis.'], 201),
        ]);
        $this->get(route('ia.teachers.create'))->assertOk()
            ->assertSee(route('ia.teachers.submit'), false)->assertSee('teacher-create-modal', false);
        $this->post(route('ia.teachers.submit'), ['ia_id' => 1, 'nom' => 'Diop', 'statut' => 'en_activite'])
            ->assertRedirect(route('ia.teachers.submissions'));
        Http::assertSent(fn ($request) => $request->method() === 'POST' && str_ends_with($request->url(), '/ia/teacher-submissions'));
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/admin/personnel/enseignants'));
    }

    public function test_ia_manager_can_change_teacher_status(): void
    {
        $form = ['id' => 5, 'matricule' => '202600005/A', 'name' => 'Awa Diop',
            'values' => ['statut' => 'en_activite', 'date_statut' => '2026-01-10', 'nombre_enfants' => 1],
            'options' => ['statuts' => [['value' => 'en_activite', 'label' => 'En activité'], ['value' => 'decede', 'label' => 'Décédé']]]];
        Http::fake([
            '*/ia/enseignants/5/formulaire*' => Http::response(['data' => $form]),
            '*/ia/enseignants/5' => Http::response(['message' => 'Fiche mise à jour.']),
        ]);
        $this->get(route('ia.teachers.edit', 5))->assertOk()
            ->assertSee('name="statut"', false)->assertSee('name="date_statut"', false)->assertSee('Décédé');
        $this->put(route('ia.teachers.update', 5), ['statut' => 'decede', 'date_statut' => '2026-12-02', 'nombre_enfants' => 1])
            ->assertRedirect(route('ia.teachers.show', 5));
        Http::assertSent(fn ($request) => $request->method() === 'PUT' && str_ends_with($request->url(), '/ia/enseignants/5')
            && $request['statut'] === 'decede' && $request['date_statut'] === '2026-12-02' && ! isset($request['nombre_enfants']));
    }

    public function test_status_history_is_relayed_from_ia_endpoint_and_integrated_filter_is_accepted(): void
    {
        Http::fake([
            '*/ia/enseignants/5/statuts*' => Http::response(['data' => [
                ['nouveau_statut' => 'integre', 'nouveau_statut_libelle' => 'Intégré (mis en solde)', 'date_statut' => '2026-11-01'],
            ]]),
            '*/ia/enseignants*' => Http::response(['data' => [], 'total' => 0, 'current_page' => 1, 'last_page' => 1]),
            '*/ia/referentiels*' => Http::response(['data' => ['iefs' => [], 'etablissements' => []]]),
        ]);
        $this->getJson(route('enseignants.statuts.index', 5))->assertOk()->assertJsonPath('data.0.nouveau_statut', 'integre');
        Http::assertSent(fn ($request) => str_contains($request->url(), '/ia/enseignants/5/statuts'));
        $this->get(route('enseignants.index', ['statut' => 'integre']))->assertOk()->assertSee('Intégrés (mis en solde)');
    }

    public function test_ia_submission_page_does_not_offer_approval(): void
    {
        Http::fake(['*/ia/teacher-submissions*' => Http::response(['data' => ['data' => [
            ['id' => 1, 'matricule' => '123456789/A', 'status' => 'pending', 'payload' => ['nom' => 'Diop', 'prenom' => 'Awa']],
        ]]])]);
        $this->get(route('ia.teachers.submissions'))->assertOk()
            ->assertSee('En attente de validation')->assertDontSee('>Valider</button>', false);
    }

    public function test_teacher_page_separates_contract_and_temporary_teachers(): void
    {
        Http::fake([
            '*/ia/enseignants*' => Http::response(['data' => [], 'total' => 0, 'current_page' => 1, 'last_page' => 1,
                'stats' => ['total' => 9, 'en_activite' => 8, 'contractuels' => 3, 'vacataires' => 2, 'ief' => 2]]),
            '*/ia/referentiels*' => Http::response(['data' => ['iefs' => [], 'etablissements' => []]]),
        ]);
        $response = $this->get('/parametrage/enseignants?engagement=vacataire')->assertOk()
            ->assertSeeInOrder(['Contractuels', '3', 'Vacataires', '2'])
            ->assertDontSee('Statut fonctionnaire')
            ->assertSee('name="engagement" value="vacataire"', false);
        // 5 cartes : les fonctionnaires ne sont pas gérés par l'application.
        $this->assertSame(5, substr_count($response->getContent(), '<article class="stat-card">'));
        Http::assertSent(fn ($request) => str_contains($request->url(), '/ia/enseignants') && ($request->data()['engagement'] ?? null) === 'vacataire');
    }
}
