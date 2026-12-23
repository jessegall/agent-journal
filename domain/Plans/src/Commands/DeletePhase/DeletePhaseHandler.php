<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\DeletePhase;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Models\Phase;
use Domain\Plans\Support\PlanTaskStartChooser;

#[Handles(DeletePhaseCommand::class)]
final readonly class DeletePhaseHandler extends CommandHandler
{
    public function __construct(private PlanTaskStartChooser $starter) {}

    /**
     * Deletes the phase; its tasks leave the plan, and wait when nobody approved it.
     */
    public function handle(Phase $phase): void
    {
        $phase->root->assertIsWritten();

        $taskIds = $phase->taskIds();

        $phase->delete();

        $this->starter->leaveToChoice($phase->root->status, $taskIds);
    }
}
