<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Listeners;

use App\Deprecated\Bus\Attributes\Listeners\InCommandTransaction;
use App\Deprecated\Bus\Contracts\TransactionResultListener;
use App\Deprecated\Notifications\Commands\DeliverNotification\DeliverNotificationCommand;
use App\Deprecated\Notifications\Enums\NotificationSourceType;
use App\Deprecated\Processes\Events\RunOutcomeRecorded;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Queries\RunNotificationTargetQuery;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Data\RecordIdentity;
use Generator;

/**
 * Notifies the actor responsible for a run of its attempt's logical result, in the transaction that recorded it: one
 * receipt per attempt. A correction meets the attempt's own occurrence key, so the same receipt shows the corrected
 * result with its read state kept; scheduled successes, unowned failures and stops stay in the run's history.
 *
 * @deprecated
 */
#[InCommandTransaction]
final readonly class NotifyRunOutcome implements TransactionResultListener
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private ProcessRunResolver $run,

    ) {}

    /**
     * @return Generator<int, DeliverNotificationCommand, mixed, void>
     */
    public function handle(RunOutcomeRecorded $fact): Generator
    {
        $processRun = $this->run->acrossActors()->acrossProjects()->byId($fact->runId)->resolve();
        $recipients = $processRun->outcomeRecipients($fact->result);

        if (! $this->hasRecipients($recipients)) {
            return;
        }

        yield new DeliverNotificationCommand(
            source: NotificationSourceType::RunOutcome,
            occurrenceKey: "run:{$fact->attemptId}",
            target: new RecordIdentity(RunNotificationTargetQuery::KEY, $fact->runId),
            recipients: $recipients,
        );
    }

    /** @phpstan-assert-if-true !array{} $recipients */
    private function hasRecipients(mixed $recipients): bool
    {
        return $recipients !== [];
    }
}
