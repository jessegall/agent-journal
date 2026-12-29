<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\EndDriverRun;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Ends a run: its token names nothing after, and its hook calls stay.
 *
 * @extends Command<null>
 */
final readonly class EndDriverRunCommand extends Command
{
    /**
     * @param  string  $runId
     * @param  bool  $hasFailed  whether the turn ended as failed
     * @param  Option<int>  $contextPercent  how full the driver's context was at the end, when it reported that
     */
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        public bool $hasFailed = false,
        public Option $contextPercent = new None(),
    ) {}
}
