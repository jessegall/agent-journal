<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\UserActorType;
use App\Engine\Options\Option;
use App\Models\User;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Finds the chat in which an agent talks with its user.
 */
final readonly class UserChatReader
{
    /**
     * How many inboxes of an agent are looked through.
     */
    private const int INBOXES_READ = 20;

    public function __construct(private InboxesApi $inboxes, private ActorResolver $actors) {}

    /**
     * The newest active chat of the agent with a user; none for one that only writes with agents, such as a subagent.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function chatOf(string $actorId): Option
    {
        // Only the inboxes with a user in them, so an agent with many inboxes of its subagents still finds its chat.
        $filters = InboxFilters::forActor($this->actors->actorOf($actorId))
            ->matching(ArchiveFilter::Active)
            ->withAnyOf(User::query()->pluck('id')->map(strval(...))->values()->all())
            ->withMembers()
            ->limit(self::INBOXES_READ);

        $chat = $this->inboxes->findMany($filters)->first($this->hasUser(...));

        return Option::fromValue($chat)->map(static fn (InboxContract $inbox): string => $inbox->id);
    }

    /**
     * Whether the message is another agent's answer that needs no response in this inbox.
     */
    public function isAnswerOfAgent(MessageContract $message, Actor $reader): bool
    {
        if ($message->requestsAnswer) {
            return false;
        }

        $answersReader = $message->quotedMessage()
            ->filter(static fn (MessageContract $quoted): bool => $quoted->actorId === $reader->actorId())
            ->isDefined();

        return $answersReader && Agent::query()->forActorId($message->actorId)->exists();
    }

    /**
     * The inbox in which someone waits for what the agent makes of another agent's answer: its chat with its user, or
     * that of the work it does itself as a subagent; none when nobody waits.
     *
     * @param  Actor  $agent
     * @return Option<string>
     */
    public function inboxAwaiting(Actor $agent): Option
    {
        $chat = $this->chatOf($agent->actorId());

        if ($chat->isDefined()) {
            return $chat;
        }

        return AgentAssignment::query()
            ->forChildActor($agent->actorId())
            ->latest('id')
            ->option()
            ->map(static fn (AgentAssignment $work): string => $work->inbox_id);
    }

    /**
     * Whether a user reads the inbox, not only agents.
     */
    public function isUserChat(string $inboxId): bool
    {
        return $this->userIn($inboxId)->isDefined();
    }

    /**
     * The user in the chat, if it has one.
     *
     * @return Option<Actor>
     */
    public function userIn(string $inboxId): Option
    {
        return $this->userAmong($this->inboxes->memberActorIds($inboxId));
    }

    /**
     * Whether a user is in the inbox.
     */
    private function hasUser(InboxContract $inbox): bool
    {
        return $this->userAmong($inbox->memberActorIds())->isDefined();
    }

    /**
     * The first member who is a user, if any.
     *
     * @param  list<string>  $actorIds
     * @return Option<Actor>
     */
    private function userAmong(array $actorIds): Option
    {
        $members = array_map($this->actors->actorOf(...), $actorIds);

        return Option::fromValue(array_find($members, new UserActorType()->includes(...)));
    }
}
