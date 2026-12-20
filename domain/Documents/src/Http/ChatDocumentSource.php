<?php

declare(strict_types=1);

namespace Domain\Documents\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatRecordSource;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Documents\Models\Document;
use Illuminate\Support\Collection;
use Override;

/**
 * The documents of a chat: those its agents or their subagents wrote, read or were told about in a message.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatDocumentSource implements ChatRecordSource
{
    public function __construct(private InboxesApi $inboxes, private AgentsApi $agents, private LinkReader $links) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function recordClass(): string
    {
        return Document::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordIdsIn(string $inboxId): array
    {
        $agents = $this->agentsIn($inboxId);
        $actorIds = $agents->map(static fn (AgentContract $agent): string => $agent->actorId)->values()->all();
        $linked = $agents->flatMap(fn (AgentContract $agent): array => $this->documentIdsLinkedTo($agent));

        return Document::query()->writtenBy($actorIds)->pluck('id')->concat($linked)->unique()->values()->all();
    }

    /**
     * The documents linked to the agent.
     *
     * @param  AgentContract  $agent
     * @return list<string>
     */
    private function documentIdsLinkedTo(AgentContract $agent): array
    {
        return $this->links->idsLinkedTo(RecordReference::to(Agent::class, $agent->id), Document::class);
    }

    /**
     * The agents in the chat and the subagents started in it.
     *
     * @param  string  $inboxId
     * @return Collection<int, AgentContract>
     */
    private function agentsIn(string $inboxId): Collection
    {
        $memberIds = $this->inboxes->find($inboxId, InboxFilters::all()->withMembers())
            ->map(static fn (InboxContract $inbox): array => $inbox->memberActorIds())
            ->getOrElse([]);

        $subject = InboxSubject::of($inboxId);
        $agents = $this->agents->findMany(AgentFilters::forActors($memberIds));
        $subagents = $this->agents->findMany(AgentFilters::startedIn($subject));

        return $agents->concat($subagents)->values();
    }
}
