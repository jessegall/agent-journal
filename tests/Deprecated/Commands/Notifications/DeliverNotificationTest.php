<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Notifications;

use App\Deprecated\Notifications\Commands\DeliverNotification\DeliverNotificationCommand;
use App\Deprecated\Notifications\Enums\NotificationSourceType;
use App\Deprecated\Notifications\Models\NotificationOccurrence;
use App\Deprecated\Notifications\Models\NotificationReceipt;
use App\Deprecated\Processes\Queries\RunNotificationTargetQuery;
use App\Deprecated\Support\Data\RecordIdentity;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * An occurrence gives each distinct recipient one unread receipt; delivering the same occurrence again changes nothing.
 */
#[TestsCommand(DeliverNotificationCommand::class)]
final class DeliverNotificationTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_each_distinct_recipient_gets_one_receipt_once(): void
    {
        $this->journal->owner()->idleAgent('Reader');
        $owner = $this->journal->actorCalled('Owner');
        $reader = $this->journal->actorCalled('Reader');
        $delivery = new DeliverNotificationCommand(
            source: NotificationSourceType::RunOutcome,
            occurrenceKey: 'run:1',
            target: new RecordIdentity(RunNotificationTargetQuery::KEY, '1'),
            recipients: [$owner, $reader, $owner],
        );

        $this->journal->asSystem($delivery);
        $this->journal->asSystem($delivery);

        $this->assertSame(1, NotificationOccurrence::query()->count());
        $this->assertSame(2, NotificationReceipt::query()->count());
        $this->journal->assertUnreadNotifications('Owner', 1);
    }
}
