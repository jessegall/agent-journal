<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Shell\Commands\CancelShellRequest\CancelShellRequestCommand;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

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
