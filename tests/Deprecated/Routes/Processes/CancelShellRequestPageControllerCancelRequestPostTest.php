<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Shell\Commands\CancelShellRequest\CancelShellRequestCommand;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'processes.cancel-request')]
final class CancelShellRequestPageControllerCancelRequestPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $request = (string) Str::ulid();

        return RouteCall::as(Caller::User)
            ->parameters(['request' => $request])
            ->reply(CancelShellRequestCommand::class, $request)
            ->expects(CancelShellRequestCommand::class, ['requestId' => $request]);
    }
}
