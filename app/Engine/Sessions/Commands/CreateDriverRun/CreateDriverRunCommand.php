<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\CreateDriverRun;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;

/**
 * Opens a run of an actor's program, named by the hash of the token its hooks call with.
 */
final readonly class CreateDriverRunCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        public string $subject,
        public string $tokenHash,
        public string $driver,
    ) {}
}
