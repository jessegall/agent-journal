<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\BeginCheck;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Models\Automation;

/**
 * Keeps the check reserved for the job that runs it now.
 */
#[Handles(BeginCheckCommand::class)]
final readonly class BeginCheckHandler extends CommandHandler
{
    public function handle(BeginCheckCommand $command, Automation $automation): void
    {
        $automation->beginCheck($command->attempt);
    }
}
