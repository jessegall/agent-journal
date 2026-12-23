<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\CloseWorkScope;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\WorkScope;

#[Handles(CloseWorkScopeCommand::class)]
final readonly class CloseWorkScopeHandler extends CommandHandler
{
    /**
     * Closes the period of work.
     */
    public function handle(WorkScope $workScope): void
    {
        $workScope->close();
    }
}
