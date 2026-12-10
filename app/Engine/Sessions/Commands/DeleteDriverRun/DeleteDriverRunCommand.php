<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\DeleteDriverRun;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Closes a run; its token names nothing after.
 */
final readonly class DeleteDriverRunCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(DriverRun::class)]
        public string $runId,
    ) {}
}
