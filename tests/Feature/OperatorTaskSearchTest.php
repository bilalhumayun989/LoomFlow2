<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperatorTaskSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_is_available_for_any_account_in_operator_mode(): void
    {
        $admin = User::factory()->create(['role' => 'operator']);

        $this->actingAs($admin)
            ->get(route('dashboard', ['mode' => 'operator']))
            ->assertOk()
            ->assertSee('Task Search')
            ->assertSee('Search features by title, number, or synonym...')
            ->assertSee('kachi pakki parchi dispatch rejected returns weaving job work bill');
    }

    public function test_task_search_is_hidden_in_display_mode(): void
    {
        $admin = User::factory()->create(['role' => 'owner']);

        $this->actingAs($admin)
            ->get(route('dashboard', ['mode' => 'display']))
            ->assertOk()
            ->assertDontSee('Task Search')
            ->assertDontSee('id="operatorTaskSearchPanel"');
    }
}
