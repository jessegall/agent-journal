<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\CutOffDriverRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Ends a run whose driver or worker is gone in the middle of the turn, so its agent goes on by itself.
 *
 * @extends Command<null>
 */
final readonly class CutOffDriverRunCommand extends Command
{
    /**
     * @param  string  $actorId
     * @param  string  $runId
     * @param  Option<int>  $contextPercent  how full the driver's context was last, when it reported that
     */
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        #[Target(DriverRun::class)]
        public string $runId,
        public Option $contextPercent = new None(),
    ) {}
}
