<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Enums\SubagentOutcomeType;
use App\Agents\Jobs\OpenSubagentSession;
use App\Agents\Jobs\StopSettledSubagentSession;
use App\Agents\Values\SubagentOutcome;
use App\Models\Agents\SubagentJob;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Ends delegated jobs that will not report and keeps every job moving: each ended job's child session is stopped once
 * the end commits, a lost session start is tried again, and a job past its deadline ends as timed out.
 */
final readonly class SubagentDrainService
{
    /**
     * The most jobs of each kind one sweep takes; the next sweep takes the rest.
     */
    public const int SWEEP_LIMIT = 50;

    /**
     * How long a sweep waits before it tries the same start or stop again.
     */
    private const int RETRY_SECONDS = 60;

    public function __construct(private Dispatcher $jobs) {}

    /**
     * Ends the job with the outcome unless it already ended, and answers how it ended.
     */
    public function end(SubagentJob $job, SubagentOutcome $outcome): SubagentOutcomeType
    {
        $locked = SubagentJob::findLockedForUpdate($job->id);

        if ($locked->outcome !== null) {
            return $locked->outcome;
        }

        $locked->settle($outcome, CarbonImmutable::now());

        return $outcome->type;
    }

    /**
     * Ends every open job delegated under the job, deepest first, so no job outlives the one it was delegated under;
     * answers how many it ended.
     */
    public function endNestedIn(string $jobId, SubagentOutcome $outcome): int
    {
        $ended = 0;

        foreach (SubagentJob::findLockedOpenNestedIn($jobId) as $nested) {
            $ended += $this->endNestedIn($nested->id, $outcome) + 1;
            $nested->settle($outcome, CarbonImmutable::now());
        }

        return $ended;
    }

    /**
     * Ends every open job of the assignment's tree with the outcome.
     */
    public function endOpenOfAssignment(string $assignmentId, SubagentOutcome $outcome): void
    {
        foreach (SubagentJob::findLockedOpenOfAssignment($assignmentId) as $job) {
            $job->settle($outcome, CarbonImmutable::now());
        }
    }

    /**
     * Ends every open job the agent delegated or works on with the outcome.
     */
    public function endOpenOfAgent(string $agentId, SubagentOutcome $outcome): void
    {
        foreach (SubagentJob::findLockedOpenOfAgent($agentId) as $job) {
            $job->settle($outcome, CarbonImmutable::now());
        }
    }

    /**
     * One sweep: overdue jobs end as timed out, and each due start and stop is moved on before it is queued, so a
     * lost one is tried again on a later sweep. Answers how many jobs it touched.
     */
    public function sweep(): int
    {
        $now = CarbonImmutable::now();
        $overdue = SubagentJob::findOverdue($now, self::SWEEP_LIMIT);
        $sessionStarts = SubagentJob::findDueSessionStarts($now, self::SWEEP_LIMIT);
        $cleanups = SubagentJob::findDueCleanups($now, self::SWEEP_LIMIT);

        foreach ($overdue as $job) {
            $job->settle(SubagentOutcome::timedOut(), $now);
        }

        foreach ($sessionStarts as $job) {
            $job->scheduleSessionStart($now->addSeconds(self::RETRY_SECONDS));
            $this->jobs->dispatch(new OpenSubagentSession($job->id));
        }

        foreach ($cleanups as $job) {
            $job->scheduleCleanup($now->addSeconds(self::RETRY_SECONDS));
            $this->jobs->dispatch(new StopSettledSubagentSession($job->id));
        }

        return count($overdue) + count($sessionStarts) + count($cleanups);
    }
}
