<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Publishing\AutomaticPublishing;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\RunningAgentReader;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Publishes the changed files to every agent that runs and has a version in use, while Publish changes by themselves is
 * on. One that stopped gets them when it starts again.
 */
final class PublishAgentFilesAutomatically implements ShouldQueue
{
    /**
     * Publishes to the agents once a change of what they get happened; nothing while the switch is off or no domain
     * offers it.
     */
    public function handle(AutomaticPublishing $automatic, RunningAgentReader $running, CommandBus $commands): void
    {
        if (! $automatic->isOn()) {
            return;
        }

        $actorIds = $running->actorIdsWithVersionInUse();

        if ($actorIds !== []) {
            $commands->dispatch(new PublishAgentFilesCommand($actorIds, PublicationMode::Automatically));
        }
    }
}
