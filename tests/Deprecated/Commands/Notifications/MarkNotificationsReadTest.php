<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Notifications;

use App\Deprecated\Notifications\Commands\MarkNotificationsRead\MarkNotificationsReadCommand;
use App\Deprecated\Notifications\Dtos\NotificationReceiptReference;
use App\Deprecated\Notifications\Dtos\NotificationTarget;
use App\Deprecated\Notifications\Dtos\NotificationWatermark;
use App\Deprecated\Notifications\Exceptions\NotificationUnavailable;
use App\Deprecated\Notifications\Models\NotificationReceipt;
use App\Deprecated\Processes\Queries\RunNotificationTargetQuery;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * One receipt, the receipt of one target, or every receipt up to the last one seen is marked read; a receipt of
 * someone else is not there, a target without one is refused, and later receipts stay unread.
 */
#[TestsCommand(MarkNotificationsReadCommand::class)]
final class MarkNotificationsReadTest extends TestCase
{
    use RefreshHookDatabase;

    private const array TABLES = [
        'notification_changes',
        'notification_receipts',
        'notification_scopes',
        'notification_occurrences',
    ];

    public function test_one_notification_is_read_and_the_others_stay_unread(): void
    {
        $this->journal->owner()->notifyRunOutcomes('Owner', 1, 2);

        $this->journal->run(
            new MarkNotificationsReadCommand(
                new NotificationReceiptReference($this->journal->notificationCalled('Run 1')->id),
            ),
        );

        $this->journal->assertNotificationRead('Run 1')->assertNotificationUnread('Run 2');
    }

    public function test_a_notification_of_someone_else_is_not_there(): void
    {
        $this->journal->owner()->user('Guest')->notifyRunOutcomes('Guest', 1, 1);
        $guestReceipt = $this->journal->notificationCalled('Run 1')->id;

        $this->journal->assertRefused(
            NotificationUnavailable::class,
            fn () => $this->journal->run(
                new MarkNotificationsReadCommand(new NotificationReceiptReference($guestReceipt)),
            ),
        )->assertNotificationUnread('Run 1');
    }

    public function test_marking_a_receipt_read_twice_lowers_the_count_once(): void
    {
        $this->journal->owner()->notifyRunOutcomes('Owner', 1, 2);
        $command = new MarkNotificationsReadCommand(
            new NotificationReceiptReference($this->journal->notificationCalled('Run 2')->id),
        );

        $this->journal->run($command);
        $this->journal->run($command);

        $this->journal->assertNotificationRead('Run 2')->assertNotificationUnread('Run 1');
        $this->assertSame(1, NotificationReceipt::query()->withoutGlobalScopes()->whereNull('read_at')->count());
    }

    public function test_the_notification_of_the_target_is_read_and_a_target_without_one_is_refused(): void
    {
        $this->journal->owner()->notifyRunOutcomes('Owner', 1, 2);

        $this->journal->run(
            new MarkNotificationsReadCommand(new NotificationTarget(RunNotificationTargetQuery::KEY, '2')),
        );

        $this->journal->assertNotificationUnread('Run 1')->assertNotificationRead('Run 2')->assertRefused(
            NotificationUnavailable::class,
            fn () => $this->journal->run(
                new MarkNotificationsReadCommand(new NotificationTarget(RunNotificationTargetQuery::KEY, '9')),
            ),
        );
    }

    public function test_notifications_up_to_the_last_seen_are_read_and_later_ones_stay_unread(): void
    {
        $this->journal->owner()->notifyRunOutcomes('Owner', 1, 3);

        $finished = $this->journal->run(
            new MarkNotificationsReadCommand(
                new NotificationWatermark($this->journal->notificationCalled('Run 2')->sequence),
            ),
        )->get();

        $this->journal->assertResult(true, $finished)
            ->assertNotificationRead('Run 1')
            ->assertNotificationRead('Run 2')
            ->assertNotificationUnread('Run 3')
            ->assertUnreadNotifications('Owner', 1);
    }
}
