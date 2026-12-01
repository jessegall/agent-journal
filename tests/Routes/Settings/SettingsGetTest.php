<?php

declare(strict_types=1);

namespace Tests\Routes\Settings;

use App\Http\Controllers\SettingsController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the settings page.
 */
#[TestsRoute('GET', 'settings.settings')]
final class SettingsGetTest extends GuardedRouteEntryTestCase
{
    public function test_settings_sends_every_group_in_order_with_the_section_asked_for(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('settings.settings', ['section' => 'tunnel']))->assertInertia(
            fn (AssertableInertia $page) => $page->component(SettingsController::PAGE)
                ->where('section', 'tunnel')
                ->where('groups.0.key', 'general')
                ->where('groups', fn ($groups) => collect($groups)->contains(
                    fn ($group) => $group['isTunnel'] && collect($group['rows'])->contains('key', 'tunnel_address'),
                ))
                ->where('groups', fn ($groups) => ! collect($groups)->contains('key', 'connected_projects'))
                ->where('tunnel.address', '')
                ->where('tunnel.gatewayKeys', fn ($keys) => collect($keys)->contains('tunler'))
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}
