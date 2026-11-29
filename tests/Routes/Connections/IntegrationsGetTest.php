<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Connections\IntegrationsEnabledCheck;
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

    protected function arrange(TestJournal $journal): RouteCall
    {
        config(['journal.integrations.enabled' => true]);
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->hiddenFrom('Member');
    }
}
