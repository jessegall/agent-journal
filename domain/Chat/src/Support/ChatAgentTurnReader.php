<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\PageMemory;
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
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the turn that runs for a chat now.
 */
#[Scoped]
final readonly class ChatAgentTurnReader
{
    public function __construct(
        private DriverRunStore $runs,
        private AgentsApi $agents,
        private StartingAgents $starting,
        private PageMemory $page,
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
        $filters = DriverRunFilters::bySubjects(InboxSubject::of($inboxId))->working();

        return $this->page->remember(self::class.$inboxId, fn (): Option => $this->runs->findFirst($filters));
    }

    /**
     * The turn of the run that works for the chat; one of an agent that rests for none.
     *
     * @param  string  $inboxId
     * @param  Option<DriverRunContract>  $run
     * @return ChatAgentTurnData
     */
    private function turnWith(string $inboxId, Option $run = new None()): ChatAgentTurnData
    {
        return $run
            ->map(fn (DriverRunContract $run): ChatAgentTurnData => $this->turnOf(
                $run,
                isWorking: ! $this->isStarting($run->actorId, $inboxId),
            ))
            ->getOrCall(ChatAgentTurnData::none(...));
    }

    /**
     * The turn that runs for the chat as its agent uses a tool, by which its start is over.
     */
    public function turnUsingToolsIn(string $inboxId): ChatAgentTurnData
    {
        return $this->runIn($inboxId)
            ->map($this->turnOf(?, isWorking: true))
            ->getOrCall(ChatAgentTurnData::none(...));
    }

    /**
     * The turn the run works on for the chat.
     */
    private function turnOf(DriverRunContract $run, bool $isWorking): ChatAgentTurnData
    {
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
