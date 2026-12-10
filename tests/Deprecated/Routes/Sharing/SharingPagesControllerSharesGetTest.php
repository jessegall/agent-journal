<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Sharing;

use App\Http\Pages\Shares\SharesPage;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\Sharing\FakeShareGateway;
use Tests\Support\TestActorFactory;

/**
 * The owner opens the list of shares.
 */
#[TestsRoute('GET', 'sharing.shares')]
final class SharingPagesControllerSharesGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_sends_its_filters_and_the_shares(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('sharing.shares'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(SharesPage::COMPONENT)
                ->has('filters')
                ->has('shares.items')
                ->where('shares.after', null),
        );
    }

    public function test_the_next_share_page_reads_only_the_list(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $configuration = $this->journal->gatewayRevision(FakeShareGateway::settings());
        $journal->shareForADay('First', TestActorFactory::record('binders.binder', 1), $configuration)
            ->shareForADay('Second', TestActorFactory::record('binders.binder', 2), $configuration);
        $first = $journal->shareCalled('First');
        $second = $journal->shareCalled('Second');

        $this->actingAs($journal->ownerUser())
            ->get(route('sharing.shares', ['after' => $second->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->reloadOnly(
                'shares',
                fn (AssertableInertia $later) => $later->has('shares.items', 1)
                    ->where('shares.items.0.id', $first->id)
                    ->missing('filters')
                    ->etc(),
            )->etc());
    }

    public function test_a_bad_cursor_is_refused(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('sharing.shares', ['after' => 'invalid']))
            ->assertSessionHasErrors('after');
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
