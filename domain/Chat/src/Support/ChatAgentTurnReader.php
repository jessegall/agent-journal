<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Chat\Data\ChatAgentTurnData;
use Domain\Chat\Data\ChatStopData;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AgentStatuses;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\AgentStatus;
use Domain\Core\Agents\InboxSubject;

/**
 * Reads the turn that runs for a chat now.
 */
final readonly class ChatAgentTurnReader
{
    public function __construct(
        private DriverRunStore $runs,
        private AgentsApi $agents,
        private AgentStatuses $statuses,
    ) {}

    /**
     * The turn that runs for the chat; one of an agent that rests when none runs.
     */
    public function turnIn(string $inboxId): ChatAgentTurnData
    {
        $filters = DriverRunFilters::bySubjects(InboxSubject::of($inboxId))->working();

        return $this->runs->findFirst($filters)
            ->map($this->turnOf(?, $inboxId))
            ->getOrCall(ChatAgentTurnData::none(...));
    }

    /**
     * The turn the run works on for the chat.
     */
    private function turnOf(DriverRunContract $run, string $inboxId): ChatAgentTurnData
    {
        $isWorking = ! $this->isStarting($run->actorId, $inboxId);
        $stop = ChatStopData::ofRun($run);

        return new ChatAgentTurnData($isWorking, $isWorking && $this->isThinking($run), new Some($stop));
    }

    /**
     * Whether the run uses no tool now; never before its driver named a turn, as it may report no tool either.
     */
    private function isThinking(DriverRunContract $run): bool
    {
        if ($run->currentTurnId->isEmpty()) {
            return false;
        }

        $filters = DriverRunFilters::all()->only($run->id)->usingTool();

        return $this->runs->findFirst($filters)->isEmpty();
    }

    /**
     * Whether the agent starts for the chat and does not read its message yet.
     */
    private function isStarting(string $actorId, string $inboxId): bool
    {
        $status = $this->agents->findMany(AgentFilters::forActors($actorId), $this->statuses->inInbox($inboxId))->first();

        return Option::fromValue($status)
            ->filter(static fn (AgentStatus $status): bool => $status->isStarting)
            ->isDefined();
    }
}
