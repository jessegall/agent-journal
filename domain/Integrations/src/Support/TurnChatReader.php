<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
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
        private WorkingRunReader $runs,
        private UserChats $chats,
        private ChatOriginReader $origins,
    ) {}

    /**
     * The chats of the turn the agent calls from, and otherwise of its last turn, such as for a change its user allowed
     * after it; none for an agent that never ran.
     */
    public function chatsOf(string $actorId): TurnChats
    {
        return $this->runs->callingRun()
            ->filter(static fn (DriverRunContract $run): bool => $run->actorId === $actorId)
            ->orElse($this->runs->lastRunOf($actorId))
            ->map(fn (DriverRunContract $run): TurnChats => $this->chatsAmong($actorId, $run->subjects()))
            ->getOrElse(new TurnChats([]));
    }

    /**
     * The chats that count for work in the chat alone.
     */
    public function chatsIn(string $chatId): TurnChats
    {
        return $this->chatsBehind([$chatId]);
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
     * Agents that work for no chat a user is in, such as a child agent whose message named none, count for the chat
     * their work began in. One that was taken out of the chat its turn began in gets nothing of it any more.
     *
     * @param  string  $actorId
     * @param  list<string>  $subjects
     * @return TurnChats
     */
    private function chatsAmong(string $actorId, array $subjects): TurnChats
    {
        $workingIds = [];

        foreach ($subjects as $subject) {
            $workingIds = [...$workingIds, ...InboxSubject::inboxIdOf($subject)->filter($this->origins->hasUser(...))];
        }

        if ($workingIds === []) {
            $began = Option::fromValue($subjects[0] ?? null)->flatMap(InboxSubject::inboxIdOf(...));
            $workingIds = iterator_to_array($this->chats->shownFor($actorId, $began), preserve_keys: false);

            return $this->chatsBehind($workingIds);
        }

        $chats = $this->chatsBehind($workingIds);

        if ($this->origins->includesActor($workingIds[0], $actorId)) {
            return $chats;
        }

        return new TurnChats([], [...$chats->offeringIds, ...$chats->limitingIds]);
    }

    /**
     * The chats, and those the ones among them were made in that an agent made: the first offers its accounts.
     *
     * @param  list<string>  $workingIds
     * @return TurnChats
     */
    private function chatsBehind(array $workingIds): TurnChats
    {
        $behind = array_map($this->origins->chatsBehind(...), $workingIds);
        $chatIds = array_values(array_unique(array_merge(...$behind)));
        $offeringIds = array_values(array_filter(array_slice($chatIds, 0, 1), $this->origins->hasUser(...)));

        return new TurnChats($offeringIds, array_values(array_diff($chatIds, $offeringIds)));
    }
}
