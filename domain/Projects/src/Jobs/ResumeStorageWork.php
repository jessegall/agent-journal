<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLeftover;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Queues the job of every running operation, the check of every volume that waits for one although making it failed, and
 * the clean-up of every deleted project that left something behind.
 */
#[RunEvery(1)]
final class ResumeStorageWork implements BusMessage, ShouldQueue
{
    /**
     * The most rows taken in one round; the rest follows the next round.
     */
    private const int ROUND_LIMIT = 50;

    /**
     * Queues the jobs of the operations that were still running, for one round of projects.
     */
    public function handle(Dispatcher $jobs): void
    {
        $projects = Project::query()
            ->havingRunningOperations()
            ->leastRecentlyTriedFirst()
            ->limit(self::ROUND_LIMIT)
            ->get();

        foreach ($projects->load('runningOperations') as $project) {
            foreach ($project->runningOperations as $operation) {
                $jobs->dispatch($operation->jobOf($project));
            }
        }

        $unchecked = Project::query()->havingUncheckedFailedStorage()->oldest('id')->limit(self::ROUND_LIMIT)->get();

        foreach ($unchecked as $project) {
            $jobs->dispatch(new InspectStorage($project->id));
        }

        foreach (ProjectLeftover::query()->uncleaned()->oldest('id')->limit(self::ROUND_LIMIT)->get() as $leftover) {
            $jobs->dispatch(new RemoveProjectLeftover($leftover->id));
        }
    }
}
