<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\KeepProgram;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Machines\Models\MachineProgram;

/**
 * Keeps the verified release.
 */
#[Handles(KeepProgramCommand::class)]
final readonly class KeepProgramHandler extends CommandHandler
{
    /**
     * Writes the digests of the release.
     */
    public function handle(KeepProgramCommand $command): void
    {
        MachineProgram::keep($command->version, $command->listDigest, $command->digests);
    }
}
