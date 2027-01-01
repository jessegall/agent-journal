<?php

declare(strict_types=1);

namespace Domain\Notifications\Listeners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use Domain\Artifacts\ArtifactsDomain;
use Domain\Artifacts\Events\ArtifactVisitorsCommented;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;

/**
 * Notifies the user who shares an artifact that visitors commented: once in ten minutes, however many came.
 */
#[RequiresOptionalDomain(ArtifactsDomain::class)]
final readonly class NotifyOfVisitorComments
{
    private const int SECONDS_BETWEEN_NOTICES = 600;

    public function __construct(private CommandBus $commands, private CurrentActor $current) {}

    public function handle(ArtifactVisitorsCommented $event): void
    {
        $period = intdiv(now()->getTimestamp(), self::SECONDS_BETWEEN_NOTICES);

        $data = CreateNotificationData::new(
            __('notifications.artifact.commented_title'),
            __('notifications.artifact.commented', ['id' => $event->artifactId]),
            $event->userId,
            new Some("visitor-comments:{$event->artifactId}:{$period}"),
        );

        $command = new CreateNotificationCommand($data);

        $this->current->actingAsJournal(fn (): mixed => $this->commands->dispatch($command));
    }
}
