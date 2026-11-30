<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperatorKeyboardShortcutsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_destinations_use_alt_shortcuts_in_sidebar_order(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard', ['mode' => 'operator']))
            ->assertOk()
            ->assertSee('<kbd>Alt</kbd> + <kbd>1</kbd></td><td>Main Hub / Boxes</td>', false)
            ->assertSee('<kbd>Alt</kbd> + <kbd>Q</kbd></td><td>Sales &amp; Slips</td>', false)
            ->assertSee('<kbd>Alt</kbd> + <kbd>T</kbd></td><td>Party Ledgers</td>', false)
            ->assertSee('<kbd>Alt</kbd> + <kbd>Y</kbd></td><td>Collapse or expand the sidebar</td>', false)
            ->assertSee('const isSidebarShortcut = event.altKey && !event.ctrlKey && !event.shiftKey && !event.metaKey;', false)
            ->assertDontSee('<kbd>Shift</kbd> + <kbd>1</kbd>', false)
            ->assertDontSee('operatorShortcutDestinations', false)
            ->assertDontSee('Open Checking / Thaan Entry');
    }
}
