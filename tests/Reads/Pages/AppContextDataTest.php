<?php

declare(strict_types=1);

namespace Tests\Reads\Pages;

use App\Http\Pages\AppContext\AppContextData;
use Inertia\Testing\AssertableInertia;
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

    public function test_every_visit_of_a_signed_in_viewer_brings_its_newest_notifications(): void
    {
        $owner = $this->journal->owner()->installProfiles()->ownerUser();

        $this->actingAs($owner)->get(route('settings.settings'))->assertInertia(
            fn (AssertableInertia $page) => $page->has('notifications.items')
                ->has('notifications.unread')
                ->reloadOnly('groups', fn (AssertableInertia $reload) => $reload->has('notifications.items')),
        );
    }
}
