<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AddPhaseTask;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseTask;
use Domain\Plans\Models\Plan;

#[Handles(AddPhaseTaskCommand::class)]
final readonly class AddPhaseTaskHandler extends CommandHandler
{
    /**
     * Adds the task to the phase.
     */
    public function handle(AddPhaseTaskCommand $command, Plan $plan, Phase $phase): PhaseTask
    {
        return $phase->addTask($plan, $command->taskId);
    }
}
