<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Ids;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Dto\TurnChats;

/**
 * Finds the chats an agent works for right now: the one its turn began in, and those whose messages reached it since.
 */
final readonly class TurnChatReader
{
    public function __construct(
        private DriverRunStore $runs,
        private UserChats $chats,
        private InboxesApi $inboxes,
        private ActorResolver $actors,
    ) {}

    /**
     * The chats of the turn the agent is in; every chat it is in while it runs nothing, such as for a change its user
     * allowed after the turn.
     */
    public function chatsOf(string $actorId): TurnChats
    {
        foreach ($this->runs->openRunOfActor($actorId) as $run) {
            return $this->chatsAmong($actorId, $run->subjects());
        }

        $memberOfIds = $this->inboxes->findMany(InboxFilters::forActor($this->actors->actorOf($actorId)), new Ids());

        return new TurnChats(array_values(array_unique([
            ...$memberOfIds,
            ...$this->chats->shownFor($actorId, new None()),
        ])));
    }

    /**
     * The chats of the run or the process a request from a container comes from.
     */
    public function chatsOfCaller(ContainerCaller $caller): TurnChats
    {
        return $this->chatsAmong($caller->actorId, $caller->subjects);
    }

    /**
     * The chats behind the subjects, the first of which the work began with. What agents say among themselves counts
     * for the chat of the user they work for.
     *
     * @param  string  $actorId
     * @param  list<string>  $subjects
     * @return TurnChats
     */
    private function chatsAmong(string $actorId, array $subjects): TurnChats
    {
        $began = Option::fromValue($subjects[0] ?? null)->flatMap(InboxSubject::inboxIdOf(...));
        $beganIn = iterator_to_array($this->chats->shownFor($actorId, $began), preserve_keys: false);
        $addedIds = [];

        foreach (array_slice($subjects, 1) as $subject) {
            $addedIds = [...$addedIds, ...$this->chats->shownFor($actorId, InboxSubject::inboxIdOf($subject))];
        }

        return new TurnChats($beganIn, array_values(array_diff(array_unique($addedIds), $beganIn)));
    }
}
