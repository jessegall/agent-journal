<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Notifications;

use App\Deprecated\Notifications\Commands\ContinueMarkingNotificationsRead\ContinueMarkingNotificationsReadHandler;
use App\Deprecated\Notifications\Commands\MarkNotificationsRead\MarkNotificationsReadCommand;
use App\Deprecated\Notifications\Commands\ResumeMarkingNotificationsRead\ResumeMarkingNotificationsReadCommand;
use App\Deprecated\Notifications\Dtos\NotificationWatermark;
use App\Deprecated\Notifications\Jobs\ContinueMarkingNotificationsRead;
use Closure;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(ResumeMarkingNotificationsReadCommand::class)]
final class ResumeMarkingNotificationsReadTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_waiting_mark_all_gets_its_next_batch_queued(): void
    {
        Queue::fake();
        $limit = ContinueMarkingNotificationsReadHandler::MARK_ALL_BATCH;
        $this->journal->owner()->notifyRunOutcomes('Owner', 1, $limit + 1);
        $last = $this->journal->notificationCalled('Run '.($limit + 1));
        $this->journal->run(new MarkNotificationsReadCommand(new NotificationWatermark($last->sequence)));
        Queue::fake();

        $this->journal->asSystem(new ResumeMarkingNotificationsReadCommand());

        Queue::assertPushed(ContinueMarkingNotificationsRead::class, self::forScope($last->scope_id));
    }

    public function test_nothing_is_queued_while_no_mark_all_waits(): void
    {
        $this->journal->owner()->notifyRunOutcomes('Owner', 1, 2);
        Queue::fake();

        $this->journal->asSystem(new ResumeMarkingNotificationsReadCommand());

        Queue::assertNothingPushed();
    }

    private static function forScope(string $scopeId): Closure
    {
        return static fn (ContinueMarkingNotificationsRead $job): bool => $job->scopeId === $scopeId;
    }
}
