<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Data\ChatReplyData;
use Domain\Chat\Data\OpenChatData;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;

/**
 * Reads what a title bar and a minimised tab show of the chats a browser tab keeps open.
 */
final readonly class OpenChatReader
{
    /**
     * The most characters of a new message a minimised tab shows.
     */
    private const int WORDS_LENGTH_LIMIT = 80;

    public function __construct(
        private CurrentActor $current,
        private ChatPolicy $policy,
        private InboxesApi $inboxes,
        private ChatAgentMarkReader $agentMarks,
    ) {}

    /**
     * The chats with these ids that the viewer may see, by their id.
     *
     * @param  list<string>  $chatIds
     * @return array<string, OpenChatData>
     */
    public function chatsOf(array $chatIds): array
    {
        $viewer = $this->current->actor();
        $visibleIds = $this->policy->visibleAmong($chatIds);

        if ($visibleIds === []) {
            return [];
        }

        $filters = InboxFilters::all()->withMembers()->withUnreadCount($viewer)->only($visibleIds);
        $inboxes = $this->inboxes->findMany($filters);
        $marks = $this->agentMarks->marksOf($inboxes);
        $chats = [];

        foreach ($inboxes as $inbox) {
            $agent = Option::fromArraysValue($marks, $inbox->id);

            $chats[$inbox->id] = OpenChatData::ofInbox($inbox, $this->newWordsIn($inbox, $viewer), $agent);
        }

        return $chats;
    }

    /**
     * How the newest message starts that the viewer has not read; none while every message is read.
     *
     * @param  InboxContract  $inbox
     * @param  Actor  $viewer
     * @return Option<string>
     */
    private function newWordsIn(InboxContract $inbox, Actor $viewer): Option
    {
        if ($inbox->unreadCount() === 0) {
            return new None();
        }

        $filters = MessageFilters::inInbox($inbox->id)->unreadBy($viewer)->last(1);

        return Option::fromValue($this->inboxes->findMessages($filters)->first())
            ->map(static fn (MessageContract $message): string => $message->body)
            ->map(ChatReplyData::startOf(?, self::WORDS_LENGTH_LIMIT));
    }
}
