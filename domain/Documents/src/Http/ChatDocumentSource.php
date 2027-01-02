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
use Closure;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatAgents;
use Domain\Chat\Contracts\ChatRecordSource;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Events\InboxEvent;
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
    public function __construct(private ChatAgents $agents, private LinkReader $links) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordIdsIn(string $inboxId, Closure $dockedIds): array
    {
        $actorIds = $this->actorIdsIn($inboxId);
        $agentIds = $this->agentIdsIn($inboxId);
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

        return $written
            ->concat($linked)
            ->concat($dockedIds())
            ->unique()
            ->sortDesc()
            ->take(self::LIMIT)
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function arrivalEventsIn(string $inboxId): array
    {
        $actors = array_map(RecordReference::toActor(...), $this->actorIdsIn($inboxId));
        $agents = array_map(RecordReference::to(Agent::class, ?), $this->agentIdsIn($inboxId));

        $chat = RecordReference::to(Inbox::class, $inboxId);

        return [
            ...DataResolver::broadcastNamesAt([InboxEvent::class], [$chat]),
            ...DataResolver::broadcastNamesAt([DocumentEvent::class], $actors),
            ...DataResolver::broadcastNamesAt([LinkEvent::class], [$chat, ...$agents]),
        ];
    }

    /**
     * The ids of the agents in the chat and of those started in it.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function agentIdsIn(string $inboxId): array
    {
        $memberIds = $this->agents->membersIn($inboxId)
            ->map(static fn (AgentContract $agent): string => $agent->id)
            ->values()
            ->all();

        return [...$memberIds, ...$this->agents->idsStartedIn($inboxId, new Ids())];
    }

    /**
     * The actors of the agents in the chat and of those started in it.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function actorIdsIn(string $inboxId): array
    {
        $memberIds = $this->agents->membersIn($inboxId)
            ->map(static fn (AgentContract $agent): string => $agent->actorId)
            ->values()
            ->all();

        return [...$memberIds, ...$this->agents->idsStartedIn($inboxId, new ActorIds())];
    }
}
