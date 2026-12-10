<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Integrations\Commands\ImportGithubRepository\ImportGithubRepositoryCommand;
use Domain\Integrations\IntegrationsDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'integrations.github-imports')]
final class ImportGithubRepositoryControllerGithubImportsPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(IntegrationsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->payload(['repositoryId' => '9000', 'fullName' => 'octo-owner/shop'])
            ->expects(ImportGithubRepositoryCommand::class, ['repositoryId' => '9000', 'fullName' => 'octo-owner/shop'])
            ->reply(ImportGithubRepositoryCommand::class, new RecordIdentity('integrations.github-import', '01m8xmc94dngz5f91jwfys3r3n'))
            ->hiddenFrom('Member');
    }
}
