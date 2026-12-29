<?php

declare(strict_types=1);

namespace Domain\Documents\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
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
use Illuminate\Support\Collection;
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
        $agents = $this->agentsIn($inboxId);
        $actorIds = $agents->map(static fn (AgentContract $agent): string => $agent->actorId)->values()->all();
        $agentIds = $agents->map(static fn (AgentContract $agent): string => $agent->id)->values()->all();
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

        return $written->concat($linked)->concat($dockedIds())->unique()->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function arrivalEventsIn(string $inboxId): array
    {
        $agentsInChat = $this->agentsIn($inboxId);
        $actors = $agentsInChat->pluck('actorId')->map(RecordReference::toActor(...))->values()->all();
        $agents = $agentsInChat->pluck('id')->map(RecordReference::to(Agent::class, ?))->values()->all();

        $chat = RecordReference::to(Inbox::class, $inboxId);

        return [
            ...DataResolver::broadcastNamesAt([InboxEvent::class], [$chat]),
            ...DataResolver::broadcastNamesAt([DocumentEvent::class], $actors),
            ...DataResolver::broadcastNamesAt([LinkEvent::class], [$chat, ...$agents]),
        ];
    }

    /**
     * The agents in the chat and those started in it.
     *
     * @param  string  $inboxId
     * @return Collection<string, covariant AgentContract>
     */
    private function agentsIn(string $inboxId): Collection
    {
        return $this->agents->membersIn($inboxId)->keyBy('id')->union($this->agents->startedIn($inboxId));
    }
}
