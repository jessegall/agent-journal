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
 * The owner opens a group of settings by its own address.
 */
#[TestsRoute('GET', 'settings.group')]
final class SettingsControllerGroupGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_group_in_the_address_is_the_one_shown(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('settings.group', ['settingGroup' => 'general']))->assertInertia(
            fn (AssertableInertia $page) => $page->component(SettingsPage::COMPONENT)
                ->where('section', 'general')
                ->where('layout.selectedKey', 'general')
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User)->parameters(['settingGroup' => 'general']);
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...parent::bootedDomains());
    }
}
