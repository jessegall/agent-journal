<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\DeletePhase;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Models\Phase;

#[Handles(DeletePhaseCommand::class)]
final readonly class DeletePhaseHandler extends CommandHandler
{
    /**
     * Deletes the phase.
     */
    public function handle(Phase $phase): void
    {
        $phase->root->assertIsWritten();

        $phase->delete();
    }
}
