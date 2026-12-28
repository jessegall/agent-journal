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
 * Publishes changed files to running agents with a version in use when automatic publishing is on and no text is being
 * written. One that stopped gets them when it starts again.
 */
final class PublishAgentFilesAutomatically implements ShouldQueue
{
    /**
     * Publishes to the agents once a change of what they get happened; nothing while the switch is off or no domain
     * offers it.
     */
    public function handle(AutomaticPublishing $automatic, RunningAgentReader $running, CommandBus $commands): void
    {
        if (! $automatic->isOn() || $automatic->isWriting()) {
            return;
        }

        $actorIds = $running->actorIdsWithVersionInUse();

        if ($actorIds !== []) {
            $commands->dispatch(new PublishAgentFilesCommand($actorIds, PublicationMode::Automatically));
        }
    }
}
