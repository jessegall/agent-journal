<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\UserActorType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Models\Agent;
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
        $filters = InboxFilters::forActor($this->actors->actorOf($actorId))
            ->matching(ArchiveFilter::Active)
            ->withMembers()
            ->limit(self::INBOXES_READ);

        $chat = $this->inboxes->findMany($filters)->first($this->hasUser(...));

        return Option::fromValue($chat)->map(static fn (InboxContract $inbox): string => $inbox->id);
    }

    /**
     * The chat in which the user waits for what this message brings: it answers the agent and comes from another agent,
     * so what the agent says next is for its user; none for any other message.
     *
     * @param  MessageContract  $message
     * @param  Actor  $reader
     * @return Option<string>
     */
    public function chatAwaiting(MessageContract $message, Actor $reader): Option
    {
        $answersReader = $message->quotedMessage()
            ->filter(static fn (MessageContract $quoted): bool => $quoted->actorId === $reader->actorId())
            ->isDefined();

        if (! $answersReader || ! Agent::query()->forActorId($message->actorId)->exists()) {
            return None::create();
        }

        return $this->chatOf($reader->actorId());
    }

    /**
     * Whether a user is in the inbox.
     */
    private function hasUser(InboxContract $inbox): bool
    {
        $members = array_map($this->actors->actorOf(...), $inbox->memberActorIds());

        return array_any($members, new UserActorType()->includes(...));
    }
}
