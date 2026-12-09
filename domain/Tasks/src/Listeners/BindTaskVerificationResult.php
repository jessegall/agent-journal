<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Contracts\ResultReceiptGate;
use App\Processes\Data\SegmentProjection;
use App\Processes\Events\RunChanged;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Tasks\Commands\BindTaskVerification\BindTaskVerificationCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskVerification;
use Domain\Tasks\Resolvers\TaskResolver;
use PhpOption\Option;

/**
 * Receives a process run's committed change and, when a segment of it has a current result receipt and the run is a task
 * check not yet bound, has the journal bind that receipt through Tasks' own command. A run no check names, or a segment
 * without a receipt, binds nothing; a replay finds the check bound and changes nothing.
 */
final readonly class BindTaskVerificationResult implements Listener
{
    public const string ENTRY = 'task checks';

    /**
     * The task's check on the run that changed, when it has no result bound yet.
     *
     * @return Option<TaskVerification>
     */
    private function unboundVerificationOf(RunChanged $event): Option
    {
        $runId = $event->runId;
        $task = $this->task->resolve();
        $verification = $task->flatMap(static fn (Task $task) => $task->verificationOfProcessRun($runId));

        return $verification->filterNot(static fn (TaskVerification $found): bool => $found->isBound());
    }

    /**
     * @param  TaskResolver<Option<Task>>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(TaskResolver::ACROSS_PROJECTS, TaskResolver::CHECKED_BY_PROCESS_RUN)]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private ResultReceiptGate $receipts,
        private JournalCommandDispatcher $journal,

    ) {}

    public function handle(RunChanged $event): void
    {
        if ($this->unboundVerificationOf($event)->isEmpty()) {
            return;
        }

        foreach ($event->segments as $segment) {
            $this->bindSegment($event->runId, $segment);
        }
    }

    private function bindSegment(string $runId, SegmentProjection $segment): void
    {
        $found = $this->receipts->forSegment($runId, $segment->segmentRunId);

        if ($found->isEmpty()) {
            return;
        }

        $result = $found->get();

        $this->journal->run(self::ENTRY, new BindTaskVerificationCommand($result->runId, $result->receiptId));
    }
}
