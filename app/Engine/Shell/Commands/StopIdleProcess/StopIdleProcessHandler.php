<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\StopIdleProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Data\StopIdleProcessData;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Models\Process;
use Generator;

#[Handles(StopIdleProcessCommand::class)]
final readonly class StopIdleProcessHandler extends CommandHandler
{
    /**
     * Records for how long the process did nothing, which the notice of its end shows, and stops it.
     *
     * @param  StopIdleProcessCommand  $command
     * @param  Process  $process
     * @param  StopIdleProcessData  $data
     * @return Generator<int, StopProcessCommand>
     */
    public function handle(StopIdleProcessCommand $command, Process $process, StopIdleProcessData $data): Generator
    {
        $process->recordIdle($data);

        yield new StopProcessCommand($command->processId, StopReason::Idle);
    }
}
