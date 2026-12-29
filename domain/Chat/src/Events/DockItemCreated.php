<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Bus\Contracts\ChoosesItsGroups;
use Domain\Chat\Events\Concerns\ChangesWaitingCards;

/**
 * A record was docked in a chat, or came back to it.
 */
final readonly class DockItemCreated implements ChoosesItsGroups, DockItemEvent, DockWaitEvent
{
    use ChangesWaitingCards;

    /**
     * @param  string  $inboxId
     * @param  string  $dockItemId
     * @param  bool  $isWaiting  whether the card waits for the viewer
     */
    public function __construct(
        public string $inboxId,
        public string $dockItemId,
        public bool $isWaiting,
    ) {}
}
