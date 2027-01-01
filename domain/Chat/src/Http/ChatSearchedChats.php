<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Spotlight\Contracts\SearchedChatSource;
use App\Http\Spotlight\Data\SearchChatData;
use App\Http\Support\PageVisibilityReader;
use Domain\Chat\Data\ChatAgentMarkData;
use Domain\Chat\Support\ChatAgentMarkReader;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Override;

/**
 * The chats a search can look inside: those the viewer may read and whose page they see, the open one first.
 */
final readonly class ChatSearchedChats implements SearchedChatSource
{
    /**
     * The most chats read to name the chat of each agent.
     */
    private const int NAMED_MAXIMUM = 100;

    public function __construct(
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private ChatAgentMarkReader $agentMarks,
        private Request $request,
        private PageVisibilityReader $visibility,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chats(int $most, Option $words = new None()): array
    {
        $actor = $this->current->actor();
        $filters = InboxFilters::chatsVisibleTo($actor)->listed();
        $openId = $this->openId();

        foreach ($words as $wanted) {
            $filters = $filters->labelOrMemberContains($wanted, $actor);
        }

        $open = $openId->map(fn (string $id): Collection => $this->readOf($filters->only([$id])))
            ->getOrElse(new Collection());

        $others = $this->readOf($filters->except([...$openId])->lastWrittenFirst()->limit($most));
        $chats = $open->concat($others)->filter($this->isSeen(...))->take($most)->values();
        $marks = $this->agentMarks->marksOf($chats);

        return $chats->map(self::chatOf(?, $marks, $openId))->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chatNamesOf(array $actorIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        $filters = InboxFilters::chatsVisibleTo($this->current->actor())
            ->listed()
            ->withAnyOf($actorIds)
            ->withMembers()
            ->lastWrittenFirst()
            ->limit(self::NAMED_MAXIMUM);

        $names = [];

        foreach ($this->inboxes->findMany($filters)->filter($this->isSeen(...)) as $chat) {
            foreach (array_intersect($chat->memberActorIds(), $actorIds) as $actorId) {
                $names[$actorId] ??= $chat->label;
            }
        }

        return $names;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function messageAddressOf(RecordReference $record, string $messageId): Option
    {
        if (! $record->isOf(Inbox::class)) {
            return new None();
        }

        return new Some(route('chats.messages.show', [
            'inbox' => $record->id,
            'message' => $messageId,
        ]));
    }

    /**
     * Whether the viewer sees the page of the chat.
     */
    private function isSeen(InboxContract $chat): bool
    {
        return $this->visibility->seesAddress($this->current->actor(), route('chats.show', $chat->id));
    }

    /**
     * The chats with their members.
     *
     * @param  InboxFilters  $filters
     * @return Collection<int, InboxContract>
     */
    private function readOf(InboxFilters $filters): Collection
    {
        return $this->inboxes->findMany($filters->withMembers())->values();
    }

    /**
     * The chat open on the page the request comes from; none on any other page.
     *
     * @return Option<string>
     */
    private function openId(): Option
    {
        if (! $this->request->routeIs('chats.show', 'chats.messages.show')) {
            return new None();
        }

        return Option::fromValue($this->request->route('inbox'));
    }

    /**
     * The chat as the list shows it, with its agent.
     *
     * @param  InboxContract  $chat
     * @param  array<string, ChatAgentMarkData>  $marks  by the id of the chat
     * @param  Option<string>  $openId
     * @return SearchChatData
     */
    private static function chatOf(InboxContract $chat, array $marks, Option $openId = new None()): SearchChatData
    {
        $agent = Option::fromArraysValue($marks, $chat->id);

        return new SearchChatData(
            RecordReference::to(Inbox::class, $chat->id)->toText(),
            $chat->label,
            $agent->map(static fn (ChatAgentMarkData $mark): string => $mark->name),
            $agent->map(static fn (ChatAgentMarkData $mark) => $mark->mark),
            $openId->isSameAs(new Some($chat->id)),
        );
    }
}
