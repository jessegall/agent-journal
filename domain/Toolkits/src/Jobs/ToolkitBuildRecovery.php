<?php

declare(strict_types=1);

namespace Domain\Toolkits\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Toolkits\Commands\ResumeToolkitBuild\ResumeToolkitBuildCommand;
use Domain\Toolkits\Commands\RetakeToolkitBuild\RetakeToolkitBuildCommand;
use Domain\Toolkits\Images\UsedToolkitImages;
use Domain\Toolkits\Models\ToolkitBuild;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Picks up, once a minute, the builds nobody works on any more and the interrupted ones an image in use still needs;
 * the oldest first, a page at a time.
 */
#[RunEvery(1)]
#[Queue('long'), Connection('long')]
final class ToolkitBuildRecovery implements BusMessage, ShouldQueue
{
    private const int PAGE_SIZE = 50;

    /**
     * The most interrupted builds looked at in one round.
     */
    private const int INTERRUPTED_PAGE_SIZE = 10;

    /**
     * After how many seconds an image that still has no seal is queued for it again.
     */
    private const int SEAL_AGAIN_SECONDS = 3600;

    /**
     * Resumes each build that waits too long for a worker, or whose worker is gone or had its time, has each image
     * without a seal get one, and takes up the interrupted ones that are needed.
     */
    public function handle(CommandBus $commands, UsedToolkitImages $used, Dispatcher $jobs, Repository $cache): void
    {
        foreach ($used->unsealedNeeded(self::PAGE_SIZE) as $build) {
            if ($cache->add("toolkits.builds.{$build->id}.seal_queued", true, self::SEAL_AGAIN_SECONDS)) {
                $jobs->dispatch(new SealToolkitImage($build->id));
            }
        }

        foreach (ToolkitBuild::query()->withoutWorkerAt(now())->limit(self::PAGE_SIZE)->get() as $build) {
            $commands->dispatch(new ResumeToolkitBuildCommand($build->id));
        }

        $interrupted = ToolkitBuild::query()->retakeable()->newestFirst()->limit(self::INTERRUPTED_PAGE_SIZE);
        $interruptedIds = $interrupted->pluck('id')->values()->all();

        if ($interruptedIds === []) {
            return;
        }

        foreach ($used->neededOf($interruptedIds) as $buildId) {
            $commands->dispatch(new RetakeToolkitBuildCommand($buildId));
        }
    }
}
