<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Bus\Contracts\ChoosesItsGroups;
use Domain\Core\Inboxes\Contracts\AddressedLineEvent;
use Domain\Core\Inboxes\Contracts\MessageContentEvent;
use Domain\Core\Inboxes\Contracts\MessageLineEvent;
use Domain\Core\Inboxes\Events\Concerns\ReachesViewersWhole;

/**
 * A message was changed.
 */
readonly class MessageUpdated implements AddressedLineEvent, ChoosesItsGroups, MessageContentEvent, MessageEvent, MessageLineEvent
{
    use ReachesViewersWhole;

    /**
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  string  $writerId
     * @param  list<string>  $memberActorIds  the actors in the inbox, the writer among them
     * @param  bool  $isByViewer  whether its writer looks at pages
     */
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public string $writerId,
        public array $memberActorIds,
        public bool $isByViewer = false,
    ) {}
}
