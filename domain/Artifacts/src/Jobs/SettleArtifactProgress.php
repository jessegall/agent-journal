<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\QueryLimit;
use Domain\Artifacts\Commands\EndArtifactProgress\EndArtifactProgressCommand;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Support\RunningAgentReader;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;

/**
 * Ends the marks of an agent and those it started once a turn or a command of it is over and nothing of it runs.
 */
#[Connection('deferred')]
final readonly class SettleArtifactProgress implements Job, ShouldQueue
{
    public function __construct(public string $actorId) {}

    public function handle(RunningAgentReader $agents, CommandBus $commands): void
    {
        $marked = Artifact::query()->inProgress()->limit(QueryLimit::RECORD_LIMIT)
            ->get(['id', 'in_progress_actor_id']);

        if ($marked->isEmpty()) {
            return;
        }

        $family = $agents->withStartedBy($this->actorId);
        $atWork = [];

        foreach ($marked as $artifact) {
            foreach ($artifact->in_progress_actor_id as $markerId) {
                if (! in_array($markerId, $family, true)) {
                    continue;
                }

                $atWork[$markerId] ??= $agents->isAtWork($markerId);

                if (! $atWork[$markerId]) {
                    $commands->dispatch(new EndArtifactProgressCommand($artifact->id));
                }
            }
        }
    }
}
