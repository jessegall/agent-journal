<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\BindTaskVerification;

use App\Processes\Dtos\PublishedResult;
use App\Processes\Enums\ResultOutcome;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use PhpOption\Option;

/**
 * Binds a published result to the check of the task that runs on its process run, when the result is current and
 * available and such a task exists.
 *
 * @deprecated
 */
final readonly class BindTaskVerificationHandler extends TaskCommandHandler
{
    /**
     * @param  ProcessRunResolver<Option<ProcessRun>>  $run
     * @param  TaskResolver<Option<Task>>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private ProcessRunResolver $run,

        #[Optional, Lock]
        private TaskResolver $task,

    ) {}

    public function handle(BindTaskVerificationCommand $command): void
    {
        $receiptId = $command->receiptId;
        $runId = $command->runId;

        $current = $this->run->acrossActors()->acrossProjects()->byId($command->runId)->resolve()->flatMap(static fn (ProcessRun $run) => $run->currentResultOf($receiptId));
        $result = $current->filter($this->isAvailable(...));

        if ($result->isEmpty()) {
            return;
        }

        $task = $this->task->acrossProjects()->checkedByProcessRun($command->runId)->resolve();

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
