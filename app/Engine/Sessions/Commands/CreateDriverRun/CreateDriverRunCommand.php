<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\CreateDriverRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Sessions\Enums\DriverRunType;

/**
 * Opens a run of an actor's program, named by the hash of the token its hooks call with.
 */
final readonly class CreateDriverRunCommand extends Command
{
    /**
     * @param  class-string<Driver>  $driver
     */
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        public string $subject,
        public string $tokenHash,
        public string $driver,
        public DriverRunType $type = DriverRunType::Turn,
    ) {}
}
