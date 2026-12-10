<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Settings;

use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Http\Pages\Settings\SettingsPage;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens the settings page.
 */
#[TestsRoute('GET', 'settings.settings')]
final class SettingsControllerSettingsGetTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainRegistry::installedClasses(dirname(__DIR__, 3)));
    }

    public function test_settings_sends_every_group_in_order_with_no_section_selected(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('settings.settings'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(SettingsPage::COMPONENT)
                ->where('section', '')
                ->where('groups.0.key', 'general')
                ->where('groups.0.items', self::holdsDisplayName(...))
                ->where('results.items', $this->areDomainDescriptionsSent(...))
                ->etc(),
        );
    }

    /**
     * @param  Collection<array-key, mixed>  $items
     */
    private static function holdsDisplayName(Collection $items): bool
    {
        return $items->contains('key', 'display_name');
    }

    /**
     * @param  Collection<array-key, mixed>  $items
     */
    private function areDomainDescriptionsSent(Collection $items): bool
    {
        $descriptions = $this->app->make(DomainRegistry::class)->switchDescriptions();
        $lines = $items->pluck('line', 'key')->all();

        return $descriptions !== [] && array_intersect_key($lines, $descriptions) == $descriptions;
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}
