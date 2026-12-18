<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AddPhaseTask;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseTask;
use Domain\Plans\Models\Plan;
use Domain\Tasks\TasksApi;

#[Handles(AddPhaseTaskCommand::class)]
final readonly class AddPhaseTaskHandler extends CommandHandler
{
    public function __construct(private TasksApi $tasks) {}

    /**
     * Adds the task to the phase.
     */
    public function handle(AddPhaseTaskCommand $command, Plan $plan, Phase $phase): PhaseTask
    {
        $task = $this->tasks->findOrFail($command->taskId);

        return $phase->addTask($plan, $task);
    }
}
