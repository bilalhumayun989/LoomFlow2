<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\InitialAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleBasedInterfaceModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_login_always_uses_display_mode(): void
    {
        User::factory()->create([
            'name' => 'Factory Owner',
            'email' => 'owner@example.test',
            'password' => 'OwnerPassword-29!',
            'role' => 'owner',
        ]);

        $this->post(route('login.post'), [
            'email' => 'owner@example.test',
            'password' => 'OwnerPassword-29!',
        ])->assertRedirect(route('dashboard'));

        $response = $this->get(route('dashboard', ['mode' => 'operator']));

        $response->assertOk()
            ->assertSeeText('LoomFlow Dashboard')
            ->assertDontSeeText('Daily Transactions')
            ->assertDontSee('operator-mode-switch', false)
            ->assertDontSee('LoomFlow Display</option>', false);
    }

    public function test_operator_login_always_uses_operator_mode(): void
    {
        User::factory()->create([
            'name' => 'Factory User',
            'email' => 'operator@example.test',
            'password' => 'OperatorPassword-29!',
            'role' => 'operator',
        ]);

        $this->post(route('login.post'), [
            'email' => 'operator@example.test',
            'password' => 'OperatorPassword-29!',
        ])->assertRedirect(route('dashboard'));

        $response = $this->get(route('dashboard', ['mode' => 'display']));

        $response->assertOk()
            ->assertSeeText('Daily Transactions')
            ->assertDontSee('operator-mode-switch', false)
            ->assertDontSee('LoomFlow Display</option>', false);

        $this->get(route('sales.index', ['mode' => 'display']))
            ->assertOk()
            ->assertSeeText('Sales Operator')
            ->assertDontSee('operator-mode-switch', false);
    }

    public function test_legacy_admin_accounts_keep_the_owner_display_mode(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($user)
            ->get(route('sales.index', ['mode' => 'operator']));

        $response->assertOk()->assertDontSeeText('Sales Operator');
    }

    public function test_initial_accounts_seeder_applies_env_credentials_idempotently(): void
    {
        Config::set('app.initial_owner', [
            'name' => 'Configured Owner',
            'email' => 'configured-owner@example.test',
            'password' => 'OwnerSeedPassword-29!',
        ]);
        Config::set('app.initial_operator', [
            'name' => 'Configured Operator',
            'email' => 'configured-operator@example.test',
            'password' => 'OperatorSeedPassword-29!',
        ]);

        $this->seed(InitialAccountsSeeder::class);
        Config::set('app.initial_owner.password', 'OwnerSeedPassword-30!');
        Config::set('app.initial_operator.password', 'OperatorSeedPassword-30!');
        $this->seed(InitialAccountsSeeder::class);

        $owner = User::where('email', 'configured-owner@example.test')->firstOrFail();
        $operator = User::where('email', 'configured-operator@example.test')->firstOrFail();

        $this->assertSame('owner', $owner->role);
        $this->assertSame('operator', $operator->role);
        $this->assertTrue(Hash::check('OwnerSeedPassword-30!', $owner->password));
        $this->assertTrue(Hash::check('OperatorSeedPassword-30!', $operator->password));
        $this->assertSame(2, User::count());
    }

    public function test_initial_accounts_seeder_promotes_a_legacy_admin_with_configured_credentials(): void
    {
        Config::set('app.initial_owner', [
            'name' => 'Existing Owner',
            'email' => 'existing-admin@example.test',
            'password' => 'ConfiguredOwnerPassword-29!',
        ]);
        Config::set('app.initial_operator', [
            'name' => 'Configured Operator',
            'email' => 'configured-operator@example.test',
            'password' => 'OperatorSeedPassword-29!',
        ]);
        $legacyAdmin = User::factory()->create([
            'email' => 'existing-admin@example.test',
            'password' => 'OriginalAdminPassword-29!',
            'role' => 'admin',
        ]);

        $this->seed(InitialAccountsSeeder::class);

        $legacyAdmin->refresh();
        $this->assertSame('owner', $legacyAdmin->role);
        $this->assertTrue(Hash::check('ConfiguredOwnerPassword-29!', $legacyAdmin->password));
        $this->assertFalse(Hash::check('OriginalAdminPassword-29!', $legacyAdmin->password));
    }
}
