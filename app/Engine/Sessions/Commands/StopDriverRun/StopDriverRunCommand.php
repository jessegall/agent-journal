<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\StopDriverRun;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Enums\StoppedWork;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Requests that a run's driver stop its turn at its next hook call; refused when the turn it names is over, so a stop
 * of one turn never reaches the next.
 *
 * @extends Command<null>
 */
#[PageCommand]
final readonly class StopDriverRunCommand extends Command
{
    /**
     * @param  string  $runId
     * @param  StoppedWork  $work
     * @param  Option<string>  $turnId  the turn to stop; none for the one the run works on now
     */
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        public StoppedWork $work = StoppedWork::Ended,
        public Option $turnId = new None(),
    ) {}
}
