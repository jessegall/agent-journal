<?php

declare(strict_types=1);

namespace Domain\Notifications\Listeners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Support\ViewerTimeZone;
use Domain\Core\Agents\Events\AgentNewsLeftUntaken;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;

/**
 * Notifies the user of an agent that takes none of its news.
 */
final readonly class NotifyOfUntakenNews
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private ViewerTimeZone $zone,
    ) {}

    public function handle(AgentNewsLeftUntaken $left): void
    {
        if (! $left->isToldToOwner) {
            return;
        }

        foreach ($left->ownerActorId as $ownerId) {
            $since = $this->zone->timeOf($left->since)->format('H:i T');

            $data = CreateNotificationData::new(
                __('notifications.untaken_news.title', ['name' => $left->name]),
                trans_choice('notifications.untaken_news.text', $left->count, ['since' => $since]),
                $ownerId,
            );

            $command = new CreateNotificationCommand($data);

            $this->current->actingAsJournal(fn (): mixed => $this->commands->dispatch($command));
        }
    }
}
