<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TeacherAccountTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withSession(['access_token' => 'token', 'sicore_user' => ['name' => 'Gestionnaire']]);
        Http::preventStrayRequests();
    }

    public function test_user_list_offers_resending_but_no_manual_teacher_account_creation(): void
    {
        Http::fake([
            '*/admin/users?*' => Http::response(['data' => [[
                'id' => 4, 'nom' => 'Ndiaye', 'prenom' => 'Awa', 'email' => 'awa@example.test',
                'enseignant_id' => 7, 'statut' => 'actif', 'password_defined' => false, 'is_online' => true,
                'role' => ['nom' => 'Enseignant', 'slug' => 'enseignant'],
            ]]]),
            '*' => Http::response(['data' => []]),
        ]);
        $this->get(route('utilisateurs.index'))->assertOk()
            ->assertDontSee('Créer un compte enseignant')
            ->assertSee('user-online-indicator')
            ->assertSee('En attente de vérification')
            ->assertDontSee('<span class="badge badge-active">Actif</span>', false)
            ->assertSee(route('utilisateurs.teacher.resend', 4));
    }

    public function test_invitation_icon_is_hidden_after_password_is_defined(): void
    {
        Http::fake([
            '*/admin/users?*' => Http::response(['data' => [[
                'id' => 4, 'nom' => 'Ndiaye', 'prenom' => 'Awa', 'email' => 'awa@example.test',
                'enseignant_id' => 7, 'statut' => 'actif', 'password_defined' => true,
                'role' => ['nom' => 'Enseignant', 'slug' => 'enseignant'],
            ]]]),
            '*' => Http::response(['data' => []]),
        ]);
        $this->get(route('utilisateurs.index'))->assertOk()
            ->assertDontSee(route('utilisateurs.teacher.resend', 4))
            ->assertSee('<span class="badge badge-active">Actif</span>', false)
            ->assertSee('data-user-action="view"', false);
    }

    public function test_manual_teacher_account_creation_routes_are_removed(): void
    {
        $this->get('/utilisateurs/compte-enseignant')->assertNotFound();
        $this->post('/utilisateurs/compte-enseignant', ['enseignant_id' => 4, 'email' => 'awa@example.test'])->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_resend_uses_existing_account(): void
    {
        Http::fake(['*/admin/users/4/teacher-invitation' => Http::response(['message' => 'Invitation renvoyée'])]);
        $this->from(route('utilisateurs.index'))->post(route('utilisateurs.teacher.resend', 4))
            ->assertRedirect(route('utilisateurs.index'))->assertSessionHas('success', 'Invitation renvoyée');
        Http::assertSentCount(1);
    }
}
