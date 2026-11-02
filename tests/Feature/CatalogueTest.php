<?php

namespace Tests\Feature;

use App\Models\Prestation;
use App\Models\Produit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_prestations_sont_publiques(): void
    {
        Prestation::create([
            'nom' => 'Lavage complet',
            'caracteristique' => 'Interieur et exterieur',
            'prix' => 50,
        ]);

        $this->getJson('/api/prestations')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['nom' => 'Lavage complet']);
    }

    public function test_les_produits_sont_publics(): void
    {
        Produit::create([
            'nom' => 'Cire de protection',
            'caracteristique' => 'Brillance longue duree',
            'prix' => 10.5,
        ]);

        $this->getJson('/api/produits')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['nom' => 'Cire de protection']);
    }
}
