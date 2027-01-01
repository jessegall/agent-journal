<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\StopProcess;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Resources\ProcessResource;

/**
 * Stops a background process that still runs.
 *
 * @extends Command<ProcessResource>
 */
#[PageCommand]
final readonly class StopProcessCommand extends Command
{
    /**
     * @param  string  $processId
     * @param  StopReason  $reason
     * @param  Option<string>  $output  what it printed, when its driver reports that with the stop
     * @param  bool  $isAskedByAgent  whether the agent asked its own driver for this stop
     */
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
        public StopReason $reason = StopReason::Requested,
        public Option $output = new None(),
        public bool $isAskedByAgent = false,
    ) {}
}
