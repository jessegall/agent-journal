<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Projects\Commands\ImportProject\ImportProjectCommand;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner loads a public Git repository into a hosted project; the id of the import is flashed back.
 */
#[TestsRoute('POST', 'connections.imports.store')]
final class ImportsStorePostTest extends GuardedRouteEntryTestCase
{
    public function test_an_address_that_is_not_https_does_not_validate(): void
    {
        $this->journal->owner();

        $this->journal->route('POST', 'connections.imports.store', payload: [
            'requestId' => strtolower((string) Str::ulid()),
            'repository' => 'git@github.com:acme/shop.git',
        ])->assertSessionHasErrors('repository');
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $requestId = strtolower((string) Str::ulid());

        return RouteCall::as(Caller::User)
            ->payload([
                'requestId' => $requestId,
                'repository' => ' https://github.com/acme/shop.git ',
            ])
            ->reply(ImportProjectCommand::class, '01JIMPORT00000000000000001')
            ->expects(ImportProjectCommand::class, [
                'requestKey' => $requestId,
                'repository' => 'https://github.com/acme/shop.git',
            ]);
    }
}
