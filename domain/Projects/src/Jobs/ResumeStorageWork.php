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
 * Queues the job of every running operation, and the clean-up of every deleted project that left something behind.
 */
#[RunEvery(1)]
final class ResumeStorageWork implements BusMessage, ShouldQueue
{
    /**
     * Queues the job of every running operation, reading only the projects that have one; a job of the same operation
     * already queued is not queued twice.
     */
    /**
     * The most rows taken in one round; the rest follows the next round.
     */
    private const int ROUND_LIMIT = 50;

    /**
     * Queues the jobs of the operations that were still running, for one round of projects.
     */
    public function handle(Dispatcher $jobs): void
    {
        $projects = Project::query()->havingRunningOperations()->oldest('id')->limit(self::ROUND_LIMIT)->get();

        foreach ($projects->load('runningOperations') as $project) {
            foreach ($project->runningOperations as $operation) {
                foreach ($operation->type->jobFor($project->id, $operation->id) as $job) {
                    $jobs->dispatch($job);
                }
            }
        }

        foreach (ProjectLeftover::query()->uncleaned()->oldest('id')->limit(self::ROUND_LIMIT)->get() as $leftover) {
            $jobs->dispatch(new RemoveProjectLeftover($leftover->id));
        }
    }
}
