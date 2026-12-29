<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Option;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;

/**
 * Says whether an agent asked its user something in plain words and got no word back.
 */
final readonly class PlainQuestionReader
{
    public function __construct(
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private ActorResolver $actors,
    ) {}

    /**
     * Whether the newest message of the chat the agent shares with its user is a question of the agent.
     */
    public function isWaitingOn(string $actorId): bool
    {
        return $this->chatOf($actorId)
            ->map(static fn (InboxContract $inbox): MessageFilters => MessageFilters::inInbox($inbox->id)->last(1))
            ->flatMap(fn (MessageFilters $newest): Option => Option::fromValue(
                $this->inboxes->findMessages($newest)->first(),
            ))
            ->filter(static fn (MessageContract $message): bool => $message->actorId === $actorId
                && str_ends_with(rtrim($message->body), '?'))
            ->isDefined();
    }

    /**
     * The chat the agent shares with the user it works for.
     *
     * @param  string  $actorId
     * @return Option<InboxContract>
     */
    private function chatOf(string $actorId): Option
    {
        $agent = $this->actors->actorOf($actorId);

        return $this->agents->findFirst(AgentFilters::forActors($actorId))
            ->flatMap(static fn (AgentContract $found): Option => $found->ownerActorId)
            ->map($this->actors->actorOf(...))
            ->map(static fn (Actor $owner): InboxFilters => InboxFilters::forActor($agent)->alsoWith($owner))
            ->map(static fn (InboxFilters $filters): InboxFilters => $filters->matching(ArchiveFilter::Active))
            ->flatMap($this->inboxes->findFirst(...));
    }
}
