<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Notifications;

use App\Deprecated\Notifications\Commands\ContinueMarkingNotificationsRead\ContinueMarkingNotificationsReadCommand;
use App\Deprecated\Notifications\Commands\ContinueMarkingNotificationsRead\ContinueMarkingNotificationsReadHandler;
use App\Deprecated\Notifications\Commands\MarkNotificationsRead\MarkNotificationsReadCommand;
use App\Deprecated\Notifications\Dtos\NotificationWatermark;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(ContinueMarkingNotificationsReadCommand::class)]
final class ContinueMarkingNotificationsReadTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_saved_batch_resumes_only_through_the_requested_watermark(): void
    {
        Queue::fake();
        $limit = ContinueMarkingNotificationsReadHandler::MARK_ALL_BATCH;
        $firstPending = 'Run '.($limit + 1);
        $later = 'Run '.($limit + 2);

        $this->journal->owner()->notifyRunOutcomes('Owner', 1, $limit + 2);
        $through = $this->journal->notificationCalled($firstPending);

        $finished = $this->journal->run(
            new MarkNotificationsReadCommand(new NotificationWatermark($through->sequence)),
        )->get();
        $this->journal->assertResult(false, $finished)
            ->assertNotificationUnread($firstPending)
            ->assertUnreadNotifications('Owner', 2);

        $command = new ContinueMarkingNotificationsReadCommand($through->scope_id);

        $this->journal->assertResult(true, $this->journal->asSystem($command)->get())
            ->assertNotificationRead($firstPending)
            ->assertNotificationUnread($later)
            ->assertUnreadNotifications('Owner', 1);
        $this->journal->assertResult(true, $this->journal->asSystem($command)->get());
    }
}
