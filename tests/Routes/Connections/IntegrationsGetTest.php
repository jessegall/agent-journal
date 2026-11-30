<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Connections\IntegrationsEnabledCheck;
use App\Http\Controllers\Connections\IntegrationsController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The operator opens the Integrations page once integrations are switched on; while they are off, nobody sees it.
 */
#[TestsRoute('GET', 'connections.integrations')]
final class IntegrationsGetTest extends GuardedRouteEntryTestCase
{
    public function test_while_integrations_are_off_even_the_operator_does_not_see_the_page(): void
    {
        config(['journal.integrations.enabled' => false]);
        $this->journal->owner();
        $owner = $this->journal->ownerUser();

        $this->assertFalse($this->app->make(IntegrationsEnabledCheck::class)->allows($owner));
    }

    public function test_the_page_sends_the_service_asked_for_and_the_catalogue(): void
    {
        config(['journal.integrations.enabled' => true]);
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('connections.integrations', ['service' => 'github']))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(IntegrationsController::PAGE)
                ->where('service', 'github')
                ->has('catalogue.services')
                ->has('catalogue.accounts.rows')
                ->has('catalogue.attempts'));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        config(['journal.integrations.enabled' => true]);
        $journal->owner()->installProfiles()->user('Member');

        return RouteCall::as(Caller::User)
            ->hiddenFrom('Member');
    }
}
