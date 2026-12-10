<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Notifications;

use App\Deprecated\Notifications\Commands\ChangeNotificationReceipt\ChangeNotificationReceiptCommand;
use App\Deprecated\Notifications\Enums\ReceiptChange;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(ChangeNotificationReceiptCommand::class)]
final class ChangeNotificationReceiptTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_marking_a_receipt_read_takes_it_off_the_unread_count_once(): void
    {
        $this->journal->owner()->notifyRunOutcomes('Owner', 1, 2);
        $receipt = $this->journal->notificationCalled('Run 1');
        $command = new ChangeNotificationReceiptCommand($receipt->scope_id, $receipt->id, ReceiptChange::MarkRead);

        $this->journal->asSystem($command);
        $this->journal->asSystem($command);

        $this->journal->assertNotificationRead('Run 1')
            ->assertNotificationUnread('Run 2')
            ->assertUnreadNotifications('Owner', 1);
    }

    public function test_hiding_an_unread_receipt_takes_it_off_the_unread_count(): void
    {
        $this->journal->owner()->notifyRunOutcomes('Owner', 1, 2);
        $receipt = $this->journal->notificationCalled('Run 2');

        $this->journal->asSystem(new ChangeNotificationReceiptCommand($receipt->scope_id, $receipt->id, ReceiptChange::Hide));

        $this->journal->assertUnreadNotifications('Owner', 1);
        $this->assertNotNull($this->journal->notificationCalled('Run 2')->hidden_at);
    }
}
