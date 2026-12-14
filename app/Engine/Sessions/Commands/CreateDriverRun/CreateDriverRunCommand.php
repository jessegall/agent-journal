<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\CreateDriverRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Sessions\Enums\DriverRunType;
use PhpOption\Option;

/**
 * Opens a run of an actor's program, named by the hash of the token its hooks call with.
 */
final readonly class CreateDriverRunCommand extends Command
{
    /**
     * @param  string  $actorId
     * @param  string  $subject
     * @param  string  $tokenHash
     * @param  class-string<Driver>  $driver
     * @param  Option<string>  $workingFolder  the root of the project the program works in, when it is known
     * @param  DriverRunType  $type
     */
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        public string $subject,
        public string $tokenHash,
        public string $driver,
        public Option $workingFolder,
        public DriverRunType $type = DriverRunType::Turn,
    ) {}
}
