<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\PageMemory;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Enums\RunCompaction;
use Domain\Chat\Data\ChatAgentTurnData;
use Domain\Chat\Data\ChatRunMomentData;
use Domain\Chat\Data\ChatStopData;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\StartingAgents;
use Domain\Core\Agents\InboxSubject;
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
        $newest = $this->newestRunIn($inboxId);
        $moment = $newest->map($this->momentOf(...));

        return $newest
            ->filter(self::isInTurn(...))
            ->map(fn (DriverRunContract $run): ChatAgentTurnData => $this->turnOf(
                $run,
                isWorking: ! $this->isStarting($run->actorId, $inboxId),
                moment: $moment,
            ))
            ->getOrCall(static fn (): ChatAgentTurnData => ChatAgentTurnData::none($moment));
    }

    /**
     * The turn that runs for the chat as its agent uses a tool, by which its start is over.
     */
    public function turnUsingToolsIn(string $inboxId): ChatAgentTurnData
    {
        $newest = $this->newestRunIn($inboxId);
        $moment = $newest->map($this->momentOf(...));

        return $newest
            ->filter(self::isInTurn(...))
            ->map($this->turnOf(?, isWorking: true, moment: $moment))
            ->getOrCall(static fn (): ChatAgentTurnData => ChatAgentTurnData::none($moment));
    }

    /**
     * The run that works for the chat; none while no turn runs.
     *
     * @param  string  $inboxId
     * @return Option<DriverRunContract>
     */
    public function runIn(string $inboxId): Option
    {
        return $this->newestRunIn($inboxId)->filter(self::isInTurn(...));
    }

    /**
     * How far the runs of the chat are now; none for a chat without one.
     *
     * @param  string  $inboxId
     * @return Option<ChatRunMomentData>
     */
    public function momentIn(string $inboxId): Option
    {
        return $this->newestRunIn($inboxId)->map($this->momentOf(...));
    }

    /**
     * The newest run of the chat, which alone can be in a turn.
     *
     * @param  string  $inboxId
     * @return Option<DriverRunContract>
     */
    private function newestRunIn(string $inboxId): Option
    {
        $filters = DriverRunFilters::bySubjects(InboxSubject::of($inboxId))->withActivity();

        return $this->page->remember(self::class.$inboxId, fn (): Option => $this->runs->findFirst($filters));
    }

    /**
     * Whether the run is in a turn.
     */
    private static function isInTurn(DriverRunContract $run): bool
    {
        return $run->isInTurn;
    }

    /**
     * How far the chat's runs are with this one as the newest.
     */
    private function momentOf(DriverRunContract $run): ChatRunMomentData
    {
        return ChatRunMomentData::from([
            'runId' => $run->id,
            'call' => $run->newestCallNumber->getOrElse(0),
            'isOver' => ! $run->isInTurn,
        ]);
    }

    /**
     * The turn the run works on for the chat.
     *
     * @param  DriverRunContract  $run
     * @param  bool  $isWorking
     * @param  Option<ChatRunMomentData>  $moment
     * @return ChatAgentTurnData
     */
    private function turnOf(DriverRunContract $run, bool $isWorking, Option $moment = new None()): ChatAgentTurnData
    {
        // A turn that stands still for a compaction offers no stop, as one would throw the compaction away.
        $stop = Option::when($run->compaction->isNot(RunCompaction::StandsStill), ChatStopData::ofRun($run));

        return ChatAgentTurnData::from([
            'isWorking' => $isWorking,
            'isThinking' => $isWorking && $this->isThinking($run),
            'stop' => $stop,
            'moment' => $moment,
        ]);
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
