<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use Domain\Integrations\Commands\DisconnectGithubAccount\DisconnectGithubAccountCommand;
use Domain\Integrations\IntegrationsDomain;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner disconnects GitHub from the Integrations page.
 */
#[TestsRoute('POST', 'integrations.github-disconnect')]
final class DisconnectGithubControllerGithubDisconnectPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(IntegrationsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)->expects(DisconnectGithubAccountCommand::class)->hiddenFrom('Member');
    }
}
