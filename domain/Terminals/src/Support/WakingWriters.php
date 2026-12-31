<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\ActorUserReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Support\Carbon;

/**
 * Says whether news may start the agent of a closed chat: never words of somebody outside this journal or of another
 * user's agent.
 */
final readonly class WakingWriters
{
    public function __construct(
        private InboxesApi $inboxes,
        private ActorOriginReader $origins,
        private ActorUserReader $users,
        private AgentsApi $agents,
    ) {}

    /**
     * Whether the news may start the agent of the chat. After a stop only a new message of somebody who may does.
     *
     * @param  TerminalChat  $chat
     * @param  string  $inboxId  where the news is
     * @param  list<string>  $writerIds  who wrote the news; empty for the journal's own
     * @return bool
     */
    public function mayWake(TerminalChat $chat, string $inboxId, array $writerIds): bool
    {
        if ($chat->start_stopped_since->orElse($chat->offline_since)->isEmpty()) {
            return true;
        }

        $others = array_values(array_diff($writerIds, [$chat->agent_actor_id]));

        if ($others !== [] && ! $this->isAnyAllowed($others, $chat->owner_id)) {
            return false;
        }

        foreach ($chat->start_stopped_since as $stoppedSince) {
            return $this->isAnyAllowed($this->writersSince($chat, $inboxId, $stoppedSince), $chat->owner_id);
        }

        return true;
    }

    /**
     * Who else wrote a message in the inbox since the time.
     *
     * @param  TerminalChat  $chat
     * @param  string  $inboxId
     * @param  string  $since
     * @return list<string>
     */
    private function writersSince(TerminalChat $chat, string $inboxId, string $since): array
    {
        $filters = MessageFilters::inInbox($inboxId)->since(Carbon::parse($since));
        $messages = $this->inboxes->findMessages($filters, new MessageHeaders());

        return $messages->pluck('actorId')->unique()->reject($chat->agent_actor_id)->values()->all();
    }

    /**
     * Whether one of the writers may start an agent of the owner.
     *
     * @param  list<string>  $writerIds
     * @param  string  $ownerId
     * @return bool
     */
    private function isAnyAllowed(array $writerIds, string $ownerId): bool
    {
        return array_any($writerIds, fn (string $writerId): bool => $this->isAllowed($writerId, $ownerId));
    }

    /**
     * Whether the writer is a user of this journal, an automation or an agent of the owner.
     */
    private function isAllowed(string $writerId, string $ownerId): bool
    {
        if ($this->origins->originsOf([$writerId]) !== []) {
            return false;
        }

        return ! $this->agents->exists(AgentFilters::forActors($writerId))
            || $this->users->userIdOf($writerId) === $ownerId;
    }
}
