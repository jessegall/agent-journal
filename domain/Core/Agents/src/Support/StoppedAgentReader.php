<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use Domain\Core\Agents\Contracts\HandedInReportSource;
use Domain\Core\Agents\Dto\StoppedAgent;
use Domain\Core\Agents\Dto\WorkProgress;
use Domain\Core\Agents\Enums\StoppedReason;
use Domain\Core\Agents\Enums\WorkStatus;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads which of the child agents are not at work and wait for nothing, so the agent that started them has to clean them
 * up or give them work.
 */
final readonly class StoppedAgentReader
{
    public function __construct(
        private WorkProgressReader $progress,
        private OpenWorkReader $openWork,
        private Journal $journal,
    ) {}

    /**
     * Those of the agents that stopped, the oldest first; one that is kept on purpose is never among them.
     *
     * @param  Collection<int, Agent>  $agents  child agents still shown in the lists
     * @return list<StoppedAgent>
     */
    public function among(Collection $agents): array
    {
        $unkept = $agents->reject(static fn (Agent $agent): bool => $agent->is_kept)->sortBy('id')->values();

        if ($unkept->isEmpty()) {
            return [];
        }

        $progress = $this->progress->progressOf($unkept);

        $over = $unkept->filter(
            static fn (Agent $agent): bool => isset($progress[$agent->id]) && $progress[$agent->id]->status->isOver(),
        )->values();

        $awaiting = $this->openWork->actorIdsWithAwaitedWork($over->pluck('actor_id')->values()->all());
        $stopped = $over->reject(static fn (Agent $agent): bool => in_array($agent->actor_id, $awaiting, true));

        return $this->describe($stopped->values(), $progress);
    }

    /**
     * Each of the stopped agents with why it stopped.
     *
     * @param  Collection<int, Agent>  $agents
     * @param  array<string, WorkProgress>  $progress  by the id of the agent
     * @return list<StoppedAgent>
     */
    private function describe(Collection $agents, array $progress): array
    {
        if ($agents->isEmpty()) {
            return [];
        }

        $assignments = AgentAssignment::query()
            ->forChildren($agents->pluck('id')->values()->all())
            ->withJobStart()
            ->get()
            ->load('newestMessage')
            ->keyBy('child_id');

        $reported = $this->reportedAmong($assignments);
        $stopped = [];

        foreach ($agents as $agent) {
            $assignment = $assignments[$agent->id];

            $stopped[] = new StoppedAgent(
                $agent->id,
                $agent->name,
                $agent->role,
                $assignment->inbox_id,
                self::reasonOf($assignment, $progress[$agent->id], in_array($agent->actor_id, $reported, true)),
            );
        }

        return $stopped;
    }

    /**
     * Which of the agents handed in a report on the job they are on, by their actors' ids.
     *
     * @param  Collection<string, AgentAssignment>  $assignments
     * @return list<string>
     */
    private function reportedAmong(Collection $assignments): array
    {
        $since = $assignments->mapWithKeys(
            static fn (AgentAssignment $work): array => [$work->child_actor_id => $work->jobStartedAt()],
        )->all();

        $reported = [];

        foreach ($this->journal->extensions()->implementing(HandedInReportSource::class)->make() as $source) {
            $reported = [...$reported, ...$source->actorIdsWithReport($since)];
        }

        return $reported;
    }

    /**
     * Why the agent stopped: a question it waits on an answer to, its result, or neither.
     */
    private static function reasonOf(AgentAssignment $assignment, WorkProgress $progress, bool $hasReport): StoppedReason
    {
        if ($assignment->asksForAnswer()) {
            return StoppedReason::Question;
        }

        if ($progress->status->isNot(WorkStatus::Finished)) {
            return StoppedReason::Stopped;
        }

        if ($hasReport) {
            return StoppedReason::Done;
        }

        return StoppedReason::DoneWithoutReport;
    }
}
