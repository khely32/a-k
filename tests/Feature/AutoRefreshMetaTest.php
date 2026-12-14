<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoRefreshMetaTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    private User $user;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::create([
            'branch_name' => 'Moroboro Branch',
            'location' => 'Brgy Moroboro Dingle, Ilo-ilo',
            'is_active' => true,
            'is_main' => true,
        ]);

        $this->user = User::create([
            'name' => 'Owner',
            'email' => 'owner@example.com',
            'password' => bcrypt('secret'),
            'role' => 'owner',
            'branch_id' => $this->branch->id,
        ]);

        $this->product = Product::create([
            'name' => 'Bosny Spray Paint',
            'brand' => 'Bosny',
            'type' => 'Spray Paint',
            'price' => 160.00,
            'quantity' => 10,
            'branch_id' => $this->branch->id,
        ]);
    }

    public function test_pages_do_not_auto_refresh_every_five_seconds(): void
    {
        foreach (['/products', '/products/create', '/products/'.$this->product->id.'/edit', '/pos', '/inventory'] as $uri) {
            $html = $this->actingAs($this->user)->get($uri)->assertOk()->getContent();

            $this->assertStringNotContainsString('window.AK_AUTO_REFRESH', $html, "expected {$uri} to have no auto-refresh flag");
            $this->assertStringNotContainsString('REFRESH_MS', $html, "expected {$uri} to have no refresh interval");
            $this->assertStringNotContainsString('location.reload()', $html, "expected {$uri} to not reload the page automatically");
        }
    }
}
