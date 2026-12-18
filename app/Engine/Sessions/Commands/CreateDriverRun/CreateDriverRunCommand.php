<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\CreateDriverRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\InternalCommand;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Resources\DriverRunResource;

/**
 * Opens a run of an actor's program, named by the hash of the token its hooks call with.
 *
 * @extends Command<DriverRunResource>
 */
final readonly class CreateDriverRunCommand extends Command implements InternalCommand
{
    /**
     * @var Option<ProgramImageData>
     */
    public Option $programImage;

    /**
     * @param  string  $actorId
     * @param  string  $inboxId  the inbox the run works for
     * @param  string  $tokenHash
     * @param  class-string<Driver>  $driver
     * @param  Option<string>  $workingFolder  the root of the project the program works in, when it is known
     * @param  DriverRunType  $type
     * @param  Option<ProgramImageData>|null  $programImage  the image the run's container runs on; none for a run on the
     *                                                       user's machine
     * @param  Option<string>  $folderKey  what the source of the working folder calls it
     */
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        public string $inboxId,
        public string $tokenHash,
        public string $driver,
        public DriverRunType $type = DriverRunType::Turn,
        Option|null $programImage = null,
        public Option $workingFolder = new None(),
        public Option $folderKey = new None(),
    ) {
        $this->programImage = $programImage ?? None::create();
    }
}
