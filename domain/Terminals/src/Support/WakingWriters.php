<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageWriterIds;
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
        private AgentsApi $agents,
        private ActorResolver $actors,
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
            return $this->hasAllowedWriterSince($chat, $inboxId, $stoppedSince);
        }

        return true;
    }

    /**
     * Who else wrote the messages the agent has not read in the inbox.
     *
     * @param  string  $inboxId
     * @param  string  $agentActorId
     * @return list<string>
     */
    public function unreadWriterIdsIn(string $inboxId, string $agentActorId): array
    {
        $agent = $this->actors->actorOf($agentActorId);
        $filters = MessageFilters::inInbox($inboxId)->unreadBy($agent)->writtenByOthersThan($agent);

        return $this->inboxes->findMessages($filters, new MessageWriterIds());
    }

    /**
     * Whether an allowed writer wrote in the inbox since the time.
     *
     * @param  TerminalChat  $chat
     * @param  string  $inboxId
     * @param  string  $since
     * @return bool
     */
    private function hasAllowedWriterSince(TerminalChat $chat, string $inboxId, string $since): bool
    {
        $filters = MessageFilters::inInbox($inboxId)->since(Carbon::parse($since));
        $after = new None();

        do {
            $writers = $this->inboxes->findMessages($filters, new MessageWriterIds($after));
            $others = array_values(array_diff($writers, [$chat->agent_actor_id]));

            if ($this->isAnyAllowed($others, $chat->owner_id)) {
                return true;
            }

            if ($writers !== []) {
                $after = new Some($writers[array_key_last($writers)]);
            }
        } while (count($writers) === MessageWriterIds::LIMIT);

        return false;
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
        if ($writerIds === []) {
            return false;
        }

        $local = array_values(array_diff($writerIds, array_keys($this->origins->originsOf($writerIds))));

        if ($local === []) {
            return false;
        }

        $agents = $this->agents->findMany(AgentFilters::forActors($local));
        $agentIds = $agents->pluck('actorId')->all();

        if (array_diff($local, $agentIds) !== []) {
            return true;
        }

        $filters = AgentFilters::forActors($local)->ownedBy($ownerId);

        return $this->agents->exists($filters);
    }
}
