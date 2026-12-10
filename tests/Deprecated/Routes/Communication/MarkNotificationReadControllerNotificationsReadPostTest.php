<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Communication;

use App\Deprecated\Notifications\Commands\MarkNotificationsRead\MarkNotificationsReadCommand;
use App\Deprecated\Notifications\Dtos\NotificationReceiptReference;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A signed-in user marks one notification as read.
 */
#[TestsRoute('POST', 'communication.notifications.read')]
final class MarkNotificationReadControllerNotificationsReadPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $receiptId = (string) Str::ulid();

        return RouteCall::as(Caller::User)
            ->payload([
                'receiptId' => $receiptId,
            ])
            ->reply(MarkNotificationsReadCommand::class, true)
            ->expects(MarkNotificationsReadCommand::class, [
                'selection' => new NotificationReceiptReference($receiptId),
            ]);
    }
}
