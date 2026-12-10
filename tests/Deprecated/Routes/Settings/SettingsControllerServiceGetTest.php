<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Settings;

use App\Deprecated\Http\Pages\Settings\SettingsPage;
use App\Deprecated\Http\Requests\Services\Data\ServiceLogData;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens one service's log in Settings by its own address.
 */
#[TestsRoute('GET', 'settings.service')]
final class SettingsControllerServiceGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_address_opens_its_services_section(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        Http::fake(['*' => Http::failedConnection()]);

        $this->actingAs($journal->ownerUser())->get(route('settings.service', ['group' => 'engine', 'service' => 'scheduler']))->assertInertia(
            fn (AssertableInertia $page) => $page->component(SettingsPage::COMPONENT)
                ->where('section', 'services')
                ->where('serviceGroup', 'engine')
                ->where('service', 'scheduler')
                ->missing('serviceLog')
                ->reloadOnly('serviceLog', fn (AssertableInertia $partial) => $partial
                    ->where('serviceLog.lineLimit', ServiceLogData::LINE_LIMIT)
                    ->missing('serviceSummary')
                    ->missing('serviceItems')
                    ->etc())
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();
        Http::fake(['*' => Http::failedConnection()]);

        return RouteCall::as(Caller::User)->parameters(['group' => 'engine', 'service' => 'scheduler']);
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
