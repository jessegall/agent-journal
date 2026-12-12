<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\CreateProcess;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Drivers\ShellCall;

/**
 * Records a shell command an agent starts in a driver run.
 */
final readonly class CreateProcessCommand extends Command implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public string $runId,
        public ShellCall $call,
    ) {}
}
