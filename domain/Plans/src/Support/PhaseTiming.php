<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Actors\Contracts\CurrentActor;
use App\Assignments\Contracts\AssignmentSource;
use App\States\Contracts\Work\ActorStackSessionReader;
use App\Support\Assign\AssigneeIdentity;
use App\Support\IdList;
use App\Support\IdListPage;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Time\Contracts\VerificationTiming;
use App\Support\Time\Dtos\TimingVerdict;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Tasks\Contracts\TaskProgressCounter;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Dtos\TaskProgress;
use Domain\Tasks\Dtos\TaskSummary;

/**
 * Holds an agent's tests and checks while the current phase of a started plan it holds still has open or started
 * tasks; an agent without a plan phase, and a user, may run them.
 */
final readonly class PhaseTiming implements VerificationTiming
{
    private const int PHASE_BATCH_SIZE = 100;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private PlanResolver $plan,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,
        private ActorStackSessionReader $stackSessions,
        private AssignmentSource $assignments,
        private TaskVisibility $tasks,
        private TaskProgressCounter $taskCounts,

    ) {}

    public function forCaller(): TimingVerdict
    {
        // An actor that works in no session, such as the owner, runs its checks whenever it asks.
        if (! $this->hasAvailableSessions()) {
            return TimingVerdict::allowed();
        }

        $holder = AssigneeIdentity::of($this->actors->actor());

        return $this->timingFor($holder);
    }

    /**
     * The plan's current phase is its first with a task that has not ended; its open and started tasks hold checks.
     */
    private function verdictOf(Plan $plan): TimingVerdict
    {
        $afterNumber = 0;

        do {
            $phases = $plan->phases()->afterNumber($afterNumber)->limit(self::PHASE_BATCH_SIZE)->get();

            $taskIdsByPhase = $phases->load('phaseTasks')->mapWithKeys(static fn (Phase $phase) => [$phase->id => $phase->taskIds()])->all();

            $progressByPhase = $this->taskCounts->progressByGroup($taskIdsByPhase);

            foreach ($phases as $phase) {
                $afterNumber = $phase->number;
                $taskIds = $taskIdsByPhase[$phase->id];
                $progress = $progressByPhase[$phase->id];

                if ($this->hasMissingTaskProgress($progress, $taskIds)) {
                    $this->tasks->requireAllVisible($taskIds);
                }

                if ($this->hasNoUnfinishedTasks($progress)) {
                    continue;
                }

                if ($this->hasOnlyBlockedWork($progress)) {
                    return TimingVerdict::allowed();
                }

                return $this->verdictForPhase($plan->number, $phase->number, $taskIds);
            }
        } while ($phases->count() === self::PHASE_BATCH_SIZE);

        return TimingVerdict::allowed();
    }

    /**
     * @param  string|list<string>  ...$taskIds
     */
    private function verdictForPhase(int $planNumber, int $phaseNumber, array|string ...$taskIds): TimingVerdict
    {
        $flatTaskIds = IdList::flatten($taskIds);

        $summaries = $this->tasks->summaries($flatTaskIds);

        $holding = array_filter(
            $summaries,
            fn (TaskSummary $task) => $task->status->isHoldingVerifications(),
        );

        if (! $this->hasWaitingSessions($holding)) {
            return TimingVerdict::allowed();
        }

        $numbers = array_values(array_map(fn (TaskSummary $task) => $task->number, $holding));

        return TimingVerdict::refused($planNumber, $phaseNumber, $numbers);
    }

    private function timingFor(AssigneeIdentity $holder): TimingVerdict
    {
        $afterId = null;

        do {
            $page = $this->assignments->recordIdsFor(
                Plan::linkType(),
                $holder,
                new IdListPage($afterId, IdListPage::LARGEST_LIMIT),
            );

            $started = $this->plan->startedAmong($page->ids)->many()->resolve();

            foreach ($started as $plan) {
                $verdict = $this->verdictOf($plan);

                if (! $verdict->isAllowed()) {
                    return $verdict;
                }
            }

            $afterId = $page->nextAfterId;
        } while ($afterId !== null);

        return TimingVerdict::allowed();
    }

    private function hasAvailableSessions(): bool
    {
        return $this->stackSessions->sessionsAllowedToStart() !== [];
    }

    /** @phpstan-assert-if-true !array{} $holding */
    private function hasWaitingSessions(mixed $holding): bool
    {
        return $holding !== [];
    }

    private function hasOnlyBlockedWork(TaskProgress $progress): bool
    {
        return $progress->unfinished() === $progress->blocked;
    }

    /**
     * @param  string|list<string>  ...$ids
     */
    private function hasMissingTaskProgress(TaskProgress $progress, array|string ...$ids): bool
    {
        $flatIds = IdList::flatten($ids);

        return $progress->total !== count($flatIds);
    }

    private function hasNoUnfinishedTasks(TaskProgress $progress): bool
    {
        return $progress->unfinished() === 0;
    }
}
