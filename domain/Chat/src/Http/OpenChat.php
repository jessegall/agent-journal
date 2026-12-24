<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Chat\Contracts\ConversationChat;
use Domain\Chat\Entries\ChatChangeCursor;
use Domain\Chat\Entries\ChatEntryCursor;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * A chat that stands open in a window over any page, so the address says nothing of it.
 */
final readonly class OpenChat implements ConversationChat
{
    /**
     * @param  InboxContract  $inbox  read with its members, for a viewer who may see it
     * @param  bool  $isOpening
     * @param  Option<ChatChangeCursor>  $changeCursor
     * @param  Option<ChatEntryCursor>  $entryCursor
     * @param  Option<string>  $openedMessageId
     */
    public function __construct(
        private InboxContract $inbox,
        private bool $isOpening,
        private Option $changeCursor = new None(),
        private Option $entryCursor = new None(),
        private Option $openedMessageId = new None(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordId(): string
    {
        return $this->inbox->id;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function record(): InboxContract
    {
        return $this->inbox;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::to(Inbox::class, $this->inbox->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runSubject(): string
    {
        return InboxSubject::of($this->inbox->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isOpening(): bool
    {
        return $this->isOpening;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function entryCursor(): Option
    {
        return $this->entryCursor;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function changeCursor(): Option
    {
        return $this->changeCursor;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openedMessageId(): Option
    {
        return $this->openedMessageId;
    }
}
