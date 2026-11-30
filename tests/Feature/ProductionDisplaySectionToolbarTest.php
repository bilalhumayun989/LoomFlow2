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
        $this->actingAs(User::factory()->create(['role' => 'owner']))
            ->get(route('production.leakage', ['mode' => 'display']))
            ->assertOk()
            ->assertDontSee("sectionToolbar.setAttribute('aria-label', 'Module section navigation');", false);

        $this->get(route('sales.index', ['mode' => 'display']))
            ->assertOk()
            ->assertSee("sectionToolbar.setAttribute('aria-label', 'Module section navigation');", false);
    }

    public function test_generated_display_sections_highlight_the_current_route(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'owner']))
            ->get(route('invoices.payments', ['mode' => 'display']))
            ->assertOk()
            ->assertSee('const isCurrentSection = sectionUrl.pathname === currentUrl.pathname', false)
            ->assertSee("shortcutLink.setAttribute('aria-current', 'page')", false);
    }
}
