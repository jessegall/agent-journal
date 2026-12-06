<?php

declare(strict_types=1);

namespace Tests\Routes\Settings;

use App\Http\Pages\Settings\SettingsPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the system section of Settings, with its factory reset, by its own address.
 */
#[TestsRoute('GET', 'settings.system')]
final class SettingsControllerSystemGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_address_opens_its_section(): void
    {
        $journal = $this->journal->owner();

        $this->actingAs($journal->ownerUser())->get(route('settings.system'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(SettingsPage::COMPONENT)
                ->where('section', 'system')
                ->has('factoryReset', fn (AssertableInertia $labels) => $labels->hasAll(['question', 'warning', 'confirm', 'cancel'])->etc())
                ->where('layout.selectedKey', 'system')
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User);
    }
}
