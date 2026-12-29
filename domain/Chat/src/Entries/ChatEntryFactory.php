<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Entries\Contracts\MarkEntryFactory;
use Domain\Chat\Entries\Factories\AgentChangeEntryFactory;
use Domain\Chat\Entries\Factories\AgentMessageEntryFactory;
use Domain\Chat\Entries\Factories\BulkMessageEntryFactory;
use Domain\Chat\Entries\Factories\CardEntryFactory;
use Domain\Chat\Entries\Factories\LineEntryFactory;
use Domain\Chat\Entries\Factories\MessageEntryFactory;
use Domain\Chat\Entries\Factories\MomentEntryFactory;
use Domain\Chat\Entries\Factories\WorkMessageEntryFactory;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\MessageContract;

/**
 * Makes the entries of a page of a chat, each with the factory of its type.
 */
final readonly class ChatEntryFactory
{
    /**
     * @param  MessageEntryFactory  $messages
     * @param  AgentMessageEntryFactory  $agentMessages
     * @param  WorkMessageEntryFactory  $childMessages
     * @param  BulkMessageEntryFactory  $bulkMessages
     * @param  AgentChangeEntryFactory  $changes
     * @param  MomentEntryFactory  $moments
     * @param  CardEntryFactory  $cards
     * @param  LineEntryFactory  $lines
     * @param  bool  $isMember  whether the viewer is in the chat
     */
    public function __construct(
        private MessageEntryFactory $messages,
        private AgentMessageEntryFactory $agentMessages,
        private WorkMessageEntryFactory $childMessages,
        private BulkMessageEntryFactory $bulkMessages,
        private AgentChangeEntryFactory $changes,
        private MomentEntryFactory $moments,
        private CardEntryFactory $cards,
        private LineEntryFactory $lines,
        private bool $isMember,
    ) {}

    /**
     * Makes the chat entry of a message or a mark; none for a mark the viewer may not see.
     *
     * @param  MessageContract|ChatMark  $record
     * @return Option<ChatEntryData>
     */
    public function entryOf(MessageContract|ChatMark $record): Option
    {
        if ($record instanceof MessageContract) {
            return new Some($this->messages->entryOf($record));
        }

        return $this->entryOfMark($record);
    }

    /**
     * Makes the chat entry of a mark: what its record or its messages show, or a plain line. Somebody outside the chat
     * sees no change of the agent and no plain line, so a card that is gone leaves them nothing.
     *
     * @param  ChatMark  $mark
     * @return Option<ChatEntryData>
     */
    private function entryOfMark(ChatMark $mark): Option
    {
        if ($mark->isMessageBox()) {
            return $this->agentMessages->entryOf($mark);
        }

        if ($mark->isWorkMessage()) {
            return $this->childMessages->entryOf($mark);
        }

        if ($mark->isBulkMessage()) {
            return $this->bulkMessages->entryOf($mark);
        }

        if ($mark->agent_change->isDefined()) {
            return $this->ofMember($this->changes, $mark);
        }

        $drawn = $this->moments->entryOf($mark)->orElse($this->cards->entryOf($mark));

        if ($drawn->isDefined()) {
            return $drawn;
        }

        return $this->ofMember($this->lines, $mark);
    }

    /**
     * The entry of a mark that only a member of the chat sees.
     *
     * @param  MarkEntryFactory  $factory
     * @param  ChatMark  $mark
     * @return Option<ChatEntryData>
     */
    private function ofMember(MarkEntryFactory $factory, ChatMark $mark): Option
    {
        if (! $this->isMember) {
            return new None();
        }

        return $factory->entryOf($mark);
    }
}
