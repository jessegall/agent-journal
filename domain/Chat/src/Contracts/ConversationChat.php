<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Chat\Entries\ChatChangeCursor;
use Domain\Chat\Entries\ChatEntryCursor;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Illuminate\Container\Attributes\Bind;

/**
 * The chat one conversation shows, with where in it the viewer is. Unless a conversation is given its own, it is the chat
 * the address names.
 */
#[Bind(ChatRequest::class)]
interface ConversationChat
{
    /**
     * The id of the inbox the chat is.
     */
    public function recordId(): string;

    /**
     * The inbox the chat is; not found when it does not exist or the viewer may not see it.
     */
    public function record(): InboxContract;

    /**
     * The record the chat is, whose changes alone reload what is shown of it.
     */
    public function place(): RecordReference;

    /**
     * The subject of the turns about the chat, by which what its agents did is read.
     */
    public function runSubject(): string;

    /**
     * Whether the viewer opens the conversation now, rather than reading a part of it again.
     */
    public function isOpening(): bool;

    /**
     * The page of entries that is requested; none for the one the chat opens with.
     *
     * @return Option<ChatEntryCursor>
     */
    public function entryCursor(): Option;

    /**
     * How far the viewer holds the newest entries of the chat; none when they hold none.
     *
     * @return Option<ChatChangeCursor>
     */
    public function changeCursor(): Option;

    /**
     * The message the chat is opened at; none when it opens at its newest.
     *
     * @return Option<string>
     */
    public function openedMessageId(): Option;
}
