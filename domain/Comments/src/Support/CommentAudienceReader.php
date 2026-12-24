<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use Domain\Comments\Contracts\RecordWorkers;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Finds the agents a comment on a record is for: those that work on the record, and those in a chat with a user it is
 * linked to.
 */
final readonly class CommentAudienceReader
{
    public function __construct(
        private RecordTypeRegistry $records,
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private LinkReader $links,
        private UserReader $users,
        private Journal $journal,
    ) {}

    /**
     * The actor ids of the agents a comment on the record is for: the one it belongs to first, then those that work on it
     * and those of the chats it is linked to; none for a record of users alone.
     *
     * @param  RecordReference  $record
     * @return list<string>
     */
    public function agentsOn(RecordReference $record): array
    {
        $workerIds = $this->records->findRecord($record)->map($this->workerIdsOf(...))->getOrElse([]);

        return $this->agentsAmong([...$workerIds, ...$this->chatMemberIdsOf($record)]);
    }

    /**
     * Those of the actors that are agents, each once and in the same order.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function agentsAmong(array $actorIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        $agentIds = $this->agents->findMany(AgentFilters::forActors($actorIds))
            ->map(static fn (AgentContract $agent): string => $agent->actorId)
            ->all();

        return array_values(array_unique(array_intersect($actorIds, $agentIds)));
    }

    /**
     * The agents, and behind them those they work for at any depth, each once: what a user says of the work of a subagent
     * is for its main agent as well.
     *
     * @param  list<string>  $agentIds
     * @return list<string>
     */
    public function withMainAgents(array $agentIds): array
    {
        $mainIds = [];

        foreach ($agentIds as $agentId) {
            $above = $this->agents->findMany(AgentFilters::above($agentId));
            $mainIds = [...$mainIds, ...$above->map(static fn (AgentContract $agent): string => $agent->actorId)];
        }

        return array_values(array_unique([...$agentIds, ...$mainIds]));
    }

    /**
     * The name of the subagent of the agent that a comment on the record is for as well; none when there is none.
     *
     * @param  RecordReference  $record
     * @param  string  $agentId
     * @return Option<string>
     */
    public function subagentOn(RecordReference $record, string $agentId): Option
    {
        $toldIds = $this->agentsOn($record);
        $isNotified = static fn (AgentContract $agent): bool => in_array($agent->actorId, $toldIds, true);

        return Option::fromValue($this->agents->findMany(AgentFilters::below($agentId))->first($isNotified))
            ->map(static fn (AgentContract $agent): string => $agent->name);
    }

    /**
     * The members of the active chats with a user that the record is linked to, as one made or named in a chat is.
     *
     * @param  RecordReference  $record
     * @return list<string>
     */
    private function chatMemberIdsOf(RecordReference $record): array
    {
        $inboxIds = $this->links->idsLinkedTo($record, Inbox::class);

        if ($inboxIds === []) {
            return [];
        }

        $filters = InboxFilters::all()->only($inboxIds)->matching(ArchiveFilter::Active)->withMembers();

        return $this->inboxes->findMany($filters)
            ->map(static fn (InboxContract $inbox): array => $inbox->memberActorIds())
            ->filter(fn (array $memberIds): bool => $this->users->among($memberIds) !== [])
            ->flatten()
            ->values()
            ->all();
    }

    /**
     * The actors that work on the record: those its own domain names, else the one it belongs to.
     *
     * @param  RootModel  $record
     * @return list<string>
     */
    private function workerIdsOf(RootModel $record): array
    {
        foreach ($this->journal->extensions()->implementing(RecordWorkers::class)->make() as $workers) {
            foreach ($workers->workerIdsOf($record) as $workerIds) {
                return $workerIds;
            }
        }

        return [...$record->ownerActorId()];
    }
}
