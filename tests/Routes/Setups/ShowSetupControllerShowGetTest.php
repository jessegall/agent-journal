<?php

declare(strict_types=1);

namespace Tests\Routes\Setups;

use App\Http\Pages\Setups\WelcomePage;
use App\Setups\Commands\OfferSetups\OfferSetupsCommand;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * A setup run shows the page of the step it is at, with where the owner stands in it.
 */
#[TestsRoute('GET', 'setups.show')]
final class ShowSetupControllerShowGetTest extends GuardedRouteEntryTestCase
{
    public function test_a_new_run_shows_its_welcome_step(): void
    {
        $this->journal->owner()->asOwner(new OfferSetupsCommand());
        $run = SetupRun::query()->acrossActors()->firstOrFail();

        $address = route('setups.show', ['run' => $run->id]);
        $stepCount = count($this->journal->service(SetupCatalogue::class)->find($run->setup_key)->steps);

        $this->actingAs($this->journal->ownerUser())->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->component(WelcomePage::COMPONENT)
                ->where('cursor.runId', $run->id)
                ->where('cursor.position', 1)
                ->where('cursor.stepCount', $stepCount)
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member')->asOwner(new OfferSetupsCommand());
        $run = SetupRun::query()->acrossActors()->firstOrFail();

        return RouteCall::as(Caller::User)
            ->parameters(['run' => $run->id])
            ->hiddenFrom('Member');
    }
}
