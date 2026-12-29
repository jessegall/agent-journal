<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Artifacts\Events\ArtifactScreensMade;
use Domain\Artifacts\Support\ScreensReport;
use Domain\Core\Agents\Contracts\AgentsApi;

/**
 * Delivers what the screens of a publish leave out to the agent that published, also when it is idle.
 */
final readonly class HandScreensLeftOut implements Job
{
    public function __construct(public ArtifactScreensMade $event) {}

    /**
     * Gives the notice to the agent at its next step, and starts the agent when it does nothing. Nothing is given when
     * every screen shows all of it.
     */
    public function handle(AgentsApi $agents, ScreensReport $report): void
    {
        foreach ($report->noticeOf($this->event) as $notice) {
            $agents->startWith($notice);
        }
    }
}
