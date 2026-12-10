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
    public function handle(Plan $plan, Phase $phase, AddPhaseTaskCommand $command): PhaseTask
    {
        return $phase->addTask($plan, $command->taskId);
    }
}
