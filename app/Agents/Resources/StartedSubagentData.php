<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Agents\Models\SubagentJob;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * What a parent holds once its delegated job is admitted: the job, the child, the pair's inbox and the brief, kept even
 * when the child's session start later fails.
 */
#[MapName(SnakeCaseMapper::class)]
final class StartedSubagentData extends Resource
{
    public function __construct(
        public readonly string $jobId,
        public readonly string $childId,
        public readonly string $inboxId,
        public readonly string $briefId,
    ) {}

    public static function fromJob(SubagentJob $job): self
    {
        return self::from([
            'job_id' => $job->id,
            'child_id' => $job->child_agent_id,
            'inbox_id' => $job->inbox_id,
            'brief_id' => $job->brief_message_id,
        ]);
    }
}
