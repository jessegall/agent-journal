<?php

declare(strict_types=1);

namespace Domain\Documents\Http;

use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\Ids;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\Events\LinkEvent;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatRecordSource;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Documents\Enums\DocumentType;
use Domain\Documents\Events\DocumentEvent;
use Domain\Documents\Models\Document;
use Override;

/**
 * The documents of a chat: those its agents or their child agents wrote or read, and those its messages name.
 */
#[ForRecord(Document::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatDocumentSource implements ChatRecordSource
{
    public function __construct(private InboxesApi $inboxes, private AgentsApi $agents, private LinkReader $links) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordIdsIn(string $inboxId): array
    {
        $actorIds = $this->agentsIn($inboxId, new ActorIds());
        $agentIds = $this->agentsIn($inboxId, new Ids());
        $inbox = RecordReference::to(Inbox::class, $inboxId);

        $linkedIds = [
            ...$this->links->idsLinkedToAny(Agent::class, $agentIds, Document::class),
            ...$this->links->newestIdsLinkedTo($inbox, Document::class, self::LIMIT),
        ];

        // An agent that read a report is linked to it too, and reports have a tab of their own.
        $linked = Document::query()->whereKey($linkedIds)->forType(DocumentType::Document)->textsOf('id');

        $written = Document::offeredQuery()
            ->forType(DocumentType::Document)
            ->writtenBy($actorIds)
            ->latest('id')
            ->limit(self::LIMIT)
            ->pluck('id');

        return $written->concat($linked)->unique()->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function arrivalEventsIn(string $inboxId): array
    {
        $actors = array_map(RecordReference::toActor(...), $this->agentsIn($inboxId, new ActorIds()));
        $agents = array_map(RecordReference::to(Agent::class, ?), $this->agentsIn($inboxId, new Ids()));

        $chat = RecordReference::to(Inbox::class, $inboxId);

        return [
            ...DataResolver::broadcastNamesAt([InboxEvent::class], [$chat]),
            ...DataResolver::broadcastNamesAt([DocumentEvent::class], $actors),
            ...DataResolver::broadcastNamesAt([LinkEvent::class], [$chat, ...$agents]),
        ];
    }

    /**
     * The ids of the agents in the chat and of the child agents started in it. Only ids are read, as a chat can have
     * started hundreds.
     *
     * @param  string  $inboxId
     * @param  Ids|ActorIds  $format  whether it gives the agents or their actors
     * @return list<string>
     */
    private function agentsIn(string $inboxId, Ids|ActorIds $format): array
    {
        $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($inboxId), new ActorIds());

        return [
            ...$this->agents->findMany(AgentFilters::forActors($memberIds), $format),
            ...$this->agents->findMany(AgentFilters::startedIn(InboxSubject::of($inboxId)), $format),
        ];
    }
}
