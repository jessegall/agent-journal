<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\UpdateProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Data\UpdateProcessData;
use App\Engine\Shell\Models\Process;

#[Handles(UpdateProcessCommand::class)]
final readonly class UpdateProcessHandler extends CommandHandler
{
    /**
     * Gives the process its new type.
     */
    public function handle(Process $process, UpdateProcessData $data): Process
    {
        $process->updateWith($data);

        return $process;
    }
}
