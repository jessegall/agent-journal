<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Notifications;

use App\Messages\Events\NotificationsCancelled;
use App\Deprecated\Notifications\Commands\HideNotificationReceipts\HideNotificationReceiptsCommand;
use App\Deprecated\Processes\Queries\RunNotificationTargetQuery;
use Illuminate\Support\Facades\Event;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The recipient's receipts of the named targets are hidden, at most the limit, and its open views are notified; a
 * target without a receipt hides nothing and notifies no one.
 */
#[TestsCommand(HideNotificationReceiptsCommand::class)]
final class HideNotificationReceiptsTest extends TestCase
{
    use RefreshHookDatabase;

    private const array TABLES = [
        'notification_changes',
        'notification_receipts',
        'notification_scopes',
        'notification_occurrences',
    ];

    public function test_the_receipts_of_the_targets_are_hidden_and_the_recipient_is_notified(): void
    {
        Event::fake([NotificationsCancelled::class]);
        $this->journal->owner()->notifyRunOutcomes('Owner', 1, 3);
        $owner = $this->journal->actorCalled('Owner');

        $hidden = $this->journal->asSystem(
            new HideNotificationReceiptsCommand(recipient: $owner, targetType: RunNotificationTargetQuery::KEY, targetIds: ['1', '2'], limit: 50),
        )->get();

        $this->assertSame(2, $hidden);
        $this->assertNotNull($this->journal->notificationCalled('Run 1')->hidden_at);
        $this->assertNull($this->journal->notificationCalled('Run 3')->hidden_at);
        $this->journal->assertUnreadNotifications('Owner', 1);
        Event::assertDispatched(NotificationsCancelled::class);
    }

    public function test_a_target_without_a_receipt_hides_nothing_and_notifies_no_one(): void
    {
        Event::fake([NotificationsCancelled::class]);
        $this->journal->owner()->notifyRunOutcomes('Owner', 1, 1);
        $owner = $this->journal->actorCalled('Owner');

        $hidden = $this->journal->asSystem(
            new HideNotificationReceiptsCommand(recipient: $owner, targetType: RunNotificationTargetQuery::KEY, targetIds: ['9'], limit: 50),
        )->get();

        $this->assertSame(0, $hidden);
        Event::assertNotDispatched(NotificationsCancelled::class);
    }
}
