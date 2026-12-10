<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\FinishProcess;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\ShellCall;
use App\Engine\Shell\Models\Process;

/**
 * Finishes a process with what its shell command printed.
 */
final readonly class FinishProcessCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Process::class)]
        public string $processId,
        public ShellCall $call,
    ) {}
}
