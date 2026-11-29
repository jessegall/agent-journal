<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Projects\Commands\ImportPrivateProject\ImportPrivateProjectCommand;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner loads a repository through one of their connected accounts; the id of the import is flashed back.
 */
#[TestsRoute('POST', 'connections.imports.private')]
final class ImportsPrivatePostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $requestId = strtolower((string) Str::ulid());

        return RouteCall::as(Caller::User)
            ->payload(['requestId' => $requestId, 'repository' => 'https://gitlab.com/acme/shop.git', 'integrationAccountId' => '01jq3x5v7z9b2d4f6h8k0m2n4p'])
            ->reply(ImportPrivateProjectCommand::class, '01JIMPORT00000000000000001')
            ->expects(ImportPrivateProjectCommand::class, [
                'requestKey' => $requestId,
                'repository' => 'https://gitlab.com/acme/shop.git',
                'accountId' => '01jq3x5v7z9b2d4f6h8k0m2n4p',
            ]);
    }
}
