<?php

declare(strict_types=1);

namespace Domain\Notifications\Listeners;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Artifacts\ArtifactsDomain;
use Domain\Artifacts\Events\ArtifactShared;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;

/**
 * Notifies the user of an artifact that somebody else made a link to it.
 */
#[RequiresOptionalDomain(ArtifactsDomain::class)]
final readonly class NotifyOfSharedArtifact
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private ActorNameReader $names,
    ) {}

    public function handle(ArtifactShared $shared): void
    {
        if ($shared->sharerId === $shared->userId) {
            return;
        }

        $data = CreateNotificationData::new(
            __('notifications.artifact.shared_title', ['name' => $this->names->nameOrGone($shared->sharerId)]),
            __('notifications.artifact.shared', ['title' => $shared->title]),
            $shared->userId,
        );

        $command = new CreateNotificationCommand($data);

        $this->current->actingAsJournal(fn (): mixed => $this->commands->dispatch($command));
    }
}
