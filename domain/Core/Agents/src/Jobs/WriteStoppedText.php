<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Support\ShownTextKeeper;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Delay;

/**
 * Writes what an agent in a terminal wrote until its turn was stopped as its message, once the last lines came in.
 */
#[Delay(self::DELAY_SECONDS)]
final readonly class WriteStoppedText implements Job, ShouldQueue
{
    /**
     * Longer than the terminal takes to pass on what it showed before the stop.
     */
    private const int DELAY_SECONDS = 5;

    public function __construct(public string $runId, public CarbonImmutable $stoppedAt) {}

    /**
     * Writes the text, unless the next turn began meanwhile, which had it written then. The lines that came in since go
     * into the same message, a while later when another process holds the texts now.
     */
    public function handle(ShownTextKeeper $texts, Dispatcher $jobs, DriverRunStore $runs): void
    {
        foreach ($runs->findById($this->runId) as $run) {
            if ($run->isStopRequested) {
                $texts->keep($run->origin(), new Some($this->stoppedAt));
            }

            if (! $texts->keepLastLines($run->origin(), $this->stoppedAt)) {
                $jobs->dispatch(new self($this->runId, $this->stoppedAt));
            }
        }
    }
}
