<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Chat\Data\AgentMessagesData;
use Domain\Chat\Data\ChatMessageEntryData;
use Domain\Chat\Data\TalkMessageData;
use Domain\Chat\Entries\AgentMessageStateReader;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Chat\Http\Requests\AgentMessagesRequest;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Support\ShownMessageOpener;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * Reads what agents write to each other, without marking any of it as read.
 *
 * @implements PageResolver<AgentMessagesData>
 */
final readonly class AgentMessagesDataResolver implements PageResolver, PlacedResolver
{
    public function __construct(
        private AgentMessagesRequest $request,
        private ChatRequest $chat,
        private ActorResolver $actors,
        private ChatEntryPager $pager,
        private InboxesApi $inboxes,
        private ChatEntryReader $entries,
        private ShownMessageOpener $opener,
        private AgentMessageStateReader $states,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): AgentMessagesData
    {
        $inbox = $this->request->record();
        $agents = array_map($this->actors->actorOf(...), $inbox->memberActorIds());
        $names = array_map(static fn (Actor $agent): string => $agent->name(), $agents);

        $reader = RecordReaderData::titled(implode(__('chat.agent_message.names_between'), $names))
            ->withIcon(Icon::Agents);

        foreach ($this->states->stateOf($inbox->id) as $state) {
            $reader = $reader->withMeta($state->label);
        }

        $page = $this->pageOf($inbox);
        $messages = $this->messagesOf($inbox, $page);

        $this->opener->open($inbox, $page);

        return new AgentMessagesData($reader, $messages);
    }

    /**
     * The messages of the page, those of the agent whose chat it is as its own.
     *
     * @param  InboxContract  $inbox
     * @param  ChatEntryPage  $page
     * @return list<TalkMessageData>
     */
    private function messagesOf(InboxContract $inbox, ChatEntryPage $page): array
    {
        $ownIds = $this->chat->record()->memberActorIds();
        $messages = [];

        foreach ($this->entries->listOf($inbox, $page)->items as $entry) {
            if ($entry instanceof ChatMessageEntryData) {
                $messages[] = TalkMessageData::ofMessage($entry, in_array($entry->actorId, $ownIds, true));
            }
        }

        return $messages;
    }

    /**
     * The newest messages, or those around the one the address names when that is older.
     */
    private function pageOf(InboxContract $inbox): ChatEntryPage
    {
        $newest = $this->pager->newest($inbox);

        foreach ($this->request->openedMessageId() as $messageId) {
            if (in_array($messageId, $newest->messageIds(), true)) {
                return $newest;
            }

            $filters = MessageFilters::inInbox($inbox->id)->only([$messageId]);

            foreach ($this->inboxes->findMessages($filters, new MessageHeaders()) as $message) {
                return $this->pager->around($inbox, ChronologicalPosition::at($message->createdAt, $message->id));
            }
        }

        return $newest;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::to(Inbox::class, $this->request->recordId());
    }
}
