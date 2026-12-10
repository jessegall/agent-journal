<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Settings;

use App\Deprecated\Http\Pages\Settings\SettingsPage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens the system section of Settings, with its factory reset, by its own address.
 */
#[TestsRoute('GET', 'settings.system')]
final class SettingsControllerSystemGetTest extends GuardedRouteEntryTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::fake([
            'http://docker/info' => Http::response(File::get(base_path('tests/Deprecated/Fixtures/Docker/machine-capacity.json'))),
        ]);
    }

    public function test_the_address_opens_its_section(): void
    {
        $journal = $this->journal->owner();

        $this->actingAs($journal->ownerUser())->get(route('settings.system'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(SettingsPage::COMPONENT)
                ->where('section', 'system')
                ->has('factoryReset', fn (AssertableInertia $labels) => $labels->hasAll(['question', 'warning', 'confirm', 'cancel'])->etc())
                ->where('machineCapacity.cores', 8)
                ->where('selectedKey', 'system')
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User);
    }
}
