<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Contracts\ResultReceiptGate;
use App\Bus\Enums\CommandEntry;
use App\Processes\Data\SegmentProjection;
use App\Processes\Events\RunChanged;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Tasks\Commands\BindTaskCheck\BindTaskCheckCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskCheck;
use Domain\Tasks\Resolvers\TaskResolver;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(Task::class, [
    new PredicateScope('acrossProjects'),
    new PredicateScope('checkedByProcessRun', new Bind('runId')),
])]

/**
 * Receives a process run's committed change and, when a segment of it has a current result receipt and the run is a task
 * check not yet bound, has the journal bind that receipt through Tasks' own command. A run no check names, or a segment
 * without a receipt, binds nothing; a replay finds the check bound and changes nothing.
 */
final readonly class BindTaskCheckResult implements Listener
{
    public const string ENTRY = 'task checks';

    /**
     * The task's check on the run that changed, when it has no result bound yet.
     *
     * @return Option<TaskCheck>
     */
    private function unboundCheckOf(RunChanged $event): Option
    {
        $runId = $event->runId;
        $task = $this->task->resolve();
        $check = $task->flatMap(static fn (Task $task) => $task->checkOfProcessRun($runId));

        return $check->filterNot(static fn (TaskCheck $found): bool => $found->isBound());
    }

    /**
     * @param  TaskResolver<Option<Task>>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private ResultReceiptGate $receipts,
        private JournalCommandDispatcher $journal,

    ) {}

    public function handle(RunChanged $event): void
    {
        if ($this->unboundCheckOf($event)->isEmpty()) {
            return;
        }

        foreach ($event->segments as $segment) {
            $this->bindSegment($segment);
        }
    }

    private function bindSegment(SegmentProjection $segment): void
    {
        $found = $this->receipts->forSegment($segment->segmentRunId);

        if ($found->isEmpty()) {
            return;
        }

        $result = $found->get();

        $this->journal->runAsJournal(
            CommandEntry::Application,
            self::ENTRY,
            new BindTaskCheckCommand($result->receiptId),
        );
    }
}
