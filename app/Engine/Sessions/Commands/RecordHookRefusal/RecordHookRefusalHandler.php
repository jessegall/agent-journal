<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordHookRefusal;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;

/**
 * Records the refusal on the hook call.
 */
#[Handles(RecordHookRefusalCommand::class)]
final readonly class RecordHookRefusalHandler extends CommandHandler
{
    /**
     * Records the refusal on the hook call of the run.
     */
    public function handle(RecordHookRefusalCommand $command, DriverRun $run, DriverRunHookCall $hookCall): void
    {
        $hookCall->refuse($run, $command->reason);
    }
}
