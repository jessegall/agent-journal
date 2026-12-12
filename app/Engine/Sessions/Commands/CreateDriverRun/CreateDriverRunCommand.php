<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\CreateDriverRun;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Drivers\Contracts\Driver;

/**
 * Opens a run of an actor's program, named by the hash of the token its hooks call with.
 */
final readonly class CreateDriverRunCommand extends Command implements AuthenticatedCommand
{
    /**
     * @param  class-string<Driver>  $driver
     */
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public string $subject,
        public string $tokenHash,
        public string $driver,
    ) {}
}
