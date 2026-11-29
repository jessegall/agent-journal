<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Projects\Commands\RetryProjectImport\RetryProjectImportCommand;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner tries a failed import again.
 */
#[TestsRoute('POST', 'connections.imports.retry')]
final class ImportsRetryPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $import = strtolower((string) Str::ulid());

        return RouteCall::as(Caller::User)
            ->parameters([
                'import' => $import,
            ])
            ->reply(RetryProjectImportCommand::class, null)
            ->expects(RetryProjectImportCommand::class, [
                'importId' => $import,
            ]);
    }
}
