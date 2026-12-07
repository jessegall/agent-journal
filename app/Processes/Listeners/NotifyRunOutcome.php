<?php

declare(strict_types=1);

namespace App\Processes\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Notifications\Contracts\NotificationService as NotificationServiceContract;
use App\Notifications\Dtos\NotificationTarget;
use App\Notifications\Enums\NotificationSourceType;
use App\Processes\Events\RunOutcomeRecorded;
use App\Processes\Queries\RunNotificationTargetQuery;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Notifies the actor responsible for a run of its attempt's logical result, in the transaction that recorded it: one
 * receipt per attempt. A correction meets the attempt's own occurrence key, so the same receipt shows the corrected
 * result with its read state kept; scheduled successes, unowned failures and stops stay in the run's history.
 */
#[InCommandTransaction]
final readonly class NotifyRunOutcome implements Listener
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private NotificationServiceContract $notifications,

    ) {}

    public function handle(RunOutcomeRecorded $fact): void
    {
        $processRun = $this->run->forAnyoneWithId($fact->runId)->one()->resolve();
        $recipients = $processRun->outcomeRecipients($fact->result);

        if (! $this->hasRecipients($recipients)) {
            return;
        }

        $this->notifications->deliver(
            "run:{$fact->attemptId}",
            NotificationSourceType::RunOutcome,
            new NotificationTarget(RunNotificationTargetQuery::KEY, $fact->runId),
            $recipients,
        );
    }

    /** @phpstan-assert-if-true !array{} $recipients */
    private function hasRecipients(mixed $recipients): bool
    {
        return ! ($recipients === []);
    }
}
