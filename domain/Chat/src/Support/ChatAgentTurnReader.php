<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Chat\Data\ChatAgentTurnData;
use Domain\Chat\Data\ChatStopData;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\StartingAgents;

/**
 * Reads the turn that runs for a chat now.
 */
final readonly class ChatAgentTurnReader
{
    public function __construct(
        private DriverRunStore $runs,
        private AgentsApi $agents,
        private StartingAgents $starting,
    ) {}

    /**
     * The turn that runs for the chat; one of an agent that rests when none runs.
     */
    public function turnIn(string $inboxId): ChatAgentTurnData
    {
        return $this->turnWith($inboxId, $this->runIn($inboxId));
    }

    /**
     * The run that works for the chat; none while no turn runs.
     *
     * @param  string  $inboxId
     * @return Option<DriverRunContract>
     */
    public function runIn(string $inboxId): Option
    {
        return $this->runs->findFirst(DriverRunFilters::bySubjects(InboxSubject::of($inboxId))->working());
    }

    /**
     * The turn of the run that works for the chat; one of an agent that rests for none.
     *
     * @param  string  $inboxId
     * @param  Option<DriverRunContract>  $run
     * @return ChatAgentTurnData
     */
    public function turnWith(string $inboxId, Option $run = new None()): ChatAgentTurnData
    {
        return $run->map($this->turnOf(?, $inboxId))->getOrCall(ChatAgentTurnData::none(...));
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
        $starting = $this->agents->findMany(AgentFilters::forActors($actorId), $this->starting->forInbox($inboxId));

        return $starting !== [];
    }
}
