<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_avec_bons_identifiants_retourne_un_token(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'secret1234',
        ]);

        $this->postJson('/api/login', [
            'email' => 'admin@example.com',
            'password' => 'secret1234',
        ])
            ->assertOk()
            ->assertJsonStructure(['access_token', 'user']);
    }

    public function test_login_avec_mauvais_mot_de_passe_retourne_401(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'secret1234',
        ]);

        $this->postJson('/api/login', [
            'email' => 'admin@example.com',
            'password' => 'mauvais',
        ])
            ->assertStatus(401)
            ->assertJson(['message' => 'Identifiants incorrects']);
    }

    public function test_route_protegee_sans_token_retourne_401(): void
    {
        $this->postJson('/api/prestations', [
            'nom' => 'Test',
            'caracteristique' => 'Test',
            'prix' => 10,
        ])->assertStatus(401);
    }

    public function test_route_protegee_avec_token_est_accessible(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/devis')->assertOk();
    }
}
