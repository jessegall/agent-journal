<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Bus\Contracts\ChoosesItsGroups;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\AddressedLineEvent;
use Domain\Core\Inboxes\Contracts\MessageCountEvent;
use Domain\Core\Inboxes\Contracts\MessageLineEvent;
use Domain\Core\Inboxes\Contracts\MessageListEvent;
use Override;

/**
 * A message was written in an inbox.
 */
final readonly class MessageCreated implements AddressedLineEvent, ChoosesItsGroups, MessageCountEvent, MessageEvent, MessageLineEvent, MessageListEvent
{
    /**
     * The actors the message is written to: those in the inbox but for the writer, and none for narration.
     *
     * @var list<string>
     */
    public array $readerActorIds;

    /**
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  int  $number
     * @param  string  $writerId
     * @param  list<string>  $memberActorIds  the actors in the inbox, the writer among them
     * @param  string  $originalBody  the text at creation, including an empty body
     * @param  bool  $isByViewer  whether its writer looks at pages
     * @param  Option<string>  $repliesToMessageId  the message it answers; none when it answers none
     * @param  bool  $isNarration  whether its writer wrote it on the way, to nobody
     * @param  bool  $isStandIn  whether it was written in its writer's name while the writer was not there
     * @param  Option<string>  $bulkId  the same for each message of one that went to several agents; none for one alone
     */
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public int $number,
        public string $writerId,
        public array $memberActorIds,
        public string $originalBody,
        public bool $isByViewer = false,
        public Option $repliesToMessageId = new None(),
        public bool $isNarration = false,
        public bool $isStandIn = false,
        public Option $bulkId = new None(),
    ) {
        $this->readerActorIds = $isNarration ? [] : array_values(array_diff($memberActorIds, [$writerId]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isInGroup(string $group): bool
    {
        return match ($group) {
            AddressedLineEvent::class => ! $this->isNarration,
            MessageLineEvent::class, MessageListEvent::class => $this->isByViewer,
            default => true,
        };
    }
}
