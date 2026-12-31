<?php

declare(strict_types=1);

namespace Domain\Notifications\Listeners;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Artifacts\ArtifactsDomain;
use Domain\Artifacts\Events\ArtifactLeftBroken;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;

/**
 * Notifies the user of screens an agent left unrepaired.
 */
#[RequiresOptionalDomain(ArtifactsDomain::class)]
final readonly class NotifyOfBrokenScreens
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private ActorNameReader $names,
    ) {}

    public function handle(ArtifactLeftBroken $event): void
    {
        $screens = implode(', ', $event->screens);
        $agent = $this->names->nameOrGone($event->agentActorId);

        $data = CreateNotificationData::new(
            __('notifications.artifact.left_broken_title', ['number' => $event->number]),
            __('notifications.artifact.left_broken', [
                'agent' => $agent,
                'screens' => $screens,
            ]),
            $event->userId,
        );

        $command = new CreateNotificationCommand($data);

        $this->current->actingAsJournal(fn (): mixed => $this->commands->dispatch($command));
    }
}
