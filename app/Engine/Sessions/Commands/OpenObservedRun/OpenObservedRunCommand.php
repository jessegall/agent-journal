<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\OpenObservedRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Resources\DriverRunResource;

/**
 * Opens the run of a native agent, or gives the one it has open.
 *
 * @extends Command<DriverRunResource>
 */
#[InternalCommand]
final readonly class OpenObservedRunCommand extends Command
{
    /**
     * @param  string  $actorId
     * @param  string  $hostRunId  the run of the driver, whose token brings the native agent's calls
     * @param  string  $recordId  the record the native agent works for
     * @param  string  $nativeKey  the key its calls carry
     */
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        public string $hostRunId,
        public string $recordId,
        public string $nativeKey,
    ) {}
}
