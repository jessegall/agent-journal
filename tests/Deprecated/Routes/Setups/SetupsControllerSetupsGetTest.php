<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Setups;

use App\Deprecated\Http\Pages\ListPage\Enums\ItemMark;
use App\Deprecated\Http\Pages\Setups\SetupsPage;
use App\Deprecated\Setups\Commands\EnterSetups\EnterSetupsCommand;
use App\Deprecated\Setups\Data\SetupEntryData;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * Settings › Setups offers the owner every setup, then lists where each stands.
 */
#[TestsRoute('GET', 'settings.setups')]
final class SetupsControllerSetupsGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_list_shows_the_offered_welcome_setup_with_its_menu(): void
    {
        $this->journal->owner();

        $this->actingAs($this->journal->ownerUser())->get(route(SetupsPage::ROUTE))->assertInertia(
            fn (AssertableInertia $page) => $page->component(SetupsPage::COMPONENT)
                ->has('results.items', 1)
                ->has('results.items.0.contextMenu')
                ->where('results.items.0.mark', ItemMark::Busy->value)
                ->where('results.items.0.icon', null)
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->expects(EnterSetupsCommand::class)
            ->reply(EnterSetupsCommand::class, new SetupEntryData([]))
            ->hiddenFrom('Member');
    }
}
