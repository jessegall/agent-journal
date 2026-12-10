<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Communication;

use App\Notifications\Commands\MarkNotificationsRead\MarkNotificationsReadCommand;
use App\Notifications\Dtos\NotificationTarget;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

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
