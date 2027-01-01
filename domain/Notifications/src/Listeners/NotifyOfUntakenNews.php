<?php

declare(strict_types=1);

namespace Domain\Notifications\Listeners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use Domain\Core\Agents\Events\AgentNewsLeftUntaken;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Support\UntakenNewsNotices;

/**
 * Notifies the user of an agent that takes none of its news.
 */
final readonly class NotifyOfUntakenNews
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private UntakenNewsNotices $notices,
    ) {}

    public function handle(AgentNewsLeftUntaken $left): void
    {
        if (! $left->isToldToOwner) {
            return;
        }

        foreach ($left->ownerActorId as $ownerId) {
            // A second notice of one silence takes the place of the first.
            $this->notices->withdraw($ownerId, $left->actorId);

            $data = CreateNotificationData::new(
                __('notifications.untaken_news.title', ['name' => $left->name]),
                trans_choice('notifications.untaken_news.text', $left->count),
                $ownerId,
                new Some($this->notices->occurrenceOf($left->actorId)),
                new Some($left->since),
            );

            $command = new CreateNotificationCommand($data);

            $this->current->actingAsJournal(fn (): mixed => $this->commands->dispatch($command));
        }
    }
}
