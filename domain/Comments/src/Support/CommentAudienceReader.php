<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use Domain\Comments\Contracts\RecordWorkers;
use Domain\Comments\Models\Comment;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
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
     * The actor ids of the agents the comment is for: those of its message, or else those of its record.
     *
     * @param  Comment  $comment
     * @return list<string>
     */
    public function agentsFor(Comment $comment): array
    {
        $record = RecordReference::fromText($comment->record);

        return $comment->message_id
            ->map($this->agentsOfMessage($record->id, ?))
            ->getOrCall(fn (): array => $this->agentsOn($record));
    }

    /**
     * The actor ids of the agents a comment on the record is for: the one it belongs to first, then those that work on
     * it and those of the chats it is linked to; none for a record of users alone.
     *
     * @param  RecordReference  $record
     * @return list<string>
     */
    private function agentsOn(RecordReference $record): array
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

        $agentIds = $this->agents->findMany(AgentFilters::forActors($actorIds), new ActorIds());

        $kept = array_intersect($actorIds, $agentIds);

        return array_values(array_unique($kept));
    }

    /**
     * The one agent that is notified of what a user writes: the first of these, or the main agent it works for at any
     * depth. A comment never starts two agents, and a child agent only works on what its main agent gives it.
     *
     * @param  list<string>  $agentIds
     * @return Option<string>
     */
    public function mainAgentOf(array $agentIds): Option
    {
        return Option::fromArraysValue($agentIds, 0)->map(function (string $agentId): string {
            $mains = $this->agents->findMany(AgentFilters::above($agentId))
                ->filter(static fn (AgentContract $agent): bool => $agent->parentId->isEmpty());

            return Option::fromValue($mains->first())
                ->map(static fn (AgentContract $main): string => $main->actorId)
                ->getOrElse($agentId);
        });
    }

    /**
     * The name of the child agent of the agent whose work the comment is on; none when there is none.
     *
     * @param  Comment  $comment
     * @param  string  $agentId
     * @return Option<string>
     */
    public function childFor(Comment $comment, string $agentId): Option
    {
        $workers = $this->agents->findMany(AgentFilters::below($agentId))
            ->whereIn('actorId', $this->agentsFor($comment));

        return Option::fromValue($workers->first())->map(static fn (AgentContract $agent): string => $agent->name);
    }

    /**
     * The agent that wrote the message, or the agents in its chat for a message no agent wrote.
     *
     * @param  string  $inboxId
     * @param  string  $messageId
     * @return list<string>
     */
    private function agentsOfMessage(string $inboxId, string $messageId): array
    {
        $filters = MessageFilters::inInbox($inboxId)->only($messageId);
        $headers = $this->inboxes->findMessages($filters, new MessageHeaders());
        $writerIds = $headers->map(static fn (MessageHeader $message): string => $message->actorId)->values()->all();
        $agentIds = $this->agentsAmong($writerIds);

        if ($agentIds !== []) {
            return $agentIds;
        }

        return $this->agentsAmong($this->inboxes->findMembers(InboxMemberFilters::inInbox($inboxId), new ActorIds()));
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
