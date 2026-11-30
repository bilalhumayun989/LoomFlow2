<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionDisplaySectionToolbarTest extends TestCase
{
    use RefreshDatabase;

    public function test_generated_section_toolbar_is_omitted_only_from_production_pages(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('production.leakage', ['mode' => 'display']))
            ->assertOk()
            ->assertDontSee("sectionToolbar.setAttribute('aria-label', 'Module section navigation');", false);

        $this->get(route('sales.index', ['mode' => 'display']))
            ->assertOk()
            ->assertSee("sectionToolbar.setAttribute('aria-label', 'Module section navigation');", false);
    }
}
