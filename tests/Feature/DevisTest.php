<?php

namespace Tests\Feature;

use App\Models\Devis;
use App\Models\Prestation;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DevisTest extends TestCase
{
    use RefreshDatabase;

    private function donneesClient(array $lignes): array
    {
        // La validation de l email verifie le DNS : une connexion Internet est necessaire.
        return [
            'client_nom' => 'Jean Dupont',
            'client_email' => 'jean.dupont@gmail.com',
            'client_telephone' => '0612345678',
            'lignes' => $lignes,
        ];
    }

    private function creerDevis(array $attributs = []): Devis
    {
        return Devis::create(array_merge([
            'client_nom' => 'Jean Dupont',
            'client_email' => 'jean.dupont@gmail.com',
            'client_telephone' => null,
            'total_ht' => 50,
            'statut' => 'en_attente',
            'fichier_path' => null,
        ], $attributs));
    }

    public function test_le_serveur_recalcule_les_prix_envoyes_par_le_client(): void
    {
        Storage::fake('local');
        $prestation = Prestation::create([
            'nom' => 'Lavage complet',
            'caracteristique' => 'Interieur et exterieur',
            'prix' => 50,
        ]);
        $produit = Produit::create([
            'nom' => 'Cire de protection',
            'caracteristique' => 'Brillance longue duree',
            'prix' => 10.5,
        ]);

        $this->postJson('/api/devis', $this->donneesClient([
            ['type' => 'prestation', 'id' => $prestation->id, 'quantite' => 2, 'prix_unitaire' => 1],
            ['type' => 'produit', 'id' => $produit->id, 'quantite' => 1],
        ]))->assertCreated();

        $devis = Devis::with('lignes')->firstOrFail();
        $this->assertSame('110.50', $devis->total_ht);
        $this->assertSame('en_attente', $devis->statut);
        $this->assertCount(2, $devis->lignes);
        $this->assertNotNull($devis->fichier_path);
        Storage::disk('local')->assertExists($devis->fichier_path);
    }

    public function test_un_email_invalide_est_refuse(): void
    {
        $prestation = Prestation::create([
            'nom' => 'Lavage',
            'caracteristique' => 'Simple',
            'prix' => 30,
        ]);
        $donnees = $this->donneesClient([
            ['type' => 'prestation', 'id' => $prestation->id, 'quantite' => 1],
        ]);
        $donnees['client_email'] = 'pas-un-email';

        $this->postJson('/api/devis', $donnees)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['client_email']);
    }

    public function test_un_article_inexistant_est_refuse(): void
    {
        $this->postJson('/api/devis', $this->donneesClient([
            ['type' => 'prestation', 'id' => 9999, 'quantite' => 1],
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lignes.0']);
    }

    public function test_une_quantite_hors_limites_est_refusee(): void
    {
        $prestation = Prestation::create([
            'nom' => 'Lavage',
            'caracteristique' => 'Simple',
            'prix' => 30,
        ]);

        $this->postJson('/api/devis', $this->donneesClient([
            ['type' => 'prestation', 'id' => $prestation->id, 'quantite' => 101],
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lignes.0.quantite']);
    }

    public function test_lister_les_devis_exige_un_token(): void
    {
        $this->getJson('/api/devis')->assertStatus(401);
    }

    public function test_l_admin_peut_changer_le_statut_d_un_devis(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $devis = $this->creerDevis();

        $this->patchJson('/api/devis/' . $devis->id . '/statut', ['statut' => 'accepte'])
            ->assertOk();

        $this->assertSame('accepte', $devis->fresh()->statut);
    }

    public function test_un_statut_invalide_est_refuse(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $devis = $this->creerDevis();

        $this->patchJson('/api/devis/' . $devis->id . '/statut', ['statut' => 'inconnu'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['statut']);
    }

    public function test_le_pdf_public_est_disponible_juste_apres_la_creation(): void
    {
        Storage::fake('local')->put('devis/test.pdf', 'contenu');
        $devis = $this->creerDevis(['fichier_path' => 'devis/test.pdf']);

        $this->get('/api/devis/' . $devis->id . '/pdf')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_le_pdf_public_expire(): void
    {
        Storage::fake('local')->put('devis/test.pdf', 'contenu');
        $devis = $this->creerDevis(['fichier_path' => 'devis/test.pdf']);
        $devis->forceFill(['created_at' => now()->subMinutes(10)])->save();

        $this->getJson('/api/devis/' . $devis->id . '/pdf')
            ->assertStatus(410)
            ->assertJson(['expired' => true]);
    }
}
