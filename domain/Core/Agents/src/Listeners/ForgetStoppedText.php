<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\DriverRunEnded;
use Domain\Core\Agents\Support\ShownTextKeeper;

/**
 * Keeps what a stopped turn wrote until its driver was gone as the agent's message, and then has the pages let go of the
 * words they showed while it wrote.
 */
final readonly class ForgetStoppedText
{
    public function __construct(
        private DriverRunStore $runs,
        private ShownTextKeeper $shown,
        private RunTextLog $texts,
    ) {}

    /**
     * Writes and then forgets the texts of a run that ended because it was stopped.
     */
    public function handle(DriverRunEnded $ended): void
    {
        $origin = new RunOrigin($ended->runId, $ended->actorId, $ended->subject);

        if (! $this->runs->exists(DriverRunFilters::ofOrigin($origin)->unstopped())) {
            $this->shown->keep($origin);

            $this->texts->clear($origin);
        }
    }
}
