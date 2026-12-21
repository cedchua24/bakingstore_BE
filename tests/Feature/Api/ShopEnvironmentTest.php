<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ShopEnvironmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_environment_uses_the_active_shop_color(): void
    {
        DB::table('shop')->insert([
            'shop_name' => 'MDR Caloocan',
            'shop_type_id' => 3,
            'contact_number' => '09995141775',
            'address' => 'Caloocan',
            'color' => '#7C2430',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->getJson('/api/environment/database')
            ->assertOk()
            ->assertJsonPath('active_shop_color', '#7C2430');
    }

    public function test_environment_falls_back_to_the_configured_default_color(): void
    {
        config(['app.default_color' => '#35221c']);

        $this->getJson('/api/environment/database')
            ->assertOk()
            ->assertJsonPath('active_shop_color', '#35221c');
    }
}
