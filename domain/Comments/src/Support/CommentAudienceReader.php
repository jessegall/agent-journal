<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use Domain\Comments\Contracts\RecordWorkers;
use Domain\Comments\Resources\CommentResource;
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
        private Journal $journal,
        private ActorResolver $actors,
        private HiddenRecordReader $hidden,
    ) {}

    /**
     * The actor ids of the agents the comment is for: those of its message, or else those of its record.
     *
     * @param  CommentResource  $comment
     * @return list<string>
     */
    public function agentsFor(CommentResource $comment): array
    {
        $record = RecordReference::fromText($comment->record);

        return $comment->messageId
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

        return $this->readersAmong($record, $this->agentsAmong([...$workerIds, ...$this->chatMemberIdsOf($record)]));
    }

    /**
     * Those of the actors that may be told of the record: all, but for a record only its viewers may see.
     *
     * @param  RecordReference  $record
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function readersAmong(RecordReference $record, array $actorIds): array
    {
        if (! in_array($record->type, $this->records->viewerOnlyTypes(), true)) {
            return $actorIds;
        }

        return array_values(array_filter(
            $actorIds,
            fn (string $actorId): bool => ! $this->hidden->isClosed($this->actors->actorOf($actorId), $record),
        ));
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
     * The one agent that is notified of what a user writes: the first of these when it is in a chat with a user, else
     * the one above it that is. Without any, the first of these, as a comment never starts two agents.
     *
     * @param  list<string>  $agentIds
     * @return Option<string>
     */
    public function agentToNotify(array $agentIds): Option
    {
        return Option::fromArraysValue($agentIds, 0)->map($this->talkingWithUserFor(...));
    }

    /**
     * The agent in a chat with a user that the agent works for; the agent itself when it is in one, or when none is.
     */
    private function talkingWithUserFor(string $agentId): string
    {
        $lineIds = [$agentId, ...$this->agents->findMany(AgentFilters::above($agentId), new ActorIds())];
        $memberIds = $this->memberIdsOf(InboxFilters::forAnyOf($lineIds));
        $talkingIds = array_values(array_intersect($lineIds, $memberIds));

        return Option::fromArraysValue($talkingIds, 0)->getOrElse($agentId);
    }

    /**
     * The name of the child agent of the agent whose work the comment is on; none when there is none.
     *
     * @param  CommentResource  $comment
     * @param  string  $agentId
     * @return Option<string>
     */
    public function childFor(CommentResource $comment, string $agentId): Option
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

        return $this->memberIdsOf(InboxFilters::all()->only($inboxIds));
    }

    /**
     * The members of those of the inboxes that are active chats with a user.
     *
     * @param  InboxFilters  $filters
     * @return list<string>
     */
    private function memberIdsOf(InboxFilters $filters): array
    {
        $chats = $filters->withUsers()->matching(ArchiveFilter::Active)->withMembers();

        return $this->inboxes->findMany($chats)
            ->flatMap(static fn (InboxContract $inbox): array => $inbox->memberActorIds())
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
