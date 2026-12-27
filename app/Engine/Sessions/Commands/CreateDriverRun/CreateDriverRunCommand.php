<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\CreateDriverRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Resources\DriverRunResource;

/**
 * Opens a run of an actor's driver, named by the hash of the token its hooks call with.
 *
 * @extends Command<DriverRunResource>
 */
#[InternalCommand]
final readonly class CreateDriverRunCommand extends Command
{
    /**
     * @param  string  $actorId
     * @param  string  $recordId  the record the run works for
     * @param  string  $tokenHash
     * @param  class-string<Driver>  $driver
     * @param  Option<string>  $workingFolder  the root of the project the driver works in, when it is known
     * @param  DriverRunType  $type
     * @param  Option<DriverImageData>  $driverImage  the image the run's container runs on; none for a run on the user's
     *                                                machine
     * @param  Option<string>  $folderKey  what the source of the working folder calls it
     * @param  list<string>  $addedSubjects  what the turn counts for beside the record, from its start
     * @param  Option<string>  $executionHost  the id that separates the host's queue when one is known
     */
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        public string $recordId,
        public string $tokenHash,
        public string $driver,
        public DriverRunType $type = DriverRunType::Turn,
        public Option $driverImage = new None(),
        public Option $workingFolder = new None(),
        public Option $folderKey = new None(),
        public array $addedSubjects = [],
        public Option $executionHost = new None(),
    ) {}
}
