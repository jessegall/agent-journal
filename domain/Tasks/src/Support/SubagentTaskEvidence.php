<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Agents\Contracts\SubagentWorkEvidence;
use App\Agents\Data\SubagentEvidenceData;
use App\Agents\Models\SubagentJob;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Domain\Tasks\Models\Task;

/**
 * The tasks a delegated job's child made while the job ran, as far as the viewer may read them.
 */
final readonly class SubagentTaskEvidence implements SubagentWorkEvidence
{
    /**
     * The most tasks one job's Work tab lists.
     */
    private const int TASK_LIMIT = 20;

    public function evidenceOf(SubagentJob $job): array
    {
        $maker = ActorReference::forAgent($job->child_agent_id);

        $tasks = Task::findMadeByDuring(
            $maker,
            $job->created_at,
            $job->settled_at ?? CarbonImmutable::now(),
            self::TASK_LIMIT,
        );

        return array_map(
            fn (Task $task) => SubagentEvidenceData::from([
                'title' => "Task {$task->number}: {$task->title}",
                'standing' => $task->status->value,
            ]),
            $tasks,
        );
    }
}
