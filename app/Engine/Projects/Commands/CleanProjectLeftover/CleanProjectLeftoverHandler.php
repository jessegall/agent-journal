<?php

declare(strict_types=1);

namespace App\Engine\Projects\Commands\CleanProjectLeftover;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Projects\Models\ProjectLeftover;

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
