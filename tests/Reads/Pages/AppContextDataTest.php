<?php

declare(strict_types=1);

namespace Tests\Reads\Pages;

use App\Http\Pages\AppContext\AppContextData;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\Entries\Attributes\TestsRead;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * What every page receives beside its own page object, by who views it: a guest the installation and no navigation,
 * the owner its own viewer and the navigation.
 */
#[TestsRead(AppContextData::class)]
final class AppContextDataTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_guest_sees_the_installation_and_no_navigation(): void
    {
        // A journal with no account sends a guest to make the first one; with an owner, the sign-in page shows.
        $this->journal->owner()->asGuest();

        $this->get(route('login'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('viewer.type', 'guest')
                ->has('installation.version')
                ->missing('navigation')
                ->missing('notifications')
                ->etc(),
        );
    }

    public function test_the_owner_sees_itself_and_the_navigation(): void
    {
        $owner = $this->journal->owner()->installProfiles()->ownerUser();

        $this->actingAs($owner)->get(route('settings.settings'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('viewer.type', 'owner')
                ->where('viewer.id', $owner->id)
                ->has('navigation')
                ->etc(),
        );
    }

    public function test_notifications_are_read_only_when_requested_on_a_partial_visit(): void
    {
        $owner = $this->journal->owner()->installProfiles()->ownerUser();

        $this->actingAs($owner)->get(route('settings.settings'))->assertInertia(
            fn (AssertableInertia $page) => $page->has('notifications.items')
                ->has('notifications.unread')
                ->reloadOnly('groups', fn (AssertableInertia $reload) => $reload
                    ->where('viewer.id', $owner->id)
                    ->missing('notifications')
                    ->etc())
                ->reloadOnly('notifications', fn (AssertableInertia $reload) => $reload
                    ->has('notifications.items')
                    ->missingAll(['groups', 'projects', 'drivers', 'navigation'])
                    ->etc()),
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
