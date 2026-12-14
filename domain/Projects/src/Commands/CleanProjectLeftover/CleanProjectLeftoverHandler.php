<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CleanProjectLeftover;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\ProjectLeftover;

#[Handles(CleanProjectLeftoverCommand::class)]
final readonly class CleanProjectLeftoverHandler extends CommandHandler
{
    /**
     * What is left of the deleted project, now cleaned up.
     */
    public function handle(ProjectLeftover $deleted): ProjectLeftover
    {
        $deleted->markCleaned();

        return $deleted;
    }
}
