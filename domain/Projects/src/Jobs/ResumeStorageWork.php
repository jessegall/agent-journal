<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Models\Project;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Queues again the work on storage that still runs after a restart or a crash: each job skips the steps it finished.
 */
final class ResumeStorageWork implements BusMessage, ShouldQueue
{
    /**
     * Queues the job of every running operation; a job of the same operation already queued is not queued twice.
     */
    public function handle(Dispatcher $jobs): void
    {
        foreach (Project::query()->get()->load('runningOperations') as $project) {
            foreach ($project->runningOperations as $operation) {
                foreach ($operation->type->jobFor($project->id, $operation->id) as $job) {
                    $jobs->dispatch($job);
                }
            }
        }
    }
}
