<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordHookCall;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\DriverRun;

#[Handles(RecordHookCallCommand::class)]
final readonly class RecordHookCallHandler extends CommandHandler
{
    /**
     * Records the hook call on the driver run.
     */
    public function handle(DriverRun $run, RecordHookCallCommand $command): void
    {
        $run->listen($command->call);
    }
}
