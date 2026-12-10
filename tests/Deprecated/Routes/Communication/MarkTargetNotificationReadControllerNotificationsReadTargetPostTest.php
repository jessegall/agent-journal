<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Communication;

use App\Deprecated\Notifications\Commands\MarkNotificationsRead\MarkNotificationsReadCommand;
use App\Deprecated\Notifications\Dtos\NotificationTarget;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A signed-in user marks the notifications about one record as read.
 */
#[TestsRoute('POST', 'communication.notifications.read-target')]
final class MarkTargetNotificationReadControllerNotificationsReadTargetPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $targetId = (string) Str::ulid();

        return RouteCall::as(Caller::User)
            ->payload([
                'key' => 'task',
                'id' => $targetId,
            ])
            ->reply(MarkNotificationsReadCommand::class, true)
            ->expects(MarkNotificationsReadCommand::class, [
                'selection' => new NotificationTarget('task', $targetId),
            ]);
    }
}
