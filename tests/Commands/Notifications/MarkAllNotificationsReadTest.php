<?php

declare(strict_types=1);

namespace Tests\Commands\Notifications;

use App\Notifications\Commands\MarkAllNotificationsRead\MarkAllNotificationsReadCommand;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A user marks every notification read up to the one they saw last, and says whether that finished it; later
 * notifications stay unread.
 */
#[TestsCommand(MarkAllNotificationsReadCommand::class)]
final class MarkAllNotificationsReadTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_notifications_up_to_the_last_seen_are_read_and_later_ones_stay_unread(): void
    {
        $this->journal->owner()->notifyRunOutcomes('Owner', 1, 3);

        $finished = $this->journal->run(
            new MarkAllNotificationsReadCommand($this->journal->notificationCalled('Run 2')->sequence),
        )->get();

        $this->journal->assertResult(true, $finished)
            ->assertNotificationRead('Run 1')
            ->assertNotificationRead('Run 2')
            ->assertNotificationUnread('Run 3')
            ->assertUnreadNotifications('Owner', 1);
    }
}
