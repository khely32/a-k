<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationClearAllTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    private Branch $otherBranch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::create([
            'branch_name' => 'Poblacion Branch',
            'location' => 'X',
            'is_active' => true,
        ]);

        $this->otherBranch = Branch::create([
            'branch_name' => 'Moroboro Branch',
            'location' => 'Y',
            'is_active' => true,
        ]);
    }

    private function userOn(Branch $branch, string $email): User
    {
        return User::create([
            'name' => 'Staff',
            'email' => $email,
            'password' => bcrypt('secret'),
            'role' => 'staff',
            'branch_id' => $branch->id,
        ]);
    }

    /** Put a low-stock item on the branch so its bell feed is non-empty. */
    private function lowStockFor(Branch $branch): void
    {
        $product = Product::create([
            'name' => 'Bosny Spray Paint',
            'brand' => 'Bosny',
            'type' => 'Spray Paint',
            'price' => 160.00,
            'quantity' => 200,
        ]);

        Inventory::where('product_id', $product->id)
            ->where('branch_id', $branch->id)
            ->update(['quantity' => 3]);
    }

    public function test_clear_all_wipes_the_users_feed_and_badge_and_persists(): void
    {
        $this->lowStockFor($this->branch);
        $user = $this->userOn($this->branch, 'clear@example.com');

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Low stock alert')
            ->assertSee('id="notifFooter"', false);

        // AJAX path: JSON response the dropdown JS consumes.
        $this->actingAs($user)
            ->deleteJson('/notifications/clear-all')
            ->assertOk()
            ->assertJson(['success' => true, 'unread_count' => 0]);

        $this->assertNotNull($user->fresh()->notifications_cleared_at);

        // A fresh page load (simulating reload) still shows an empty feed.
        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Low stock alert')
            ->assertDontSee('Mark all as read')
            ->assertDontSee('id="notifFooter"', false)
            ->assertSee('No notifications');
    }

    public function test_clear_all_redirects_back_for_a_standard_form_submission(): void
    {
        $this->lowStockFor($this->branch);
        $user = $this->userOn($this->branch, 'redirect@example.com');

        $this->actingAs($user)
            ->from('/dashboard')
            ->delete('/notifications/clear-all')
            ->assertRedirect('/dashboard');

        $this->assertNotNull($user->fresh()->notifications_cleared_at);
    }

    public function test_clearing_only_affects_the_authenticated_user(): void
    {
        $this->lowStockFor($this->branch);

        $user = $this->userOn($this->branch, 'one@example.com');
        $sameBranchUser = $this->userOn($this->branch, 'two@example.com');
        $otherBranchUser = $this->userOn($this->otherBranch, 'three@example.com');

        $this->actingAs($user)
            ->deleteJson('/notifications/clear-all')
            ->assertOk();

        // Another user on the same branch keeps their feed.
        $this->actingAs($sameBranchUser)->get('/dashboard')
            ->assertOk()
            ->assertSee('Low stock alert');

        // A user on another branch is untouched too.
        $this->actingAs($otherBranchUser)->get('/dashboard')
            ->assertOk()
            ->assertSee('Out of stock alert');

        $this->assertNull($sameBranchUser->fresh()->notifications_cleared_at);
        $this->assertNull($otherBranchUser->fresh()->notifications_cleared_at);
    }

    public function test_guest_cannot_clear_notifications(): void
    {
        $this->deleteJson('/notifications/clear-all')->assertUnauthorized();
    }
}
