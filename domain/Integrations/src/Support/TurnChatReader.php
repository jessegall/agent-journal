<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Core\Agents\InboxSubject;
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
        private CurrentRun $current,
    ) {}

    /**
     * The chats of the turn the agent calls from, and otherwise of its last turn, such as for a change its user allowed
     * after it; none for an agent that never ran.
     */
    public function chatsOf(string $actorId): TurnChats
    {
        $calling = $this->current->origin()
            ->filter(static fn (RunOrigin $origin): bool => $origin->actorId === $actorId)
            ->flatMap(static fn (RunOrigin $origin): Option => DriverRun::findById($origin->runId));

        return $calling->orElse($this->runs->openRunOfActor($actorId))
            ->orElse($this->runs->newestRunOf($actorId))
            ->map(fn (DriverRun $run): TurnChats => $this->chatsAmong($actorId, $run->subjects()))
            ->getOrElse(new TurnChats([]));
    }

    /**
     * The chats of the run or the process a request from a container comes from.
     */
    public function chatsOfCaller(ContainerCaller $caller): TurnChats
    {
        return $this->chatsAmong($caller->actorId, $caller->subjects);
    }

    /**
     * The chats of users behind the subjects, the first of which offers its accounts while each other one limits them.
     * Agents that work for no chat a user is in, such as a subagent whose message named none, count for the chat their
     * work began in.
     *
     * @param  string  $actorId
     * @param  list<string>  $subjects
     * @return TurnChats
     */
    private function chatsAmong(string $actorId, array $subjects): TurnChats
    {
        $chatIds = [];

        foreach ($subjects as $subject) {
            $chatIds = [...$chatIds, ...InboxSubject::inboxIdOf($subject)->filter($this->hasUser(...))];
        }

        if ($chatIds === []) {
            $began = Option::fromValue($subjects[0] ?? null)->flatMap(InboxSubject::inboxIdOf(...));
            $chatIds = iterator_to_array($this->chats->shownFor($actorId, $began), preserve_keys: false);
        }

        $chatIds = array_values(array_unique($chatIds));

        return new TurnChats(array_slice($chatIds, 0, 1), array_slice($chatIds, 1));
    }

    /**
     * Whether a user takes part in the chat.
     */
    private function hasUser(string $chatId): bool
    {
        return $this->chats->userIn($chatId)->isDefined();
    }
}
