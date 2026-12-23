<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AddPhaseTask;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseTask;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanTaskStartChooser;
use Domain\Tasks\Contracts\TaskContract;

#[Handles(AddPhaseTaskCommand::class)]
final readonly class AddPhaseTaskHandler extends CommandHandler
{
    public function __construct(private PlanTaskStartChooser $starter) {}

    /**
     * Adds the task to the phase; once the plan is approved the journal may start it.
     */
    public function handle(AddPhaseTaskCommand $command, Plan $plan, Phase $phase, TaskContract $task): PhaseTask
    {
        $plan->assertIsWritten();

        $phaseTask = $phase->addTask($plan, $task);

        $this->starter->leaveToJournal($command->taskId);

        return $phaseTask;
    }
}
