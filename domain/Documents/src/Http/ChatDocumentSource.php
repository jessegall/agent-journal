<?php

declare(strict_types=1);

namespace Domain\Documents\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\Events\LinkEvent;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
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
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Documents\Events\DocumentEvent;
use Domain\Documents\Models\Document;
use Illuminate\Support\Collection;
use Override;

/**
 * The documents of a chat: those its agents or their subagents wrote or read, and those its messages name.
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
        $agents = $this->agentsIn($inboxId);
        $actorIds = $agents->map(static fn (AgentContract $agent): string => $agent->actorId)->values()->all();
        $linked = $agents->flatMap($this->documentIdsLinkedTo(?));

        $mentioned = $this->links->idsLinkedTo(RecordReference::to(Inbox::class, $inboxId), Document::class);
        $written = Document::offeredQuery()->writtenBy($actorIds)->pluck('id');

        return $written->concat($linked)->concat($mentioned)->unique()->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function arrivalEventsIn(string $inboxId): array
    {
        $agents = $this->agentsIn($inboxId);

        $holders = [];

        foreach ($agents as $agent) {
            $holders[] = new RecordReference('actor', $agent->actorId);
            $holders[] = RecordReference::to(Agent::class, $agent->id);
        }

        return DataResolver::broadcastNamesAt([DocumentEvent::class, LinkEvent::class], $holders);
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
        $filters = InboxFilters::all()->withMembers()->only($inboxId);
        $inbox = $this->inboxes->findMany($filters)->get($inboxId);

        $memberIds = Option::fromValue($inbox)
            ->map(static fn (InboxContract $record): array => $record->memberActorIds())
            ->getOrElse([]);

        $subject = InboxSubject::of($inboxId);
        $agents = $this->agents->findMany(AgentFilters::forActors($memberIds));
        $subagents = $this->agents->findMany(AgentFilters::startedIn($subject));

        return $agents->concat($subagents)->values();
    }
}
