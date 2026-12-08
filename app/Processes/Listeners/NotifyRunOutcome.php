<?php

declare(strict_types=1);

namespace App\Processes\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\TransactionResultListener;
use App\Notifications\Commands\DeliverNotification\DeliverNotificationCommand;
use App\Notifications\Enums\NotificationSourceType;
use App\Processes\Events\RunOutcomeRecorded;
use App\Processes\Models\ProcessRun;
use App\Processes\Queries\RunNotificationTargetQuery;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Scoped;
use Generator;

/**
 * Notifies the actor responsible for a run of its attempt's logical result, in the transaction that recorded it: one
 * receipt per attempt. A correction meets the attempt's own occurrence key, so the same receipt shows the corrected
 * result with its read state kept; scheduled successes, unowned failures and stops stay in the run's history.
 */
#[InCommandTransaction]
final readonly class NotifyRunOutcome implements TransactionResultListener
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('runId'), Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

    ) {}

    /**
     * @return Generator<int, DeliverNotificationCommand, mixed, void>
     */
    public function handle(RunOutcomeRecorded $fact): Generator
    {
        $processRun = $this->run->resolve();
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
