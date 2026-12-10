<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Shell\Commands\RevokeShellPermissions\RevokeShellPermissionsCommand;
use App\Deprecated\Shell\Data\ShellPattern;
use App\Deprecated\Shell\Enums\ShellClass;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'processes.revoke-shell-permissions')]
final class RevokeShellPermissionsPageControllerRevokeShellPermissionsPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $receipt = (string) Str::ulid();
        $pattern = ShellPattern::exact('git', 'push');

        return RouteCall::as(Caller::User)
            ->payload([
                'source' => 'profile:builder',
                'classes' => ['write'],
                'patterns' => [['git',
                    'push']],
            ])
            ->reply(RevokeShellPermissionsCommand::class, $receipt)
            ->expects(RevokeShellPermissionsCommand::class, [
                'source' => 'profile:builder',
                'classes' => [ShellClass::Write],
                'patterns' => [$pattern],
            ]);
    }
}
