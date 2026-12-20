<?php

declare(strict_types=1);

namespace Domain\Toolkits\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Toolkits\Commands\ResumeToolkitBuild\ResumeToolkitBuildCommand;
use Domain\Toolkits\Models\ToolkitBuild;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Picks up, once a minute, the builds nobody works on any more, such as after a worker crashed or the queue lost its
 * job; the oldest first, a page at a time.
 */
#[RunEvery(1)]
final class ToolkitBuildRecovery implements BusMessage, ShouldQueue
{
    /**
     * The page size.
     */
    private const int PAGE_SIZE = 50;

    /**
     * Resumes each build that waits too long for a worker or whose worker's time ran out.
     */
    public function handle(CommandBus $commands): void
    {
        foreach (ToolkitBuild::query()->withoutWorkerAt(now())->limit(self::PAGE_SIZE)->get() as $build) {
            $commands->dispatch(new ResumeToolkitBuildCommand($build->id));
        }
    }
}
