<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\BeginCheck;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Models\Automation;

#[Handles(BeginCheckCommand::class)]
final readonly class BeginCheckHandler extends CommandHandler
{
    /**
     * Keeps the check reserved for the job that runs it now.
     */
    public function handle(BeginCheckCommand $command, Automation $automation): bool
    {
        return $automation->check_attempt->select($command->attempt)->isDefined() && $automation->beginCheck();
    }
}
