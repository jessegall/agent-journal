<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\BindTaskVerification;

use App\Processes\Dtos\PublishedResult;
use App\Processes\Enums\ResultOutcome;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use PhpOption\Option;

/**
 * Binds a published result to the check of the task that runs on its process run, when the result is current and
 * available and such a task exists.
 */
final readonly class BindTaskVerificationHandler extends TaskCommandHandler
{
    /**
     * @param  ProcessRunResolver<Option<ProcessRun>>  $run
     * @param  TaskResolver<Option<Task>>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

        #[Optional, Lock, Scoped(TaskResolver::ACROSS_PROJECTS, TaskResolver::CHECKED_BY_PROCESS_RUN)]
        private TaskResolver $task,

    ) {}

    public function handle(BindTaskVerificationCommand $command): void
    {
        $receiptId = $command->receiptId;
        $runId = $command->runId;

        $current = $this->run->resolve()->flatMap(static fn (ProcessRun $run) => $run->currentResultOf($receiptId));
        $result = $current->filter($this->isAvailable(...));

        if ($result->isEmpty()) {
            return;
        }

        $task = $this->task->resolve();

        $verification = $task->flatMap(static fn (Task $found) => $found->verificationOfProcessRun($runId));

        if ($verification->isEmpty()) {
            return;
        }

        $verification->get()->bind($result->get());
    }

    private function isAvailable(PublishedResult $result): bool
    {
        return $result->outcome !== ResultOutcome::Unavailable;
    }
}
