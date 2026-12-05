<?php

declare(strict_types=1);

namespace Tests\Commands\Notifications;

use App\Notifications\Commands\MarkTargetNotificationRead\MarkTargetNotificationReadCommand;
use App\Notifications\Dtos\NotificationTarget;
use App\Notifications\Exceptions\NotificationUnavailable;
use App\Processes\Queries\RunNotificationTargetQuery;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A user who opens what a notification points at marks that notification read; a target with no notification of the
 * user's is not there.
 */
#[TestsCommand(MarkTargetNotificationReadCommand::class)]
final class MarkTargetNotificationReadTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_notification_of_the_target_is_read_and_a_target_without_one_is_refused(): void
    {
        $this->journal->owner()->notifyRunOutcomes('Owner', 1, 2);

        $this->journal->run(new MarkTargetNotificationReadCommand(new NotificationTarget(RunNotificationTargetQuery::KEY, '2')));

        $this->journal->assertNotificationUnread('Run 1')->assertNotificationRead('Run 2')->assertRefused(
            NotificationUnavailable::class,
            fn () => $this->journal->run(new MarkTargetNotificationReadCommand(new NotificationTarget(RunNotificationTargetQuery::KEY, '9'))),
        );
    }
}
