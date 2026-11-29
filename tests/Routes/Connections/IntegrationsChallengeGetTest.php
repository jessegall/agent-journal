<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Connections\Integrations\Commands\PassIntegrationChallenge\PassIntegrationChallengeCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner's tab passes a Connect's challenge with its one-use code and is sent on to the callback origin.
 */
#[TestsRoute('GET', 'connections.integrations.challenge')]
final class IntegrationsChallengeGetTest extends GuardedRouteEntryTestCase
{
    private const string CODE = 'Kq3vX9bT2mN7pR4sW8yZ1cF6hJ0dL5gA3eU9iO2tYxM';

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User)
            ->parameters(['code' => self::CODE])
            ->reply(PassIntegrationChallengeCommand::class, 'https://callbacks.example/integrations/callback/continue/next')
            ->expects(PassIntegrationChallengeCommand::class, ['code' => self::CODE]);
    }
}
