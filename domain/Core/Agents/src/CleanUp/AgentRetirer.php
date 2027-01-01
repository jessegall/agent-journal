<?php

declare(strict_types=1);

namespace Domain\Core\Agents\CleanUp;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\CleanUp\CleanUpStatus;
use App\Engine\Drivers\CleanUp\Contracts\CleanUpReason;
use App\Engine\Drivers\CleanUp\Reasons\CopyUnread;
use App\Engine\Drivers\CleanUp\Reasons\LooseFileReason;
use App\Engine\Drivers\CleanUp\Reasons\UnmergedCommitReason;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Commands\RetireAgent\RetireAgentCommand;
use Domain\Core\Agents\Dto\WorkProgress;
use Domain\Core\Agents\Enums\StoppedBecause;
use Domain\Core\Agents\Enums\StoppedReason;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Support\OpenWorkReader;
use Domain\Core\Agents\Support\WorkProgressReader;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Cleans up after the child agents nobody needs any more, unless something keeps them.
 */
final readonly class AgentRetirer
{
    private const string CURSOR = 'agents.retirement-cursor';

    public function __construct(
        private DoneAgentReader $children,
        private StartedAgentCleaner $cleaner,
        private CommandBus $commands,
        private RetirementNotes $notes,
        private OpenWorkReader $openWork,
        private WorkProgressReader $progress,
        private DriverRunStore $runs,
    ) {}

    /**
     * Checks the next batch for work that still needs attention or can be retired.
     */
    public function review(CarbonImmutable $quietSince, int $limit): void
    {
        $after = (int) Cache::get(self::CURSOR, 0);
        $agents = $this->children->nextBatch($after, $limit);
        $next = $agents->count() === $limit ? (int) $agents->max('number') : 0;

        if ($next !== $after) {
            Cache::forever(self::CURSOR, $next);
        }

        if ($agents->isEmpty()) {
            return;
        }

        $agentIds = $agents->pluck('id')->values()->all();
        $notes = $this->reviewAgents($agents, $quietSince);

        $this->notes->record($agentIds, $notes);
    }

    /**
     * Retires eligible agents and gives the reasons the others need attention.
     *
     * @param  Collection<int, Agent>  $agents
     * @param  CarbonImmutable  $quietSince
     * @return array<string, string>
     */
    private function reviewAgents(Collection $agents, CarbonImmutable $quietSince): array
    {
        $actorIds = $agents->pluck('actor_id')->values()->all();
        $agentIds = $agents->pluck('id')->values()->all();
        $waiting = $this->progress->waitingActorIds($actorIds);
        $progress = $this->progress->progressOf($agents, new Some($waiting));
        $busy = $this->openWork->actorIdsWithOpenWork($actorIds);
        $runs = $this->runs->findMany(DriverRunFilters::byActors($actorIds)->open()->inTurn());
        $inTurn = array_fill_keys($runs->pluck('actorId')->all(), true);

        $assignments = AgentAssignment::query()->forChildren($agentIds)
            ->with(['parent', 'newestMessage'])->get()->keyBy('child_id');

        $children = Agent::query()->whereIn('parent_id', $agentIds)->undismissed()->withWork()
            ->distinct()->textsOf('parent_id');

        $unread = $this->unreadAmong($assignments);
        $silentSince = $quietSince->min(CarbonImmutable::now()->subDay());
        $newest = $this->runs->findMany(DriverRunFilters::newestOfActors($actorIds)->withActivity());

        $recent = $newest->filter(static fn (DriverRunContract $run): bool => $run->lastActiveAt()->isAfter($silentSince))
            ->pluck('actorId')->all();

        $notes = [];

        foreach ($agents as $agent) {
            if (! isset($progress[$agent->id], $assignments[$agent->id]) || isset($inTurn[$agent->actor_id])) {
                continue;
            }

            $work = $assignments[$agent->id];
            $standing = $progress[$agent->id];

            if ($standing->waitsForUser() || $work->asksForAnswer()) {
                $notes[$agent->id] = StoppedReason::Question->value;

                continue;
            }

            if (! $standing->status->isOver() || in_array($agent->actor_id, $waiting, true)) {
                continue;
            }

            $blocker = match (true) {
                $agent->is_kept => new Some(StoppedReason::Kept->value),
                in_array($agent->actor_id, $busy, true) => new Some(StoppedReason::OpenWork->value),
                in_array($agent->id, $children, true) => new Some(StoppedReason::OpenChildren->value),
                isset($unread[$work->inbox_id]) => new Some(StoppedReason::Unread->value),
                default => new None(),
            };

            if ($blocker->isEmpty() && ($standing->isFinished() || ! in_array($agent->actor_id, $recent, true))) {
                $blocker = $this->reviewQuietAgent($agent, $work, $standing, $quietSince, $silentSince);
            }

            foreach ($blocker as $reason) {
                $notes[$agent->id] = $reason;
            }
        }

        return $notes;
    }

    /**
     * The assignment inboxes with unread messages at either end.
     *
     * @param  Collection<string, AgentAssignment>  $assignments
     * @return array<string, true>
     */
    private function unreadAmong(Collection $assignments): array
    {
        $parents = $assignments->filter(static fn (AgentAssignment $work): bool => isset($work->parent)
            && ! $work->parent->is_dismissed);

        $parentIds = $parents->pluck('parent_actor_id', 'inbox_id')->all();
        $childIds = $assignments->pluck('child_actor_id', 'inbox_id')->all();
        $unreadForChildren = $this->children->unreadInboxes($childIds);
        $unreadForParents = $this->children->unreadInboxes($parentIds);

        return array_fill_keys([...$unreadForChildren, ...$unreadForParents], true);
    }

    /**
     * Cleans up a quiet agent, or gives the reason its copy remains.
     *
     * @param  Agent  $agent
     * @param  AgentAssignment  $work
     * @param  WorkProgress  $progress
     * @param  CarbonImmutable  $quietSince
     * @param  CarbonImmutable  $silentSince
     * @return Option<string>
     */
    private function reviewQuietAgent(
        Agent $agent,
        AgentAssignment $work,
        WorkProgress $progress,
        CarbonImmutable $quietSince,
        CarbonImmutable $silentSince,
    ): Option {
        $endedSilently = $progress->stoppedBecause->isSameAs(new Some(StoppedBecause::NoReport));

        if (! $progress->isFinished() && ! $endedSilently) {
            return new Some(StoppedReason::Stopped->value);
        }

        $cutoff = $progress->isFinished() ? $quietSince : $silentSince;
        $activity = $work->newestMessage->created_at ?? $work->created_at;

        $answeredRecently = $work->isAnsweredWithRecord() && $work->updated_at->isAfter($cutoff);

        if ($activity->isAfter($cutoff) || $answeredRecently) {
            return new None();
        }

        if (! $progress->isFinished() && $progress->changedAt->isAfter($cutoff)) {
            return new None();
        }

        return rescue(fn (): Option => $this->reviewCopy($agent), new None());
    }

    /**
     * Cleans up an agent when its copy has no blockers, or gives the blockers in a few words.
     *
     * @param  Agent  $agent
     * @return Option<string>
     */
    private function reviewCopy(Agent $agent): Option
    {
        $status = $this->cleaner->statusFor($agent);

        if ($status->isFree()) {
            $this->commands->dispatch(new RetireAgentCommand($agent->id));

            return new None();
        }

        return new Some(self::copyReasons($status));
    }

    /**
     * A short description of the copy blockers.
     */
    private static function copyReasons(CleanUpStatus $status): string
    {
        $reasons = array_map(static fn (CleanUpReason $reason): string => match (true) {
            $reason instanceof LooseFileReason => StoppedReason::LooseFiles->value,
            $reason instanceof UnmergedCommitReason => StoppedReason::UnmergedCommits->value,
            $reason instanceof CopyUnread => StoppedReason::CopyUnread->value,
            default => StoppedReason::Copy->value,
        }, $status->reasons);

        return implode(',', array_unique($reasons));
    }

    /**
     * Retires those that are quiet since the time, at most the number. One that fails holds up none of the others.
     */
    public function retireQuietSince(CarbonInterface $quietSince, int $limit): void
    {
        foreach ($this->children->quietSince($quietSince, $limit) as $child) {
            rescue(fn () => $this->retire($child));
        }
    }

    /**
     * Retires the child agent unless something keeps it.
     */
    private function retire(Agent $child): void
    {
        if ($this->cleaner->statusFor($child)->isFree()) {
            $this->commands->dispatch(new RetireAgentCommand($child->id));
        }
    }
}
