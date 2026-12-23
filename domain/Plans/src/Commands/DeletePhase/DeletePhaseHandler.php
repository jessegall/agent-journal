<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\DeletePhase;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Models\Phase;
use Domain\Plans\Support\PlanTaskStarts;

#[Handles(DeletePhaseCommand::class)]
final readonly class DeletePhaseHandler extends CommandHandler
{
    public function __construct(private PlanTaskStarts $starts) {}

    /**
     * Deletes the phase; its tasks leave the plan, and wait when nobody approved it.
     */
    public function handle(Phase $phase): void
    {
        $phase->root->assertIsWritten();

        $taskIds = $phase->taskIds();

        $phase->delete();

        $this->starts->leaveToChoice($phase->root->status, $taskIds);
    }
}
