<?php

declare(strict_types=1);

namespace Tests\Deprecated\Reads\Pages;

use App\Deprecated\Http\Pages\AppContext\AppContextData;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRead;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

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
                ->missing('notificationHead')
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

    public function test_the_notification_head_comes_with_every_visit_partial_ones_included(): void
    {
        $owner = $this->journal->owner()->installProfiles()->ownerUser();

        $this->actingAs($owner)->get(route('settings.settings'))->assertInertia(
            fn (AssertableInertia $page) => $page->has('notificationHead.items')
                ->where('notificationHead.unread', 0)
                ->has('notificationHead.version')
                ->has('notificationHead.changesCursor')
                ->reloadOnly('groups', fn (AssertableInertia $reload) => $reload
                    ->where('viewer.id', $owner->id)
                    ->where('notificationHead.unread', 0)
                    ->has('notificationHead.items')
                    ->missingAll(['projects', 'drivers', 'navigation'])
                    ->etc()),
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
